<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class FinalisasiKomite extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
ALTER TABLE `kelompok`
    ADD COLUMN `jenis_penelitian` VARCHAR(12) NOT NULL DEFAULT 'kelompok'
    AFTER `nama_kelompok`
SQL);

        $this->table('sidang')
            ->changeColumn('kelompok_id', 'biginteger', ['signed' => false, 'null' => true])
            ->update();

        $this->table('peserta_sidang')
            ->changeColumn('kelompok_id', 'biginteger', ['signed' => false, 'null' => true])
            ->addIndex(['mahasiswa_id'], ['name' => 'idx_peserta_sidang_mahasiswa'])
            ->addForeignKey('mahasiswa_id', 'mahasiswa', 'id', [
                'constraint' => 'fk_peserta_sidang_mahasiswa',
                'delete' => 'RESTRICT',
            ])
            ->update();

        $this->replaceFaktaPenilaianView(true);

        $this->execute('DROP TRIGGER IF EXISTS `trg_sidang_ai`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_pendaftaran_bi`');
    }

    public function down(): void
    {
        $nullGroups = $this->fetchRow(<<<'SQL'
SELECT
    (SELECT COUNT(*) FROM `sidang` WHERE `kelompok_id` IS NULL)
    + (SELECT COUNT(*) FROM `peserta_sidang` WHERE `kelompok_id` IS NULL)
    AS `jumlah`
SQL);

        if ((int) ($nullGroups['jumlah'] ?? 0) > 0) {
            throw new RuntimeException(
                'Rollback ditolak: isi kelompok_id pada sidang dan peserta_sidang yang masih NULL terlebih dahulu.'
            );
        }

        $this->table('peserta_sidang')
            ->dropForeignKey('mahasiswa_id')
            ->removeIndexByName('idx_peserta_sidang_mahasiswa')
            ->update();

        $this->table('sidang')
            ->changeColumn('kelompok_id', 'biginteger', ['signed' => false, 'null' => false])
            ->update();

        $this->table('peserta_sidang')
            ->changeColumn('kelompok_id', 'biginteger', ['signed' => false, 'null' => false])
            ->update();

        $this->replaceFaktaPenilaianView(false);

        $this->execute('DROP TRIGGER IF EXISTS `trg_sidang_ai`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_sidang_ai` AFTER INSERT ON `sidang` FOR EACH ROW BEGIN
    UPDATE versi_kriteria SET dikunci = 1
    WHERE id = NEW.versi_kriteria_id AND dikunci = 0;
END
SQL);

        $this->execute('DROP TRIGGER IF EXISTS `trg_pendaftaran_bi`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_pendaftaran_bi` BEFORE INSERT ON `pendaftaran` FOR EACH ROW BEGIN
    IF NEW.status NOT IN ('draft', 'menunggu_konfirmasi') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pendaftaran baru harus dimulai dari draft';
    END IF;
END
SQL);

        $this->execute('ALTER TABLE `kelompok` DROP COLUMN `jenis_penelitian`');
    }

    private function replaceFaktaPenilaianView(bool $allowNullGroup): void
    {
        $groupJoin = $allowNullGroup
            ? 'LEFT JOIN `kelompok` `kel` ON `kel`.`id` = `s`.`kelompok_id`'
            : 'JOIN `kelompok` `kel` ON `kel`.`id` = `s`.`kelompok_id`';

        $this->execute(<<<SQL
CREATE OR REPLACE SQL SECURITY DEFINER VIEW `v_fakta_penilaian` AS
SELECT `pa`.`id` AS `periode_id`,
       `pa`.`tahun_ajaran` AS `tahun_ajaran`,
       `pa`.`semester` AS `semester`,
       `s`.`id` AS `sidang_id`,
       `s`.`jenis_sidang` AS `jenis_sidang`,
       `s`.`tanggal` AS `tanggal_sidang`,
       `kel`.`id` AS `kelompok_id`,
       `kel`.`nama_kelompok` AS `nama_kelompok`,
       `kel`.`periode_akademik_id` AS `periode_kelompok_id`,
       `m`.`id` AS `mahasiswa_id`,
       `m`.`nim` AS `nim`,
       `m`.`angkatan` AS `angkatan`,
       `pr`.`nama` AS `program_studi`,
       `j`.`nama` AS `jurusan`,
       `d`.`id` AS `dosen_penguji_id`,
       `pj`.`peran_penguji` AS `peran_penguji`,
       `kn`.`id` AS `kriteria_id`,
       `kn`.`nama` AS `kriteria`,
       `kn`.`bobot` AS `bobot`,
       `pn`.`nilai` AS `nilai`
  FROM `penilaian_sidang` `pn`
  JOIN `peserta_sidang` `p` ON `p`.`id` = `pn`.`peserta_sidang_id`
  JOIN `sidang` `s` ON `s`.`id` = `pn`.`sidang_id`
  $groupJoin
  JOIN `periode_akademik` `pa` ON `pa`.`id` = `s`.`periode_akademik_id`
  JOIN `mahasiswa` `m` ON `m`.`id` = `p`.`mahasiswa_id`
  JOIN `program_studi` `pr` ON `pr`.`id` = `m`.`program_studi_id`
  JOIN `jurusan` `j` ON `j`.`id` = `pr`.`jurusan_id`
  JOIN `penguji_sidang` `pj` ON `pj`.`id` = `pn`.`penguji_sidang_id`
  JOIN `dosen` `d` ON `d`.`id` = `pj`.`dosen_id`
  JOIN `kriteria_nilai` `kn` ON `kn`.`id` = `pn`.`kriteria_nilai_id`
SQL);
    }
}