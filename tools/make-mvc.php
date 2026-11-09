<?php

// Only run from the terminal (composer), never from a browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

// Allowed roles = folder names under controllers/ and views/ (edit tools/roles.php to add one)
$roles = is_file(__DIR__ . '/roles.php') ? require __DIR__ . '/roles.php' : ['komite', 'dosen', 'mahasiswa'];

$name     = $argv[1] ?? null;   // [role/]Page, e.g. komite/Mahasiswa
$modelArg = $argv[2] ?? null;   // optional model (= table), e.g. Mahasiswa. Default: same as the page name
if ($modelArg === '') $modelArg = null;

// "komite/Mahasiswa" -> role "komite" + page "Mahasiswa"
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
    fwrite(STDERR, "Example: composer makeMVC komite/Mahasiswa\n");
    fwrite(STDERR, "         composer makeMVC Categories            (no role = shared page, controllers/Categories.php)\n");
    exit(1);
}

$name     = ucfirst($name);                                                  // Mahasiswa        (controller)
$model    = ucfirst($modelArg ?? $name);                                     // Mahasiswa        (models/MahasiswaModel.php)
$lower    = strtolower($model);                                              // mahasiswa        (variable names in the templates)
$table    = strtolower(preg_replace('/(?<!^)([A-Z])/', '_$1', $model));      // ProgramStudi -> program_studi (table name)
$rolePath = $role !== '' ? "{$role}/" : '';                                  // komite/
$up       = $role !== '' ? '../../' : '../';                                 // from the view file back up to views/
$viewPath = $rolePath . strtolower($name);                                   // komite/mahasiswa
$slug     = $rolePath . strtolower(preg_replace('/(?<!^)([A-Z])/', '-$1', $name));  // komite/mahasiswa, komite/bimbingan-proposal

$root = dirname(__DIR__);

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

$modelTemplate = <<<'EOT'
<?php

require_once __DIR__ . '/../config/database.php';

use Ramsey\Uuid\Uuid;

class {{MODEL}}Model
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getAll($search = null)
    {
        if ($search === null || $search === '') {
            $stmt = $this->db->query("SELECT * FROM {{TABLE}} ORDER BY name ASC");
            return $stmt->fetchAll();
        }

        $stmt = $this->db->prepare("SELECT * FROM {{TABLE}} WHERE name LIKE ? ORDER BY name ASC");
        $stmt->execute(['%' . $search . '%']);
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {{TABLE}} WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create($data)
    {
        $id = Uuid::uuid4()->toString();

        $stmt = $this->db->prepare("INSERT INTO {{TABLE}} (id, name) VALUES (?, ?)");
        $stmt->execute([$id, $data['name']]);

        return $id;
    }

    public function update($id, $data)
    {
        $stmt = $this->db->prepare("UPDATE {{TABLE}} SET name = ? WHERE id = ?");
        return $stmt->execute([$data['name'], $id]);
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM {{TABLE}} WHERE id = ?");
        return $stmt->execute([$id]);
    }
}

EOT;

$controllerTemplate = <<<'EOT'
<?php

class {{NAME}}
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model('{{MODEL}}');
    }

    public function index()
    {
        $search = trim($_GET['q'] ?? '');
        ${{LOWER}} = $this->model->getAll($search);
        $this->load->view('views/{{VIEWPATH}}/index.php', [
            '{{LOWER}}' => ${{LOWER}},
            'search'    => $search,
        ]);
    }

    public function create()
    {
        $isEdit = false;
        $this->load->view('views/{{VIEWPATH}}/form.php', [
            'isEdit' => $isEdit,
        ]);
    }

    public function store()
    {
        $this->model->create([
            'name' => trim($_POST['name']),
        ]);

        header('Location: ' . BASE_URL . '/{{SLUG}}');
        exit;
    }

    public function edit($id)
    {
        ${{LOWER}} = $this->model->getById($id);

        if (${{LOWER}} === null) {
            http_response_code(404);
            echo '404 - {{MODEL}} not found';
            return;
        }

        $isEdit = true;
        $this->load->view('views/{{VIEWPATH}}/form.php', [
            'isEdit'    => $isEdit,
            'id'        => $id,
            '{{LOWER}}' => ${{LOWER}},
        ]);
    }

    public function update($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - {{MODEL}} not found';
            return;
        }

        $this->model->update($id, [
            'name' => trim($_POST['name']),
        ]);

        header('Location: ' . BASE_URL . '/{{SLUG}}');
        exit;
    }

    public function delete($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - {{MODEL}} not found';
            return;
        }

        $this->model->delete($id);
        header('Location: ' . BASE_URL . '/{{SLUG}}');
        exit;
    }
}

EOT;

