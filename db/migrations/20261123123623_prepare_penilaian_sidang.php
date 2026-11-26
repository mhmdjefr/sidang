<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class PreparePenilaianSidang extends AbstractMigration
{
    public function up(): void
    {
        //pendaftaran
        if ($this->hasTable('pilihan_dosen')) {
            throw new RuntimeException('Tabel pilihan_dosen sudah ada; migrasi ini dibuat untuk skema tanpa tabel tersebut.');
        }

        $this->table('pilihan_dosen', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('pendaftaran_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('dosen_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['pendaftaran_id', 'dosen_id'], ['name' => 'uq_pilihan_dosen_pendaftaran_dosen', 'unique' => true])
            ->addIndex(['dosen_id'], ['name' => 'idx_pilihan_dosen_dosen'])
            ->addForeignKey('pendaftaran_id', 'pendaftaran', 'id', ['constraint' => 'fk_pilihan_dosen_pendaftaran', 'delete' => 'CASCADE'])
            ->addForeignKey('dosen_id', 'dosen', 'id', ['constraint' => 'fk_pilihan_dosen_dosen', 'delete' => 'RESTRICT'])
            ->create();

        $this->execute(
            'INSERT INTO `pilihan_dosen` (`pendaftaran_id`, `dosen_id`) '
            . 'SELECT `id`, `pilihan_dosen_id` FROM `pendaftaran` WHERE `pilihan_dosen_id` IS NOT NULL'
        );

        $this->table('pendaftaran')->dropForeignKey('pilihan_dosen_id')->save();
        $this->table('pendaftaran')->removeIndexByName('idx_pendaftaran_dosen')->save();
        $this->table('pendaftaran')->removeColumn('pilihan_dosen_id')->save();

        //penilaian
        $kriteria = $this->table('kriteria_nilai');
            if (!$kriteria->hasColumn('deskripsi')) {
                $kriteria->addColumn('deskripsi', 'text', ['null' => true, 'after' => 'nama'])->save();
            }
    }

    public function down(): void
    {
        //pendaftaran
        $this->table('pendaftaran')
            ->addColumn('pilihan_dosen_id', 'biginteger', ['signed' => false, 'null' => true, 'after' => 'kelompok_id'])
            ->save();
        $this->table('pendaftaran')
            ->addIndex(['pilihan_dosen_id'], ['name' => 'idx_pendaftaran_dosen'])
            ->addForeignKey('pilihan_dosen_id', 'dosen', 'id', ['constraint' => 'fk_pendaftaran_pilihan_dosen', 'delete' => 'SET NULL'])
            ->save();

        $this->execute(
            'UPDATE `pendaftaran` p '
            . 'JOIN (SELECT `pendaftaran_id`, MIN(`id`) AS `min_id` FROM `pilihan_dosen` GROUP BY `pendaftaran_id`) m '
            . 'ON m.`pendaftaran_id` = p.`id` '
            . 'JOIN `pilihan_dosen` pd ON pd.`id` = m.`min_id` '
            . 'SET p.`pilihan_dosen_id` = pd.`dosen_id`'
        );

        $this->table('pilihan_dosen')->drop()->save();

        //penilaian
        $this->table('kriteria_nilai')
            ->removeColumn('deskripsi')
            ->save();
    }
}
