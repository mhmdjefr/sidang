<?php

require_once __DIR__ . '/config/env.php';

$dbHost = appEnv('DB_HOST', 'localhost');
$dbPort = appEnv('DB_PORT', '3306');
$dbName = appEnv('DB_DATABASE', appEnv('DB_NAME', 'pbl_sidang'));
$dbUser = appEnv('DB_USERNAME', appEnv('DB_USER', 'root'));
$dbPass = appEnv('DB_PASSWORD', '');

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
            'host' => $dbHost,
            'name' => $dbName,
            'user' => $dbUser,
            'pass' => $dbPass,
            'port' => $dbPort,
            'charset' => 'utf8',
        ],
        'development' => [
            'adapter' => 'mysql',
            'host' => $dbHost,
            'name' => $dbName,
            'user' => $dbUser,
            'pass' => $dbPass,
            'port' => $dbPort,
            'charset' => 'utf8',
        ],
        'testing' => [
            'adapter' => 'mysql',
            'host' => $dbHost,
            'name' => $dbName,
            'user' => $dbUser,
            'pass' => $dbPass,
            'port' => $dbPort,
            'charset' => 'utf8',
        ]
    ],
    'version_order' => 'creation'
];
