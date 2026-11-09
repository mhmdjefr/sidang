<?php

// Only run from the terminal (composer), never from a browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

// Allowed roles = folder names under controllers/ and views/ (edit tools/roles.php to add one)
$roles = is_file(__DIR__ . '/roles.php') ? require __DIR__ . '/roles.php' : ['komite', 'dosen', 'mahasiswa'];

$name     = $argv[1] ?? null;   // [role/]Page, e.g. komite/Jurusan
$modelArg = $argv[2] ?? null;   // optional model (= table), e.g. ProgramStudi. Default: same as the page name
if ($modelArg === '') $modelArg = null;

// "komite/Jurusan" -> role "komite" + page "Jurusan"
$role = '';
if ($name && strpos($name, '/') !== false) {
    [$role, $name] = explode('/', $name, 2);
}

if ($role !== '' && !in_array($role, $roles, true)) {
    fwrite(STDERR, "Unknown role '{$role}'. Available roles: " . implode(', ', $roles) . " (add new ones in tools/roles.php)\n");
    exit(1);
}

if (!$name || !preg_match('/^[A-Za-z]+$/', $name) || ($modelArg !== null && !preg_match('/^[A-Za-z]+$/', $modelArg))) {
    fwrite(STDERR, "Usage: composer makeMVC [role/]<Name> [Model]\n");
    fwrite(STDERR, "Example: composer makeMVC komite/Jurusan\n");
    fwrite(STDERR, "         composer makeMVC komite/ProgramStudi            (table: program_studi)\n");
    fwrite(STDERR, "         composer makeMVC Categories                     (no role = shared page, controllers/Categories.php)\n");
    exit(1);
}

$name     = ucfirst($name);                                                  // Jurusan          (controller)
$model    = ucfirst($modelArg ?? $name);                                     // Jurusan          (models/JurusanModel.php)
$table    = strtolower(preg_replace('/(?<!^)([A-Z])/', '_$1', $model));      // ProgramStudi -> program_studi (table name)
$rolePath = $role !== '' ? "{$role}/" : '';                                  // komite/
$up       = $role !== '' ? '../../' : '../';                                 // from the view file back up to views/
$viewPath = $rolePath . strtolower($name);                                   // komite/jurusan
$slug     = $rolePath . strtolower(preg_replace('/(?<!^)([A-Z])/', '-$1', $name));  // komite/program-studi
$title    = trim(preg_replace('/(?<!^)([A-Z])/', ' $1', $name));             // Program Studi

$root           = dirname(__DIR__);
$modelPath      = "$root/models/{$model}Model.php";
$controllerPath = "$root/controllers/{$rolePath}{$name}.php";
$viewDir        = "$root/views/{$viewPath}";
$indexViewPath  = "$viewDir/index.php";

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

// ---- view blocks
$tableHead  = '';
$tableCells = '';
foreach ($listFields as $i => $f) {
    $tableHead .= "                                    <th>{$f['label']}</th>\n";
    $key = $f['kind'] === 'fk' ? $f['name'] . '_label' : $f['name'];
    if ($f['kind'] === 'bool') {
        $cell = "<?= \$e(\$row['{$key}'] === null ? '' : ((int) \$row['{$key}'] === 1 ? 'Ya' : 'Tidak')) ?>";
    } else {
        $cell = "<?= \$e(\$row['{$key}']) ?>";
    }
    if ($i === 0) {
        $tableCells .= "                                        <td class=\"fw-semibold\"><div class=\"cell-ellipsis\">{$cell}</div></td>\n";
    } else {
        $tableCells .= "                                        <td>{$cell}</td>\n";
    }
}

