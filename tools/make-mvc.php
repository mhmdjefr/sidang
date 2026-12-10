<?php

// Only run from the terminal (composer), never from a browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/role-picker.php';

// Allowed roles = folder names under controllers/ and views/ (edit tools/roles.php to add one)
$roles = loadRoles();

$modelArg = $argv[2] ?? null;   // optional model (= table), e.g. ProgramStudi. Default: same as the page name
if ($modelArg === '') $modelArg = null;

// "komite/Jurusan" -> role "komite" + page "Jurusan"
// "shared/Jurusan" -> no role folder (controllers/Jurusan.php)
// "Jurusan"        -> the role is asked in the terminal
[$role, $name] = resolveRole($argv[1] ?? null, $roles);

if (!$name || !preg_match('/^[A-Za-z]+$/', $name) || ($modelArg !== null && !preg_match('/^[A-Za-z]+$/', $modelArg))) {
    fwrite(STDERR, "Usage: composer makeMVC [role/]<Name> [Model]\n");
    fwrite(STDERR, "Example: composer makeMVC komite/Jurusan\n");
    fwrite(STDERR, "         composer makeMVC komite/ProgramStudi            (table: program_studi)\n");
    fwrite(STDERR, "         composer makeMVC Jurusan                        (role is asked in the terminal)\n");
    fwrite(STDERR, "         composer makeMVC shared/Categories              (no role = shared page, controllers/Categories.php)\n");
    fwrite(STDERR, "Roles: " . implode(', ', $roles) . "\n");
    exit(1);
}

$name     = ucfirst($name);                                                  // Jurusan          (controller)
$model    = ucfirst($modelArg ?? $name);                                     // Jurusan          (models/JurusanModel.php)
$table    = strtolower(preg_replace('/(?<!^)([A-Z])/', '_$1', $model));      // ProgramStudi -> program_studi (table name)
$rolePath = $role !== '' ? "{$role}/" : '';                                  // komite/
$up       = $role !== '' ? '../..' : '..';                                   // from the view file back up to views/
$viewPath = $rolePath . strtolower($name);                                   // komite/jurusan
$slug     = $rolePath . strtolower(preg_replace('/(?<!^)([A-Z])/', '-$1', $name));  // komite/program-studi
$title    = trim(preg_replace('/(?<!^)([A-Z])/', ' $1', $name));             // Program Studi

$root           = dirname(__DIR__);
$modelPath      = "$root/models/{$model}Model.php";
$controllerPath = "$root/controllers/{$rolePath}{$name}.php";
$viewDir        = "$root/views/{$viewPath}";
$indexViewPath  = "$viewDir/index.php";
$formViewPath   = "$viewDir/form.php";

$conflicts = [];
// one model per table, shared by every role: reuse it when it already exists
$reuseModel = ($role !== '' || $modelArg !== null) && is_file($modelPath);
if (is_file($modelPath) && !$reuseModel) $conflicts[] = $modelPath;
if (is_file($controllerPath)) $conflicts[] = $controllerPath;
if (is_dir($viewDir))         $conflicts[] = $viewDir;

if (!empty($conflicts)) {
    fwrite(STDERR, "Stopped -- these already exist:\n");
    foreach ($conflicts as $path) {
        fwrite(STDERR, "  - $path\n");
    }
    fwrite(STDERR, "Delete them manually first if you want to regenerate.\n");
    exit(1);
}

// ---------------------------------------------------------------------------
// Read the table structure from the database
// ---------------------------------------------------------------------------

try {
    require_once $root . '/config/database.php';   // defines $conn
} catch (Throwable $e) {
    fwrite(STDERR, "Cannot connect to the database: " . $e->getMessage() . "\n");
    fwrite(STDERR, "Check config/database.php, that MySQL is running, and run this command from the same terminal that runs the app (README > Troubleshooting).\n");
    exit(1);
}

$stmt = $conn->prepare("SELECT column_name AS col, data_type AS dtype, column_type AS ctype, is_nullable AS nullable,
                               column_default AS cdefault, extra AS extra, character_maximum_length AS maxlen,
                               generation_expression AS genexpr
                        FROM information_schema.columns
                        WHERE table_schema = DATABASE() AND table_name = ?
                        ORDER BY ordinal_position");
$stmt->execute([$table]);
$dbCols = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($dbCols)) {
    fwrite(STDERR, "Table '{$table}' not found in the database. Import your .sql file (or create the table) first.\n");
    fwrite(STDERR, "For a page that has no table of its own, use: composer makeController\n");
    exit(1);
}

