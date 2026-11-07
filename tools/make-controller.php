<?php

// Only run from the terminal (composer), never from a browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

$name     = $argv[1] ?? null;
$modelArg = $argv[2] ?? null;

$valid = $name && preg_match('/^[A-Za-z]+$/', $name);

$models = [];
if ($valid) {
    // Model(s) used by this page. Default: a model with the same name as the page.
    $models = ($modelArg !== null && $modelArg !== '') ? explode(',', $modelArg) : [$name];
    foreach ($models as $i => $m) {
        if (!preg_match('/^[A-Za-z]+$/', $m)) {
            $valid = false;
            break;
        }
        $models[$i] = ucfirst($m);
    }
}

if (!$valid) {
    fwrite(STDERR, "Usage: composer makeController <PageName> [Model[,Model2...]]\n");
    fwrite(STDERR, "Example: composer makeController BimbinganSkripsi Bimbingan\n");
    fwrite(STDERR, "         composer makeController PembagianBimbingan DosenPembimbingKelompok,Dosen\n");
    exit(1);
}

$name  = ucfirst($name);
$lower = strtolower($name);                                          // views/bimbinganskripsi
$slug  = strtolower(preg_replace('/(?<!^)([A-Z])/', '-$1', $name));  // /bimbingan-skripsi
$title = trim(preg_replace('/(?<!^)([A-Z])/', ' $1', $name));        // Bimbingan Skripsi

$root           = dirname(__DIR__);
$controllerPath = "$root/controllers/{$name}.php";
$viewDir        = "$root/views/{$lower}";
$viewPath       = "$viewDir/index.php";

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

// one require, one property and one "new" line per model
$requires = '';
$props    = '';
$inits    = '';
foreach ($models as $m) {
    $var       = lcfirst($m);
    $requires .= "require_once __DIR__ . '/../models/{$m}Model.php';\n";
    $props    .= "    private \${$var};\n";
    $inits    .= "        \$this->{$var} = new {$m}Model();\n";
}
$main = lcfirst($models[0]);

$controllerTemplate = <<<'EOT'
<?php

{{REQUIRES}}
// Page: {{TITLE}}  (URL: /{{SLUG}})
class {{NAME}}
{
    private $load;
{{PROPERTIES}}
    public function __construct()
    {
        $this->load = new Loader();
{{INIT}}    }

    public function index()
    {
        $this->load->view('views/{{LOWER}}/index.php', [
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
$e = function ($v) { return htmlspecialchars((string) $v); };

require_once __DIR__ . '/../layout/header.php';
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

<?php require_once __DIR__ . '/../layout/footer.php'; ?>

EOT;

$search  = ['{{REQUIRES}}', '{{PROPERTIES}}', '{{INIT}}', '{{MAIN}}', '{{NAME}}', '{{LOWER}}', '{{SLUG}}', '{{TITLE}}'];
$replace = [$requires, $props, $inits, $main, $name, $lower, $slug, $title];

mkdir($viewDir, 0755, true);

file_put_contents($controllerPath, str_replace($search, $replace, $controllerTemplate));
file_put_contents($viewPath, str_replace($search, $replace, $viewTemplate));

echo "Created:\n";
echo "  - controllers/{$name}.php\n";
echo "  - views/{$lower}/index.php\n";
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
echo "  {$step}. Edit views/{$lower}/index.php: the starter view shows every column as-is, pick the columns you want.\n";
$step++;
echo "  {$step}. Add the menu link in views/layout/header.php:\n";
echo "       <li><a href=\"<?= BASE_URL ?>/{$slug}\">{$title}</a></li>\n";