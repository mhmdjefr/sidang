<?php

$developmentDatabase = [
    'host' => getenv('DB_HOST') ?: 'localhost',
    'name' => getenv('DB_NAME') ?: 'pbl_sidang',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASSWORD') ?: '',
    'port' => '3306',
];
$localConfigPath = __DIR__ . '/config/database.local.php';
if (is_file($localConfigPath)) {
    $localDatabaseConfig = require $localConfigPath;
    if (!is_array($localDatabaseConfig)) {
        throw new RuntimeException('Local database config must return an array.');
    }

    $developmentDatabase = array_merge($developmentDatabase, $localDatabaseConfig);
}

return
[
    'paths' => [
        'migrations' => '%%PHINX_CONFIG_DIR%%/db/migrations',
        'seeds' => '%%PHINX_CONFIG_DIR%%/db/seeds'
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment' => 'development',
        'production' => [
            'adapter' => 'mysql',
            'host' => 'localhost',
            'name' => 'pbl_sidang',
            'user' => 'root',
            'pass' => '',
            'port' => '3306',
            'charset' => 'utf8',
        ],
        'development' => array_merge([
            'adapter' => 'mysql',
            'charset' => 'utf8',
        ], $developmentDatabase),
        'testing' => [
            'adapter' => 'mysql',
            'host' => 'localhost',
            'name' => 'pbl_sidang',
            'user' => 'root',
            'pass' => '',
            'port' => '3306',
            'charset' => 'utf8',
        ]
    ],
    'version_order' => 'creation'
];
