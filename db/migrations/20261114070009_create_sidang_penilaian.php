<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tabel (grup_9_sidang_penilaian): sidang, penguji_sidang, peserta_sidang, penilaian_sidang, riwayat_penilaian
 */
final class CreateSidangPenilaian extends AbstractMigration
{
    public function up(): void
    {
        $this->table('sidang', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('pendaftaran_sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('kelompok_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('jenis_sidang', 'string', ['limit' => 30, 'null' => false])
            ->addColumn('versi_kriteria_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('periode_akademik_id', 'biginteger', ['signed' => false, 'null' => false, 'comment' => 'Periode TEMPAT sidang berlangsung; menentukan rubrik'])
            ->addColumn('tanggal', 'date', ['null' => false])
            ->addColumn('jam_mulai', 'time', ['null' => false])
            ->addColumn('jam_selesai', 'time', ['null' => false])
            ->addColumn('lokasi', 'string', ['limit' => 150, 'null' => false])
            ->addColumn('status', 'string', ['limit' => 30, 'null' => false, 'default' => 'terjadwal'])
            ->addColumn('waktu_finalisasi', 'datetime', ['null' => true, 'comment' => 'Terisi = nilai terkunci permanen'])
            ->addColumn('difinalisasi_oleh_akun_id', 'biginteger', ['signed' => false, 'null' => true])
            ->addColumn('mode_penjadwalan', 'string', ['limit' => 10, 'null' => false, 'default' => 'manual'])
            ->addColumn('dijadwalkan_oleh_akun_id', 'biginteger', ['signed' => false, 'null' => true, 'comment' => 'NULL jika dijadwalkan otomatis oleh sistem'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['pendaftaran_sidang_id'], ['name' => 'pendaftaran_sidang_id', 'unique' => true])
            ->addIndex(['id', 'kelompok_id'], ['name' => 'uq_sidang_id_kelompok', 'unique' => true])
            ->addIndex(['id', 'versi_kriteria_id'], ['name' => 'uq_sidang_id_versi', 'unique' => true])
            ->addIndex(['tanggal', 'lokasi'], ['name' => 'idx_sidang_tanggal'])
            ->addIndex(['kelompok_id'], ['name' => 'idx_sidang_kelompok'])
            ->addIndex(['versi_kriteria_id', 'jenis_sidang', 'periode_akademik_id'], ['name' => 'idx_sidang_versi'])
            ->addIndex(['periode_akademik_id', 'jenis_sidang'], ['name' => 'idx_sidang_periode'])
            ->addIndex(['difinalisasi_oleh_akun_id'], ['name' => 'idx_sidang_final_akun'])
            ->addIndex(['dijadwalkan_oleh_akun_id'], ['name' => 'idx_sidang_dijadwalkan_akun'])
            ->addIndex(['pendaftaran_sidang_id', 'kelompok_id', 'jenis_sidang'], ['name' => 'fk_sidang_pendaftaran_kelompok'])
            ->addForeignKey('dijadwalkan_oleh_akun_id', 'akun', 'id', ['constraint' => 'fk_sidang_dijadwalkan_akun', 'delete' => 'RESTRICT'])
            ->addForeignKey('difinalisasi_oleh_akun_id', 'akun', 'id', ['constraint' => 'fk_sidang_final_akun', 'delete' => 'RESTRICT'])
            ->addForeignKey(['pendaftaran_sidang_id', 'kelompok_id', 'jenis_sidang'], 'pendaftaran_sidang', ['id', 'kelompok_id', 'jenis_sidang'], ['constraint' => 'fk_sidang_pendaftaran_kelompok', 'delete' => 'RESTRICT'])
            ->addForeignKey(['versi_kriteria_id', 'jenis_sidang', 'periode_akademik_id'], 'versi_kriteria', ['id', 'jenis_sidang', 'periode_akademik_id'], ['constraint' => 'fk_sidang_versi_jenis_periode', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('penguji_sidang', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('dosen_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('peran_penguji', 'string', ['limit' => 30, 'null' => false])
            ->addIndex(['sidang_id', 'dosen_id'], ['name' => 'uq_penguji_sidang_dosen', 'unique' => true])
            ->addIndex(['sidang_id', 'peran_penguji'], ['name' => 'uq_penguji_sidang_peran', 'unique' => true])
            ->addIndex(['id', 'sidang_id'], ['name' => 'uq_penguji_id_sidang', 'unique' => true])
            ->addIndex(['dosen_id'], ['name' => 'idx_penguji_dosen'])
            ->addForeignKey('dosen_id', 'dosen', 'id', ['constraint' => 'fk_penguji_dosen', 'delete' => 'RESTRICT'])
            ->addForeignKey('sidang_id', 'sidang', 'id', ['constraint' => 'fk_penguji_sidang', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('peserta_sidang', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('kelompok_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('nilai_akhir', 'decimal', ['precision' => 5, 'scale' => 2, 'null' => true, 'comment' => 'Snapshot saat finalisasi; hitung ulang lewat v_nilai_peserta'])
            ->addColumn('hasil', 'string', ['limit' => 30, 'null' => true])
            ->addColumn('status_kehadiran', 'string', ['limit' => 20, 'null' => false, 'default' => 'belum_dikonfirmasi'])
            ->addIndex(['sidang_id', 'mahasiswa_id'], ['name' => 'uq_peserta_sidang_mahasiswa', 'unique' => true])
            ->addIndex(['id', 'sidang_id'], ['name' => 'uq_peserta_id_sidang', 'unique' => true])
            ->addIndex(['kelompok_id', 'mahasiswa_id'], ['name' => 'idx_peserta_kelompok_mahasiswa'])
            ->addIndex(['sidang_id', 'kelompok_id'], ['name' => 'fk_peserta_sidang_kelompok'])
            ->addForeignKey(['kelompok_id', 'mahasiswa_id'], 'anggota_kelompok', ['kelompok_id', 'mahasiswa_id'], ['constraint' => 'fk_peserta_anggota_kelompok', 'delete' => 'RESTRICT'])
            ->addForeignKey(['sidang_id', 'kelompok_id'], 'sidang', ['id', 'kelompok_id'], ['constraint' => 'fk_peserta_sidang_kelompok', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('penilaian_sidang', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('peserta_sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('penguji_sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('versi_kriteria_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('kriteria_nilai_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('nilai', 'decimal', ['precision' => 5, 'scale' => 2, 'null' => false])
            ->addColumn('catatan', 'text', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['peserta_sidang_id', 'penguji_sidang_id', 'kriteria_nilai_id'], ['name' => 'uq_penilaian_detail', 'unique' => true])
            ->addIndex(['peserta_sidang_id', 'sidang_id'], ['name' => 'idx_penilaian_peserta_sidang'])
            ->addIndex(['penguji_sidang_id', 'sidang_id'], ['name' => 'idx_penilaian_penguji_sidang'])
            ->addIndex(['sidang_id', 'versi_kriteria_id'], ['name' => 'idx_penilaian_sidang_versi'])
            ->addIndex(['kriteria_nilai_id', 'versi_kriteria_id'], ['name' => 'idx_penilaian_kriteria_versi'])
            ->addForeignKey(['kriteria_nilai_id', 'versi_kriteria_id'], 'kriteria_nilai', ['id', 'versi_kriteria_id'], ['constraint' => 'fk_penilaian_kriteria_versi', 'delete' => 'RESTRICT'])
            ->addForeignKey(['penguji_sidang_id', 'sidang_id'], 'penguji_sidang', ['id', 'sidang_id'], ['constraint' => 'fk_penilaian_penguji_sidang', 'delete' => 'RESTRICT'])
            ->addForeignKey(['peserta_sidang_id', 'sidang_id'], 'peserta_sidang', ['id', 'sidang_id'], ['constraint' => 'fk_penilaian_peserta_sidang', 'delete' => 'RESTRICT'])
            ->addForeignKey(['sidang_id', 'versi_kriteria_id'], 'sidang', ['id', 'versi_kriteria_id'], ['constraint' => 'fk_penilaian_sidang_versi', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('riwayat_penilaian', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('penilaian_sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('aksi', 'string', ['limit' => 10, 'null' => false])
            ->addColumn('peserta_sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('penguji_sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('kriteria_nilai_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('nilai_lama', 'decimal', ['precision' => 5, 'scale' => 2, 'null' => true])
            ->addColumn('nilai_baru', 'decimal', ['precision' => 5, 'scale' => 2, 'null' => true])
            ->addColumn('catatan_lama', 'text', ['null' => true])
            ->addColumn('catatan_baru', 'text', ['null' => true])
            ->addColumn('diubah_oleh_akun_id', 'biginteger', ['signed' => false, 'null' => true])
            ->addColumn('waktu_perubahan', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['penilaian_sidang_id', 'waktu_perubahan'], ['name' => 'idx_riwayat_penilaian'])
            ->addIndex(['peserta_sidang_id'], ['name' => 'idx_riwayat_peserta'])
            ->create();
    }

    public function down(): void
    {
        $this->table('riwayat_penilaian')->drop()->save();
        $this->table('penilaian_sidang')->drop()->save();
        $this->table('peserta_sidang')->drop()->save();
        $this->table('penguji_sidang')->drop()->save();
        $this->table('sidang')->drop()->save();
    }
}
