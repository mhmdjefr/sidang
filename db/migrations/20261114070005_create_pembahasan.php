<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tabel (grup_5_pembahasan): topik, pembahasan, referensi_pembahasan
 */
final class CreatePembahasan extends AbstractMigration
{
    public function up(): void
    {
        $this->table('topik', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('nama', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('deskripsi', 'text', ['null' => true])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'aktif'])
            ->addIndex(['nama'], ['name' => 'nama', 'unique' => true])
            ->create();

        $this->table('topik_dosen', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('topik_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('dosen_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['topik_id', 'dosen_id'], ['name' => 'uq_topik_dosen', 'unique' => true])
            ->addIndex(['dosen_id'], ['name' => 'idx_topik_dosen_dosen'])
            ->addForeignKey('topik_id', 'topik', 'id', ['constraint' => 'fk_topik_dosen_topik', 'delete' => 'CASCADE'])
            ->addForeignKey('dosen_id', 'dosen', 'id', ['constraint' => 'fk_topik_dosen_dosen', 'delete' => 'CASCADE'])
            ->create();

        $this->table('pembahasan', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('topik_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('judul', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('sub_judul', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('abstrak', 'text', ['null' => true])
            ->addColumn('studi_kasus', 'text', ['null' => true])
            ->addColumn('status', 'string', ['limit' => 30, 'null' => false, 'default' => 'draft'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['id', 'mahasiswa_id'], ['name' => 'uq_pembahasan_id_mahasiswa', 'unique' => true])
            ->addIndex(['mahasiswa_id'], ['name' => 'idx_pembahasan_mahasiswa'])
            ->addIndex(['topik_id'], ['name' => 'idx_pembahasan_topik'])
            ->addForeignKey('mahasiswa_id', 'mahasiswa', 'id', ['constraint' => 'fk_pembahasan_mahasiswa', 'delete' => 'RESTRICT'])
            ->addForeignKey('topik_id', 'topik', 'id', ['constraint' => 'fk_pembahasan_topik', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('referensi_pembahasan', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('pembahasan_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('referensi', 'text', ['null' => false])
            ->addColumn('link', 'text', ['null' => false])
            ->addColumn('jenis', 'enum', ['values' => ['nasional', 'internasional'], 'null' => false, 'default' => 'nasional'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['pembahasan_id'], ['name' => 'idx_referensi_pembahasan'])
            ->addForeignKey('pembahasan_id', 'pembahasan', 'id', ['constraint' => 'fk_referensi_pembahasan', 'delete' => 'CASCADE'])
            ->create();
    }

    public function down(): void
    {
        $this->table('referensi_pembahasan')->drop()->save();
        $this->table('pembahasan')->drop()->save();
        $this->table('topik_dosen')->drop()->save();
        $this->table('topik')->drop()->save();
    }
}