$sortOptions = '';
foreach ($sortFields as $f) {
    $numeric = in_array($f['kind'], ['number', 'decimal', 'date', 'time', 'datetime'], true);
    $asc  = $numeric ? 'Terkecil' : 'A-Z';
    $desc = $numeric ? 'Terbesar' : 'Z-A';
    foreach ([['asc', $asc], ['desc', $desc]] as [$dir, $text]) {
        $v = $f['name'] . '_' . $dir;
        $sortOptions .= "                            <option value=\"{$v}\" <?= \$sort === '{$v}' ? 'selected' : '' ?>>{$f['label']} ({$text})</option>\n";
    }
}

$searchBox = '';
if (!empty($searchCols)) {
    $hint = implode(', ', array_slice($searchHint, 0, 3));
    $searchBox = <<<EOT
                    <div class="col-12 col-md">
                        <div class="input-group">
                            <span class="input-group-text input-sidang border-end-0 text-muted">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" name="q" class="form-control input-sidang border-start-0"
                                   placeholder="Cari {$hint}..." value="<?= \$e(\$search) ?>">
                        </div>
                    </div>

EOT;
}

$fieldMeta = "[\n";
foreach ($fields as $f) {
    $show = $f['kind'] === 'fk' ? $f['name'] . '_label' : $f['name'];
    $fieldMeta .= "    ['name' => " . $e($f['name']) . ", 'label' => " . $e($f['label']) . ", 'kind' => " . $e($f['kind']) . ", 'show' => " . $e($show) . "],\n";
}
$fieldMeta .= "]";

$formFields = '';
foreach ($fields as $f) {
    $star = $f['required'] ? ' <span class="text-danger">*</span>' : '';
    $req  = $f['required'] ? ' required' : '';
    $nm   = $f['name'];
    $def  = ($f['default'] !== null && $f['default'] !== '') ? ' value="' . htmlspecialchars($f['default']) . '"' : '';
    $ml   = $f['maxlength'] ? ' maxlength="' . $f['maxlength'] . '"' : '';

    $formFields .= "                    <div class=\"mb-3\">\n";
    $formFields .= "                        <label class=\"form-label label-sidang\">{$f['label']}{$star}</label>\n";

    switch ($f['kind']) {
        case 'fk':
            $formFields .= "                        <select name=\"{$nm}\" class=\"form-select input-sidang\"{$req}>\n";
            $formFields .= "                            <option value=\"\">" . ($f['required'] ? 'Pilih...' : '-') . "</option>\n";
            $formFields .= "                            <?php foreach (\$options['{$nm}'] ?? [] as \$optId => \$optLabel): ?>\n";
            $formFields .= "                                <option value=\"<?= \$optId ?>\"><?= \$e(\$optLabel) ?></option>\n";
            $formFields .= "                            <?php endforeach; ?>\n";
            $formFields .= "                        </select>\n";
            break;
        case 'enum':
        case 'bool':
            $formFields .= "                        <select name=\"{$nm}\" class=\"form-select input-sidang\"{$req}>\n";
            $formFields .= "                            <option value=\"\">" . ($f['required'] ? 'Pilih...' : '-') . "</option>\n";
            foreach ($f['options'] as $val => $text) {
                $sel = ((string) $f['default'] === (string) $val && $f['default'] !== null) ? ' selected' : '';
                $formFields .= "                            <option value=\"" . htmlspecialchars((string) $val) . "\"{$sel}>" . htmlspecialchars($text) . "</option>\n";
            }
            $formFields .= "                        </select>\n";
            break;
        case 'textarea':
            $formFields .= "                        <textarea name=\"{$nm}\" class=\"form-control input-sidang\" rows=\"3\"{$req}></textarea>\n";
            break;
        case 'number':
            $formFields .= "                        <input type=\"number\" name=\"{$nm}\" class=\"form-control input-sidang\"{$def}{$req}>\n";
            break;
        case 'decimal':
            $formFields .= "                        <input type=\"number\" step=\"any\" name=\"{$nm}\" class=\"form-control input-sidang\"{$def}{$req}>\n";
            break;
        case 'date':
            $formFields .= "                        <input type=\"date\" name=\"{$nm}\" class=\"form-control input-sidang\"{$def}{$req}>\n";
            break;
        case 'time':
            $formFields .= "                        <input type=\"time\" name=\"{$nm}\" class=\"form-control input-sidang\"{$def}{$req}>\n";
            break;
        case 'datetime':
            $formFields .= "                        <input type=\"datetime-local\" name=\"{$nm}\" class=\"form-control input-sidang\"{$def}{$req}>\n";
            break;
        default:
            $type = $f['isEmail'] ? 'email' : 'text';
            $formFields .= "                        <input type=\"{$type}\" name=\"{$nm}\" class=\"form-control input-sidang\"{$ml}{$def}{$req}>\n";
    }
    $formFields .= "                    </div>\n\n";
}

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
$rows        = $rows        ?? [];
$options     = $options     ?? [];
$search      = $search      ?? '';
$sort        = $sort        ?? '';
$total       = $total       ?? 0;
$currentPage = $currentPage ?? 1;
$totalPages  = $totalPages  ?? 1;
$perPage     = $perPage     ?? 10;
$flash       = $flash       ?? null;