// single-column foreign keys that point to <parent>.id -> dropdown
$stmt = $conn->prepare("SELECT column_name AS col, referenced_table_name AS ref_table, referenced_column_name AS ref_col, constraint_name AS cname
                        FROM information_schema.key_column_usage
                        WHERE table_schema = DATABASE() AND table_name = ? AND referenced_table_name IS NOT NULL");
$stmt->execute([$table]);
$fkRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$fkCount = [];
foreach ($fkRows as $r) {
    $fkCount[$r['cname']] = ($fkCount[$r['cname']] ?? 0) + 1;
}
$foreignKeys = [];
foreach ($fkRows as $r) {
    if ($fkCount[$r['cname']] === 1 && strtolower($r['ref_col']) === 'id') {
        $foreignKeys[$r['col']] = $r['ref_table'];
    }
}

function labelColumn($conn, $parent)
{
    $stmt = $conn->prepare("SELECT column_name AS c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ?");
    $stmt->execute([$parent]);
    $have = array_map('strtolower', $stmt->fetchAll(PDO::FETCH_COLUMN));

    foreach (['nama', 'name', 'nama_kelompok', 'judul', 'kode', 'username', 'nim', 'nip', 'email'] as $candidate) {
        if (in_array($candidate, $have, true)) {
            return $candidate;
        }
    }
    return 'id';
}

function fieldLabel($column)
{
    return ucwords(str_replace('_', ' ', preg_replace('/_id$/', '', $column)));
}

// '4' / 'aktif' / "'aktif'" (MariaDB) -> aktif ; NULL / expressions -> null
function cleanDefault($default)
{
    if ($default === null) return null;
    $d = trim($default);
    if (strtoupper($d) === 'NULL') return null;
    if (strlen($d) >= 2 && $d[0] === "'" && substr($d, -1) === "'") {
        return str_replace("''", "'", substr($d, 1, -1));
    }
    if (preg_match('/\(|current_timestamp|now/i', $d)) return null;   // expression, not a plain value
    return $d;
}

$idColumn = null;
$fields   = [];
$skipped  = [];

foreach ($dbCols as $c) {
    $col   = $c['col'];
    $dtype = strtolower($c['dtype']);

    if (strtolower($col) === 'id') {
        $idColumn = $c;
        continue;
    }
    if ($c['genexpr'] !== null && $c['genexpr'] !== '') { $skipped[] = "$col (generated column)"; continue; }
    if (in_array($col, ['created_at', 'updated_at'], true) || stripos((string) $c['extra'], 'on update') !== false
        || stripos((string) $c['cdefault'], 'current_timestamp') !== false) { continue; }
    if (preg_match('/^password(_hash)?$/i', $col)) { $skipped[] = "$col (never stored as typed: hash it with password_hash() in the model)"; continue; }
    if (in_array($dtype, ['blob', 'tinyblob', 'mediumblob', 'longblob', 'binary', 'varbinary'], true)) { $skipped[] = "$col (binary)"; continue; }

    $hasDefaultRaw = $c['cdefault'] !== null && strtoupper(trim($c['cdefault'])) !== 'NULL';
    $nullable      = strtoupper($c['nullable']) === 'YES';
    $options       = [];
    $maxlength     = null;

    if (isset($foreignKeys[$col])) {
        $kind = 'fk';
    } elseif ($dtype === 'enum') {
        $kind = 'enum';
        preg_match_all("/'((?:[^']|'')*)'/", $c['ctype'], $m);
        foreach ($m[1] as $v) {
            $v = str_replace("''", "'", $v);
            $options[$v] = $v;
        }
    } elseif ($dtype === 'tinyint' && stripos($c['ctype'], 'tinyint(1)') === 0) {
        $kind    = 'bool';
        $options = ['1' => 'Ya', '0' => 'Tidak'];
    } elseif (in_array($dtype, ['tinyint', 'smallint', 'mediumint', 'int', 'bigint', 'year'], true)) {
        $kind = 'number';
    } elseif (in_array($dtype, ['decimal', 'float', 'double'], true)) {
        $kind = 'decimal';
    } elseif ($dtype === 'date') {
        $kind = 'date';
    } elseif ($dtype === 'time') {
        $kind = 'time';
    } elseif (in_array($dtype, ['datetime', 'timestamp'], true)) {
        $kind = 'datetime';
    } elseif (in_array($dtype, ['text', 'tinytext', 'mediumtext', 'longtext', 'json'], true)) {
        $kind = 'textarea';
    } else {
        $kind      = 'text';
        $maxlength = $c['maxlen'] !== null ? (int) $c['maxlen'] : null;
    }

    $fields[] = [
        'name'       => $col,
        'label'      => fieldLabel($col),
        'kind'       => $kind,
        'nullable'   => $nullable,
        'hasDefault' => !$nullable && $hasDefaultRaw,
        'required'   => !$nullable && !$hasDefaultRaw,
        'default'    => cleanDefault($c['cdefault']),
        'maxlength'  => $maxlength,
        'options'    => $options,
        'refTable'   => $foreignKeys[$col] ?? null,
        'refLabel'   => isset($foreignKeys[$col]) ? labelColumn($conn, $foreignKeys[$col]) : null,
        'isEmail'    => (bool) preg_match('/email/i', $col),
    ];
}

if ($idColumn === null) {
    fwrite(STDERR, "Table '{$table}' has no single 'id' primary key column, so makeMVC cannot build a CRUD page for it.\n");
    fwrite(STDERR, "Use composer makeModel + composer makeController for a page that only shows data.\n");
    exit(1);
}
if (empty($fields)) {
    fwrite(STDERR, "Table '{$table}' has no columns that can be edited in a form.\n");
    exit(1);
}

$idType    = strtolower($idColumn['ctype']);
$uuidMode  = preg_match('/^(var)?char\(36\)/', $idType) === 1;
$autoIncr  = stripos((string) $idColumn['extra'], 'auto_increment') !== false;
if (!$uuidMode && !$autoIncr) {
    fwrite(STDERR, "Table '{$table}': column id is neither AUTO_INCREMENT nor a UUID (char(36)), makeMVC cannot create rows for it.\n");
    exit(1);
}

// ---------------------------------------------------------------------------
// Build the pieces of the templates
// ---------------------------------------------------------------------------

$e = function ($s) { return var_export($s, true); };

// columns shown in the table (the detail modal shows all of them)
$listFields = array_slice(array_values(array_filter($fields, function ($f) { return $f['kind'] !== 'textarea'; })), 0, 5);
$sortFields = array_slice($listFields, 0, 3);

// FK -> LEFT JOIN with alias p1, p2 ... (label shown in the table)
$joins    = '';
$fkAlias  = [];
$selects  = ['t.id'];
$n        = 0;
foreach ($fields as $f) {
    $selects[] = 't.`' . $f['name'] . '`';
    if ($f['kind'] === 'fk') {
        $n++;
        $alias = 'p' . $n;
        $fkAlias[$f['name']] = $alias;
        $joins    .= "\n                LEFT JOIN `{$f['refTable']}` {$alias} ON {$alias}.id = t.`{$f['name']}`";
        $selects[] = "{$alias}.`{$f['refLabel']}` AS `{$f['name']}_label`";
    }
}

$sortExpr = function ($f) use ($fkAlias) {
    return $f['kind'] === 'fk' ? $fkAlias[$f['name']] . '.`' . $f['refLabel'] . '`' : 't.`' . $f['name'] . '`';
};

$sortLines = '';
foreach ($sortFields as $f) {
    $sortLines .= "        " . $e($f['name'] . '_asc') . "  => " . $e($sortExpr($f) . ' ASC') . ",\n";
    $sortLines .= "        " . $e($f['name'] . '_desc') . " => " . $e($sortExpr($f) . ' DESC') . ",\n";
}
$defaultOrder = !empty($sortFields) ? $sortExpr($sortFields[0]) . ' ASC' : 't.id ASC';

$searchCols = [];
$searchHint = [];
foreach ($fields as $f) {
    if ($f['kind'] === 'text' && count($searchCols) < 5) {
        $searchCols[] = 't.`' . $f['name'] . '`';
        $searchHint[] = strtolower($f['label']);
    }
}

$optionQueries = '';
foreach ($fields as $f) {
    if ($f['kind'] === 'fk') {
        $optionQueries .= "        \$options[" . $e($f['name']) . "] = \$this->db\n"
            . "            ->query(\"SELECT id, `{$f['refLabel']}` AS label FROM `{$f['refTable']}` ORDER BY `{$f['refLabel']}` ASC LIMIT 500\")\n"
            . "            ->fetchAll(PDO::FETCH_KEY_PAIR);\n";
    }
}
if ($optionQueries === '') {
    $optionQueries = "        // tabel ini tidak punya foreign key, jadi tidak ada dropdown\n";
}

$listOf = function ($filter) use ($fields, $e) {
    $names = [];
    foreach ($fields as $f) {
        if ($filter($f)) $names[] = $e($f['name']);
    }
    return implode(', ', $names);
};

// ---- controller blocks
$formData = '';
$required = [];
$rules    = '';
$needDate = false;
foreach ($fields as $f) {
    $formData .= "            " . $e($f['name']) . " => trim(\$_POST[" . $e($f['name']) . "] ?? ''),\n";
    if ($f['required']) $required[] = $e($f['name']);

    $k = '$data[' . $e($f['name']) . ']';
    $l = $f['label'];

    if ($f['maxlength']) {
        $rules .= "    if (mb_strlen({$k}) > {$f['maxlength']}) {\n        return '{$l} maksimal {$f['maxlength']} karakter.';\n    }\n\n";
    }
    if ($f['isEmail'] && $f['kind'] === 'text') {
        $rules .= "    if ({$k} !== '' && !filter_var({$k}, FILTER_VALIDATE_EMAIL)) {\n        return 'Format {$l} tidak valid.';\n    }\n\n";
    }
    if ($f['kind'] === 'number' || $f['kind'] === 'fk') {
        $rules .= "    if ({$k} !== '' && !preg_match('/^-?[0-9]+\$/', {$k})) {\n        return '{$l} harus berupa angka bulat.';\n    }\n\n";
    }
    if ($f['kind'] === 'decimal') {
        $rules .= "    if ({$k} !== '' && !is_numeric({$k})) {\n        return '{$l} harus berupa angka.';\n    }\n\n";
    }
    if (in_array($f['kind'], ['date', 'time', 'datetime'], true)) {
        $needDate = true;
        $formats  = ['date' => "['Y-m-d']", 'time' => "['H:i', 'H:i:s']", 'datetime' => "['Y-m-d\\\\TH:i', 'Y-m-d\\\\TH:i:s', 'Y-m-d H:i:s']"][$f['kind']];
        $rules .= "    if ({$k} !== '' && !\$this->validDate({$k}, {$formats})) {\n        return 'Format {$l} tidak valid.';\n    }\n\n";
    }
    if ($f['kind'] === 'enum' || $f['kind'] === 'bool') {
        $allowed = implode(', ', array_map($e, array_map('strval', array_keys($f['options']))));
        $rules .= "    if ({$k} !== '' && !in_array({$k}, [{$allowed}], true)) {\n        return '{$l} tidak valid.';\n    }\n\n";
    }
}
$validDateHelper = '';
if ($needDate) {
    $validDateHelper = <<<'EOT'

    // true kalau $value cocok dengan salah satu format tanggal/jam
    private function validDate($value, array $formats)
    {
        foreach ($formats as $format) {
            $d = DateTime::createFromFormat($format, $value);
            if ($d && $d->format($format) === $value) {
                return true;
            }
        }
        return false;
    }

EOT;
}

$authComment  = "\n        // Aktifkan setelah login selesai:\n"
    . "        // if (!isset(\$_SESSION['user_id'])) {\n"
    . "        //     header('Location: ' . BASE_URL . '/auth');\n"
    . "        //     exit;\n"
    . "        // }\n";
if ($role !== '') {
    $authComment .= "        // if ((\$_SESSION['user_tipe'] ?? '') !== '{$role}') {\n"
        . "        //     http_response_code(403);\n"
        . "        //     echo '403 - Anda tidak memiliki akses ke halaman ini';\n"
        . "        //     exit;\n"
        . "        // }\n";
}

// ---- view blocks (index.php config + form.php fields)

// kolom yang tampil di tabel:  'kunci' => 'Judul'   (kolom foreign key memakai kunci <kolom>_label)
$columnsCode = '';
$boolColumns = [];
$badgeColumn = null;
foreach ($listFields as $f) {
    $key = $f['kind'] === 'fk' ? $f['name'] . '_label' : $f['name'];
    $columnsCode .= '    ' . $e($key) . ' => ' . $e($f['label']) . ",\n";

    if ($f['kind'] === 'bool') {
        $boolColumns[] = $e($key);
    }
    // kolom status aktif/nonaktif tampil sebagai badge
    if ($f['name'] === 'status' && $f['kind'] === 'enum' && isset($f['options']['aktif'], $f['options']['nonaktif'])) {
        $badgeColumn = $e($key);
    }
}

// semua kolom form dikirim ke modal (Edit / Lihat), termasuk yang tidak tampil di tabel
$formKeys = implode(', ', array_map($e, array_column($fields, 'name')));

$sortOptionsCode = '';
foreach ($sortFields as $f) {
    $numeric = in_array($f['kind'], ['number', 'decimal', 'date', 'time', 'datetime'], true);
    $asc     = $numeric ? 'Terkecil' : 'A-Z';
    $desc    = $numeric ? 'Terbesar' : 'Z-A';
    $sortOptionsCode .= '    ' . $e($f['name'] . '_asc')  . ' => ' . $e("{$f['label']} ({$asc})")  . ",\n";
    $sortOptionsCode .= '    ' . $e($f['name'] . '_desc') . ' => ' . $e("{$f['label']} ({$desc})") . ",\n";
}

$searchPlaceholder = !empty($searchHint) ? 'Cari ' . implode(', ', array_slice($searchHint, 0, 3)) . '...' : 'Cari data...';

function indentBlock($text, $pad)
{
    $out = '';
    foreach (explode("\n", rtrim($text, "\n")) as $line) {
        $out .= $line === '' ? "\n" : $pad . $line . "\n";
    }
    return $out;
}

// teks pilihan enum: aktif -> Aktif, belum_dinilai -> Belum dinilai
function optionText($f, $value, $text)
{
    return $f['kind'] === 'enum' ? ucfirst(str_replace('_', ' ', (string) $value)) : $text;
}

// satu input form (label + input), tanpa indentasi
function formFieldHtml($f)
{
    $nm    = $f['name'];
    $id    = 'field-' . $nm;
    $star  = $f['required'] ? ' <span class="text-danger js-edit-only">*</span>' : '';
    $req   = $f['required'] ? ' required' : '';
    $def   = ($f['default'] !== null && $f['default'] !== '') ? ' value="' . htmlspecialchars($f['default']) . '"' : '';
    $ml    = $f['maxlength'] ? ' maxlength="' . $f['maxlength'] . '"' : '';
    $hint  = 'Masukkan ' . strtolower($f['label']) . '...';
    $empty = $f['required'] ? 'Pilih...' : '-';

    // enum / ya-tidak yang wajib diisi dan pilihannya sedikit: tombol radio (seperti Status Akun di form Mahasiswa)
    $useRadio = in_array($f['kind'], ['enum', 'bool'], true) && !$f['nullable'] && count($f['options']) <= 3;

    if ($useRadio) {
        $html  = '<label class="form-label fw-semibold small">' . $f['label'] . $star . "</label>\n";
        $html .= "<div class=\"row g-3\">\n";
        foreach ($f['options'] as $val => $text) {
            $val     = (string) $val;
            $rid     = $id . '-' . preg_replace('/[^A-Za-z0-9_-]/', '', $val);
            $checked = ($f['default'] !== null && (string) $f['default'] === $val) ? ' checked' : '';
            $dot     = '';
            if ($val === 'aktif')    $dot = '<i class="bi bi-circle-fill text-success" style="font-size: .6rem;"></i> ';
            if ($val === 'nonaktif') $dot = '<i class="bi bi-circle-fill text-danger" style="font-size: .6rem;"></i> ';

            $html .= "    <div class=\"col-6\">\n"
                . '        <input type="radio" class="btn-check" name="' . $nm . '" id="' . $rid . '" value="' . htmlspecialchars($val) . '"' . $checked . $req . ">\n"
                . '        <label class="status-option" for="' . $rid . "\">\n"
                . "            <span class=\"radio-dot\"></span>\n"
                . '            ' . $dot . htmlspecialchars(optionText($f, $val, $text)) . "\n"
                . "        </label>\n"
                . "    </div>\n";
        }
        return $html . "</div>\n";
    }

    $label = '<label class="form-label fw-semibold small" for="' . $id . '">' . $f['label'] . $star . "</label>\n";

    switch ($f['kind']) {
        case 'fk':
        case 'enum':
        case 'bool':
            $html = $label . '<select name="' . $nm . '" id="' . $id . '" class="form-select"' . $req . ">\n"
                . '    <option value="">' . $empty . "</option>\n";
            if ($f['kind'] === 'fk') {
                $html .= '    <?php foreach ($options[\'' . $nm . '\'] ?? [] as $optId => $optLabel): ?>' . "\n"
                    . '        <option value="<?= htmlspecialchars((string) $optId) ?>"><?= htmlspecialchars((string) $optLabel) ?></option>' . "\n"
                    . "    <?php endforeach; ?>\n";
            } else {
                foreach ($f['options'] as $val => $text) {
                    $sel   = ($f['default'] !== null && (string) $f['default'] === (string) $val) ? ' selected' : '';
                    $html .= '    <option value="' . htmlspecialchars((string) $val) . '"' . $sel . '>' . htmlspecialchars(optionText($f, $val, $text)) . "</option>\n";
                }
            }
            return $html . "</select>\n";

        case 'textarea':
            return $label . '<textarea name="' . $nm . '" id="' . $id . '" class="form-control" rows="3" placeholder="' . $hint . '"' . $req . "></textarea>\n";

        case 'number':
            return $label . '<input type="number" name="' . $nm . '" id="' . $id . '" class="form-control" placeholder="' . $hint . '"' . $def . $req . ">\n";

        case 'decimal':
            return $label . '<input type="number" step="any" name="' . $nm . '" id="' . $id . '" class="form-control" placeholder="' . $hint . '"' . $def . $req . ">\n";

        case 'date':
            return $label . '<input type="date" name="' . $nm . '" id="' . $id . '" class="form-control"' . $def . $req . ">\n";

        case 'time':
            return $label . '<input type="time" name="' . $nm . '" id="' . $id . '" class="form-control"' . $def . $req . ">\n";

        case 'datetime':
            return $label . '<input type="datetime-local" name="' . $nm . '" id="' . $id . '" class="form-control"' . $def . $req . ">\n";

        default:
            $type = $f['isEmail'] ? 'email' : 'text';
            return $label . '<input type="' . $type . '" name="' . $nm . '" id="' . $id . '" class="form-control" placeholder="' . $hint . '"' . $ml . $def . $req . ">\n";
    }
}

// susun input: textarea satu baris penuh, sisanya dua kolom per baris
$formHtml = '';
$pair     = [];
$pad      = str_repeat(' ', 28);

$flushPair = function () use (&$pair, &$formHtml, $pad) {
    if (empty($pair)) {
        return;
    }
    $formHtml .= $pad . "<div class=\"row g-3 mb-3\">\n";
    foreach ($pair as $html) {
        $formHtml .= $pad . "    <div class=\"col-md-6\">\n" . indentBlock($html, $pad . '        ') . $pad . "    </div>\n";
    }
    $formHtml .= $pad . "</div>\n\n";
    $pair = [];
};

foreach ($fields as $f) {
    $html = formFieldHtml($f);
    if ($f['kind'] === 'textarea') {
        $flushPair();
        $formHtml .= $pad . "<div class=\"mb-3\">\n" . indentBlock($html, $pad . '    ') . $pad . "</div>\n\n";
    } else {
        $pair[] = $html;
        if (count($pair) === 2) {
            $flushPair();
        }
    }
}
$flushPair();

// ---------------------------------------------------------------------------
// Templates
// ---------------------------------------------------------------------------

$modelTemplate = <<<'EOT'
<?php

require_once __DIR__ . '/../config/database.php';
{{USE_UUID}}
class {{MODEL}}Model
{
    private $db;

    // kolom yang diisi dari form
    private $fields = [{{FIELDS}}];

    // kolom yang boleh kosong: kalau dikosongkan disimpan sebagai NULL
    private $nullable = [{{NULLABLE}}];

    // kolom yang punya nilai bawaan di database: kalau dikosongkan, dipakai nilai bawaan itu
    private $hasDefault = [{{HASDEFAULT}}];

    // pilihan urutan yang diizinkan (key = nilai dropdown "Urutkan")
    private $sorts = [
{{SORTS}}    ];

    // kolom yang dicari oleh kotak pencarian
    private $searchColumns = [{{SEARCH}}];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    // query dasar: data {{TABLE}}{{JOIN_NOTE}}
    private function baseSelect()
    {
        return "SELECT {{SELECT_COLS}}
                FROM `{{TABLE}}` t{{JOINS}}";
    }

    private function searchWhere($search)
    {
        if ($search === null || $search === '' || empty($this->searchColumns)) {
            return ['', []];
        }

        $like   = '%' . $search . '%';
        $parts  = [];
        $params = [];
        foreach ($this->searchColumns as $i => $column) {
            $parts[]          = "$column LIKE :q$i";
            $params[":q$i"] = $like;
        }

        return [' WHERE (' . implode(' OR ', $parts) . ')', $params];
    }

    public function getAll($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->searchWhere($search);
        $order = $this->sorts[$sort] ?? '{{DEFAULT_ORDER}}';

        $stmt = $this->db->prepare($this->baseSelect() . $where . " ORDER BY $order LIMIT :limit OFFSET :offset");
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll($search = '')
    {
        [$where, $params] = $this->searchWhere($search);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM `{{TABLE}}` t" . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare($this->baseSelect() . " WHERE t.id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    // pilihan dropdown untuk kolom foreign key (maksimal 500 baris)
    public function getOptions()
    {
        $options = [];
{{OPTION_QUERIES}}
        return $options;
    }

    // data form -> kolom yang akan disimpan
    private function prepare($data)
    {
        $row = [];
        foreach ($this->fields as $field) {
            $value = $data[$field] ?? '';

            if ($value === '') {
                if (in_array($field, $this->nullable, true)) {
                    $value = null;
                } elseif (in_array($field, $this->hasDefault, true)) {
                    continue;
                }
            }

            $row[$field] = $value;
        }
        return $row;
    }

    public function create($data)
    {
        $row = $this->prepare($data);
{{ID_CREATE}}
        $columns = array_keys($row);
        $stmt = $this->db->prepare(
            'INSERT INTO `{{TABLE}}` (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')'
        );
        $stmt->execute(array_values($row));

        return {{ID_RETURN}};
    }

    public function update($id, $data)
    {
        $row = $this->prepare($data);
        if (empty($row)) {
            return true;
        }

        $set  = implode(', ', array_map(function ($column) { return "`$column` = ?"; }, array_keys($row)));
        $stmt = $this->db->prepare("UPDATE `{{TABLE}}` SET $set WHERE id = ?");

        return $stmt->execute(array_merge(array_values($row), [$id]));
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM `{{TABLE}}` WHERE id = ?");
        return $stmt->execute([$id]);
    }
}

EOT;

$controllerTemplate = <<<'EOT'
<?php

// Page: {{TITLE}}  (URL: /{{SLUG}})
class {{NAME}}
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model('{{MODEL}}');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
{{AUTH_COMMENT}}    }

    public function index()
    {
        $search  = trim($_GET['q'] ?? '');
        $sort    = $_GET['sort'] ?? '';
        $perPage = 10;

        $total      = $this->model->countAll($search);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAll($search, $sort, $perPage, ($page - 1) * $perPage);

        // pesan sukses / gagal dari proses sebelumnya (dipakai sekali lalu dihapus)
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/{{VIEWPATH}}/index.php', [
            'rows'        => $rows,
            'search'      => $search,
            'sort'        => $sort,
            'total'       => $total,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'perPage'     => $perPage,
            'options'     => $this->model->getOptions(),
            'flash'       => $flash,
        ]);
    }

    // create() dan edit() tidak ada: form tambah/edit berupa modal di index.php

    public function store()
    {
        $data = $this->getFormData();

        if ($error = $this->validate($data)) {
            $this->redirect('danger', $error);
        }

        try {
            $this->model->create($data);
        } catch (PDOException $e) {
            $this->redirect('danger', $this->errorMessage($e));
        }

        $this->redirect('success', 'Data berhasil ditambahkan.');
    }

    public function update($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Data not found';
            return;
        }

        $data = $this->getFormData();

        if ($error = $this->validate($data)) {
            $this->redirect('danger', $error);
        }

        try {
            $this->model->update($id, $data);
        } catch (PDOException $e) {
            $this->redirect('danger', $this->errorMessage($e));
        }

        $this->redirect('success', 'Data berhasil diperbarui.');
    }

    public function delete($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Data not found';
            return;
        }

        try {
            $this->model->delete($id);
        } catch (PDOException $e) {
            $this->redirect('danger', $this->errorMessage($e));
        }

        $this->redirect('success', 'Data berhasil dihapus.');
    }

    private function getFormData()
    {
        return [
{{FORM_DATA}}        ];
    }

    // return pesan error, atau null kalau valid
    private function validate($data)
    {
        foreach ([{{REQUIRED}}] as $field) {
            if ($data[$field] === '') {
                return 'Semua bidang bertanda bintang wajib diisi.';
            }
        }

{{RULES}}        return null;
    }
{{VALID_DATE}}
    private function errorMessage(PDOException $e)
    {
        $code = (int) ($e->errorInfo[1] ?? 0);

        // 1062 = nilai unik sudah dipakai
        if ($code === 1062) {
            return 'Data sudah terdaftar (ada isian yang tidak boleh sama dengan data lain).';
        }

        // 1451 = tidak bisa dihapus karena masih dipakai tabel lain
        if ($code === 1451) {
            return 'Data tidak bisa dihapus karena masih dipakai data lain.';
        }

        // 1452 = pilihan (foreign key) tidak ada
        if ($code === 1452) {
            return 'Pilihan yang dipilih tidak valid.';
        }

        // 45000 = aturan buatan di database (trigger), pesannya sudah siap ditampilkan
        if (($e->errorInfo[0] ?? '') === '45000' && !empty($e->errorInfo[2])) {
            return $e->errorInfo[2];
        }

        return 'Data gagal disimpan. Periksa kembali isian Anda.';
    }

    private function redirect($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . BASE_URL . '/{{SLUG}}');
        exit;
    }
}

