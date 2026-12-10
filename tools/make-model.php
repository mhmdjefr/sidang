<?php

// Only run from the terminal (composer), never from a browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

$name = $argv[1] ?? null;

if (!$name || !preg_match('/^[A-Za-z]+$/', $name)) {
    fwrite(STDERR, "Usage: composer makeModel <Name>\n");
    fwrite(STDERR, "Example: composer makeModel Bimbingan                  (table: bimbingan)\n");
    fwrite(STDERR, "         composer makeModel DosenPembimbingKelompok    (table: dosen_pembimbing_kelompok)\n");
    exit(1);
}

$name  = ucfirst($name);
// DosenPembimbingKelompok -> dosen_pembimbing_kelompok (nama tabel di database)
$table = strtolower(preg_replace('/(?<!^)([A-Z])/', '_$1', $name));

$root      = dirname(__DIR__);
$modelPath = "$root/models/{$name}Model.php";

if (is_file($modelPath)) {
    fwrite(STDERR, "Stopped -- this already exists:\n");
    fwrite(STDERR, "  - $modelPath\n");
    fwrite(STDERR, "Add your query methods to that file, or delete it first if you want to regenerate.\n");
    exit(1);
}

$modelTemplate = <<<'EOT'
<?php

require_once __DIR__ . '/../config/database.php';

class {{NAME}}Model
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getAll()
    {
        $stmt = $this->db->query("SELECT * FROM {{TABLE}}");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {{TABLE}} WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    // Query yang menggabungkan beberapa tabel (JOIN) ditulis di bawah ini. Contoh:
    //
    // public function getByTahap($tahap)
    // {
    //     $stmt = $this->db->prepare("
    //         SELECT b.*, m.nama AS mahasiswa
    //         FROM {{TABLE}} b
    //         JOIN mahasiswa m ON m.id = b.mahasiswa_id
    //         WHERE b.tahap = ?
    //     ");
    //     $stmt->execute([$tahap]);
    //     return $stmt->fetchAll(PDO::FETCH_ASSOC);
    // }
}

EOT;

file_put_contents($modelPath, str_replace(['{{NAME}}', '{{TABLE}}'], [$name, $table], $modelTemplate));

echo "Created:\n";
echo "  - models/{$name}Model.php   (table: {$table})\n";
echo "\n";
echo "Next steps:\n";
echo "  1. Make sure the '{$table}' table exists in your database.\n";
echo "  2. Add your own query methods (JOIN, filters) inside models/{$name}Model.php.\n";
echo "  3. Use it from a page: composer makeController <PageName> {$name}\n";