// htmlspecialchars: supaya teks dari database tidak bisa disisipi kode HTML/JS
$e = function ($v) { return htmlspecialchars((string) ($v ?? '')); };

// kolom yang tampil di form dan di modal detail
$fieldMeta = {{FIELD_META}};

$from  = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to    = $total > 0 ? $from + count($rows) - 1 : 0;
$query = '&q=' . urlencode($search) . '&sort=' . urlencode($sort);

require_once __DIR__ . '/{{UP}}layout/header.php';
?>

    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <h1 class="h1 mb-0 fw-bold">Manajemen {{TITLE}}</h1>
            <p class="mb-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body py-3 px-4">
                <span class="fw-bold text-uppercase" style="color: var(--primary); letter-spacing: .03em;">
                    Total : <?= $total ?> Data
                </span>
            </div>
        </div>
    </div>

<?php if (!empty($flash)): ?>
    <div class="alert alert-<?= $e($flash['type']) ?> alert-dismissible fade show" role="alert">
        <?= $e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

    <div id="content">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3 p-md-4">

                <form action="<?= BASE_URL ?>/{{SLUG}}" method="GET" class="row g-3 pb-3 border-bottom" role="search">
{{SEARCH_BOX}}                    <div class="col-12 col-md-4 col-lg-3">
                        <select name="sort" class="form-select" style="border-color: var(--primary);" onchange="this.form.submit()">
                            <option value="">Urutkan</option>
{{SORT_OPTIONS}}                        </select>
                    </div>
                </form>

                <div class="d-flex justify-content-end align-items-center gap-2 flex-wrap py-3">
                    <button type="button" class="btn btn-sidang" data-bs-toggle="modal" data-bs-target="#modalForm">
                        <i class="bi bi-plus-lg"></i> Tambah Data
                    </button>
                </div>

                <?php if (empty($rows)): ?>
                    <div class="text-center p-5 border rounded">
                        <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                        <?php if (!empty($search)): ?>
                            <p class="mt-3 mb-3 text-muted">Tidak ada data yang cocok dengan "<?= $e($search) ?>".</p>
                            <a href="<?= BASE_URL ?>/{{SLUG}}" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                        <?php else: ?>
                            <p class="mt-3 mb-3 text-muted">Belum ada data.</p>
                            <button type="button" class="btn btn-sidang btn-sm" data-bs-toggle="modal" data-bs-target="#modalForm">
                                <i class="bi bi-plus-lg"></i> Tambah Data
                            </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="border rounded overflow-hidden">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                <tr>
{{TABLE_HEAD}}                                    <th class="text-center">Detail</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($rows as $row): ?>
                                    <tr data-row="<?= htmlspecialchars(json_encode($row, JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8') ?>">
{{TABLE_CELLS}}                                        <td class="text-center">
                                            <button type="button" class="btn btn-lihat btn-sm" data-bs-toggle="modal" data-bs-target="#modalDetail">
                                                <i class="bi bi-eye"></i> Lihat
                                            </button>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <button type="button" class="btn btn-sidang btn-sm" data-bs-toggle="modal" data-bs-target="#modalForm">
                                                Edit
                                            </button>
                                            <form action="<?= BASE_URL ?>/{{SLUG}}/<?= $row['id'] ?>/delete" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-3" style="background: var(--bg-input);">
                            <small style="color: var(--color-text-desc);">
                                Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                                dari <strong class="text-dark"><?= $total ?></strong> data
                            </small>

                            <nav aria-label="Pagination">
                                <ul class="pagination pagination-sm mb-0 gap-1">
                                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" href="<?= BASE_URL ?>/{{SLUG}}?page=<?= max(1, $currentPage - 1) ?><?= $query ?>">Sebelumnya</a>
                                    </li>
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded <?= $i === $currentPage ? 'text-white' : '' ?>"
                                               style="<?= $i === $currentPage ? 'background: var(--primary); border-color: var(--primary);' : 'color: var(--color-text);' ?>"
                                               href="<?= BASE_URL ?>/{{SLUG}}?page=<?= $i ?><?= $query ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" style="color: var(--color-text);" href="<?= BASE_URL ?>/{{SLUG}}?page=<?= min($totalPages, $currentPage + 1) ?><?= $query ?>">Selanjutnya</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>


    <!-- ===== MODAL FORM (Tambah & Edit) ===== -->
    <div class="modal fade" id="modalForm" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form action="<?= BASE_URL ?>/{{SLUG}}/store" method="POST" class="modal-content modal-sidang">

                <div class="modal-header border-0 pb-0 px-4 pt-4">
                    <div class="d-flex align-items-center gap-3">
                        <span class="modal-accent"></span>
                        <div>
                            <h5 class="modal-title-sidang mb-0" id="formTitle">Formulir Tambah {{TITLE}}</h5>
                            <small style="color: var(--color-text-desc);">Sistem SIDANG TIK PNJ</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close-sidang" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="modal-body px-4">
                    <div class="card-section">
{{FORM_FIELDS}}                    </div>
                </div>

                <div class="modal-footer border-0 px-4 pb-4 justify-content-between">
                    <small style="color: var(--color-text-desc);">
                        <i class="bi bi-info-circle"></i> Bidang bertanda bintang (<span class="text-danger fw-bold">*</span>) wajib diisi
                    </small>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sidang"><i class="bi bi-check-lg"></i> Simpan Data</button>
                    </div>
                </div>

            </form>
        </div>
    </div>


    <!-- ===== MODAL DETAIL ===== -->
    <div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content modal-sidang">

                <div class="modal-header border-0 pb-0 px-4 pt-4">
                    <div class="d-flex align-items-center gap-3">
                        <span class="modal-accent"></span>
                        <div>
                            <h5 class="modal-title-sidang mb-0">Detail {{TITLE}}</h5>
                            <small style="color: var(--color-text-desc);">Sistem SIDANG TIK PNJ</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close-sidang" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="modal-body px-4 pb-4">
                    <div class="card-section" id="detailBody"></div>
                </div>

            </div>
        </div>
    </div>


    <script>
        const BASE   = '<?= BASE_URL ?>';
        const fields = <?= json_encode($fieldMeta) ?>;

        // ---------- Modal Form (Tambah / Edit) ----------
        const modalForm = document.getElementById('modalForm');
        const form      = modalForm.querySelector('form');

        modalForm.addEventListener('show.bs.modal', (event) => {
            const tr = event.relatedTarget ? event.relatedTarget.closest('tr') : null;
            form.reset();

            if (tr) {
                // mode Edit
                const row = JSON.parse(tr.dataset.row);
                document.getElementById('formTitle').textContent = 'Formulir Edit {{TITLE}}';
                form.action = BASE + '/{{SLUG}}/' + row.id + '/update';

                fields.forEach(f => {
                    const input = form.elements[f.name];
                    if (!input) return;

                    let value = row[f.name] ?? '';
                    if (f.kind === 'datetime') value = String(value).replace(' ', 'T').slice(0, 16);
                    input.value = value;
                });
            } else {
                // mode Tambah
                document.getElementById('formTitle').textContent = 'Formulir Tambah {{TITLE}}';
                form.action = BASE + '/{{SLUG}}/store';
            }
        });

        // ---------- Modal Detail ----------
        document.getElementById('modalDetail').addEventListener('show.bs.modal', (event) => {
            const row  = JSON.parse(event.relatedTarget.closest('tr').dataset.row);
            const body = document.getElementById('detailBody');
            body.innerHTML = '';

            fields.forEach(f => {
                let value = row[f.show];
                if (f.kind === 'bool' && value !== null) value = Number(value) === 1 ? 'Ya' : 'Tidak';

                const wrap  = document.createElement('div');
                const label = document.createElement('div');
                const text  = document.createElement('div');

                wrap.className  = 'mb-3';
                label.className = 'detail-label mb-1';
                text.className  = 'detail-value';
                label.textContent = f.label;
                text.textContent  = (value === null || value === undefined || value === '') ? '-' : value;

                wrap.append(label, text);
                body.append(wrap);
            });
        });
    </script>

