<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class FixSidangFinalizationWithAdvisorScores extends AbstractMigration
{
    public function up(): void
    {
        $this->execute('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
        $this->execute('DROP TRIGGER IF EXISTS `trg_sidang_bu`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_sidang_bu` BEFORE UPDATE ON `sidang` FOR EACH ROW BEGIN
    DECLARE v_kriteria INT;
    DECLARE v_wajib INT;
    DECLARE v_kriteria_penguji INT;
    DECLARE v_kriteria_pembimbing INT;

    IF OLD.waktu_finalisasi IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi dan tidak dapat diubah';
    END IF;

    IF NEW.versi_kriteria_id <> OLD.versi_kriteria_id THEN
        IF (SELECT status FROM versi_kriteria WHERE id = NEW.versi_kriteria_id) <> 'aktif' THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Versi kriteria yang dipakai sidang harus berstatus aktif';
        END IF;
        UPDATE versi_kriteria SET dikunci = 1
        WHERE id = NEW.versi_kriteria_id AND dikunci = 0;
    END IF;

    IF NEW.waktu_finalisasi IS NULL THEN
        CALL sp_validasi_periode_sidang(NEW.periode_akademik_id, NEW.tanggal);
        CALL sp_validasi_jadwal_sidang(OLD.id, NEW.tanggal, NEW.jam_mulai,
                                       NEW.jam_selesai, NEW.lokasi, NEW.status);
    ELSE
        IF (
            SELECT COUNT(*)
              FROM penguji_sidang
             WHERE sidang_id = OLD.id
               AND peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2')
        ) <> 3 THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Sidang harus memiliki tepat 3 penguji sebelum difinalisasi';
        END IF;

        IF NOT EXISTS (SELECT 1 FROM peserta_sidang
                       WHERE sidang_id = OLD.id AND status_kehadiran = 'hadir') THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Tidak ada peserta yang hadir';
        END IF;

        IF EXISTS (SELECT 1 FROM peserta_sidang
                   WHERE sidang_id = OLD.id AND status_kehadiran = 'belum_dikonfirmasi') THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Kehadiran seluruh peserta harus dikonfirmasi';
        END IF;

        SELECT COUNT(*) INTO v_kriteria
          FROM kriteria_nilai
         WHERE versi_kriteria_id = NEW.versi_kriteria_id;

        IF NEW.jenis_sidang = 'proposal' THEN
            SET v_wajib = v_kriteria;

            IF EXISTS (
                SELECT 1
                  FROM peserta_sidang ps
                 WHERE ps.sidang_id = OLD.id
                   AND ps.status_kehadiran = 'hadir'
                   AND (
                       (SELECT COUNT(*) FROM penilaian_sidang pn
                         WHERE pn.peserta_sidang_id = ps.id) <> v_wajib
                       OR ps.nilai_akhir IS NULL
                       OR ps.hasil IS NULL
                   )
            ) THEN
                SIGNAL SQLSTATE '45000'
                  SET MESSAGE_TEXT = 'Penilaian belum lengkap (ketua penguji x semua kriteria) atau hasil belum dihitung';
            END IF;
        ELSE
            SELECT COUNT(*) INTO v_kriteria_penguji
              FROM kriteria_nilai
             WHERE versi_kriteria_id = NEW.versi_kriteria_id
               AND LOWER(TRIM(COALESCE(deskripsi, ''))) <> 'etika kerja';

            SELECT COUNT(*) INTO v_kriteria_pembimbing
              FROM kriteria_nilai
             WHERE versi_kriteria_id = NEW.versi_kriteria_id
               AND LOWER(TRIM(COALESCE(nama, ''))) <> 'penyajian alat/program aplikasi';

            IF EXISTS (
                SELECT 1
                  FROM peserta_sidang ps
                 WHERE ps.sidang_id = OLD.id
                   AND ps.status_kehadiran = 'hadir'
                   AND (
                       ps.nilai_akhir IS NULL
                       OR ps.hasil IS NULL
                       OR (
                           SELECT COUNT(DISTINCT pj.peran_penguji)
                             FROM penguji_sidang pj
                            WHERE pj.sidang_id = OLD.id
                              AND pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2')
                       ) <> 3
                       OR (
                           SELECT COUNT(*)
                             FROM penguji_sidang pj
                             JOIN bimbingan_mahasiswa bm
                               ON bm.mahasiswa_id = ps.mahasiswa_id
                              AND bm.dosen_id = pj.dosen_id
                            WHERE pj.sidang_id = OLD.id
                              AND pj.peran_penguji = 'pembimbing'
                              AND bm.id = (
                                  SELECT bm2.id
                                    FROM bimbingan_mahasiswa bm2
                                   WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                                     AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                                   ORDER BY bm2.id DESC
                                   LIMIT 1
                              )
                       ) <> 1
                       OR EXISTS (
                           SELECT 1
                             FROM penguji_sidang pj
                            WHERE pj.sidang_id = OLD.id
                              AND pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2')
                              AND (
                                  SELECT COUNT(DISTINCT pn.kriteria_nilai_id)
                                    FROM penilaian_sidang pn
                                    JOIN kriteria_nilai kn ON kn.id = pn.kriteria_nilai_id
                                   WHERE pn.peserta_sidang_id = ps.id
                                     AND pn.sidang_id = OLD.id
                                     AND pn.penguji_sidang_id = pj.id
                                     AND kn.versi_kriteria_id = NEW.versi_kriteria_id
                                     AND LOWER(TRIM(COALESCE(kn.deskripsi, ''))) <> 'etika kerja'
                              ) <> v_kriteria_penguji
                       )
                       OR EXISTS (
                           SELECT 1
                             FROM penguji_sidang pj
                             JOIN bimbingan_mahasiswa bm
                               ON bm.mahasiswa_id = ps.mahasiswa_id
                              AND bm.dosen_id = pj.dosen_id
                            WHERE pj.sidang_id = OLD.id
                              AND pj.peran_penguji = 'pembimbing'
                              AND bm.id = (
                                  SELECT bm2.id
                                    FROM bimbingan_mahasiswa bm2
                                   WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                                     AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                                   ORDER BY bm2.id DESC
                                   LIMIT 1
                              )
                              AND (
                                  SELECT COUNT(DISTINCT pn.kriteria_nilai_id)
                                    FROM penilaian_sidang pn
                                    JOIN kriteria_nilai kn ON kn.id = pn.kriteria_nilai_id
                                   WHERE pn.peserta_sidang_id = ps.id
                                     AND pn.sidang_id = OLD.id
                                     AND pn.penguji_sidang_id = pj.id
                                     AND kn.versi_kriteria_id = NEW.versi_kriteria_id
                                     AND LOWER(TRIM(COALESCE(kn.nama, ''))) <> 'penyajian alat/program aplikasi'
                              ) <> v_kriteria_pembimbing
                       )
                   )
            ) THEN
                SIGNAL SQLSTATE '45000'
                  SET MESSAGE_TEXT = 'Penilaian skripsi belum lengkap untuk 3 penguji, pembimbing, atau hasil peserta';
            END IF;
        END IF;

        SET NEW.status = 'selesai';
    END IF;
END
SQL);
    }
}