EOT;

$viewTemplate = <<<'EOT'
<?php
// ====================================================================
// PENGATURAN HALAMAN -- dibuat otomatis dari kolom tabel '{{TABLE}}'
// ====================================================================
$slug      = '{{SLUG}}';
$modalName = '{{NAME}}';
$up        = '{{UP}}';                 // dari folder view ke views/

$rows    = $rows    ?? [];             // data dari controller
$options = $options ?? [];             // pilihan dropdown foreign key (dipakai form.php)

// Kolom tabel:  'kunci_kolom_db' => 'Judul Kolom'
// (kolom foreign key memakai kunci <kolom>_label = nama dari tabel induk)
$columns = [
{{COLUMNS}}];

// Kunci data yang dikirim ke modal form saat klik Edit / Lihat.
// Atribut name pada input di form.php harus sama dengan kunci ini.
$formFields = [{{FORM_KEYS}}];

// Kolom ya/tidak (tinyint(1)) dan kolom yang tampil sebagai badge aktif/nonaktif
$boolColumns = [{{BOOL_COLUMNS}}];
$badgeColumn = {{BADGE_COLUMN}};

// Pilihan urutan:  'kunci' => 'Label'
// Kunci harus sama dengan $sorts di model. Kosongkan ([]) untuk menyembunyikan dropdown urutan.
$sortOptions = [
{{SORT_OPTIONS}}];