$indexViewTemplate = <<<'EOT'
<?php require_once __DIR__ . '/{{UP}}layout/header.php'; ?>

<div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
    <form action="<?= BASE_URL ?>/{{SLUG}}" method="GET" class="d-flex" role="search">
        <input type="text" name="q" class="form-control" placeholder="Search {{LOWER}}..."
               value="<?= $search ?? '' ?>">
        <button type="submit" class="btn btn-outline-secondary ms-2">
            <i class="bi bi-search"></i>
        </button>
    </form>

    <a href="<?= BASE_URL ?>/{{SLUG}}/create" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Add {{MODEL}}
    </a>
</div>

<?php if (empty(${{LOWER}})): ?>
    <div class="card text-center p-5">
        <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
        <?php if (!empty($search)): ?>
            <p class="mt-3 mb-3 text-muted">No {{LOWER}} match "<?= $search ?>".</p>
            <a href="<?= BASE_URL ?>/{{SLUG}}" class="btn btn-outline-secondary btn-sm">Clear search</a>
        <?php else: ?>
            <p class="mt-3 mb-3 text-muted">No {{LOWER}} found yet.</p>
            <a href="<?= BASE_URL ?>/{{SLUG}}/create" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> Add {{MODEL}}
            </a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (${{LOWER}} as $row): ?>
                    <tr>
                        <td><span class="badge bg-light text-dark font-monospace fw-normal"><?= substr($row['id'], 0, 8) ?></span></td>
                        <td class="fw-semibold"><?= $row['name'] ?></td>
                        <td class="text-end">
                            <a href="<?= BASE_URL ?>/{{SLUG}}/<?= $row['id'] ?>/edit" class="btn btn-outline-warning btn-sm">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="<?= BASE_URL ?>/{{SLUG}}/<?= $row['id'] ?>/delete" method="POST" class="d-inline"
                                  onsubmit="return confirm('Are you sure?')">
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/{{UP}}layout/footer.php'; ?>

EOT;

$formViewTemplate = <<<'EOT'
<?php
$values = ${{LOWER}} ?? [];

require_once __DIR__ . '/{{UP}}layout/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">Form {{MODEL}}</h4>
            </div>

            <div class="card-body">
                <form action="<?= $isEdit ? BASE_URL . '/{{SLUG}}/' . $id . '/update' : BASE_URL . '/{{SLUG}}/store' ?>" method="POST">

                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control"
                               value="<?= $values['name'] ?? '' ?>">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update' : 'Save' ?></button>
                        <a href="<?= BASE_URL ?>/{{SLUG}}" class="btn btn-secondary">Cancel</a>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/{{UP}}layout/footer.php'; ?>

EOT;

function render($template, $name, $model, $lower, $slug, $table, $viewPath, $up)
{
    return str_replace(
        ['{{NAME}}', '{{MODEL}}', '{{LOWER}}', '{{SLUG}}', '{{TABLE}}', '{{VIEWPATH}}', '{{UP}}'],
        [$name, $model, $lower, $slug, $table, $viewPath, $up],
        $template
    );
}

if (!is_dir(dirname($controllerPath))) {
    mkdir(dirname($controllerPath), 0755, true);
}
mkdir($viewDir, 0755, true);

if (!$reuseModel) file_put_contents($modelPath, render($modelTemplate, $name, $model, $lower, $slug, $table, $viewPath, $up));
file_put_contents($controllerPath, render($controllerTemplate, $name, $model, $lower, $slug, $table, $viewPath, $up));
file_put_contents($indexViewPath, render($indexViewTemplate, $name, $model, $lower, $slug, $table, $viewPath, $up));
file_put_contents($formViewPath, render($formViewTemplate, $name, $model, $lower, $slug, $table, $viewPath, $up));

echo "Created:\n";
echo $reuseModel ? "  - (model reused, already exists: models/{$model}Model.php)\n" : "  - models/{$model}Model.php\n";
echo "  - controllers/{$rolePath}{$name}.php\n";
echo "  - views/{$viewPath}/index.php\n";
echo "  - views/{$viewPath}/form.php\n";
echo "\n";
echo "Page URL: /{$slug}\n";
echo "\n";
echo "Next steps:\n";
echo "  1. Create the '{$table}' table: CREATE TABLE {$table} (id VARCHAR(36) PRIMARY KEY, name VARCHAR(150) NOT NULL);\n";
echo "  2. Add a nav link in views/layout/header.php if you want it in the sidebar.\n";

$loaderFile = "$root/core/Loader.php";
if (is_file($loaderFile) && strpos(file_get_contents($loaderFile), 'function model(') === false) {
    echo "\nWARNING: core/Loader.php has no model() method yet, the generated controller needs it.\n";
    echo "         See README (Project conventions) or langkah-rapikan-struktur.md, step 2.\n";
}