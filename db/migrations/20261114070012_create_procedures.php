<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * TIDAK DIDUKUNG API Phinx: stored procedure (6).
 */
final class CreateProcedures extends AbstractMigration
{
    public function up(): void
    {
        // collation koneksi harus sama dengan tabel (utf8mb4_unicode_ci)
        $this->execute("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

        foreach ([
            'sp_validasi_periode_sidang',
            'sp_validasi_penilaian',
            'sp_validasi_jadwal_sidang',
            'sp_validasi_jadwal_bimbingan',
            'sp_finalisasi_sidang',
            'sp_buka_pendaftaran_skripsi',
        ] as $procedureName) {
            $this->execute("DROP PROCEDURE IF EXISTS `{$procedureName}`");
        }
        
        $this->execute(<<<'SQL'
CREATE PROCEDURE `sp_buka_pendaftaran_skripsi` ()   BEGIN
    INSERT INTO pendaftaran_sidang
        (pendaftaran_id, kelompok_id, jenis_sidang, percobaan_ke, status)
    SELECT p.id, p.kelompok_id, 'skripsi', 1, 'diajukan'
    FROM pendaftaran p
    WHERE p.status = 'diterima'
      AND NOT EXISTS (SELECT 1 FROM pendaftaran_sidang x
                      WHERE x.pendaftaran_id = p.id AND x.jenis_sidang = 'skripsi')
      AND fn_tanggal_layak_skripsi(p.kelompok_id, NULL) <= CURDATE();

    SELECT ROW_COUNT() AS pendaftaran_skripsi_dibuka;
END
SQL);

        $this->execute(<<<'SQL'
CREATE PROCEDURE `sp_finalisasi_sidang` (IN `p_sidang_id` BIGINT UNSIGNED, IN `p_akun_id` BIGINT UNSIGNED, IN `p_nilai_lulus` DECIMAL(5,2))   BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    IF NOT EXISTS (SELECT 1 FROM sidang WHERE id = p_sidang_id FOR UPDATE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sidang tidak ditemukan';
    END IF;

    UPDATE peserta_sidang ps
    JOIN v_nilai_peserta v ON v.peserta_sidang_id = ps.id
    SET ps.nilai_akhir = v.nilai_hitung,
        ps.hasil = IF(v.nilai_hitung >= p_nilai_lulus, 'lulus', 'tidak_lulus')
    WHERE ps.sidang_id = p_sidang_id AND ps.status_kehadiran = 'hadir';

    UPDATE sidang
    SET waktu_finalisasi = NOW(),
        difinalisasi_oleh_akun_id = p_akun_id,
        status = 'selesai'
    WHERE id = p_sidang_id;

    COMMIT;
END
SQL);

        $this->execute(<<<'SQL'
CREATE PROCEDURE `sp_validasi_jadwal_bimbingan` (IN `p_id` BIGINT UNSIGNED, IN `p_dosen_id` BIGINT UNSIGNED, IN `p_tanggal` DATE, IN `p_mulai` TIME, IN `p_selesai` TIME, IN `p_status` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci)   BEGIN
    IF p_status <> 'dibatalkan' AND EXISTS (
        SELECT 1 FROM jadwal_bimbingan j
        WHERE j.id <> p_id AND j.dosen_id = p_dosen_id AND j.tanggal = p_tanggal
          AND j.status <> 'dibatalkan'
          AND p_mulai < j.jam_selesai AND p_selesai > j.jam_mulai
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Jadwal bimbingan dosen bentrok dengan jadwal lain';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE PROCEDURE `sp_validasi_jadwal_sidang` (IN `p_id` BIGINT UNSIGNED, IN `p_tanggal` DATE, IN `p_mulai` TIME, IN `p_selesai` TIME, IN `p_lokasi` VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN `p_status` VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci)   BEGIN
    IF p_status <> 'dibatalkan' THEN
        IF EXISTS (
            SELECT 1 FROM sidang s
            WHERE s.id <> p_id AND s.tanggal = p_tanggal AND s.lokasi = p_lokasi
              AND s.status <> 'dibatalkan'
              AND p_mulai < s.jam_selesai AND p_selesai > s.jam_mulai
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Lokasi sudah dipakai sidang lain pada jam tersebut';
        END IF;

        IF EXISTS (
            SELECT 1
            FROM penguji_sidang p1
            JOIN penguji_sidang p2 ON p2.dosen_id = p1.dosen_id AND p2.sidang_id <> p1.sidang_id
            JOIN sidang s2 ON s2.id = p2.sidang_id
            WHERE p1.sidang_id = p_id AND s2.status <> 'dibatalkan'
              AND s2.tanggal = p_tanggal
              AND p_mulai < s2.jam_selesai AND p_selesai > s2.jam_mulai
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Salah satu dosen penguji bentrok dengan sidang lain';
        END IF;
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE PROCEDURE `sp_validasi_penilaian` (IN `p_sidang_id` BIGINT UNSIGNED, IN `p_peserta_id` BIGINT UNSIGNED, IN `p_kriteria_id` BIGINT UNSIGNED, IN `p_nilai` DECIMAL(5,2))   BEGIN
    DECLARE v_bawah DECIMAL(5,2);
    DECLARE v_atas DECIMAL(5,2);
    DECLARE v_hadir VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    IF fn_sidang_final(p_sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penilaian tidak dapat diubah';
    END IF;

    SELECT status_kehadiran INTO v_hadir FROM peserta_sidang WHERE id = p_peserta_id;
    IF v_hadir <> 'hadir' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kehadiran peserta harus dikonfirmasi hadir sebelum dinilai';
    END IF;

    SELECT batas_bawah, batas_atas INTO v_bawah, v_atas
    FROM kriteria_nilai WHERE id = p_kriteria_id;

    IF p_nilai < v_bawah OR p_nilai > v_atas THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Nilai di luar rentang batas_bawah/batas_atas kriteria';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE PROCEDURE `sp_validasi_periode_sidang` (IN `p_periode_id` BIGINT UNSIGNED, IN `p_tanggal` DATE)   BEGIN
    DECLARE v_mulai DATE;
    DECLARE v_selesai DATE;

    SELECT tanggal_mulai, tanggal_selesai INTO v_mulai, v_selesai
    FROM periode_akademik WHERE id = p_periode_id;

    IF p_tanggal < v_mulai OR p_tanggal > v_selesai THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Tanggal sidang berada di luar periode akademik sidang';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        $this->execute('DROP PROCEDURE IF EXISTS `sp_validasi_periode_sidang`');
        $this->execute('DROP PROCEDURE IF EXISTS `sp_validasi_penilaian`');
        $this->execute('DROP PROCEDURE IF EXISTS `sp_validasi_jadwal_sidang`');
        $this->execute('DROP PROCEDURE IF EXISTS `sp_validasi_jadwal_bimbingan`');
        $this->execute('DROP PROCEDURE IF EXISTS `sp_finalisasi_sidang`');
        $this->execute('DROP PROCEDURE IF EXISTS `sp_buka_pendaftaran_skripsi`');
    }
}