<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tabel (grup_4_kelompok): kelompok, anggota_kelompok, dosen_pembimbing_kelompok
 */
final class CreateKelompok extends AbstractMigration
{
    public function up(): void
    {
        $this->table('kelompok', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('periode_akademik_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('nama_kelompok', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('jenis_penelitian', 'string', ['limit' => 12, 'null' => false, 'default' => 'kelompok'])
            ->addColumn('tanggal_pembentukan', 'date', ['null' => false])
            ->addColumn('status', 'string', ['limit' => 30, 'null' => false, 'default' => 'menunggu_anggota'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['id', 'periode_akademik_id'], ['name' => 'uq_kelompok_id_periode', 'unique' => true])
            ->addIndex(['periode_akademik_id', 'nama_kelompok'], ['name' => 'uq_kelompok_periode_nama', 'unique' => true])
            ->addIndex(['periode_akademik_id', 'status'], ['name' => 'idx_kelompok_periode_status'])
            ->addForeignKey('periode_akademik_id', 'periode_akademik', 'id', ['constraint' => 'fk_kelompok_periode', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('anggota_kelompok', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('kelompok_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('periode_akademik_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('peran', 'string', ['limit' => 20, 'null' => false, 'default' => 'anggota'])
            ->addColumn('status_konfirmasi', 'string', ['limit' => 20, 'null' => false, 'default' => 'menunggu'])
            ->addColumn('waktu_konfirmasi', 'datetime', ['null' => true])
            ->addIndex(['kelompok_id', 'mahasiswa_id'], ['name' => 'uq_anggota_kelompok', 'unique' => true])
            ->addIndex(['mahasiswa_id'], ['name' => 'idx_anggota_mahasiswa'])
            ->addIndex(['kelompok_id', 'periode_akademik_id'], ['name' => 'fk_anggota_kelompok_periode'])
            ->addForeignKey(['kelompok_id', 'periode_akademik_id'], 'kelompok', ['id', 'periode_akademik_id'], ['constraint' => 'fk_anggota_kelompok_periode', 'delete' => 'RESTRICT'])
            ->addForeignKey('mahasiswa_id', 'mahasiswa', 'id', ['constraint' => 'fk_anggota_mahasiswa', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('dosen_pembimbing_kelompok', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('kelompok_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('dosen_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('tanggal_penugasan', 'date', ['null' => false])
            ->addColumn('tanggal_selesai', 'date', ['null' => true])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'aktif'])
            ->addIndex(['kelompok_id', 'status'], ['name' => 'idx_dpk_kelompok_status'])
            ->addIndex(['dosen_id'], ['name' => 'idx_dpk_dosen'])
            ->addForeignKey('dosen_id', 'dosen', 'id', ['constraint' => 'fk_dpk_dosen', 'delete' => 'RESTRICT'])
            ->addForeignKey('kelompok_id', 'kelompok', 'id', ['constraint' => 'fk_dpk_kelompok', 'delete' => 'RESTRICT'])
            ->create();
    }

    public function down(): void
    {
        $this->table('dosen_pembimbing_kelompok')->drop()->save();
        $this->table('anggota_kelompok')->drop()->save();
        $this->table('kelompok')->drop()->save();
    }
}
