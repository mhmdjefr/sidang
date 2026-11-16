<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tabel (grup_6_pendaftaran): pendaftaran, pendaftaran_pembahasan, pendaftaran_sidang
 */
final class CreatePendaftaran extends AbstractMigration
{
    public function up(): void
    {
        $this->table('pilihan_dosen', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('id_dosen_pertama', 'biginteger', ['signed' => false, 'null' => true])
            ->addColumn('id_dosen_kedua', 'biginteger', ['signed' => false, 'null' => true])
            ->addColumn('id_dosen_ketiga', 'biginteger', ['signed' => false, 'null' => true])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])    
            ->addIndex(['id_dosen_pertama'], ['name' => 'idx_pilihan_dosen_pertama'])
            ->addIndex(['id_dosen_kedua'], ['name' => 'idx_pilihan_dosen_kedua'])
            ->addIndex(['id_dosen_ketiga'], ['name' => 'idx_pilihan_dosen_ketiga'])    
            ->addForeignKey('id_dosen_pertama', 'dosen', 'id', ['constraint' => 'fk_pilihan_dosen_pertama', 'delete' => 'SET NULL'])
            ->addForeignKey('id_dosen_kedua', 'dosen', 'id', ['constraint' => 'fk_pilihan_dosen_kedua', 'delete' => 'SET NULL'])
            ->addForeignKey('id_dosen_ketiga', 'dosen', 'id', ['constraint' => 'fk_pilihan_dosen_ketiga', 'delete' => 'SET NULL'])
            ->create();

        $this->table('pendaftaran', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('kelompok_id', 'biginteger', ['signed' => false, 'null' => true])
            ->addColumn('pilihan_dosen_id', 'biginteger', ['signed' => false, 'null' => true])            
            ->addColumn('status', 'string', ['limit' => 30, 'null' => false, 'default' => 'draft'])
            ->addColumn('catatan_admin', 'text', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['kelompok_id'], ['name' => 'kelompok_id', 'unique' => true])
            ->addIndex(['id', 'kelompok_id'], ['name' => 'uq_pendaftaran_id_kelompok', 'unique' => true])
            ->addIndex(['pilihan_dosen_id'], ['name' => 'idx_pendaftaran_dosen'])
            ->addForeignKey('kelompok_id', 'kelompok', 'id', ['constraint' => 'fk_pendaftaran_kelompok', 'delete' => 'RESTRICT'])
            ->addForeignKey('pilihan_dosen_id', 'pilihan_dosen', 'id', ['constraint' => 'fk_pendaftaran_pilihan_dosen', 'delete' => 'SET NULL'])
            ->create();
        
        $this->table('pendaftaran_pembahasan', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('pendaftaran_id', 'biginteger', ['signed' => false, 'null' => false])            
            ->addColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('pembahasan_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('tanggal_pengajuan', 'datetime', ['null' => true])
            ->addIndex(['pendaftaran_id', 'mahasiswa_id'], ['name' => 'uq_pendaftaran_mahasiswa', 'unique' => true])
            ->addIndex(['pendaftaran_id', 'pembahasan_id'], ['name' => 'uq_pendaftaran_pembahasan', 'unique' => true])            
            ->addIndex(['pembahasan_id', 'mahasiswa_id'], ['name' => 'idx_pp_pembahasan'])                        
            ->addForeignKey(['pembahasan_id', 'mahasiswa_id'], 'pembahasan', ['id', 'mahasiswa_id'], ['constraint' => 'fk_pp_pembahasan_pemilik', 'delete' => 'RESTRICT'])            
            ->create();

        $this->table('pendaftaran_sidang', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('pendaftaran_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('kelompok_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('jenis_sidang', 'string', ['limit' => 30, 'null' => false])
            ->addColumn('percobaan_ke', 'tinyinteger', ['signed' => false, 'null' => false, 'default' => '1'])
            ->addColumn('tanggal_pengajuan', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('status', 'string', ['limit' => 30, 'null' => false, 'default' => 'diajukan'])
            ->addColumn('catatan_admin', 'text', ['null' => true])
            ->addIndex(['pendaftaran_id', 'jenis_sidang', 'percobaan_ke'], ['name' => 'uq_pendaftaran_sidang_percobaan', 'unique' => true])
            ->addIndex(['id', 'kelompok_id', 'jenis_sidang'], ['name' => 'uq_ps_id_kelompok_jenis', 'unique' => true])
            ->addIndex(['kelompok_id'], ['name' => 'idx_ps_kelompok'])
            ->addIndex(['pendaftaran_id', 'kelompok_id'], ['name' => 'fk_ps_pendaftaran_kelompok'])
            ->addForeignKey(['pendaftaran_id', 'kelompok_id'], 'pendaftaran', ['id', 'kelompok_id'], ['constraint' => 'fk_ps_pendaftaran_kelompok', 'delete' => 'RESTRICT'])
            ->create();

    }

    public function down(): void
    {
        $this->table('pendaftaran_sidang')->drop()->save();
        $this->table('pendaftaran_pembahasan')->drop()->save();
        $this->table('pendaftaran')->drop()->save();
        $this->table('pilihan_dosen')->drop()->save();
    }
}
