<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateLogbookHistory extends AbstractMigration
{
    public function up(): void
    {
        $this->table('riwayat_logbook_mahasiswa', [
            'id' => false,
            'primary_key' => ['id'],
            'encoding' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('logbook_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('versi', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('materi_pembahasan', 'text', ['null' => false])
            ->addColumn('capaian', 'text', ['null' => true])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false])
            ->addColumn('catatan_dosen', 'text', ['null' => true])
            ->addColumn('waktu_pembuatan', 'datetime', ['null' => false])
            ->addColumn('waktu_verifikasi', 'datetime', ['null' => true])
            ->addColumn('waktu_diarsipkan', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['logbook_id', 'versi'], ['name' => 'uq_riwayat_logbook_versi', 'unique' => true])
            ->addForeignKey('logbook_id', 'logbook_mahasiswa', 'id', [
                'constraint' => 'fk_riwayat_logbook_mahasiswa',
                'delete' => 'RESTRICT',
            ])
            ->create();
    }

    public function down(): void
    {
        $this->table('riwayat_logbook_mahasiswa')->drop()->save();
    }
}
