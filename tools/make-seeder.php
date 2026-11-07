<?php

// Only run from the terminal (composer), never from a browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

$name = $argv[1] ?? null;

if (!$name || !preg_match('/^[A-Za-z]+$/', $name)) {
    fwrite(STDERR, "Usage: composer makeSeeder <Name>\n");
    fwrite(STDERR, "Example: composer makeSeeder Jurusan\n");
    fwrite(STDERR, "         composer makeSeeder ProgramStudi   (tabel: program_studi)\n");
    exit(1);
}

$name  = ucfirst($name);
$table = strtolower(preg_replace('/(?<!^)([A-Z])/', '_$1', $name));

$root       = dirname(__DIR__);
$seederDir  = "$root/database/seeders";
$seederPath = "$seederDir/{$name}Seeder.php";
$mainPath   = "$seederDir/DatabaseSeeder.php";

if (is_file($seederPath)) {
    fwrite(STDERR, "Stopped -- this already exists:\n");
    fwrite(STDERR, "  - $seederPath\n");
    fwrite(STDERR, "Delete it manually first if you want to regenerate.\n");
    exit(1);
}

$seederTemplate = <<<'EOT'
<?php

class {{NAME}}Seeder extends Seeder
{
    public function run()
    {
        // 1. Kosongkan tabel dulu supaya data tidak dobel (hapus tanda // di bawah):
        // $this->truncate('{{TABLE}}');

        // 2. Isi data. Nama kolom harus sama dengan kolom tabel '{{TABLE}}'.
        //    Kolom `id` tidak perlu ditulis kalau AUTO_INCREMENT.
        // $this->insert('{{TABLE}}', [
        //     ['nama_kolom' => 'nilai', 'kolom_lain' => 'nilai'],
        //     ['nama_kolom' => 'nilai', 'kolom_lain' => 'nilai'],
        // ]);
    }
}

EOT;

if (!is_dir($seederDir)) {
    mkdir($seederDir, 0755, true);
}

file_put_contents(
    $seederPath,
    str_replace(['{{NAME}}', '{{TABLE}}'], [$name, $table], $seederTemplate)
);

// Register the new seeder in DatabaseSeeder (above the marker comment).
$registered = false;
$entry      = "{$name}Seeder::class,";

if (is_file($mainPath)) {
    $main = file_get_contents($mainPath);

    if (strpos($main, $entry) !== false) {
        $registered = true;
    } elseif (strpos($main, '// [makeSeeder]') !== false) {
        $main = str_replace('// [makeSeeder]', $entry . "\n            // [makeSeeder]", $main);
        file_put_contents($mainPath, $main);
        $registered = true;
    }
}

echo "Created:\n";
echo "  - database/seeders/{$name}Seeder.php\n";
echo "\n";
echo "Next steps:\n";
if ($registered) {
    echo "  1. {$name}Seeder was added to database/seeders/DatabaseSeeder.php (check the order if the table has foreign keys).\n";
} else {
    echo "  1. Add {$name}Seeder::class to the call() list in database/seeders/DatabaseSeeder.php.\n";
}
echo "  2. Open database/seeders/{$name}Seeder.php and fill in the data for table '{$table}'.\n";
echo "  3. Run: composer seed\n";