$searchPlaceholder = {{SEARCH_PLACEHOLDER}};
$itemLabel         = {{ITEM_LABEL}};   // dipakai di teks "Menampilkan 1 - 10 dari 25 ..."

$modalFormId = 'modalForm' . $modalName;

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$search      = $search ?? '';
$sort        = $sort   ?? '';
$total       = (int) ($total       ?? count($rows));
$perPage     = (int) ($perPage     ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages  ?? 1);
$flash       = $flash ?? null;   // ['type' => 'success|danger|warning', 'message' => '...']

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

// URL halaman pagination, sudah di-escape untuk dipakai di atribut href
$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'sort' => $sort])
);

$firstKey     = array_key_first($columns);
$currentLabel = $sortOptions[$sort] ?? 'Urutkan';

require_once __DIR__ . '/' . $up . '/layout/header.php';

// form.php (modal) dimuat hanya kalau filenya ada, supaya halaman tidak error saat form belum dibuat
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

<div class="d-flex flex-column gap-2">

    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div class="d-flex flex-column gap-1">
            <?php /* UBAH MANUAL: judul dan subjudul halaman */ ?>
            <h3 class="mb-0 fw-bold">Manajemen {{TITLE}}</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body py-2 px-3">
                <span class="fw-bold text-uppercase small" style="color: var(--primary); letter-spacing: .03em;">
                    Total : <?= $total ?> Data
                </span>
            </div>
        </div>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show mb-0" role="alert">
            <?= htmlspecialchars($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div id="content" style="font-size: 14px;">

        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">

                <!-- ===================== SEARCH & SORT ===================== -->
                <form action="<?= BASE_URL ?>/<?= $slug ?>" method="GET"
                      class="d-flex flex-wrap align-items-stretch gap-3 gap-lg-5 pb-3 border-bottom" role="search">

                    <div class="flex-grow-1" style="min-width: 240px;">
                        <div class="d-flex gap-2">
                            <input type="text" name="q" class="form-control px-2 py-2 input-sidang ps-3"
                                   style="border-radius: 8px; font-size: 14px;"
                                   placeholder="<?= htmlspecialchars($searchPlaceholder) ?>"
                                   value="<?= htmlspecialchars($search) ?>">

                            <button type="submit"
                                    class="btn btn-primary px-3 d-flex align-items-center gap-2 text-nowrap"
                                    style="background-color: #0b4f8a; border-color: #0b4f8a; border-radius: 8px; font-size: 14px;">
                                <i class="bi bi-search"></i> Cari
                            </button>
                        </div>
                    </div>

                    <?php if (!empty($sortOptions)): ?>
                    <div class="dropdown sort-dropdown d-flex" style="width: 220px; max-width: 100%;">
                        <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">

                        <button type="button" class="form-select w-100 text-start d-flex align-items-center gap-2"
                                style="border-color: var(--primary); border-radius: 8px; font-size: 14px;"
                                data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-sort-down text-muted"></i>
                            <span class="text-truncate"><?= htmlspecialchars($currentLabel) ?></span>
                        </button>

                        <ul class="dropdown-menu w-100">
                            <li><h6 class="dropdown-header">Urutkan berdasarkan</h6></li>
                            <?php foreach ($sortOptions as $value => $label): ?>
                                <li>
                                    <button type="button"
                                            class="dropdown-item sort-item <?= $sort === $value ? 'is-selected' : '' ?>"
                                            data-value="<?= htmlspecialchars($value) ?>">
                                        <?= htmlspecialchars($label) ?>
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                </form>

                <!-- ===================== TOMBOL TAMBAH ===================== -->
                <div class="d-flex justify-content-end align-items-center gap-2 flex-wrap py-3">
                    <button type="button" class="btn btn-sidang" style="font-size: 14px;"
                            data-mode="add" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                        <i class="bi bi-plus"></i> Tambah Data
                    </button>
                </div>

                <?php if (empty($rows)): ?>

                    <!-- ===================== DATA KOSONG ===================== -->
                    <div class="text-center p-5 border rounded">
                        <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                        <?php if ($search !== ''): ?>
                            <p class="mt-3 mb-3 text-muted">Tidak ada data yang cocok dengan "<?= htmlspecialchars($search) ?>".</p>
                            <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                        <?php else: ?>
                            <p class="mt-3 mb-3 text-muted">Belum ada data.</p>
                            <button type="button" class="btn btn-sidang btn-sm"
                                    data-mode="add" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                <i class="bi bi-plus"></i> Tambah Data
                            </button>
                        <?php endif; ?>
                    </div>

                <?php else: ?>

                    <!-- ===================== TABEL ===================== -->
                    <div class="border rounded overflow-hidden">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                <tr>
                                    <?php foreach ($columns as $label): ?>
                                        <th class="py-2"><?= htmlspecialchars($label) ?></th>
                                    <?php endforeach; ?>
                                    <th class="py-2 text-center">Detail</th>
                                    <th class="py-2 text-center">Aksi</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($rows as $row): ?>
                                    <?php
                                    // hanya kolom yang diizinkan yang dikirim ke browser (jangan sertakan password dll.)
                                    $rowData = array_intersect_key($row, array_flip(array_merge(['id'], $formFields)));
                                    ?>
                                    <tr data-row="<?= htmlspecialchars(json_encode($rowData, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES) ?>">

                                        <?php foreach ($columns as $key => $label): ?>
                                            <?php
                                            $cell = (string) ($row[$key] ?? '');
                                            if (in_array($key, $boolColumns, true) && ($row[$key] ?? null) !== null) {
                                                $cell = (int) $row[$key] === 1 ? 'Ya' : 'Tidak';
                                            }
                                            ?>
                                            <td class="py-2 <?= $key === $firstKey ? 'fw-semibold' : '' ?>">
                                                <?php if ($key === $badgeColumn): ?>
                                                    <?php if ($cell === 'aktif'): ?>
                                                        <span class="badge rounded-pill badge-aktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Aktif</span>
                                                    <?php else: ?>
                                                        <span class="badge rounded-pill badge-nonaktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Nonaktif</span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>

                                        <td class="py-2 text-center">
                                            <button type="button" class="btn btn-lihat btn-sm px-3"
                                                    data-mode="detail" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                <i class="bi bi-eye-fill"></i> Lihat
                                            </button>
                                        </td>
                                        <td class="py-2 text-center">
                                            <button type="button" class="btn btn-sidang btn-sm px-4"
                                                    data-mode="edit" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                Edit
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- ===================== PAGINATION ===================== -->
                        <?php
                        $window = 2;   // jumlah nomor di kiri dan kanan halaman aktif
                        $start  = max(1, $currentPage - $window);
                        $end    = min($totalPages, $currentPage + $window);
                        ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2" style="background: var(--bg-input);">
                            <small style="color: var(--color-text-desc);">
                                Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                                dari <strong class="text-dark"><?= $total ?></strong> <?= htmlspecialchars($itemLabel) ?>
                            </small>

                            <nav aria-label="Pagination">
                                <ul class="pagination pagination-sm mb-0 gap-1">
                                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" style="color: var(--color-text);"
                                           href="<?= $pageUrl(max(1, $currentPage - 1)) ?>">Sebelumnya</a>
                                    </li>

                                    <?php if ($start > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl(1) ?>">1</a>
                                        </li>
                                        <?php if ($start > 2): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php for ($i = $start; $i <= $end; $i++): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded <?= $i === $currentPage ? 'text-white' : '' ?>"
                                               style="<?= $i === $currentPage ? 'background: var(--primary); border-color: var(--primary);' : 'color: var(--color-text);' ?>"
                                               href="<?= $pageUrl($i) ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($end < $totalPages): ?>
                                        <?php if ($end < $totalPages - 1): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                        <li class="page-item">
                                            <a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl($totalPages) ?>"><?= $totalPages ?></a>
                                        </li>
                                    <?php endif; ?>

                                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" style="color: var(--color-text);"
                                           href="<?= $pageUrl(min($totalPages, $currentPage + 1)) ?>">Selanjutnya</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var baseUrl = '<?= BASE_URL ?>';

    // ---------- dropdown urutan: ganti label lalu kirim form ----------
    document.querySelectorAll('.sort-dropdown').forEach(function (dropdown) {
        var input = dropdown.querySelector('input[name="sort"]');
        var label = dropdown.querySelector('button.form-select span');

        dropdown.querySelectorAll('.sort-item').forEach(function (item) {
            item.addEventListener('click', function () {
                input.value = item.dataset.value;
                label.textContent = item.textContent.trim();

                dropdown.querySelectorAll('.sort-item').forEach(function (i) {
                    i.classList.remove('is-selected');
                });
                item.classList.add('is-selected');

                dropdown.closest('form').submit();
            });
        });
    });

    // ---------- modal form: satu modal untuk Tambah, Edit, dan Detail ----------
    var modalEl = document.getElementById('<?= $modalFormId ?>');
    if (modalEl) {
        modalEl.addEventListener('show.bs.modal', function (e) {
            var btn      = e.relatedTarget;
            var form     = modalEl.querySelector('.js-form');
            var title    = modalEl.querySelector('.js-form-title');
            var fieldset = modalEl.querySelector('.js-fieldset');
            if (!form) return;

            var mode     = (btn && btn.dataset.mode) || 'add';   // add | edit | detail
            var isEdit   = mode === 'edit';
            var isDetail = mode === 'detail';
            var row      = null;

            form.reset();

            if (mode === 'add') {
                form.action = baseUrl + '/<?= $slug ?>/store';
            } else {
                row = JSON.parse(btn.closest('tr').dataset.row);

                Object.keys(row).forEach(function (key) {
                    var val = (row[key] === null ? '' : row[key]);
                    form.querySelectorAll('[name="' + key + '"]').forEach(function (field) {
                        if (field.type === 'radio') {
                            field.checked = (field.value === String(val));   // radio: centang yang nilainya cocok
                        } else if (field.type === 'datetime-local') {
                            field.value = String(val).replace(' ', 'T').slice(0, 16);
                        } else {
                            field.value = val;
                        }
                    });
                });

                form.action = isEdit
                    ? baseUrl + '/<?= $slug ?>/' + encodeURIComponent(row.id) + '/update'
                    : '';
            }

            // judul sesuai mode
            if (title) {
                var key = isEdit ? 'titleEdit' : (isDetail ? 'titleDetail' : 'titleAdd');
                if (title.dataset[key]) title.textContent = title.dataset[key];
            }

            // teks tombol simpan sesuai mode
            var submitText = modalEl.querySelector('.js-submit-text');
            if (submitText) {
                var submitBtn = submitText.closest('button');
                submitText.textContent = isEdit ? submitBtn.dataset.textEdit : submitBtn.dataset.textAdd;
            }

            form.classList.toggle('form-detail', isDetail);

            // kunci (atau buka kunci) setiap input langsung
            form.querySelectorAll('input, select, textarea').forEach(function (el) {
                if (el.hasAttribute('data-keep-disabled')) return;   // input yang memang selalu disabled
                el.disabled = isDetail;
            });
            if (fieldset) fieldset.disabled = isDetail;

            modalEl.querySelectorAll('.js-edit-only').forEach(function (el) {
                el.classList.toggle('d-none', isDetail);
            });
            modalEl.querySelectorAll('.js-detail-only').forEach(function (el) {
                el.classList.toggle('d-none', !isDetail);
            });

            // beri kesempatan form.php mengisi input khusus (mis. dropdown bertingkat)
            modalEl.dispatchEvent(new CustomEvent('form:filled', { detail: { mode: mode, row: row } }));
        });
    }
})();
</script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>

