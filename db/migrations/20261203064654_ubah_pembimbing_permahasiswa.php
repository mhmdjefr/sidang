<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Pembimbing berbasis MAHASISWA (bukan kelompok) + penyesuaian master data.
 *
 *  1. DROP  dosen_pembimbing_kelompok  (data disalin ke bimbingan_mahasiswa)
 *  2. dosen.kuota_bimbingan
 *  3. CREATE bimbingan_mahasiswa (id, mahasiswa_id, dosen_id, + kolom pendukung)
 *  4. anggota_kelompok.peran (+ ketua_aktif_key / uq_satu_ketua_aktif) dan kelompok.jenis_penelitian dihapus
 *  5. persetujuan_pembimbing.kelompok_id dihapus (unik per mahasiswa + tahap)
 *  6. kriteria_nilai.peran
 *  7. mahasiswa.semester (NOT NULL)
 *  8. CREATE ruang (master akademik)
 *  9. Fungsi / view / trigger yang terdampak disesuaikan
 *
 * Catatan: DDL MySQL tidak atomik. Bila gagal di tengah jalan, perbaiki penyebabnya
 * lalu pulihkan dari backup (atau jalankan down() secara manual bagian yang sudah terjadi).
 */
final class UbahPembimbingPermahasiswa extends AbstractMigration
{
    public function up(): void
    {
        $this->execute('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

        // ---- Pra-cek: unik baru persetujuan_pembimbing (mahasiswa_id, tahap) ----
        $dup = $this->fetchRow(
            'SELECT COUNT(*) AS n FROM (SELECT 1 FROM persetujuan_pembimbing
             GROUP BY mahasiswa_id, tahap HAVING COUNT(*) > 1) x'
        );
        if ((int) ($dup['n'] ?? 0) > 0) {
            throw new RuntimeException(
                'Ada mahasiswa dengan lebih dari satu persetujuan_pembimbing untuk tahap yang sama '
                . '(beda kelompok). Rapikan datanya dulu sebelum menjalankan migrasi ini.'
            );
        }

        // ---- 1. Lepas objek yang bergantung pada kolom/tabel yang akan berubah ----
        $this->execute('DROP TRIGGER IF EXISTS `trg_dpk_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_dpk_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_anggota_kelompok_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_anggota_kelompok_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_kelompok_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_pendaftaran_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_persetujuan_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_persetujuan_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_bimbingan_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_peserta_sidang_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bu`');
        $this->execute('DROP VIEW IF EXISTS `v_ketua_kelompok`');
        $this->execute('DROP VIEW IF EXISTS `v_kesiapan_sidang`');
        $this->execute('DROP VIEW IF EXISTS `v_kompen_skripsi`');
        $this->execute('DROP VIEW IF EXISTS `v_fakta_penilaian`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_pendaftaran_sidang_bi`');
        $this->execute('DROP PROCEDURE IF EXISTS `sp_buka_pendaftaran_skripsi`');

        // ---- 2. Tabel & kolom baru ----
        $this->execute(<<<'SQL'
CREATE TABLE `ruang` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gedung` VARCHAR(100) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `kode` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ruang_kode` (`kode`),
  UNIQUE KEY `uq_ruang_gedung_nama` (`gedung`, `nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute('ALTER TABLE `dosen` ADD COLUMN `kuota_bimbingan` SMALLINT UNSIGNED NOT NULL DEFAULT 10 AFTER `nama`');
        $this->execute('ALTER TABLE `mahasiswa` ADD COLUMN `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER `angkatan`');
        $this->execute('ALTER TABLE `kriteria_nilai` ADD COLUMN `peran` VARCHAR(30) NULL AFTER `deskripsi`');
        $this->execute(<<<'SQL'
CREATE TABLE `bimbingan_mahasiswa` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `mahasiswa_id` BIGINT UNSIGNED NOT NULL,
  `dosen_id` BIGINT UNSIGNED NOT NULL,  
  `status` VARCHAR(20) NOT NULL DEFAULT 'aktif',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `aktif_key` BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `status` = 'aktif' THEN `mahasiswa_id` END) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bimbingan_mhs_satu_aktif` (`aktif_key`),
  KEY `idx_bimbingan_mhs_mahasiswa_status` (`mahasiswa_id`, `status`),
  KEY `idx_bimbingan_mhs_dosen_status` (`dosen_id`, `status`),
  CONSTRAINT `fk_bimbingan_mhs_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`),
  CONSTRAINT `fk_bimbingan_mhs_dosen` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        // ---- 3. Salin data pembimbing kelompok -> pembimbing per mahasiswa ----
        // Bila satu mahasiswa punya >1 pembimbing 'aktif' (mis. lintas periode), hanya yang terbaru
        // tetap 'aktif'; sisanya menjadi 'selesai'.
        $this->execute(<<<'SQL'
INSERT INTO `bimbingan_mahasiswa` (`mahasiswa_id`, `dosen_id`, `status`)
SELECT x.mahasiswa_id, x.dosen_id,
       CASE WHEN x.status = 'aktif' AND x.rn > 1 THEN 'selesai' ELSE x.status END
FROM (
    SELECT ak.mahasiswa_id, d.dosen_id, d.status,
           ROW_NUMBER() OVER (PARTITION BY ak.mahasiswa_id, d.status
                              ORDER BY  d.id DESC) AS rn
    FROM `dosen_pembimbing_kelompok` d
    JOIN `anggota_kelompok` ak ON ak.kelompok_id = d.kelompok_id AND ak.status_konfirmasi = 'disetujui'
) x
ORDER BY x.mahasiswa_id, x.dosen_id
SQL);

        // ---- 4. persetujuan_pembimbing: buang kelompok_id ----
        $this->execute('ALTER TABLE `persetujuan_pembimbing` DROP FOREIGN KEY `fk_persetujuan_anggota`');
        $this->execute('ALTER TABLE `persetujuan_pembimbing` DROP INDEX `uq_persetujuan`');
        $this->execute('ALTER TABLE `persetujuan_pembimbing` DROP COLUMN `kelompok_id`');
        $this->execute('ALTER TABLE `persetujuan_pembimbing` ADD UNIQUE KEY `uq_persetujuan` (`mahasiswa_id`, `tahap`)');
        $this->execute('ALTER TABLE `persetujuan_pembimbing` ADD CONSTRAINT `fk_persetujuan_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`)');

        // ---- 4b. Pendaftaran: kelompok_id opsional / dihapus dari tabel anak ----
        // pendaftaran_pembahasan: kelompok_id dihapus
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` DROP FOREIGN KEY `fk_pp_anggota_kelompok`');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` DROP FOREIGN KEY `fk_pp_pendaftaran_kelompok`');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` DROP INDEX `idx_pp_kelompok_mahasiswa`');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` DROP INDEX `fk_pp_pendaftaran_kelompok`');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` DROP COLUMN `kelompok_id`');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` ADD INDEX `idx_pp_mahasiswa` (`mahasiswa_id`)');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` ADD CONSTRAINT `fk_pp_pendaftaran` FOREIGN KEY (`pendaftaran_id`) REFERENCES `pendaftaran` (`id`) ON DELETE CASCADE');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` ADD CONSTRAINT `fk_pp_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`)');

        // sidang -> pendaftaran_sidang: FK komposit lama dilepas dulu
        $this->execute('ALTER TABLE `sidang` DROP FOREIGN KEY `fk_sidang_pendaftaran_mhs`');
        $this->execute('ALTER TABLE `sidang` DROP INDEX `fk_sidang_pendaftaran_mhs`');

        // pendaftaran_sidang: kelompok_id dihapus
        $this->execute('ALTER TABLE `pendaftaran_sidang` DROP FOREIGN KEY `fk_ps_anggota_kelompok`');
        $this->execute('ALTER TABLE `pendaftaran_sidang` DROP FOREIGN KEY `fk_ps_pendaftaran_kelompok`');
        $this->execute('ALTER TABLE `pendaftaran_sidang` DROP INDEX `idx_ps_kelompok_mahasiswa`');
        $this->execute('ALTER TABLE `pendaftaran_sidang` DROP INDEX `idx_ps_kelompok`');
        $this->execute('ALTER TABLE `pendaftaran_sidang` DROP INDEX `fk_ps_pendaftaran_kelompok`');
        $this->execute('ALTER TABLE `pendaftaran_sidang` DROP INDEX `uq_ps_id_kelompok_mhs_jenis`');
        $this->execute('ALTER TABLE `pendaftaran_sidang` DROP COLUMN `kelompok_id`');
        $this->execute('ALTER TABLE `pendaftaran_sidang` ADD UNIQUE KEY `uq_ps_id_mhs_jenis` (`id`, `mahasiswa_id`, `jenis_sidang`)');
        $this->execute('ALTER TABLE `pendaftaran_sidang` ADD CONSTRAINT `fk_ps_pendaftaran` FOREIGN KEY (`pendaftaran_id`) REFERENCES `pendaftaran` (`id`)');
        $this->execute('ALTER TABLE `pendaftaran_sidang` ADD CONSTRAINT `fk_ps_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`)');
        $this->execute('ALTER TABLE `sidang` ADD CONSTRAINT `fk_sidang_pendaftaran_mhs` FOREIGN KEY (`pendaftaran_sidang_id`, `mahasiswa_id`, `jenis_sidang`) REFERENCES `pendaftaran_sidang` (`id`, `mahasiswa_id`, `jenis_sidang`)');

