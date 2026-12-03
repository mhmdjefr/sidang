<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ChangeTrigger extends AbstractMigration
{
    public function up(): void
    {
        $this->execute('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bi`');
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

        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bu`');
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

        $this->execute('DROP TRIGGER IF EXISTS `trg_dpk_bi`');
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

        $this->execute('DROP TRIGGER IF EXISTS `trg_dpk_bu`');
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

        $this->execute('DROP TRIGGER IF EXISTS `trg_sidang_bu`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_sidang_bu` BEFORE UPDATE ON `sidang` FOR EACH ROW BEGIN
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
        SET NEW.status = 'selesai';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        $this->execute('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bi`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penguji_sidang_bi` BEFORE INSERT ON `penguji_sidang` FOR EACH ROW BEGIN
    DECLARE v_tanggal DATE;
    DECLARE v_mulai TIME;
    DECLARE v_selesai TIME;

    IF fn_sidang_final(NEW.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penguji tidak dapat diubah';
    END IF;

    IF EXISTS (SELECT 1 FROM dosen_pembimbing_kelompok d
               JOIN sidang s ON s.kelompok_id = d.kelompok_id
               WHERE s.id = NEW.sidang_id AND d.dosen_id = NEW.dosen_id) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pembimbing kelompok tidak boleh menjadi penguji kelompok yang sama';
    END IF;

    SELECT tanggal, jam_mulai, jam_selesai INTO v_tanggal, v_mulai, v_selesai
    FROM sidang WHERE id = NEW.sidang_id;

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
END
SQL);

        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bu`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penguji_sidang_bu` BEFORE UPDATE ON `penguji_sidang` FOR EACH ROW BEGIN
    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penguji tidak dapat diubah';
    END IF;

    IF NEW.dosen_id <> OLD.dosen_id AND EXISTS (
        SELECT 1 FROM dosen_pembimbing_kelompok d
        JOIN sidang s ON s.kelompok_id = d.kelompok_id
        WHERE s.id = NEW.sidang_id AND d.dosen_id = NEW.dosen_id) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pembimbing kelompok tidak boleh menjadi penguji kelompok yang sama';
    END IF;
END
SQL);

        $this->execute('DROP TRIGGER IF EXISTS `trg_dpk_bi`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_dpk_bi` BEFORE INSERT ON `dosen_pembimbing_kelompok` FOR EACH ROW BEGIN
    IF EXISTS (SELECT 1 FROM penguji_sidang p
               JOIN sidang s ON s.id = p.sidang_id
               WHERE s.kelompok_id = NEW.kelompok_id AND p.dosen_id = NEW.dosen_id) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Dosen sudah menjadi penguji kelompok ini: tidak boleh menjadi pembimbing';
    END IF;
END
SQL);

        $this->execute('DROP TRIGGER IF EXISTS `trg_dpk_bu`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_dpk_bu` BEFORE UPDATE ON `dosen_pembimbing_kelompok` FOR EACH ROW BEGIN
    IF (NEW.dosen_id <> OLD.dosen_id OR NEW.kelompok_id <> OLD.kelompok_id)
       AND EXISTS (SELECT 1 FROM penguji_sidang p
                   JOIN sidang s ON s.id = p.sidang_id
                   WHERE s.kelompok_id = NEW.kelompok_id AND p.dosen_id = NEW.dosen_id) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Dosen sudah menjadi penguji kelompok ini: tidak boleh menjadi pembimbing';
    END IF;
END
SQL);

        $this->execute('DROP TRIGGER IF EXISTS `trg_sidang_bu`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_sidang_bu` BEFORE UPDATE ON `sidang` FOR EACH ROW BEGIN
    DECLARE v_kriteria INT;
    DECLARE v_wajib INT;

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
        IF (SELECT COUNT(*) FROM penguji_sidang WHERE sidang_id = OLD.id) <> 3 THEN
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
        FROM kriteria_nilai WHERE versi_kriteria_id = NEW.versi_kriteria_id;

        IF NEW.jenis_sidang = 'proposal' THEN
            SET v_wajib = v_kriteria;
        ELSE
            SET v_wajib = 3 * v_kriteria;
        END IF;

        IF EXISTS (
            SELECT 1 FROM peserta_sidang ps
            WHERE ps.sidang_id = OLD.id AND ps.status_kehadiran = 'hadir'
              AND ((SELECT COUNT(*) FROM penilaian_sidang pn
                    WHERE pn.peserta_sidang_id = ps.id) <> v_wajib
                   OR ps.nilai_akhir IS NULL OR ps.hasil IS NULL)
        ) THEN
            IF NEW.jenis_sidang = 'proposal' THEN
                SIGNAL SQLSTATE '45000'
                  SET MESSAGE_TEXT = 'Penilaian belum lengkap (ketua penguji x semua kriteria) atau hasil belum dihitung';
            ELSE
                SIGNAL SQLSTATE '45000'
                  SET MESSAGE_TEXT = 'Penilaian belum lengkap (3 penguji x semua kriteria) atau hasil belum dihitung';
            END IF;
        END IF;

        SET NEW.status = 'selesai';
    END IF;
END
SQL);
    }
}