EOT;

$formTemplate = <<<'EOT'
<?php
// ====================================================================
// PENGATURAN FORM -- dibuat otomatis dari kolom tabel '{{TABLE}}'
// ====================================================================
$label = '{{TITLE}}';   // nama entitas untuk judul modal

// ====================================================================
// DATA DARI INDEX
// ====================================================================
$modalId = $modalFormId ?? ($modalId ?? 'modalForm');
$slug    = $slug ?? '';
$options = $options ?? [];   // pilihan dropdown foreign key
?>

<!-- Modal Bootstrap: satu modal untuk Tambah, Edit, dan Detail -->
<div class="modal fade" id="<?= $modalId ?>" tabindex="-1" aria-labelledby="<?= $modalId ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            <!-- HEADER MODAL -->
            <div class="modal-header px-4 py-2 border-bottom align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <!-- Aksen garis biru vertikal di sebelah kiri judul -->
                    <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                    <div>
                        <h5 class="fw-bold mb-0 js-form-title" id="<?= $modalId ?>Label" style="color: var(--primary);"
                            data-title-add="Formulir Tambah <?= htmlspecialchars($label) ?>"
                            data-title-edit="Formulir Edit <?= htmlspecialchars($label) ?>"
                            data-title-detail="Detail <?= htmlspecialchars($label) ?>">
                            Formulir Tambah <?= htmlspecialchars($label) ?>
                        </h5>
                        <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Kelola Data <?= htmlspecialchars($label) ?></small>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- FORM & BODY MODAL -->
            <form class="js-form d-flex flex-column overflow-hidden"
                  action="<?= BASE_URL ?>/<?= $slug ?>/store" method="POST">

                <div class="modal-body px-4 py-2 bg-light scroll-thin">

                    <!-- fieldset disabled (diatur script) = semua input terkunci di mode Detail -->
                    <fieldset class="js-fieldset">

                        <div class="card border bg-white shadow-sm rounded-3 p-4">
                            <h6 class="fw-bold mb-3" style="color: var(--primary);">Data <?= htmlspecialchars($label) ?></h6>

                            <!-- ============ INPUT: tambah / ubah / hapus di antara penanda ini ============ -->
                            <!-- name pada input harus sama dengan kunci di $formFields (index.php) dan kolom di model -->

