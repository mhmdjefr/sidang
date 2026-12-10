<?php

// Only run from the terminal (composer), never from a browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/role-picker.php';

// Allowed roles = folder names under controllers/ and views/ (edit tools/roles.php to add one)
$roles = loadRoles();

$modelArg = $argv[2] ?? null;   // model(s) used by the page, e.g. Bimbingan or DosenPembimbingKelompok,Dosen
if ($modelArg === '') $modelArg = null;

// "komite/BimbinganProposal" -> role "komite" + page "BimbinganProposal"
// "shared/BimbinganProposal" -> no role folder
// "BimbinganProposal"        -> the role is asked in the terminal
[$role, $name] = resolveRole($argv[1] ?? null, $roles);

$valid  = $name && preg_match('/^[A-Za-z]+$/', $name);
$models = [];
if ($valid) {
    // Model(s) used by this page. Default: a model with the same name as the page.
    $models = $modelArg !== null ? explode(',', $modelArg) : [$name];
    foreach ($models as $i => $m) {
        if (!preg_match('/^[A-Za-z]+$/', $m)) {
            $valid = false;
            break;
        }
        $models[$i] = ucfirst($m);
    }
}

if (!$valid) {
    fwrite(STDERR, "Usage: composer makeController [role/]<PageName> [Model[,Model2...]]\n");
    fwrite(STDERR, "Example: composer makeController komite/BimbinganProposal Bimbingan\n");
    fwrite(STDERR, "         composer makeController BimbinganProposal Bimbingan   (role is asked in the terminal)\n");
    fwrite(STDERR, "Roles: " . implode(', ', $roles) . ", or shared/<PageName> for no role\n");
    fwrite(STDERR, "         composer makeController komite/PembagianBimbingan DosenPembimbingKelompok,Dosen\n");
    exit(1);
}

$name     = ucfirst($name);
$rolePath = $role !== '' ? "{$role}/" : '';                                  // komite/
$up       = $role !== '' ? '../../' : '../';                                 // from the view file back up to views/
$viewPath = $rolePath . strtolower($name);                                   // komite/bimbinganproposal
$slug     = $rolePath . strtolower(preg_replace('/(?<!^)([A-Z])/', '-$1', $name));  // komite/bimbingan-proposal
$title    = trim(preg_replace('/(?<!^)([A-Z])/', ' $1', $name));             // Bimbingan Proposal

$root           = dirname(__DIR__);
$controllerPath = "$root/controllers/{$rolePath}{$name}.php";
$viewDir        = "$root/views/{$viewPath}";
$viewFile       = "$viewDir/index.php";

$conflicts = [];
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

// one property and one "load model" line per model
$props = '';
$inits = '';
foreach ($models as $m) {
    $var    = lcfirst($m);
    $props .= "    private \${$var};\n";
    $inits .= "        \$this->{$var} = \$this->load->model('{$m}');\n";
}
$main = lcfirst($models[0]);

$controllerTemplate = <<<'EOT'
<?php

// Page: {{TITLE}}  (URL: /{{SLUG}})
class {{NAME}}
{
    private $load;
{{PROPERTIES}}
    public function __construct()
    {
        $this->load = new Loader();
{{INIT}}{{AUTH_COMMENT}}    }

    public function index()
    {
        $this->load->view('views/{{VIEWPATH}}/index.php', [
            'judul' => '{{TITLE}}',
            // getAll() = semua baris tabel utama. Ganti dengan method query gabungan
            // dari model kalian, misalnya getByTahap('skripsi').
            'rows'  => $this->{{MAIN}}->getAll(),
        ]);
    }
}

EOT;

$viewTemplate = <<<'EOT'
<?php
// htmlspecialchars: supaya teks dari database tidak bisa disisipi kode HTML/JS
$e = function ($v) { return htmlspecialchars((string) $v); };

require_once __DIR__ . '/{{UP}}layout/header.php';
?>

<h4 class="mb-3"><?= $e($judul) ?></h4>

<?php if (empty($rows)): ?>
    <div class="card text-center p-5 text-muted">Belum ada data.</div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <?php /* STARTER: menampilkan SEMUA kolom apa adanya. Ganti dengan kolom pilihan kalian. */ ?>
                        <?php foreach (array_keys($rows[0]) as $col): ?>
                            <th><?= $e($col) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($row as $value): ?>
                            <td><?= $e($value) ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/{{UP}}layout/footer.php'; ?>

EOT;

$authComment  = "\n        if (session_status() === PHP_SESSION_NONE) {\n            session_start();\n        }\n"
    . "\n        // Aktifkan setelah login selesai:\n"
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

$search  = ['{{PROPERTIES}}', '{{INIT}}', '{{AUTH_COMMENT}}', '{{MAIN}}', '{{NAME}}', '{{VIEWPATH}}', '{{SLUG}}', '{{TITLE}}', '{{UP}}'];
$replace = [$props, $inits, $authComment, $main, $name, $viewPath, $slug, $title, $up];

if (!is_dir(dirname($controllerPath))) {
    mkdir(dirname($controllerPath), 0755, true);
}
mkdir($viewDir, 0755, true);

file_put_contents($controllerPath, str_replace($search, $replace, $controllerTemplate));
file_put_contents($viewFile, str_replace($search, $replace, $viewTemplate));

echo "Created:\n";
echo "  - controllers/{$rolePath}{$name}.php\n";
echo "  - views/{$viewPath}/index.php\n";
echo "\n";
echo "Page URL: /{$slug}\n";
echo "\n";
echo "Next steps:\n";

$step = 1;
foreach ($models as $m) {
    if (!is_file("$root/models/{$m}Model.php")) {
        echo "  {$step}. Model not found yet: models/{$m}Model.php -> run: composer makeModel {$m}\n";
        $step++;
    }
}
echo "  {$step}. Add your query (JOIN, filter) to the model, then call it in {$name}::index().\n";
$step++;
echo "  {$step}. Edit views/{$viewPath}/index.php: the starter view shows every column as-is, pick the columns you want.\n";
$step++;
echo "  {$step}. Add the menu link in views/layout/header.php:\n";
echo "       <li><a href=\"<?= BASE_URL ?>/{$slug}\">{$title}</a></li>\n";

$loaderFile = "$root/core/Loader.php";
if (is_file($loaderFile) && strpos(file_get_contents($loaderFile), 'function model(') === false) {
    echo "\nWARNING: core/Loader.php has no model() method yet, the generated controller needs it.\n";
    echo "         See README (Project conventions) or langkah-rapikan-struktur.md, step 2.\n";
}