        // pendaftaran: kelompok_id boleh NULL; unik (id, kelompok_id) tidak diperlukan lagi
        $this->execute('ALTER TABLE `pendaftaran` DROP INDEX `uq_pendaftaran_id_kelompok`');
        $this->execute('ALTER TABLE `pendaftaran` MODIFY `kelompok_id` BIGINT UNSIGNED NULL');

        // ---- 5. Hapus dosen_pembimbing_kelompok, peran, jenis_penelitian ----
        $this->execute('DROP TABLE `dosen_pembimbing_kelompok`');
        $this->execute('ALTER TABLE `anggota_kelompok` DROP INDEX `uq_satu_ketua_aktif`');
        $this->execute('ALTER TABLE `anggota_kelompok` DROP COLUMN `ketua_aktif_key`');
        $this->execute('ALTER TABLE `anggota_kelompok` DROP COLUMN `peran`');
        $this->execute('ALTER TABLE `kelompok` DROP COLUMN `jenis_penelitian`');

        // ---- 6. Fungsi ----
        $this->execute('DROP FUNCTION IF EXISTS `fn_disetujui_pembimbing`');
        $this->execute(<<<'SQL'
CREATE FUNCTION `fn_disetujui_pembimbing` (`p_mahasiswa_id` BIGINT UNSIGNED, `p_tahap` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci) RETURNS TINYINT(1) READS SQL DATA BEGIN
    RETURN IF(EXISTS (
        SELECT 1 FROM persetujuan_pembimbing
        WHERE mahasiswa_id = p_mahasiswa_id
          AND tahap = p_tahap AND status = 'disetujui'), 1, 0);
END
SQL);
        $this->execute('DROP FUNCTION IF EXISTS `fn_tanggal_syarat_terpenuhi`');
        $this->execute(<<<'SQL'
CREATE FUNCTION `fn_tanggal_syarat_terpenuhi` (`p_mahasiswa_id` BIGINT UNSIGNED, `p_tahap` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci) RETURNS DATE READS SQL DATA BEGIN
    DECLARE v_min INT UNSIGNED;
    DECLARE v_offset INT UNSIGNED;
    DECLARE v_tgl_bimbingan DATE;
    DECLARE v_tgl_setuju DATE;

    SELECT minimal_bimbingan INTO v_min FROM aturan_tahap WHERE tahap = p_tahap;
    IF v_min IS NULL THEN
        RETURN NULL;
    END IF;

    SELECT DATE(waktu_keputusan) INTO v_tgl_setuju
    FROM persetujuan_pembimbing
    WHERE mahasiswa_id = p_mahasiswa_id
      AND tahap = p_tahap AND status = 'disetujui';
    IF v_tgl_setuju IS NULL THEN
        RETURN NULL;
    END IF;

    SET v_offset = v_min - 1;
    SELECT j.tanggal INTO v_tgl_bimbingan
    FROM bimbingan b
    JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
    WHERE b.mahasiswa_id = p_mahasiswa_id AND b.tahap = p_tahap AND b.status = 'selesai'
    ORDER BY j.tanggal, b.id
    LIMIT 1 OFFSET v_offset;
    IF v_tgl_bimbingan IS NULL THEN
        RETURN NULL;
    END IF;

    RETURN GREATEST(v_tgl_bimbingan, v_tgl_setuju);
END
SQL);

        $this->execute('DROP FUNCTION IF EXISTS `fn_tanggal_layak_skripsi`');
        $this->execute(<<<'SQL'
CREATE FUNCTION `fn_tanggal_layak_skripsi` (`p_mahasiswa_id` BIGINT UNSIGNED) RETURNS DATE READS SQL DATA BEGIN
    DECLARE v_jeda TINYINT UNSIGNED;
    DECLARE v_tanggal DATE;

    SELECT jeda_bulan_setelah_proposal INTO v_jeda
    FROM aturan_tahap WHERE tahap = 'skripsi';

    SELECT MIN(s.tanggal) INTO v_tanggal
    FROM peserta_sidang ps
    JOIN sidang s ON s.id = ps.sidang_id
    WHERE ps.mahasiswa_id = p_mahasiswa_id
      AND s.jenis_sidang = 'proposal'
      AND s.waktu_finalisasi IS NOT NULL
      AND ps.hasil IN ('lulus', 'lulus_revisi');

    IF v_tanggal IS NULL THEN
        RETURN NULL;
    END IF;
    RETURN DATE_ADD(v_tanggal, INTERVAL COALESCE(v_jeda, 0) MONTH);
END
SQL);

