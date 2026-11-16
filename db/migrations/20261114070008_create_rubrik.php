<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tabel (grup_8_rubrik): versi_kriteria, kriteria_nilai
 */
final class CreateRubrik extends AbstractMigration
{
    public function up(): void
    {
        $this->table('versi_kriteria', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('periode_akademik_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('jenis_sidang', 'string', ['limit' => 30, 'null' => false])
            ->addColumn('nama', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'draft'])
            ->addColumn('dikunci', 'boolean', ['null' => false, 'default' => '0'])
            ->addColumn('dikunci_pada', 'datetime', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['periode_akademik_id', 'jenis_sidang', 'nama'], ['name' => 'uq_versi_periode_jenis_nama', 'unique' => true])
            ->addIndex(['id', 'jenis_sidang', 'periode_akademik_id'], ['name' => 'uq_versi_id_jenis_periode', 'unique' => true])
            ->addForeignKey('periode_akademik_id', 'periode_akademik', 'id', ['constraint' => 'fk_versi_periode', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('kriteria_nilai', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('versi_kriteria_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('nama', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('batas_bawah', 'decimal', ['precision' => 5, 'scale' => 2, 'null' => false, 'default' => '0.00'])
            ->addColumn('batas_atas', 'decimal', ['precision' => 5, 'scale' => 2, 'null' => false, 'default' => '100.00'])
            ->addColumn('bobot', 'decimal', ['precision' => 5, 'scale' => 2, 'null' => false])
            ->addIndex(['versi_kriteria_id', 'nama'], ['name' => 'uq_kriteria_versi_nama', 'unique' => true])
            ->addIndex(['id', 'versi_kriteria_id'], ['name' => 'uq_kriteria_id_versi', 'unique' => true])
            ->addForeignKey('versi_kriteria_id', 'versi_kriteria', 'id', ['constraint' => 'fk_kriteria_versi', 'delete' => 'RESTRICT'])
            ->create();
    }

    public function down(): void
    {
        $this->table('kriteria_nilai')->drop()->save();
        $this->table('versi_kriteria')->drop()->save();
    }
}
