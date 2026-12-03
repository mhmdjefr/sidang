<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddMahasiswaIdToPilihanDosen extends AbstractMigration
{
    public function up(): void
    {
        $table = $this->table('pilihan_dosen');

        if (!$table->hasColumn('mahasiswa_id')) {
            $table->addColumn('mahasiswa_id', 'biginteger', [
                'signed' => false,
                'null'   => true,
                'after'  => 'pendaftaran_id',
            ])->update();

            // Backfill baris lama dari ketua / pemilik pertama di pendaftaran_pembahasan
            $this->execute(<<<'SQL'
UPDATE `pilihan_dosen` pd
JOIN (
    SELECT `pendaftaran_id`, MIN(`mahasiswa_id`) AS `mahasiswa_id`
    FROM `pendaftaran_pembahasan`
    GROUP BY `pendaftaran_id`
) pp ON pp.`pendaftaran_id` = pd.`pendaftaran_id`
SET pd.`mahasiswa_id` = pp.`mahasiswa_id`
WHERE pd.`mahasiswa_id` IS NULL
SQL);
        }

        if (!$table->hasIndex(['pendaftaran_id', 'mahasiswa_id', 'dosen_id'])) {
            $table->addIndex(['pendaftaran_id', 'mahasiswa_id', 'dosen_id'], [
                'name'   => 'uq_pilihan_dosen_pendaftaran_mhs_dosen',
                'unique' => true,
            ])->update();
        }

        if ($table->hasIndex(['pendaftaran_id', 'dosen_id'])) {
            $table->removeIndex(['pendaftaran_id', 'dosen_id'])->update();
        }

        if (!$table->hasIndex(['mahasiswa_id'])) {
            $table->addIndex(['mahasiswa_id'], [
                'name' => 'idx_pilihan_dosen_mahasiswa',
            ])->update();
        }

        if (!$table->hasForeignKey('mahasiswa_id')) {
            $table->addForeignKey('mahasiswa_id', 'mahasiswa', 'id', [
                'constraint' => 'fk_pilihan_dosen_mahasiswa',
                'delete'     => 'CASCADE',
            ])->update();
        }
    }

    public function down(): void
    {
        $table = $this->table('pilihan_dosen');

        if ($table->hasForeignKey('mahasiswa_id')) {
            $table->dropForeignKey('mahasiswa_id')->update();
        }
        if (!$table->hasIndex(['pendaftaran_id', 'dosen_id'])) {
            $table->addIndex(['pendaftaran_id', 'dosen_id'], [
                'name'   => 'uq_pilihan_dosen_pendaftaran_dosen',
                'unique' => true,
            ])->update();
        }
        if ($table->hasIndex(['pendaftaran_id', 'mahasiswa_id', 'dosen_id'])) {
            $table->removeIndex(['pendaftaran_id', 'mahasiswa_id', 'dosen_id'])->update();
        }
        if ($table->hasColumn('mahasiswa_id')) {
            $table->removeColumn('mahasiswa_id')->update();
        }
    }
}