        // ---- 7. View ----
        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_fakta_penilaian`  AS SELECT `pa`.`id` AS `periode_id`, `pa`.`tahun_ajaran` AS `tahun_ajaran`, `pa`.`semester` AS `semester`, `s`.`id` AS `sidang_id`, `s`.`jenis_sidang` AS `jenis_sidang`, `s`.`tanggal` AS `tanggal_sidang`, `kel`.`id` AS `kelompok_id`, `kel`.`nama_kelompok` AS `nama_kelompok`, `kel`.`periode_akademik_id` AS `periode_kelompok_id`, `m`.`id` AS `mahasiswa_id`, `m`.`nim` AS `nim`, `m`.`angkatan` AS `angkatan`, `pr`.`nama` AS `program_studi`, `j`.`nama` AS `jurusan`, `d`.`id` AS `dosen_penguji_id`, `pj`.`peran_penguji` AS `peran_penguji`, `kn`.`id` AS `kriteria_id`, `kn`.`nama` AS `kriteria`, `kn`.`bobot` AS `bobot`, `pn`.`nilai` AS `nilai` FROM ((((((((((`penilaian_sidang` `pn` join `peserta_sidang` `p` on((`p`.`id` = `pn`.`peserta_sidang_id`))) join `sidang` `s` on((`s`.`id` = `pn`.`sidang_id`))) join `kelompok` `kel` on((`kel`.`id` = `s`.`kelompok_id`))) join `periode_akademik` `pa` on((`pa`.`id` = `s`.`periode_akademik_id`))) join `mahasiswa` `m` on((`m`.`id` = `p`.`mahasiswa_id`))) join `program_studi` `pr` on((`pr`.`id` = `m`.`program_studi_id`))) join `jurusan` `j` on((`j`.`id` = `pr`.`jurusan_id`))) join `penguji_sidang` `pj` on((`pj`.`id` = `pn`.`penguji_sidang_id`))) join `dosen` `d` on((`d`.`id` = `pj`.`dosen_id`))) join `kriteria_nilai` `kn` on((`kn`.`id` = `pn`.`kriteria_nilai_id`)))
SQL);
        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_kesiapan_sidang`  AS SELECT `y`.`kelompok_id` AS `kelompok_id`, `y`.`mahasiswa_id` AS `mahasiswa_id`, `y`.`nim` AS `nim`, `y`.`tahap` AS `tahap`, `y`.`minimal_bimbingan` AS `minimal_bimbingan`, `y`.`bimbingan_selesai` AS `bimbingan_selesai`, `y`.`disetujui_pembimbing` AS `disetujui_pembimbing`, `y`.`tanggal_layak_skripsi` AS `tanggal_layak_skripsi`, ((`y`.`bimbingan_selesai` >= `y`.`minimal_bimbingan`) and (`y`.`disetujui_pembimbing` = 1) and ((`y`.`tahap` = 'proposal') or ((`y`.`tanggal_layak_skripsi` is not null) and (`y`.`tanggal_layak_skripsi` <= curdate())))) AS `memenuhi_syarat` FROM (select `ak`.`kelompok_id` AS `kelompok_id`,`ak`.`mahasiswa_id` AS `mahasiswa_id`,`m`.`nim` AS `nim`,`t`.`tahap` AS `tahap`,`t`.`minimal_bimbingan` AS `minimal_bimbingan`,`fn_bimbingan_selesai`(`ak`.`mahasiswa_id`,`t`.`tahap`) AS `bimbingan_selesai`,`fn_disetujui_pembimbing`(`ak`.`mahasiswa_id`,`t`.`tahap`) AS `disetujui_pembimbing`,(case when (`t`.`tahap` = 'skripsi') then `fn_tanggal_layak_skripsi`(`ak`.`mahasiswa_id`) end) AS `tanggal_layak_skripsi` from ((`anggota_kelompok` `ak` join `mahasiswa` `m` on((`m`.`id` = `ak`.`mahasiswa_id`))) join `aturan_tahap` `t`) where (`ak`.`status_konfirmasi` = 'disetujui')) AS `y`
SQL);
        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_kompen_skripsi`  AS SELECT `z`.`kelompok_id` AS `kelompok_id`, `z`.`mahasiswa_id` AS `mahasiswa_id`, `z`.`nim` AS `nim`, `z`.`batas_waktu` AS `batas_waktu`, `z`.`syarat_terpenuhi_pada` AS `syarat_terpenuhi_pada`, coalesce(`z`.`syarat_terpenuhi_pada`,curdate()) AS `tanggal_acuan`, greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) AS `hari_terlambat`, ceiling((greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) / `z`.`satuan_hari`)) AS `satuan_terlambat`, (ceiling((greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) / `z`.`satuan_hari`)) * `z`.`kompen_per_satuan`) AS `jumlah_kompen` FROM (select `ak`.`kelompok_id` AS `kelompok_id`,`ak`.`mahasiswa_id` AS `mahasiswa_id`,`m`.`nim` AS `nim`,`ako`.`batas_waktu` AS `batas_waktu`,`ako`.`satuan_hari` AS `satuan_hari`,`ako`.`kompen_per_satuan` AS `kompen_per_satuan`,`fn_tanggal_syarat_terpenuhi`(`ak`.`mahasiswa_id`,'skripsi') AS `syarat_terpenuhi_pada` from (((`anggota_kelompok` `ak` join `kelompok` `k` on((`k`.`id` = `ak`.`kelompok_id`))) join `aturan_kompen` `ako` on((`ako`.`periode_akademik_id` = `k`.`periode_akademik_id`))) join `mahasiswa` `m` on((`m`.`id` = `ak`.`mahasiswa_id`))) where ((`ak`.`status_konfirmasi` = 'disetujui') and (`fn_tanggal_layak_skripsi`(`ak`.`mahasiswa_id`) is not null))) AS `z`
SQL);
        // v_ketua_kelompok dihapus permanen (kolom peran & jenis_penelitian sudah tidak ada)

        // ---- 8. Trigger ----
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_pendaftaran_bu` BEFORE UPDATE ON `pendaftaran` FOR EACH ROW BEGIN
    IF NEW.status = 'diajukan' AND OLD.status <> 'diajukan' THEN
        IF NEW.kelompok_id IS NOT NULL THEN
            IF EXISTS (SELECT 1 FROM anggota_kelompok
                       WHERE kelompok_id = NEW.kelompok_id AND status_konfirmasi = 'menunggu') THEN
                SIGNAL SQLSTATE '45000'
                  SET MESSAGE_TEXT = 'Semua anggota harus menyetujui sebelum pendaftaran diajukan';
            END IF;

            IF NOT EXISTS (SELECT 1 FROM anggota_kelompok
                           WHERE kelompok_id = NEW.kelompok_id AND status_konfirmasi = 'disetujui') THEN
                SIGNAL SQLSTATE '45000'
                  SET MESSAGE_TEXT = 'Kelompok belum memiliki anggota yang menyetujui';
            END IF;

            IF EXISTS (
                SELECT 1 FROM anggota_kelompok ak
                WHERE ak.kelompok_id = NEW.kelompok_id AND ak.status_konfirmasi = 'disetujui'
                  AND NOT EXISTS (SELECT 1 FROM pendaftaran_pembahasan pp
                                  WHERE pp.pendaftaran_id = NEW.id
                                    AND pp.mahasiswa_id = ak.mahasiswa_id)
            ) THEN
                SIGNAL SQLSTATE '45000'
                  SET MESSAGE_TEXT = 'Setiap anggota harus memiliki tepat satu pembahasan di pendaftaran';
            END IF;
        ELSE
            -- Pendaftaran tanpa kelompok (perorangan): minimal satu pembahasan
            IF NOT EXISTS (SELECT 1 FROM pendaftaran_pembahasan WHERE pendaftaran_id = NEW.id) THEN
                SIGNAL SQLSTATE '45000'
                  SET MESSAGE_TEXT = 'Pendaftaran tanpa kelompok harus memiliki minimal satu pembahasan';
            END IF;
        END IF;

        IF NEW.tanggal_pengajuan IS NULL THEN
            SET NEW.tanggal_pengajuan = NOW();
        END IF;
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_persetujuan_bi` BEFORE INSERT ON `persetujuan_pembimbing` FOR EACH ROW BEGIN
    IF NOT EXISTS (SELECT 1 FROM bimbingan_mahasiswa
                   WHERE mahasiswa_id = NEW.mahasiswa_id AND dosen_id = NEW.dosen_id
                     AND status = 'aktif') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Persetujuan hanya dapat diberikan oleh dosen pembimbing aktif mahasiswa';
    END IF;
    IF NEW.status IN ('disetujui', 'ditolak') AND NEW.waktu_keputusan IS NULL THEN
        SET NEW.waktu_keputusan = NOW();
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_persetujuan_bu` BEFORE UPDATE ON `persetujuan_pembimbing` FOR EACH ROW BEGIN
    IF (NEW.dosen_id <> OLD.dosen_id OR NEW.status <> OLD.status)
       AND NOT EXISTS (SELECT 1 FROM bimbingan_mahasiswa
                       WHERE mahasiswa_id = NEW.mahasiswa_id AND dosen_id = NEW.dosen_id
                         AND status = 'aktif') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Persetujuan hanya dapat diberikan oleh dosen pembimbing aktif mahasiswa';
    END IF;
    IF NEW.status IN ('disetujui', 'ditolak') AND NEW.waktu_keputusan IS NULL THEN
        SET NEW.waktu_keputusan = NOW();
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_bimbingan_bi` BEFORE INSERT ON `bimbingan` FOR EACH ROW BEGIN
    DECLARE v_kuota INT UNSIGNED;
    DECLARE v_dosen BIGINT UNSIGNED;
    DECLARE v_status VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    -- FOR UPDATE: kunci baris jadwal agar kuota aman dari race condition.
    -- Akibatnya INSERT bimbingan harus memakai id jadwal sebagai parameter/literal,
    -- BUKAN subquery/INSERT..SELECT dari jadwal_bimbingan (MySQL error 1442).
    SELECT kuota_bimbingan, dosen_id, status INTO v_kuota, v_dosen, v_status
    FROM jadwal_bimbingan WHERE id = NEW.jadwal_bimbingan_id FOR UPDATE;

    IF v_status <> 'tersedia' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Jadwal bimbingan tidak tersedia';
    END IF;

    IF (SELECT COUNT(*) FROM bimbingan
        WHERE jadwal_bimbingan_id = NEW.jadwal_bimbingan_id
          AND status NOT IN ('ditolak', 'dibatalkan')) >= v_kuota THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kuota jadwal bimbingan sudah penuh';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM bimbingan_mahasiswa bm
        WHERE bm.mahasiswa_id = NEW.mahasiswa_id
          AND bm.status = 'aktif'
          AND bm.dosen_id = v_dosen
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Mahasiswa hanya dapat bimbingan dengan pembimbing aktifnya';
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_peserta_sidang_bi` BEFORE INSERT ON `peserta_sidang` FOR EACH ROW BEGIN
    DECLARE v_jenis VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_tanggal DATE;
    DECLARE v_min TINYINT UNSIGNED;
    DECLARE v_layak DATE;

    IF fn_sidang_final(NEW.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: peserta tidak dapat ditambah';
    END IF;

    SELECT jenis_sidang, tanggal INTO v_jenis, v_tanggal
    FROM sidang WHERE id = NEW.sidang_id;

    SELECT minimal_bimbingan INTO v_min FROM aturan_tahap WHERE tahap = v_jenis;
    IF v_min IS NULL THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'aturan_tahap untuk jenis sidang ini belum diisi';
    END IF;

    -- Skripsi: harus lulus proposal dan sudah lewat jeda (aturan_tahap)
    IF v_jenis = 'skripsi' THEN
        SET v_layak = fn_tanggal_layak_skripsi(NEW.mahasiswa_id);
        IF v_layak IS NULL THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Mahasiswa belum dinyatakan lulus sidang proposal';
        END IF;
        IF v_tanggal < v_layak THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Sidang skripsi belum memenuhi jeda minimal setelah sidang proposal';
        END IF;
    END IF;

    IF fn_bimbingan_selesai(NEW.mahasiswa_id, v_jenis) < v_min THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Jumlah bimbingan selesai belum memenuhi minimal untuk tahap ini';
    END IF;

    IF fn_disetujui_pembimbing(NEW.mahasiswa_id, v_jenis) = 0 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Belum ada persetujuan dosen pembimbing untuk tahap ini';
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penguji_sidang_bi` BEFORE INSERT ON `penguji_sidang` FOR EACH ROW BEGIN
    DECLARE v_jenis VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_tanggal DATE;
    DECLARE v_mulai TIME;
    DECLARE v_selesai TIME;

    IF fn_sidang_final(NEW.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penguji tidak dapat diubah';
    END IF;

    SELECT jenis_sidang, tanggal, jam_mulai, jam_selesai
      INTO v_jenis, v_tanggal, v_mulai, v_selesai
    FROM sidang WHERE id = NEW.sidang_id;

    -- Aturan di bawah hanya untuk sidang proposal
    IF v_jenis = 'proposal' THEN
        IF EXISTS (SELECT 1 FROM bimbingan_mahasiswa bm
                   WHERE bm.dosen_id = NEW.dosen_id AND bm.status = 'aktif'
                     AND (bm.mahasiswa_id = (SELECT s.mahasiswa_id FROM sidang s WHERE s.id = NEW.sidang_id)
                          OR bm.mahasiswa_id IN (SELECT ps.mahasiswa_id FROM peserta_sidang ps
                                                 WHERE ps.sidang_id = NEW.sidang_id))) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Pembimbing mahasiswa tidak boleh menjadi penguji sidang proposal mahasiswa tersebut';
        END IF;

        IF EXISTS (
            SELECT 1 FROM penguji_sidang p
            JOIN sidang s ON s.id = p.sidang_id
            WHERE p.dosen_id = NEW.dosen_id AND p.sidang_id <> NEW.sidang_id
              AND s.status <> 'dibatalkan' AND s.tanggal = v_tanggal
              AND v_mulai < s.jam_selesai AND v_selesai > s.jam_mulai
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Dosen penguji bentrok dengan sidang lain';
        END IF;
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penguji_sidang_bu` BEFORE UPDATE ON `penguji_sidang` FOR EACH ROW BEGIN
    DECLARE v_jenis VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penguji tidak dapat diubah';
    END IF;

    IF NEW.dosen_id <> OLD.dosen_id THEN
        SELECT jenis_sidang INTO v_jenis FROM sidang WHERE id = NEW.sidang_id;

        -- Hanya untuk sidang proposal
        IF v_jenis = 'proposal' AND EXISTS (
            SELECT 1 FROM bimbingan_mahasiswa bm
            WHERE bm.dosen_id = NEW.dosen_id AND bm.status = 'aktif'
              AND (bm.mahasiswa_id = (SELECT s.mahasiswa_id FROM sidang s WHERE s.id = NEW.sidang_id)
                   OR bm.mahasiswa_id IN (SELECT ps.mahasiswa_id FROM peserta_sidang ps
                                          WHERE ps.sidang_id = NEW.sidang_id))) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Pembimbing mahasiswa tidak boleh menjadi penguji sidang proposal mahasiswa tersebut';
        END IF;
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_bimbingan_mahasiswa_bi` BEFORE INSERT ON `bimbingan_mahasiswa` FOR EACH ROW BEGIN
    -- Hanya untuk penguji sidang proposal
    IF NEW.status = 'aktif' AND EXISTS (
        SELECT 1 FROM penguji_sidang p
        JOIN sidang s ON s.id = p.sidang_id
        WHERE p.dosen_id = NEW.dosen_id AND s.jenis_sidang = 'proposal'
          AND (s.mahasiswa_id = NEW.mahasiswa_id
               OR EXISTS (SELECT 1 FROM peserta_sidang ps
                          WHERE ps.sidang_id = s.id AND ps.mahasiswa_id = NEW.mahasiswa_id))) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Dosen sudah menjadi penguji proposal mahasiswa ini: tidak boleh menjadi pembimbing';
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_bimbingan_mahasiswa_bu` BEFORE UPDATE ON `bimbingan_mahasiswa` FOR EACH ROW BEGIN
    -- Hanya untuk penguji sidang proposal
    IF NEW.status = 'aktif'
       AND (NEW.dosen_id <> OLD.dosen_id OR NEW.mahasiswa_id <> OLD.mahasiswa_id OR OLD.status <> 'aktif')
       AND EXISTS (
        SELECT 1 FROM penguji_sidang p
        JOIN sidang s ON s.id = p.sidang_id
        WHERE p.dosen_id = NEW.dosen_id AND s.jenis_sidang = 'proposal'
          AND (s.mahasiswa_id = NEW.mahasiswa_id
               OR EXISTS (SELECT 1 FROM peserta_sidang ps
                          WHERE ps.sidang_id = s.id AND ps.mahasiswa_id = NEW.mahasiswa_id))) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Dosen sudah menjadi penguji proposal mahasiswa ini: tidak boleh menjadi pembimbing';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_pendaftaran_sidang_bi` BEFORE INSERT ON `pendaftaran_sidang` FOR EACH ROW BEGIN
    DECLARE v_layak DATE;
    DECLARE v_pesan VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    IF (SELECT status FROM pendaftaran WHERE id = NEW.pendaftaran_id) <> 'diterima' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pendaftaran kelompok harus berstatus diterima sebelum mendaftar sidang';
    END IF;

    -- Bila pendaftaran punya kelompok, mahasiswa harus anggota aktif kelompok tersebut
    IF EXISTS (SELECT 1 FROM pendaftaran WHERE id = NEW.pendaftaran_id AND kelompok_id IS NOT NULL)
       AND NOT EXISTS (
        SELECT 1 FROM anggota_kelompok ak
        JOIN pendaftaran p ON p.kelompok_id = ak.kelompok_id
        WHERE p.id = NEW.pendaftaran_id
          AND ak.mahasiswa_id = NEW.mahasiswa_id
          AND ak.status_konfirmasi = 'disetujui'
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Mahasiswa bukan anggota aktif yang disetujui pada kelompok pendaftaran ini';
    END IF;

    -- Skripsi dibuka setelah proposal mahasiswa tersebut diluluskan + jeda (aturan_tahap)
    IF NEW.jenis_sidang = 'skripsi' THEN
        SET v_layak = fn_tanggal_layak_skripsi(NEW.mahasiswa_id);
        IF v_layak IS NULL THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Mahasiswa belum dinyatakan lulus sidang proposal';
        END IF;
        IF CURDATE() < v_layak THEN
            SET v_pesan = CONCAT('Pendaftaran skripsi baru dibuka pada ', v_layak);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
        END IF;
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE PROCEDURE `sp_buka_pendaftaran_skripsi` ()   BEGIN
    INSERT INTO pendaftaran_sidang
        (pendaftaran_id, mahasiswa_id, jenis_sidang, percobaan_ke, status)
    SELECT p.id, pp.mahasiswa_id, 'skripsi', 1, 'diajukan'
    FROM pendaftaran p
    JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
    WHERE p.status = 'diterima'
      AND NOT EXISTS (SELECT 1 FROM pendaftaran_sidang x
                      WHERE x.pendaftaran_id = p.id
                        AND x.mahasiswa_id = pp.mahasiswa_id
                        AND x.jenis_sidang = 'skripsi')
      AND fn_tanggal_layak_skripsi(pp.mahasiswa_id) <= CURDATE();

    SELECT ROW_COUNT() AS pendaftaran_skripsi_dibuka;
END
SQL);
    }

    public function down(): void
    {
        $this->execute('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

        // ---- Pra-cek agar down() tidak gagal di tengah jalan ----
        $c1 = $this->fetchRow(
            "SELECT COUNT(*) AS n FROM (
                SELECT ak.kelompok_id FROM bimbingan_mahasiswa b
                JOIN anggota_kelompok ak ON ak.mahasiswa_id = b.mahasiswa_id AND ak.status_konfirmasi = 'disetujui'
                WHERE b.status = 'aktif'
                GROUP BY ak.kelompok_id HAVING COUNT(DISTINCT b.dosen_id) > 1) x"
        );
        if ((int) ($c1['n'] ?? 0) > 0) {
            throw new RuntimeException('Rollback ditolak: ada kelompok yang anggotanya punya pembimbing aktif berbeda '
                . '(skema lama hanya mengizinkan satu pembimbing aktif per kelompok).');
        }
        $c2 = $this->fetchRow(
            "SELECT COUNT(*) AS n FROM persetujuan_pembimbing p
             WHERE NOT EXISTS (SELECT 1 FROM anggota_kelompok ak
                               WHERE ak.mahasiswa_id = p.mahasiswa_id AND ak.status_konfirmasi = 'disetujui')"
        );
        if ((int) ($c2['n'] ?? 0) > 0) {
            throw new RuntimeException('Rollback ditolak: ada persetujuan_pembimbing yang mahasiswanya tidak punya kelompok (kelompok_id tidak bisa diisi).');
        }

        $c3 = $this->fetchRow('SELECT COUNT(*) AS n FROM pendaftaran WHERE kelompok_id IS NULL');
        if ((int) ($c3['n'] ?? 0) > 0) {
            throw new RuntimeException('Rollback ditolak: ada pendaftaran tanpa kelompok (pendaftaran.kelompok_id wajib terisi di skema lama).');
        }

        $this->execute('DROP TRIGGER IF EXISTS `trg_bimbingan_mahasiswa_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_bimbingan_mahasiswa_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_pendaftaran_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_persetujuan_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_persetujuan_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_bimbingan_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_peserta_sidang_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bu`');
        $this->execute('DROP VIEW IF EXISTS `v_fakta_penilaian`');
        $this->execute('DROP VIEW IF EXISTS `v_kesiapan_sidang`');
        $this->execute('DROP VIEW IF EXISTS `v_kompen_skripsi`');
        $this->execute('DROP FUNCTION IF EXISTS `fn_disetujui_pembimbing`');
        $this->execute('DROP FUNCTION IF EXISTS `fn_tanggal_syarat_terpenuhi`');
        $this->execute('DROP FUNCTION IF EXISTS `fn_tanggal_layak_skripsi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_pendaftaran_sidang_bi`');
        $this->execute('DROP PROCEDURE IF EXISTS `sp_buka_pendaftaran_skripsi`');
        $this->execute(<<<'SQL'
CREATE FUNCTION `fn_tanggal_layak_skripsi` (`p_kelompok_id` BIGINT UNSIGNED, `p_mahasiswa_id` BIGINT UNSIGNED) RETURNS DATE READS SQL DATA BEGIN
    DECLARE v_jeda TINYINT UNSIGNED;
    DECLARE v_tanggal DATE;

    SELECT jeda_bulan_setelah_proposal INTO v_jeda
    FROM aturan_tahap WHERE tahap = 'skripsi';

    SELECT MIN(s.tanggal) INTO v_tanggal
    FROM peserta_sidang ps
    JOIN sidang s ON s.id = ps.sidang_id
    WHERE ps.kelompok_id = p_kelompok_id
      AND (p_mahasiswa_id IS NULL OR ps.mahasiswa_id = p_mahasiswa_id)
      AND s.jenis_sidang = 'proposal'
      AND s.waktu_finalisasi IS NOT NULL
      AND ps.hasil IN ('lulus', 'lulus_revisi');

    IF v_tanggal IS NULL THEN
        RETURN NULL;
    END IF;
    RETURN DATE_ADD(v_tanggal, INTERVAL COALESCE(v_jeda, 0) MONTH);
END
SQL);

        // ---- Pendaftaran: kembalikan kelompok_id ----
        $this->execute('ALTER TABLE `pendaftaran` MODIFY `kelompok_id` BIGINT UNSIGNED NOT NULL');
        $this->execute('ALTER TABLE `pendaftaran` ADD UNIQUE KEY `uq_pendaftaran_id_kelompok` (`id`, `kelompok_id`)');

        $this->execute('ALTER TABLE `pendaftaran_pembahasan` DROP FOREIGN KEY `fk_pp_pendaftaran`');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` DROP FOREIGN KEY `fk_pp_mahasiswa`');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` DROP INDEX `idx_pp_mahasiswa`');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` ADD COLUMN `kelompok_id` BIGINT UNSIGNED NULL AFTER `pendaftaran_id`');
        $this->execute('UPDATE `pendaftaran_pembahasan` pp JOIN `pendaftaran` p ON p.id = pp.pendaftaran_id SET pp.kelompok_id = p.kelompok_id');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` MODIFY `kelompok_id` BIGINT UNSIGNED NOT NULL');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` ADD INDEX `idx_pp_kelompok_mahasiswa` (`kelompok_id`, `mahasiswa_id`)');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` ADD CONSTRAINT `fk_pp_anggota_kelompok` FOREIGN KEY (`kelompok_id`, `mahasiswa_id`) REFERENCES `anggota_kelompok` (`kelompok_id`, `mahasiswa_id`)');
        $this->execute('ALTER TABLE `pendaftaran_pembahasan` ADD CONSTRAINT `fk_pp_pendaftaran_kelompok` FOREIGN KEY (`pendaftaran_id`, `kelompok_id`) REFERENCES `pendaftaran` (`id`, `kelompok_id`) ON DELETE CASCADE');

        $this->execute('ALTER TABLE `sidang` DROP FOREIGN KEY `fk_sidang_pendaftaran_mhs`');
        $this->execute('ALTER TABLE `sidang` DROP INDEX `fk_sidang_pendaftaran_mhs`');
        $this->execute('ALTER TABLE `pendaftaran_sidang` DROP FOREIGN KEY `fk_ps_pendaftaran`');
        $this->execute('ALTER TABLE `pendaftaran_sidang` DROP FOREIGN KEY `fk_ps_mahasiswa`');
        $this->execute('ALTER TABLE `pendaftaran_sidang` DROP INDEX `uq_ps_id_mhs_jenis`');
        $this->execute('ALTER TABLE `pendaftaran_sidang` ADD COLUMN `kelompok_id` BIGINT UNSIGNED NULL AFTER `pendaftaran_id`');
        $this->execute('UPDATE `pendaftaran_sidang` ps JOIN `pendaftaran` p ON p.id = ps.pendaftaran_id SET ps.kelompok_id = p.kelompok_id');
        $this->execute('ALTER TABLE `pendaftaran_sidang` MODIFY `kelompok_id` BIGINT UNSIGNED NOT NULL');
        $this->execute('ALTER TABLE `pendaftaran_sidang` ADD UNIQUE KEY `uq_ps_id_kelompok_mhs_jenis` (`id`, `kelompok_id`, `mahasiswa_id`, `jenis_sidang`)');
        $this->execute('ALTER TABLE `pendaftaran_sidang` ADD INDEX `idx_ps_kelompok` (`kelompok_id`)');
        $this->execute('ALTER TABLE `pendaftaran_sidang` ADD INDEX `idx_ps_kelompok_mahasiswa` (`kelompok_id`, `mahasiswa_id`)');
        $this->execute('ALTER TABLE `pendaftaran_sidang` ADD CONSTRAINT `fk_ps_anggota_kelompok` FOREIGN KEY (`kelompok_id`, `mahasiswa_id`) REFERENCES `anggota_kelompok` (`kelompok_id`, `mahasiswa_id`)');
        $this->execute('ALTER TABLE `pendaftaran_sidang` ADD CONSTRAINT `fk_ps_pendaftaran_kelompok` FOREIGN KEY (`pendaftaran_id`, `kelompok_id`) REFERENCES `pendaftaran` (`id`, `kelompok_id`)');
        $this->execute('ALTER TABLE `sidang` ADD CONSTRAINT `fk_sidang_pendaftaran_mhs` FOREIGN KEY (`pendaftaran_sidang_id`, `kelompok_id`, `mahasiswa_id`, `jenis_sidang`) REFERENCES `pendaftaran_sidang` (`id`, `kelompok_id`, `mahasiswa_id`, `jenis_sidang`)');

        // Kolom lama (nilai peran/jenis penelitian dan tanggal penugasan lama tidak dapat dipulihkan).
        $this->execute("ALTER TABLE `kelompok` ADD COLUMN `jenis_penelitian` VARCHAR(12) NOT NULL DEFAULT 'kelompok' AFTER `nama_kelompok`");
        $this->execute("ALTER TABLE `anggota_kelompok` ADD COLUMN `peran` VARCHAR(20) NOT NULL DEFAULT 'anggota' AFTER `mahasiswa_id`");
        $this->execute("ALTER TABLE `anggota_kelompok` ADD COLUMN `ketua_aktif_key` BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `peran` = 'ketua' AND `status_konfirmasi` IN ('menunggu','disetujui') THEN `kelompok_id` END) VIRTUAL");
        $this->execute('ALTER TABLE `anggota_kelompok` ADD UNIQUE KEY `uq_satu_ketua_aktif` (`ketua_aktif_key`)');

        // persetujuan_pembimbing.kelompok_id
        $this->execute('ALTER TABLE `persetujuan_pembimbing` DROP FOREIGN KEY `fk_persetujuan_mahasiswa`');
        $this->execute('ALTER TABLE `persetujuan_pembimbing` DROP INDEX `uq_persetujuan`');
        $this->execute('ALTER TABLE `persetujuan_pembimbing` ADD COLUMN `kelompok_id` BIGINT UNSIGNED NULL AFTER `id`');
        $this->execute("UPDATE `persetujuan_pembimbing` p\nSET p.kelompok_id = (SELECT ak.kelompok_id FROM anggota_kelompok ak\n                     WHERE ak.mahasiswa_id = p.mahasiswa_id AND ak.status_konfirmasi = 'disetujui'\n                     ORDER BY ak.id DESC LIMIT 1)");
        $this->execute('ALTER TABLE `persetujuan_pembimbing` MODIFY `kelompok_id` BIGINT UNSIGNED NOT NULL');
        $this->execute('ALTER TABLE `persetujuan_pembimbing` ADD UNIQUE KEY `uq_persetujuan` (`kelompok_id`, `mahasiswa_id`, `tahap`)');
        $this->execute('ALTER TABLE `persetujuan_pembimbing` ADD CONSTRAINT `fk_persetujuan_anggota` FOREIGN KEY (`kelompok_id`, `mahasiswa_id`) REFERENCES `anggota_kelompok` (`kelompok_id`, `mahasiswa_id`)');

        // dosen_pembimbing_kelompok
        $this->execute(<<<'SQL'
CREATE TABLE `dosen_pembimbing_kelompok` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelompok_id` BIGINT UNSIGNED NOT NULL,
  `dosen_id` BIGINT UNSIGNED NOT NULL,
  `tanggal_penugasan` DATE NOT NULL,
  `tanggal_selesai` DATE NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'aktif',
  `aktif_key` BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `status` = 'aktif' THEN `kelompok_id` END) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dpk_satu_aktif` (`aktif_key`),
  KEY `idx_dpk_kelompok_status` (`kelompok_id`, `status`),
  KEY `idx_dpk_dosen` (`dosen_id`),
  CONSTRAINT `fk_dpk_dosen` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`),
  CONSTRAINT `fk_dpk_kelompok` FOREIGN KEY (`kelompok_id`) REFERENCES `kelompok` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
INSERT INTO `dosen_pembimbing_kelompok`
    (`kelompok_id`, `dosen_id`, `tanggal_penugasan`, `tanggal_selesai`, `status`)
SELECT ak.kelompok_id, b.dosen_id, CURRENT_DATE(),
       CASE WHEN b.status = 'selesai' THEN CURRENT_DATE() ELSE NULL END,
       b.status
FROM `bimbingan_mahasiswa` b
JOIN `anggota_kelompok` ak ON ak.mahasiswa_id = b.mahasiswa_id AND ak.status_konfirmasi = 'disetujui'
GROUP BY ak.kelompok_id, b.dosen_id, b.status
SQL);

        // Buang struktur baru
        $this->execute('DROP TABLE `bimbingan_mahasiswa`');
        $this->execute('DROP TABLE `ruang`');
        $this->execute('ALTER TABLE `kriteria_nilai` DROP COLUMN `peran`');
        $this->execute('ALTER TABLE `mahasiswa` DROP COLUMN `semester`');
        $this->execute('ALTER TABLE `dosen` DROP COLUMN `kuota_bimbingan`');

        // Fungsi, view, trigger versi lama
        $this->execute(<<<'SQL'
CREATE FUNCTION `fn_disetujui_pembimbing` (`p_kelompok_id` BIGINT UNSIGNED, `p_mahasiswa_id` BIGINT UNSIGNED, `p_tahap` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci) RETURNS TINYINT(1) READS SQL DATA BEGIN
    RETURN IF(EXISTS (
        SELECT 1 FROM persetujuan_pembimbing
        WHERE kelompok_id = p_kelompok_id AND mahasiswa_id = p_mahasiswa_id
          AND tahap = p_tahap AND status = 'disetujui'), 1, 0);
END
SQL);
        $this->execute(<<<'SQL'
CREATE FUNCTION `fn_tanggal_syarat_terpenuhi` (`p_kelompok_id` BIGINT UNSIGNED, `p_mahasiswa_id` BIGINT UNSIGNED, `p_tahap` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci) RETURNS DATE READS SQL DATA BEGIN
    DECLARE v_min INT UNSIGNED;
    DECLARE v_offset INT UNSIGNED;
    DECLARE v_tgl_bimbingan DATE;
    DECLARE v_tgl_setuju DATE;

    SELECT minimal_bimbingan INTO v_min FROM aturan_tahap WHERE tahap = p_tahap;
    IF v_min IS NULL THEN
        RETURN NULL;
    END IF;

    SELECT DATE(waktu_keputusan) INTO v_tgl_setuju
    FROM persetujuan_pembimbing
    WHERE kelompok_id = p_kelompok_id AND mahasiswa_id = p_mahasiswa_id
      AND tahap = p_tahap AND status = 'disetujui';
    IF v_tgl_setuju IS NULL THEN
        RETURN NULL;
    END IF;

    SET v_offset = v_min - 1;
    SELECT j.tanggal INTO v_tgl_bimbingan
    FROM bimbingan b
    JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
    WHERE b.mahasiswa_id = p_mahasiswa_id AND b.tahap = p_tahap AND b.status = 'selesai'
    ORDER BY j.tanggal, b.id
    LIMIT 1 OFFSET v_offset;
    IF v_tgl_bimbingan IS NULL THEN
        RETURN NULL;
    END IF;

    RETURN GREATEST(v_tgl_bimbingan, v_tgl_setuju);
END
SQL);
        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_fakta_penilaian`  AS SELECT `pa`.`id` AS `periode_id`, `pa`.`tahun_ajaran` AS `tahun_ajaran`, `pa`.`semester` AS `semester`, `s`.`id` AS `sidang_id`, `s`.`jenis_sidang` AS `jenis_sidang`, `s`.`tanggal` AS `tanggal_sidang`, `kel`.`id` AS `kelompok_id`, `kel`.`nama_kelompok` AS `nama_kelompok`, `kel`.`jenis_penelitian` AS `jenis_penelitian`, `kel`.`periode_akademik_id` AS `periode_kelompok_id`, `m`.`id` AS `mahasiswa_id`, `m`.`nim` AS `nim`, `m`.`angkatan` AS `angkatan`, `pr`.`nama` AS `program_studi`, `j`.`nama` AS `jurusan`, `d`.`id` AS `dosen_penguji_id`, `pj`.`peran_penguji` AS `peran_penguji`, `kn`.`id` AS `kriteria_id`, `kn`.`nama` AS `kriteria`, `kn`.`bobot` AS `bobot`, `pn`.`nilai` AS `nilai` FROM ((((((((((`penilaian_sidang` `pn` join `peserta_sidang` `p` on((`p`.`id` = `pn`.`peserta_sidang_id`))) join `sidang` `s` on((`s`.`id` = `pn`.`sidang_id`))) join `kelompok` `kel` on((`kel`.`id` = `s`.`kelompok_id`))) join `periode_akademik` `pa` on((`pa`.`id` = `s`.`periode_akademik_id`))) join `mahasiswa` `m` on((`m`.`id` = `p`.`mahasiswa_id`))) join `program_studi` `pr` on((`pr`.`id` = `m`.`program_studi_id`))) join `jurusan` `j` on((`j`.`id` = `pr`.`jurusan_id`))) join `penguji_sidang` `pj` on((`pj`.`id` = `pn`.`penguji_sidang_id`))) join `dosen` `d` on((`d`.`id` = `pj`.`dosen_id`))) join `kriteria_nilai` `kn` on((`kn`.`id` = `pn`.`kriteria_nilai_id`)))
SQL);
        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_kesiapan_sidang`  AS SELECT `y`.`kelompok_id` AS `kelompok_id`, `y`.`mahasiswa_id` AS `mahasiswa_id`, `y`.`nim` AS `nim`, `y`.`tahap` AS `tahap`, `y`.`minimal_bimbingan` AS `minimal_bimbingan`, `y`.`bimbingan_selesai` AS `bimbingan_selesai`, `y`.`disetujui_pembimbing` AS `disetujui_pembimbing`, `y`.`tanggal_layak_skripsi` AS `tanggal_layak_skripsi`, ((`y`.`bimbingan_selesai` >= `y`.`minimal_bimbingan`) and (`y`.`disetujui_pembimbing` = 1) and ((`y`.`tahap` = 'proposal') or ((`y`.`tanggal_layak_skripsi` is not null) and (`y`.`tanggal_layak_skripsi` <= curdate())))) AS `memenuhi_syarat` FROM (select `ak`.`kelompok_id` AS `kelompok_id`,`ak`.`mahasiswa_id` AS `mahasiswa_id`,`m`.`nim` AS `nim`,`t`.`tahap` AS `tahap`,`t`.`minimal_bimbingan` AS `minimal_bimbingan`,`fn_bimbingan_selesai`(`ak`.`mahasiswa_id`,`t`.`tahap`) AS `bimbingan_selesai`,`fn_disetujui_pembimbing`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`,`t`.`tahap`) AS `disetujui_pembimbing`,(case when (`t`.`tahap` = 'skripsi') then `fn_tanggal_layak_skripsi`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`) end) AS `tanggal_layak_skripsi` from ((`anggota_kelompok` `ak` join `mahasiswa` `m` on((`m`.`id` = `ak`.`mahasiswa_id`))) join `aturan_tahap` `t`) where (`ak`.`status_konfirmasi` = 'disetujui')) AS `y`
SQL);
        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_ketua_kelompok`  AS SELECT `k`.`id` AS `kelompok_id`, `k`.`periode_akademik_id` AS `periode_akademik_id`, `k`.`nama_kelompok` AS `nama_kelompok`, `k`.`jenis_penelitian` AS `jenis_penelitian`, `m`.`id` AS `ketua_mahasiswa_id`, `m`.`nim` AS `ketua_nim`, `m`.`nama` AS `ketua_nama`, ((`k`.`jenis_penelitian` = 'kelompok') and (`m`.`id` is null)) AS `wajib_ketua_belum_ada` FROM ((`kelompok` `k` left join `anggota_kelompok` `ak` on(((`ak`.`kelompok_id` = `k`.`id`) and (`ak`.`peran` = 'ketua') and (`ak`.`status_konfirmasi` in ('menunggu','disetujui'))))) left join `mahasiswa` `m` on((`m`.`id` = `ak`.`mahasiswa_id`)))
SQL);
        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_kompen_skripsi`  AS SELECT `z`.`kelompok_id` AS `kelompok_id`, `z`.`mahasiswa_id` AS `mahasiswa_id`, `z`.`nim` AS `nim`, `z`.`batas_waktu` AS `batas_waktu`, `z`.`syarat_terpenuhi_pada` AS `syarat_terpenuhi_pada`, coalesce(`z`.`syarat_terpenuhi_pada`,curdate()) AS `tanggal_acuan`, greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) AS `hari_terlambat`, ceiling((greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) / `z`.`satuan_hari`)) AS `satuan_terlambat`, (ceiling((greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) / `z`.`satuan_hari`)) * `z`.`kompen_per_satuan`) AS `jumlah_kompen` FROM (select `ak`.`kelompok_id` AS `kelompok_id`,`ak`.`mahasiswa_id` AS `mahasiswa_id`,`m`.`nim` AS `nim`,`ako`.`batas_waktu` AS `batas_waktu`,`ako`.`satuan_hari` AS `satuan_hari`,`ako`.`kompen_per_satuan` AS `kompen_per_satuan`,`fn_tanggal_syarat_terpenuhi`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`,'skripsi') AS `syarat_terpenuhi_pada` from (((`anggota_kelompok` `ak` join `kelompok` `k` on((`k`.`id` = `ak`.`kelompok_id`))) join `aturan_kompen` `ako` on((`ako`.`periode_akademik_id` = `k`.`periode_akademik_id`))) join `mahasiswa` `m` on((`m`.`id` = `ak`.`mahasiswa_id`))) where ((`ak`.`status_konfirmasi` = 'disetujui') and (`fn_tanggal_layak_skripsi`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`) is not null))) AS `z`
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_pendaftaran_bu` BEFORE UPDATE ON `pendaftaran` FOR EACH ROW BEGIN
    IF NEW.status = 'diajukan' AND OLD.status <> 'diajukan' THEN
        IF EXISTS (SELECT 1 FROM anggota_kelompok
                   WHERE kelompok_id = NEW.kelompok_id AND status_konfirmasi = 'menunggu') THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Semua anggota harus menyetujui sebelum pendaftaran diajukan';
        END IF;

        IF NOT EXISTS (SELECT 1 FROM anggota_kelompok
                       WHERE kelompok_id = NEW.kelompok_id AND status_konfirmasi = 'disetujui') THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Kelompok belum memiliki anggota yang menyetujui';
        END IF;

        IF (SELECT jenis_penelitian FROM kelompok WHERE id = NEW.kelompok_id) = 'kelompok'
           AND NOT EXISTS (SELECT 1 FROM anggota_kelompok
                           WHERE kelompok_id = NEW.kelompok_id AND peran = 'ketua'
                             AND status_konfirmasi = 'disetujui') THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Penelitian berkelompok wajib memiliki ketua yang sudah disetujui';
        END IF;

        IF EXISTS (
            SELECT 1 FROM anggota_kelompok ak
            WHERE ak.kelompok_id = NEW.kelompok_id AND ak.status_konfirmasi = 'disetujui'
              AND NOT EXISTS (SELECT 1 FROM pendaftaran_pembahasan pp
                              WHERE pp.pendaftaran_id = NEW.id
                                AND pp.mahasiswa_id = ak.mahasiswa_id)
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Setiap anggota harus memiliki tepat satu pembahasan di pendaftaran';
        END IF;

        IF NEW.tanggal_pengajuan IS NULL THEN
            SET NEW.tanggal_pengajuan = NOW();
        END IF;
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_persetujuan_bi` BEFORE INSERT ON `persetujuan_pembimbing` FOR EACH ROW BEGIN
    IF NOT EXISTS (SELECT 1 FROM dosen_pembimbing_kelompok
                   WHERE kelompok_id = NEW.kelompok_id AND dosen_id = NEW.dosen_id
                     AND status = 'aktif') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Persetujuan hanya dapat diberikan oleh dosen pembimbing aktif kelompok';
    END IF;
    IF NEW.status IN ('disetujui', 'ditolak') AND NEW.waktu_keputusan IS NULL THEN
        SET NEW.waktu_keputusan = NOW();
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_persetujuan_bu` BEFORE UPDATE ON `persetujuan_pembimbing` FOR EACH ROW BEGIN
    IF (NEW.dosen_id <> OLD.dosen_id OR NEW.status <> OLD.status)
       AND NOT EXISTS (SELECT 1 FROM dosen_pembimbing_kelompok
                       WHERE kelompok_id = NEW.kelompok_id AND dosen_id = NEW.dosen_id
                         AND status = 'aktif') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Persetujuan hanya dapat diberikan oleh dosen pembimbing aktif kelompok';
    END IF;
    IF NEW.status IN ('disetujui', 'ditolak') AND NEW.waktu_keputusan IS NULL THEN
        SET NEW.waktu_keputusan = NOW();
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_bimbingan_bi` BEFORE INSERT ON `bimbingan` FOR EACH ROW BEGIN
    DECLARE v_kuota INT UNSIGNED;
    DECLARE v_dosen BIGINT UNSIGNED;
    DECLARE v_status VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    -- FOR UPDATE: kunci baris jadwal agar kuota aman dari race condition.
    -- Akibatnya INSERT bimbingan harus memakai id jadwal sebagai parameter/literal,
    -- BUKAN subquery/INSERT..SELECT dari jadwal_bimbingan (MySQL error 1442).
    SELECT kuota_bimbingan, dosen_id, status INTO v_kuota, v_dosen, v_status
    FROM jadwal_bimbingan WHERE id = NEW.jadwal_bimbingan_id FOR UPDATE;

    IF v_status <> 'tersedia' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Jadwal bimbingan tidak tersedia';
    END IF;

    IF (SELECT COUNT(*) FROM bimbingan
        WHERE jadwal_bimbingan_id = NEW.jadwal_bimbingan_id
          AND status NOT IN ('ditolak', 'dibatalkan')) >= v_kuota THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kuota jadwal bimbingan sudah penuh';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM anggota_kelompok ak
        JOIN dosen_pembimbing_kelompok dpk
          ON dpk.kelompok_id = ak.kelompok_id AND dpk.status = 'aktif'
        WHERE ak.mahasiswa_id = NEW.mahasiswa_id
          AND ak.status_konfirmasi = 'disetujui'
          AND dpk.dosen_id = v_dosen
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Mahasiswa hanya dapat bimbingan dengan pembimbing aktif kelompoknya';
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_peserta_sidang_bi` BEFORE INSERT ON `peserta_sidang` FOR EACH ROW BEGIN
    DECLARE v_jenis VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_tanggal DATE;
    DECLARE v_min TINYINT UNSIGNED;
    DECLARE v_layak DATE;

    IF fn_sidang_final(NEW.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: peserta tidak dapat ditambah';
    END IF;

    SELECT jenis_sidang, tanggal INTO v_jenis, v_tanggal
    FROM sidang WHERE id = NEW.sidang_id;

    SELECT minimal_bimbingan INTO v_min FROM aturan_tahap WHERE tahap = v_jenis;
    IF v_min IS NULL THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'aturan_tahap untuk jenis sidang ini belum diisi';
    END IF;

    -- Skripsi: harus lulus proposal dan sudah lewat jeda (aturan_tahap)
    IF v_jenis = 'skripsi' THEN
        SET v_layak = fn_tanggal_layak_skripsi(NEW.kelompok_id, NEW.mahasiswa_id);
        IF v_layak IS NULL THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Mahasiswa belum dinyatakan lulus sidang proposal';
        END IF;
        IF v_tanggal < v_layak THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Sidang skripsi belum memenuhi jeda minimal setelah sidang proposal';
        END IF;
    END IF;

    IF fn_bimbingan_selesai(NEW.mahasiswa_id, v_jenis) < v_min THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Jumlah bimbingan selesai belum memenuhi minimal untuk tahap ini';
    END IF;

    IF fn_disetujui_pembimbing(NEW.kelompok_id, NEW.mahasiswa_id, v_jenis) = 0 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Belum ada persetujuan dosen pembimbing untuk tahap ini';
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penguji_sidang_bi` BEFORE INSERT ON `penguji_sidang` FOR EACH ROW BEGIN
    DECLARE v_jenis VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_tanggal DATE;
    DECLARE v_mulai TIME;
    DECLARE v_selesai TIME;

    IF fn_sidang_final(NEW.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penguji tidak dapat diubah';
    END IF;

    SELECT jenis_sidang, tanggal, jam_mulai, jam_selesai
      INTO v_jenis, v_tanggal, v_mulai, v_selesai
    FROM sidang WHERE id = NEW.sidang_id;

    -- Aturan di bawah hanya untuk sidang proposal
    IF v_jenis = 'proposal' THEN
        IF EXISTS (SELECT 1 FROM dosen_pembimbing_kelompok d
                   JOIN sidang s ON s.kelompok_id = d.kelompok_id
                   WHERE s.id = NEW.sidang_id AND d.dosen_id = NEW.dosen_id) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Pembimbing kelompok tidak boleh menjadi penguji kelompok yang sama';
        END IF;

        IF EXISTS (
            SELECT 1 FROM penguji_sidang p
            JOIN sidang s ON s.id = p.sidang_id
            WHERE p.dosen_id = NEW.dosen_id AND p.sidang_id <> NEW.sidang_id
              AND s.status <> 'dibatalkan' AND s.tanggal = v_tanggal
              AND v_mulai < s.jam_selesai AND v_selesai > s.jam_mulai
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Dosen penguji bentrok dengan sidang lain';
        END IF;
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penguji_sidang_bu` BEFORE UPDATE ON `penguji_sidang` FOR EACH ROW BEGIN
    DECLARE v_jenis VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penguji tidak dapat diubah';
    END IF;

    IF NEW.dosen_id <> OLD.dosen_id THEN
        SELECT jenis_sidang INTO v_jenis FROM sidang WHERE id = NEW.sidang_id;

        -- Hanya untuk sidang proposal
        IF v_jenis = 'proposal' AND EXISTS (
            SELECT 1 FROM dosen_pembimbing_kelompok d
            JOIN sidang s ON s.kelompok_id = d.kelompok_id
            WHERE s.id = NEW.sidang_id AND d.dosen_id = NEW.dosen_id) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Pembimbing kelompok tidak boleh menjadi penguji kelompok yang sama';
        END IF;
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_dpk_bi` BEFORE INSERT ON `dosen_pembimbing_kelompok` FOR EACH ROW BEGIN
    -- Hanya berlaku untuk penguji sidang proposal
    IF EXISTS (SELECT 1 FROM penguji_sidang p
               JOIN sidang s ON s.id = p.sidang_id
               WHERE s.kelompok_id = NEW.kelompok_id AND p.dosen_id = NEW.dosen_id
                 AND s.jenis_sidang = 'proposal') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Dosen sudah menjadi penguji kelompok ini: tidak boleh menjadi pembimbing';
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_dpk_bu` BEFORE UPDATE ON `dosen_pembimbing_kelompok` FOR EACH ROW BEGIN
    -- Hanya berlaku untuk penguji sidang proposal
    IF (NEW.dosen_id <> OLD.dosen_id OR NEW.kelompok_id <> OLD.kelompok_id)
       AND EXISTS (SELECT 1 FROM penguji_sidang p
                   JOIN sidang s ON s.id = p.sidang_id
                   WHERE s.kelompok_id = NEW.kelompok_id AND p.dosen_id = NEW.dosen_id
                     AND s.jenis_sidang = 'proposal') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Dosen sudah menjadi penguji kelompok ini: tidak boleh menjadi pembimbing';
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_anggota_kelompok_bi` BEFORE INSERT ON `anggota_kelompok` FOR EACH ROW BEGIN
    IF NEW.status_konfirmasi IN ('menunggu', 'disetujui')
       AND (SELECT jenis_penelitian FROM kelompok WHERE id = NEW.kelompok_id) = 'perorangan'
       AND EXISTS (SELECT 1 FROM anggota_kelompok
                   WHERE kelompok_id = NEW.kelompok_id
                     AND status_konfirmasi IN ('menunggu', 'disetujui')) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Penelitian perorangan hanya boleh memiliki satu anggota aktif';
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_anggota_kelompok_bu` BEFORE UPDATE ON `anggota_kelompok` FOR EACH ROW BEGIN
    IF NEW.status_konfirmasi IN ('menunggu', 'disetujui')
       AND (SELECT jenis_penelitian FROM kelompok WHERE id = NEW.kelompok_id) = 'perorangan'
       AND EXISTS (SELECT 1 FROM anggota_kelompok
                   WHERE kelompok_id = NEW.kelompok_id AND id <> OLD.id
                     AND status_konfirmasi IN ('menunggu', 'disetujui')) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Penelitian perorangan hanya boleh memiliki satu anggota aktif';
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_kelompok_bu` BEFORE UPDATE ON `kelompok` FOR EACH ROW BEGIN
    IF NEW.jenis_penelitian = 'perorangan'
       AND (SELECT COUNT(*) FROM anggota_kelompok
            WHERE kelompok_id = OLD.id
              AND status_konfirmasi IN ('menunggu', 'disetujui')) > 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Penelitian perorangan hanya boleh memiliki satu anggota aktif';
    END IF;

    IF NEW.jenis_penelitian = 'kelompok'
       AND NEW.status IN ('lengkap', 'aktif', 'selesai')
       AND NOT EXISTS (SELECT 1 FROM anggota_kelompok
                       WHERE kelompok_id = OLD.id AND peran = 'ketua'
                         AND status_konfirmasi = 'disetujui') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Penelitian berkelompok wajib memiliki ketua yang sudah disetujui';
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_pendaftaran_sidang_bi` BEFORE INSERT ON `pendaftaran_sidang` FOR EACH ROW BEGIN
    DECLARE v_layak DATE;
    DECLARE v_pesan VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    IF (SELECT status FROM pendaftaran WHERE id = NEW.pendaftaran_id) <> 'diterima' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pendaftaran kelompok harus berstatus diterima sebelum mendaftar sidang';
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM anggota_kelompok
        WHERE kelompok_id = NEW.kelompok_id
          AND mahasiswa_id = NEW.mahasiswa_id
          AND status_konfirmasi = 'disetujui'
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Mahasiswa bukan anggota aktif yang disetujui pada kelompok ini';
    END IF;

    -- Skripsi dibuka setelah proposal mahasiswa tersebut diluluskan + jeda (aturan_tahap)
    IF NEW.jenis_sidang = 'skripsi' THEN
        SET v_layak = fn_tanggal_layak_skripsi(NEW.kelompok_id, NEW.mahasiswa_id);
        IF v_layak IS NULL THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Mahasiswa belum dinyatakan lulus sidang proposal';
        END IF;
        IF CURDATE() < v_layak THEN
            SET v_pesan = CONCAT('Pendaftaran skripsi baru dibuka pada ', v_layak);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
        END IF;
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE PROCEDURE `sp_buka_pendaftaran_skripsi` ()   BEGIN
    INSERT INTO pendaftaran_sidang
        (pendaftaran_id, kelompok_id, mahasiswa_id, jenis_sidang, percobaan_ke, status)
    SELECT p.id, p.kelompok_id, ak.mahasiswa_id, 'skripsi', 1, 'diajukan'
    FROM pendaftaran p
    JOIN anggota_kelompok ak
      ON ak.kelompok_id = p.kelompok_id AND ak.status_konfirmasi = 'disetujui'
    WHERE p.status = 'diterima'
      AND NOT EXISTS (SELECT 1 FROM pendaftaran_sidang x
                      WHERE x.pendaftaran_id = p.id
                        AND x.mahasiswa_id = ak.mahasiswa_id
                        AND x.jenis_sidang = 'skripsi')
      AND fn_tanggal_layak_skripsi(p.kelompok_id, ak.mahasiswa_id) <= CURDATE();

    SELECT ROW_COUNT() AS pendaftaran_skripsi_dibuka;
END
SQL);
    }
}