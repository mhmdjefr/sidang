<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateGedungRuangan extends AbstractMigration
{
    public function up(): void
    {
        $this->table('gedung', [
            'id' => false,
            'primary_key' => ['id'],
            'encoding' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('kode', 'string', ['limit' => 20, 'null' => false])
            ->addColumn('nama', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'aktif'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['kode'], ['name' => 'uq_gedung_kode', 'unique' => true])
            ->create();

        $this->table('ruangan', [
            'id' => false,
            'primary_key' => ['id'],
            'encoding' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('gedung_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('nama', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('kapasitas', 'smallinteger', ['signed' => false, 'null' => true])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'aktif'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['gedung_id', 'nama'], ['name' => 'uq_ruangan_gedung_nama', 'unique' => true])
            ->addForeignKey('gedung_id', 'gedung', 'id', [
                'constraint' => 'fk_ruangan_gedung',
                'delete' => 'RESTRICT',
            ])
            ->create();
    }

    public function down(): void
    {
        $this->table('ruangan')->drop()->save();
        $this->table('gedung')->drop()->save();
    }
}