{{FORM_FIELDS}}
                            <!-- ============ AKHIR INPUT ============ -->
                        </div>

                    </fieldset>
                </div>

                <!-- FOOTER MODAL -->
                <div class="modal-footer px-4 py-2 bg-white border-top d-flex justify-content-between align-items-center">
                    <div class="text-muted small js-edit-only">
                        <i class="bi bi-info-circle me-1"></i> ( <span class="text-danger">*</span> ) Bidang bertanda bintang wajib diisi
                    </div>

                    <div class="d-flex gap-2 ms-auto">
                        <button type="submit" class="btn text-white px-4 js-edit-only" style="background-color: var(--primary);"
                                data-text-add="Simpan Data" data-text-edit="Simpan Perubahan">
                            <i class="bi bi-check-lg me-1"></i> <span class="js-submit-text">Simpan Data</span>
                        </button>
                        <button type="button" class="btn px-4 js-detail-only d-none" data-bs-dismiss="modal" style="background-color: var(--danger); color: white;">
                            Tutup
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>
</div>

EOT;

$idCreate = $uuidMode
    ? "        \$row = ['id' => Uuid::uuid4()->toString()] + \$row;\n"
    : '';
$idReturn = $uuidMode ? "\$row['id']" : '$this->db->lastInsertId()';

