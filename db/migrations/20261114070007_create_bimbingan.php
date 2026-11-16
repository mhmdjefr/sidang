<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tabel (grup_7_bimbingan): jadwal_bimbingan, bimbingan, logbook_mahasiswa, persetujuan_pembimbing
 */
final class CreateBimbingan extends AbstractMigration
{
    public function up(): void
    {
        $this->table('bimbingan_mahasiswa', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('id_mahasiswa', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('id_dosen', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['id_mahasiswa', 'id_dosen'], ['name' => 'uq_bimbingan_mahasiswa_dosen', 'unique' => true])
            ->addIndex(['id_dosen'], ['name' => 'idx_bimbingan_mahasiswa_dosen'])
            ->addForeignKey('id_mahasiswa', 'mahasiswa', 'id', ['constraint' => 'fk_bimbingan_mhs_mahasiswa', 'delete' => 'RESTRICT'])
            ->addForeignKey('id_dosen', 'dosen', 'id', ['constraint' => 'fk_bimbingan_mhs_dosen', 'delete' => 'RESTRICT'])
            ->create();             

        $this->table('jadwal_bimbingan', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('dosen_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('tanggal', 'date', ['null' => false])
            ->addColumn('jam_mulai', 'time', ['null' => false])
            ->addColumn('jam_selesai', 'time', ['null' => false])
            ->addColumn('tempat', 'string', ['limit' => 150, 'null' => true])
            ->addColumn('kuota_bimbingan', 'integer', ['signed' => false, 'null' => false, 'default' => '1'])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'tersedia'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['dosen_id', 'tanggal'], ['name' => 'idx_jadwal_bimbingan_dosen_tanggal'])
            ->addForeignKey('dosen_id', 'dosen', 'id', ['constraint' => 'fk_jadwal_bimbingan_dosen', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('bimbingan', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('jadwal_bimbingan_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('tahap', 'string', ['limit' => 10, 'null' => false, 'comment' => 'proposal (sempro) atau skripsi'])
            ->addColumn('status', 'string', ['limit' => 30, 'null' => false, 'default' => 'menunggu', 'comment' => 'Hanya status selesai yang dihitung sebagai syarat sidang'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['jadwal_bimbingan_id', 'mahasiswa_id'], ['name' => 'uq_bimbingan_jadwal_mahasiswa', 'unique' => true])
            ->addIndex(['mahasiswa_id', 'tahap', 'status'], ['name' => 'idx_bimbingan_mahasiswa_tahap'])
            ->addForeignKey('jadwal_bimbingan_id', 'jadwal_bimbingan', 'id', ['constraint' => 'fk_bimbingan_jadwal', 'delete' => 'RESTRICT'])
            ->addForeignKey('mahasiswa_id', 'mahasiswa', 'id', ['constraint' => 'fk_bimbingan_mahasiswa', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('logbook_mahasiswa', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('bimbingan_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('materi_pembahasan', 'text', ['null' => false, 'comment' => 'Sebelumnya bernama pembahasan (ambigu dengan tabel pembahasan)'])
            ->addColumn('capaian', 'text', ['null' => true])
            ->addColumn('waktu_pembuatan', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'menunggu'])
            ->addColumn('catatan_dosen', 'text', ['null' => true])
            ->addColumn('waktu_verifikasi', 'datetime', ['null' => true])
            ->addIndex(['bimbingan_id'], ['name' => 'idx_logbook_bimbingan'])
            ->addForeignKey('bimbingan_id', 'bimbingan', 'id', ['constraint' => 'fk_logbook_bimbingan', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('persetujuan_pembimbing', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('kelompok_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('tahap', 'string', ['limit' => 10, 'null' => false])
            ->addColumn('dosen_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'menunggu'])
            ->addColumn('catatan', 'text', ['null' => true])
            ->addColumn('waktu_keputusan', 'datetime', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['kelompok_id', 'mahasiswa_id', 'tahap'], ['name' => 'uq_persetujuan', 'unique' => true])
            ->addIndex(['mahasiswa_id', 'tahap', 'status'], ['name' => 'idx_persetujuan_mahasiswa'])
            ->addIndex(['dosen_id'], ['name' => 'idx_persetujuan_dosen'])
            ->addForeignKey(['kelompok_id', 'mahasiswa_id'], 'anggota_kelompok', ['kelompok_id', 'mahasiswa_id'], ['constraint' => 'fk_persetujuan_anggota', 'delete' => 'RESTRICT'])
            ->addForeignKey('dosen_id', 'dosen', 'id', ['constraint' => 'fk_persetujuan_dosen', 'delete' => 'RESTRICT'])
            ->create();
    }

    public function down(): void
    {
        $this->table('bimbingan_mahasiswa')->drop()->save();
        $this->table('persetujuan_pembimbing')->drop()->save();
        $this->table('logbook_mahasiswa')->drop()->save();
        $this->table('bimbingan')->drop()->save();
        $this->table('jadwal_bimbingan')->drop()->save();
    }
}
