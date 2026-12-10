<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class DropUsulanJudulDosen extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('usulan_judul_dosen')) {
            $this->table('usulan_judul_dosen')->drop()->save();
        }
    }

    public function down(): void
    {
        if (!$this->hasTable('usulan_judul_dosen')) {
            $this->table('usulan_judul_dosen', [
                'id' => false,
                'primary_key' => ['id'],
                'encoding' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
            ])
                ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
                ->addColumn('usulan_topik_dosen_id', 'biginteger', ['signed' => false, 'null' => false])
                ->addColumn('judul', 'string', ['limit' => 255, 'null' => false])
                ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'diajukan'])
                ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
                ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
                ->addIndex(['usulan_topik_dosen_id', 'status'], ['name' => 'idx_usulan_judul_dosen_status'])
                ->addForeignKey('usulan_topik_dosen_id', 'usulan_topik_dosen', 'id', [
                    'constraint' => 'fk_usulan_judul_dosen_topik',
                    'delete' => 'CASCADE',
                ])
                ->create();
        }
    }
}