<?php require_once __DIR__ . '/{{UP}}layout/footer.php'; ?>

EOT;

$idCreate = $uuidMode
    ? "        \$row = ['id' => Uuid::uuid4()->toString()] + \$row;\n"
    : '';
$idReturn = $uuidMode ? "\$row['id']" : '$this->db->lastInsertId()';

$search  = ['{{USE_UUID}}', '{{FIELDS}}', '{{NULLABLE}}', '{{HASDEFAULT}}', '{{SORTS}}', '{{SEARCH}}', '{{JOIN_NOTE}}', '{{SELECT_COLS}}', '{{JOINS}}',
    '{{DEFAULT_ORDER}}', '{{OPTION_QUERIES}}', '{{ID_CREATE}}', '{{ID_RETURN}}',
    '{{AUTH_COMMENT}}', '{{FORM_DATA}}', '{{REQUIRED}}', '{{RULES}}', '{{VALID_DATE}}',
    '{{FIELD_META}}', '{{SEARCH_BOX}}', '{{SORT_OPTIONS}}', '{{TABLE_HEAD}}', '{{TABLE_CELLS}}', '{{FORM_FIELDS}}',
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
    $fieldMeta,
    $searchBox,
    $sortOptions,
    $tableHead,
    $tableCells,
    $formFields,
    $name, $model, $table, $title, $slug, $viewPath, $up];

if (!is_dir(dirname($controllerPath))) {
    mkdir(dirname($controllerPath), 0755, true);
}
mkdir($viewDir, 0755, true);

if (!$reuseModel) file_put_contents($modelPath, str_replace($search, $replace, $modelTemplate));
file_put_contents($controllerPath, str_replace($search, $replace, $controllerTemplate));
file_put_contents($indexViewPath, str_replace($search, $replace, $viewTemplate));

echo "Created:\n";
echo $reuseModel ? "  - (model reused, already exists: models/{$model}Model.php)\n" : "  - models/{$model}Model.php\n";
echo "  - controllers/{$rolePath}{$name}.php\n";
echo "  - views/{$viewPath}/index.php\n";
echo "\n";
echo "Page URL: /{$slug}   (table: {$table}, " . count($fields) . " form fields)\n";
echo "\n";
echo "Next steps:\n";
echo "  1. Open the page and try add / edit / delete. The form, table columns and checks were built from the columns of '{$table}'.\n";
echo "  2. Change labels, column order or checks in the model, controller and view if you need something special.\n";
echo "  3. Add a nav link in views/layout/header.php if you want it in the sidebar.\n";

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