$search  = ['{{USE_UUID}}', '{{FIELDS}}', '{{NULLABLE}}', '{{HASDEFAULT}}', '{{SORTS}}', '{{SEARCH}}', '{{JOIN_NOTE}}', '{{SELECT_COLS}}', '{{JOINS}}',
    '{{DEFAULT_ORDER}}', '{{OPTION_QUERIES}}', '{{ID_CREATE}}', '{{ID_RETURN}}',
    '{{AUTH_COMMENT}}', '{{FORM_DATA}}', '{{REQUIRED}}', '{{RULES}}', '{{VALID_DATE}}',
    '{{COLUMNS}}', '{{FORM_KEYS}}', '{{BOOL_COLUMNS}}', '{{BADGE_COLUMN}}', '{{SORT_OPTIONS}}', '{{SEARCH_PLACEHOLDER}}', '{{ITEM_LABEL}}', '{{FORM_FIELDS}}',
    '{{NAME}}', '{{MODEL}}', '{{TABLE}}', '{{TITLE}}', '{{SLUG}}', '{{VIEWPATH}}', '{{UP}}'];
$replace = [$uuidMode ? "\nuse Ramsey\\Uuid\\Uuid;\n" : '',
    $listOf(function ($f) { return true; }),
    $listOf(function ($f) { return $f['nullable']; }),
    $listOf(function ($f) { return $f['hasDefault']; }),
    $sortLines,
    implode(', ', array_map($e, $searchCols)),
    empty($fkAlias) ? '' : ' + nama dari tabel induk (LEFT JOIN) untuk kolom foreign key',
    implode(",\n                       ", $selects),
    $joins,
    $defaultOrder,
    $optionQueries,
    $idCreate,
    $idReturn,
    $authComment,
    $formData,
    implode(', ', $required),
    $rules,
    $validDateHelper,
    $columnsCode,
    $formKeys,
    implode(', ', $boolColumns),
    $badgeColumn ?? 'null',
    $sortOptionsCode,
    $e($searchPlaceholder),
    $e(strtolower($title)),
    $formHtml,
    $name, $model, $table, $title, $slug, $viewPath, $up];

