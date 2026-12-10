<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tabel (grup_2_profil_pengguna): mahasiswa, data_pribadi_mahasiswa, orang_tua, orang_tua_mahasiswa, dosen, komite
 */
final class CreateProfilPengguna extends AbstractMigration
{
    public function up(): void
    {
        $this->table('mahasiswa', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('akun_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('tipe_profil', 'string', ['limit' => 20, 'null' => false, 'default' => 'mahasiswa'])
            ->addColumn('nim', 'string', ['limit' => 25, 'null' => false])
            ->addColumn('nama', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('program_studi_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('kelas_id', 'biginteger', ['signed' => false, 'null' => true])
            ->addColumn('angkatan', 'smallinteger', ['signed' => false, 'null' => true])
            ->addColumn('status_mahasiswa', 'string', ['limit' => 30, 'null' => false, 'default' => 'aktif'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['akun_id'], ['name' => 'akun_id', 'unique' => true])
            ->addIndex(['nim'], ['name' => 'nim', 'unique' => true])
            ->addIndex(['program_studi_id'], ['name' => 'idx_mahasiswa_prodi'])
            ->addIndex(['kelas_id', 'program_studi_id'], ['name' => 'idx_mahasiswa_kelas'])
            ->addIndex(['akun_id', 'tipe_profil'], ['name' => 'fk_mahasiswa_akun'])
            ->addForeignKey(['akun_id', 'tipe_profil'], 'akun', ['id', 'tipe_profil'], ['constraint' => 'fk_mahasiswa_akun', 'delete' => 'RESTRICT'])
            ->addForeignKey(['kelas_id', 'program_studi_id'], 'kelas', ['id', 'program_studi_id'], ['constraint' => 'fk_mahasiswa_kelas_prodi', 'delete' => 'RESTRICT'])
            ->addForeignKey('program_studi_id', 'program_studi', 'id', ['constraint' => 'fk_mahasiswa_prodi', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('data_pribadi_mahasiswa', ['id' => false, 'primary_key' => ['mahasiswa_id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('alamat', 'text', ['null' => true])
            ->addColumn('nomor_telepon', 'string', ['limit' => 25, 'null' => true])
            ->addColumn('tanggal_lahir', 'date', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('mahasiswa_id', 'mahasiswa', 'id', ['constraint' => 'fk_dpm_mahasiswa', 'delete' => 'CASCADE'])
            ->create();

        $this->table('orang_tua', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('nama', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('no_telepon', 'string', ['limit' => 25, 'null' => true])
            ->addColumn('alamat', 'text', ['null' => true])
            ->create();

        $this->table('orang_tua_mahasiswa', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('orang_tua_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('hubungan', 'string', ['limit' => 30, 'null' => false])
            ->addColumn('is_wali_utama', 'boolean', ['null' => false, 'default' => '0'])
            ->addIndex(['mahasiswa_id', 'orang_tua_id'], ['name' => 'uq_orang_tua_mahasiswa', 'unique' => true])
            ->addIndex(['orang_tua_id'], ['name' => 'idx_otm_orang_tua'])
            ->addForeignKey('mahasiswa_id', 'mahasiswa', 'id', ['constraint' => 'fk_otm_mahasiswa', 'delete' => 'CASCADE'])
            ->addForeignKey('orang_tua_id', 'orang_tua', 'id', ['constraint' => 'fk_otm_orang_tua', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('dosen', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('akun_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('tipe_profil', 'string', ['limit' => 20, 'null' => false, 'default' => 'dosen'])
            ->addColumn('nip', 'string', ['limit' => 30, 'null' => false])
            ->addColumn('nama', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['akun_id'], ['name' => 'akun_id', 'unique' => true])
            ->addIndex(['nip'], ['name' => 'nip', 'unique' => true])
            ->addIndex(['akun_id', 'tipe_profil'], ['name' => 'fk_dosen_akun'])
            ->addForeignKey(['akun_id', 'tipe_profil'], 'akun', ['id', 'tipe_profil'], ['constraint' => 'fk_dosen_akun', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('komite', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('akun_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('tipe_profil', 'string', ['limit' => 20, 'null' => false, 'default' => 'komite'])
            ->addColumn('nip', 'string', ['limit' => 30, 'null' => true])
            ->addColumn('nama', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['akun_id'], ['name' => 'akun_id', 'unique' => true])
            ->addIndex(['nip'], ['name' => 'nip', 'unique' => true])
            ->addIndex(['akun_id', 'tipe_profil'], ['name' => 'fk_komite_akun'])
            ->addForeignKey(['akun_id', 'tipe_profil'], 'akun', ['id', 'tipe_profil'], ['constraint' => 'fk_komite_akun', 'delete' => 'RESTRICT'])
            ->create();
    }

    public function down(): void
    {
        $this->table('komite')->drop()->save();
        $this->table('dosen')->drop()->save();
        $this->table('orang_tua_mahasiswa')->drop()->save();
        $this->table('orang_tua')->drop()->save();
        $this->table('data_pribadi_mahasiswa')->drop()->save();
        $this->table('mahasiswa')->drop()->save();
    }
}
