<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateModuleCatalog extends AbstractMigration
{
    public function up(): void
    {
        $this->table('modul_akses', [
            'id' => false,
            'primary_key' => ['id'],
            'encoding' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('module', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('label', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('section', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('source', 'string', ['limit' => 20, 'null' => false, 'default' => 'route'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['module'], ['name' => 'uq_modul_akses_module', 'unique' => true])
            ->create();
    }

    public function down(): void
    {
        $this->table('modul_akses')->drop()->save();
    }
}