if (!is_dir(dirname($controllerPath))) {
    mkdir(dirname($controllerPath), 0755, true);
}
mkdir($viewDir, 0755, true);

if (!$reuseModel) file_put_contents($modelPath, str_replace($search, $replace, $modelTemplate));
file_put_contents($controllerPath, str_replace($search, $replace, $controllerTemplate));
file_put_contents($indexViewPath, str_replace($search, $replace, $viewTemplate));
file_put_contents($formViewPath, str_replace($search, $replace, $formTemplate));

echo "Created:\n";
echo $reuseModel ? "  - (model reused, already exists: models/{$model}Model.php)\n" : "  - models/{$model}Model.php\n";
echo "  - controllers/{$rolePath}{$name}.php\n";
echo "  - views/{$viewPath}/index.php\n";
echo "  - views/{$viewPath}/form.php\n";
echo "\n";
echo "Page URL: /{$slug}   (table: {$table}, " . count($fields) . " form fields)\n";
echo "\n";
echo "Next steps:\n";
echo "  1. Add the menu link in views/layout/header.php:\n";
echo "       <li><a href=\"<?= BASE_URL ?>/{$slug}\">{$title}</a></li>\n";
echo "  2. Open the page and try add / edit / lihat. The table, search, sort and form were built from the columns of '{$table}'.\n";
echo "  3. Change labels, which columns are shown (\$columns in index.php) or the inputs (form.php, between the INPUT markers) if you need something special.\n";
echo "  4. The page has no delete button (same as the finished pages). The controller still has delete(); add a button in index.php if you need it.\n";
echo "  5. Enable the login check in the controller constructor when auth is ready.\n";

$warnings = [];
foreach ($skipped as $s) {
    $warnings[] = "column skipped: {$s}";
}
if ($reuseModel) {
    $existing = file_get_contents($modelPath);
    $missing  = [];
    foreach (['getAll', 'countAll', 'getById', 'getOptions', 'create', 'update', 'delete'] as $method) {
        if (strpos($existing, "function {$method}(") === false) {
            $missing[] = "{$method}()";
        }
    }
    if (!empty($missing)) {
        $warnings[] = "the reused model models/{$model}Model.php has no " . implode(', ', $missing) . " - the generated controller calls them, add them or the page will fail";
    }
}
$loaderFile = "$root/core/Loader.php";
if (is_file($loaderFile) && strpos(file_get_contents($loaderFile), 'function model(') === false) {
    $warnings[] = "core/Loader.php has no model() method yet, the generated controller needs it (README > Project conventions)";
}
foreach ($warnings as $w) {
    echo "\nWARNING: {$w}\n";
}