<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class SupportMultiPesertaSidang extends AbstractMigration
{
    public function up(): void
    {
        $this->execute('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

        // 1. peserta_sidang: lepas batas satu peserta per sidang
        $this->table('peserta_sidang')
            ->dropForeignKey(['sidang_id', 'kelompok_id', 'mahasiswa_id'])
            ->removeIndexByName('fk_peserta_sidang_mhs')
            ->removeIndexByName('uq_peserta_satu_per_sidang')
            ->save();

        // 2. sidang.mahasiswa_id boleh NULL (sidang dengan banyak peserta)
        $this->table('sidang')
            ->changeColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => true])
            ->save();

        // 3. revisi: tipe 20 -> 50 karakter, catatan boleh NULL
        $this->execute('ALTER TABLE `revisi` MODIFY `tipe` VARCHAR(50) NOT NULL');
        $this->execute('ALTER TABLE `revisi` MODIFY `catatan` TEXT NULL');

        // 4. v_nilai_peserta: proposal = jumlah (nilai x bobot), skripsi = rata-rata tertimbang
        $this->execute(<<<'SQL'
CREATE OR REPLACE SQL SECURITY DEFINER VIEW `v_nilai_peserta` AS
SELECT x.peserta_sidang_id,
       ps.sidang_id,
       ps.mahasiswa_id,
       CASE
           WHEN s.jenis_sidang = 'proposal'
               THEN ROUND(SUM(x.rata_nilai * k.bobot), 2)
           ELSE ROUND(SUM(x.rata_nilai * k.bobot) / SUM(k.bobot), 2)
       END AS nilai_hitung,
       MIN(x.jumlah_penguji) AS jumlah_penguji_min
  FROM (
        SELECT peserta_sidang_id,
               kriteria_nilai_id,
               AVG(nilai) AS rata_nilai,
               COUNT(*) AS jumlah_penguji
          FROM penilaian_sidang
         GROUP BY peserta_sidang_id, kriteria_nilai_id
       ) x
  JOIN kriteria_nilai k ON k.id = x.kriteria_nilai_id
  JOIN peserta_sidang ps ON ps.id = x.peserta_sidang_id
  JOIN sidang s ON s.id = ps.sidang_id
 GROUP BY x.peserta_sidang_id, ps.sidang_id, ps.mahasiswa_id, s.jenis_sidang
SQL);

        // 5. trigger bobot: total 100 hanya dicek untuk proposal
        $this->execute('DROP TRIGGER IF EXISTS `trg_versi_kriteria_bu`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_versi_kriteria_bu` BEFORE UPDATE ON `versi_kriteria` FOR EACH ROW BEGIN
    DECLARE v_total DECIMAL(7,2);

    IF OLD.dikunci = 1 THEN
        IF NEW.dikunci = 0 OR NEW.jenis_sidang <> OLD.jenis_sidang
           OR NEW.periode_akademik_id <> OLD.periode_akademik_id THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Versi kriteria sudah dikunci: buat versi baru untuk perubahan';
        END IF;
    ELSEIF NEW.dikunci = 1 THEN
        -- Total bobot wajib 100 hanya untuk proposal; skripsi tidak dicek
        IF NEW.jenis_sidang = 'proposal' THEN
            SELECT COALESCE(SUM(bobot), 0) INTO v_total
            FROM kriteria_nilai WHERE versi_kriteria_id = OLD.id;
            IF v_total <> 100 THEN
                SIGNAL SQLSTATE '45000'
                  SET MESSAGE_TEXT = 'Total bobot kriteria proposal dalam satu versi harus tepat 100';
            END IF;
        END IF;
        SET NEW.dikunci_pada = NOW();
    END IF;
END
SQL);
    }

    public function down(): void
    {
        $incompatible = $this->fetchRow(<<<'SQL'
SELECT
    (SELECT COUNT(*) FROM sidang WHERE mahasiswa_id IS NULL)
    + (SELECT COUNT(*)
         FROM peserta_sidang ps
         JOIN sidang s ON s.id = ps.sidang_id
        WHERE ps.kelompok_id <> s.kelompok_id
           OR ps.mahasiswa_id <> s.mahasiswa_id)
    + (SELECT COUNT(*)
         FROM (
               SELECT sidang_id
                 FROM peserta_sidang
                GROUP BY sidang_id
               HAVING COUNT(*) > 1
              ) banyak_peserta) AS jumlah
SQL);
        if ((int) $incompatible['jumlah'] > 0) {
            throw new RuntimeException(
                'Skema sidang tunggal peserta tidak dapat dipulihkan selama ada sidang multi-peserta atau mahasiswa_id NULL.'
            );
        }

        $this->execute('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

        // 5. trigger bobot kembali ke versi lama
        $this->execute('DROP TRIGGER IF EXISTS `trg_versi_kriteria_bu`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_versi_kriteria_bu` BEFORE UPDATE ON `versi_kriteria` FOR EACH ROW BEGIN
    DECLARE v_total DECIMAL(7,2);

    IF OLD.dikunci = 1 THEN
        IF NEW.dikunci = 0 OR NEW.jenis_sidang <> OLD.jenis_sidang
           OR NEW.periode_akademik_id <> OLD.periode_akademik_id THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Versi kriteria sudah dikunci: buat versi baru untuk perubahan';
        END IF;
    ELSEIF NEW.dikunci = 1 THEN
        SELECT COALESCE(SUM(bobot), 0) INTO v_total
        FROM kriteria_nilai WHERE versi_kriteria_id = OLD.id;
        IF v_total <> 100 THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Total bobot kriteria dalam satu versi harus tepat 100';
        END IF;
        SET NEW.dikunci_pada = NOW();
    END IF;
END
SQL);

        // 4. view kembali ke rata-rata tertimbang untuk semua jenis sidang
        $this->execute(<<<'SQL'
CREATE OR REPLACE SQL SECURITY DEFINER VIEW `v_nilai_peserta` AS
SELECT x.peserta_sidang_id,
       ps.sidang_id,
       ps.mahasiswa_id,
       ROUND(SUM(x.rata_nilai * k.bobot) / SUM(k.bobot), 2) AS nilai_hitung,
       MIN(x.jumlah_penguji) AS jumlah_penguji_min
  FROM (
        SELECT peserta_sidang_id,
               kriteria_nilai_id,
               AVG(nilai) AS rata_nilai,
               COUNT(*) AS jumlah_penguji
          FROM penilaian_sidang
         GROUP BY peserta_sidang_id, kriteria_nilai_id
       ) x
  JOIN kriteria_nilai k ON k.id = x.kriteria_nilai_id
  JOIN peserta_sidang ps ON ps.id = x.peserta_sidang_id
 GROUP BY x.peserta_sidang_id, ps.sidang_id, ps.mahasiswa_id
SQL);

        // 3. revisi: catatan kembali wajib (NULL diisi string kosong), tipe kembali 20 karakter
        //    (gagal bila ada tipe lebih panjang dari 20 karakter)
        $this->execute("UPDATE `revisi` SET `catatan` = '' WHERE `catatan` IS NULL");
        $this->execute('ALTER TABLE `revisi` MODIFY `catatan` TEXT NOT NULL');
        $this->execute("UPDATE `revisi` SET `tipe` = '' WHERE CHAR_LENGTH(`tipe`) > 20");
        $this->execute('ALTER TABLE `revisi` MODIFY `tipe` VARCHAR(20) NOT NULL');

        // 2. sidang.mahasiswa_id wajib lagi
        $this->table('sidang')
            ->changeColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => false])
            ->save();

        // 1. peserta_sidang: satu peserta per sidang
        $this->table('peserta_sidang')
            ->addIndex(['sidang_id'], ['name' => 'uq_peserta_satu_per_sidang', 'unique' => true])
            ->addIndex(
                ['sidang_id', 'kelompok_id', 'mahasiswa_id'],
                ['name' => 'fk_peserta_sidang_mhs']
            )
            ->addForeignKey(
                ['sidang_id', 'kelompok_id', 'mahasiswa_id'],
                'sidang',
                ['id', 'kelompok_id', 'mahasiswa_id'],
                ['constraint' => 'fk_peserta_sidang_mhs', 'delete' => 'RESTRICT']
            )
            ->save();
    }
}