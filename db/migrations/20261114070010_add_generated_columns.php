<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * TIDAK DIDUKUNG API Phinx: kolom generated (VIRTUAL) beserta unique index di atasnya.
 * Tabel: anggota_kelompok, dosen_pembimbing_kelompok, versi_kriteria
 */
final class AddGeneratedColumns extends AbstractMigration
{
    public function up(): void
    {
        foreach ([
            ['anggota_kelompok', 'ketua_aktif_key', 'uq_satu_ketua_aktif'],
            ['anggota_kelompok', 'mahasiswa_aktif_key', 'uq_satu_kelompok_aktif_per_periode'],
            ['dosen_pembimbing_kelompok', 'aktif_key', 'uq_dpk_satu_aktif'],
            ['versi_kriteria', 'aktif_key', 'uq_versi_satu_aktif'],
        ] as [$tableName, $columnName, $indexName]) {
            $table = $this->table($tableName);
            if ($table->hasIndexByName($indexName)) {
                $this->execute("ALTER TABLE `{$tableName}` DROP INDEX `{$indexName}`");
            }
            if ($table->hasColumn($columnName)) {
                $this->execute("ALTER TABLE `{$tableName}` DROP COLUMN `{$columnName}`");
            }
        }

        $this->execute(<<<'SQL'
ALTER TABLE `anggota_kelompok` ADD COLUMN `ketua_aktif_key` bigint UNSIGNED GENERATED ALWAYS AS ((case when ((`peran` = _utf8mb4'ketua') and (`status_konfirmasi` in (_utf8mb4'menunggu',_utf8mb4'disetujui'))) then `kelompok_id` end)) VIRTUAL AFTER `waktu_konfirmasi`
SQL);

        $this->execute(<<<'SQL'
ALTER TABLE `anggota_kelompok` ADD COLUMN `mahasiswa_aktif_key` bigint UNSIGNED GENERATED ALWAYS AS ((case when (`status_konfirmasi` in (_utf8mb4'menunggu',_utf8mb4'disetujui')) then `mahasiswa_id` end)) VIRTUAL AFTER `waktu_konfirmasi`
SQL);

        $this->execute(<<<'SQL'
ALTER TABLE `anggota_kelompok` ADD UNIQUE KEY `uq_satu_ketua_aktif` (`ketua_aktif_key`)
SQL);

        $this->execute(<<<'SQL'
ALTER TABLE `anggota_kelompok` ADD UNIQUE KEY `uq_satu_kelompok_aktif_per_periode` (`periode_akademik_id`,`mahasiswa_aktif_key`)
SQL);

        $this->execute(<<<'SQL'
ALTER TABLE `dosen_pembimbing_kelompok` ADD COLUMN `aktif_key` bigint UNSIGNED GENERATED ALWAYS AS ((case when (`status` = _utf8mb4'aktif') then `kelompok_id` end)) VIRTUAL AFTER `status`
SQL);

        $this->execute(<<<'SQL'
ALTER TABLE `dosen_pembimbing_kelompok` ADD UNIQUE KEY `uq_dpk_satu_aktif` (`aktif_key`)
SQL);

        $this->execute(<<<'SQL'
ALTER TABLE `versi_kriteria` ADD COLUMN `aktif_key` varchar(40) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS ((case when (`status` = _utf8mb4'aktif') then concat(`periode_akademik_id`,_utf8mb4'-',`jenis_sidang`) end)) VIRTUAL AFTER `created_at`
SQL);

        $this->execute(<<<'SQL'
ALTER TABLE `versi_kriteria` ADD UNIQUE KEY `uq_versi_satu_aktif` (`aktif_key`)
SQL);
    }

    public function down(): void
    {
        $this->execute('ALTER TABLE `versi_kriteria` DROP INDEX `uq_versi_satu_aktif`');
        $this->execute('ALTER TABLE `versi_kriteria` DROP COLUMN `aktif_key`');
        $this->execute('ALTER TABLE `dosen_pembimbing_kelompok` DROP INDEX `uq_dpk_satu_aktif`');
        $this->execute('ALTER TABLE `dosen_pembimbing_kelompok` DROP COLUMN `aktif_key`');
        $this->execute('ALTER TABLE `anggota_kelompok` DROP INDEX `uq_satu_kelompok_aktif_per_periode`');
        $this->execute('ALTER TABLE `anggota_kelompok` DROP INDEX `uq_satu_ketua_aktif`');
        $this->execute('ALTER TABLE `anggota_kelompok` DROP COLUMN `mahasiswa_aktif_key`');
        $this->execute('ALTER TABLE `anggota_kelompok` DROP COLUMN `ketua_aktif_key`');
    }
}
