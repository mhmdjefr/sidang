<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tabel (grup_3_master_akademik): periode_akademik, jurusan, program_studi, kelas, aturan_tahap, aturan_kompen, jadwal_kegiatan
 */
final class CreateMasterAkademik extends AbstractMigration
{
    public function up(): void
    {
        $this->table('periode_akademik', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('tahun_ajaran', 'string', ['limit' => 9, 'null' => false, 'comment' => 'Contoh: 2026/2027'])
            ->addColumn('semester', 'string', ['limit' => 10, 'null' => false])
            ->addColumn('tanggal_mulai', 'date', ['null' => false])
            ->addColumn('tanggal_selesai', 'date', ['null' => false])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'direncanakan'])
            ->addIndex(['tahun_ajaran', 'semester'], ['name' => 'uq_periode', 'unique' => true])
            ->create();

        $this->table('jurusan', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('kode', 'string', ['limit' => 20, 'null' => false])
            ->addColumn('nama', 'string', ['limit' => 120, 'null' => false])
            ->addIndex(['kode'], ['name' => 'kode', 'unique' => true])
            ->addIndex(['nama'], ['name' => 'nama', 'unique' => true])
            ->create();

        $this->table('program_studi', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('jurusan_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('kode', 'string', ['limit' => 20, 'null' => false])
            ->addColumn('nama', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('jenjang', 'string', ['limit' => 10, 'null' => false, 'default' => 'D4'])
            ->addIndex(['kode'], ['name' => 'kode', 'unique' => true])
            ->addIndex(['jurusan_id', 'nama'], ['name' => 'uq_prodi_jurusan_nama', 'unique' => true])
            ->addForeignKey('jurusan_id', 'jurusan', 'id', ['constraint' => 'fk_prodi_jurusan', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('kelas', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('program_studi_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('nama', 'string', ['limit' => 30, 'null' => false])
            ->addIndex(['program_studi_id', 'nama'], ['name' => 'uq_kelas_prodi_nama', 'unique' => true])
            ->addIndex(['id', 'program_studi_id'], ['name' => 'uq_kelas_id_prodi', 'unique' => true])
            ->addForeignKey('program_studi_id', 'program_studi', 'id', ['constraint' => 'fk_kelas_prodi', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('aturan_tahap', ['id' => false, 'primary_key' => ['tahap'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('tahap', 'string', ['limit' => 10, 'null' => false])
            ->addColumn('minimal_bimbingan', 'tinyinteger', ['signed' => false, 'null' => false])
            ->addColumn('jeda_bulan_setelah_proposal', 'tinyinteger', ['signed' => false, 'null' => true])
            ->create();

        $this->table('aturan_kompen', ['id' => false, 'primary_key' => ['periode_akademik_id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('periode_akademik_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('batas_waktu', 'date', ['null' => false])
            ->addColumn('satuan_hari', 'smallinteger', ['signed' => false, 'null' => false, 'default' => '1'])
            ->addColumn('kompen_per_satuan', 'decimal', ['precision' => 6, 'scale' => 2, 'null' => false, 'default' => '1.00'])
            ->addForeignKey('periode_akademik_id', 'periode_akademik', 'id', ['constraint' => 'fk_aturan_kompen_periode', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('jadwal_kegiatan', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('periode_akademik_id', 'biginteger', ['signed' => false, 'null' => true])
            ->addColumn('nama', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('deskripsi', 'text', ['null' => true])
            ->addColumn('jenis_kegiatan', 'string', ['limit' => 50, 'null' => false, 'default' => 'lainnya'])
            ->addColumn('tanggal_mulai', 'datetime', ['null' => false])
            ->addColumn('tanggal_selesai', 'datetime', ['null' => false])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'aktif'])
            ->addIndex(['periode_akademik_id'], ['name' => 'idx_jadwal_kegiatan_periode'])
            ->addForeignKey('periode_akademik_id', 'periode_akademik', 'id', ['constraint' => 'fk_jadwal_kegiatan_periode', 'delete' => 'RESTRICT'])
            ->create();
    }

    public function down(): void
    {
        $this->table('jadwal_kegiatan')->drop()->save();
        $this->table('aturan_kompen')->drop()->save();
        $this->table('aturan_tahap')->drop()->save();
        $this->table('kelas')->drop()->save();
        $this->table('program_studi')->drop()->save();
        $this->table('jurusan')->drop()->save();
        $this->table('periode_akademik')->drop()->save();
    }
}
