<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AllowNonpendingBimbinganStatus extends AbstractMigration
{
    public function up(): void
    {
        $this->execute('DROP TRIGGER IF EXISTS `trg_persetujuan_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_persetujuan_bu`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_persetujuan_bi` BEFORE INSERT ON `persetujuan_pembimbing` FOR EACH ROW BEGIN
    IF NOT EXISTS (
        SELECT 1
          FROM bimbingan_mahasiswa bm
         WHERE bm.mahasiswa_id = NEW.mahasiswa_id
           AND bm.dosen_id = NEW.dosen_id
           AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Persetujuan hanya dapat diberikan oleh dosen pembimbing yang telah menyetujui penugasan';
    END IF;

    IF NEW.status IN ('disetujui', 'ditolak') AND NEW.waktu_keputusan IS NULL THEN
        SET NEW.waktu_keputusan = NOW();
    END IF;
END
SQL);
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_persetujuan_bu` BEFORE UPDATE ON `persetujuan_pembimbing` FOR EACH ROW BEGIN
    IF (NEW.dosen_id <> OLD.dosen_id OR NEW.status <> OLD.status)
       AND NOT EXISTS (
           SELECT 1
             FROM bimbingan_mahasiswa bm
            WHERE bm.mahasiswa_id = NEW.mahasiswa_id
              AND bm.dosen_id = NEW.dosen_id
              AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
       ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Persetujuan hanya dapat diberikan oleh dosen pembimbing yang telah menyetujui penugasan';
    END IF;

    IF NEW.status IN ('disetujui', 'ditolak') AND NEW.waktu_keputusan IS NULL THEN
        SET NEW.waktu_keputusan = NOW();
    END IF;
END
SQL);
        $this->execute('DROP TRIGGER IF EXISTS `trg_bimbingan_bi`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_bimbingan_bi` BEFORE INSERT ON `bimbingan` FOR EACH ROW BEGIN
    DECLARE v_kuota INT UNSIGNED;
    DECLARE v_dosen BIGINT UNSIGNED;
    DECLARE v_status VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    SELECT kuota_bimbingan, dosen_id, status
      INTO v_kuota, v_dosen, v_status
      FROM jadwal_bimbingan
     WHERE id = NEW.jadwal_bimbingan_id
     FOR UPDATE;

    IF v_status <> 'tersedia' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Jadwal bimbingan tidak tersedia';
    END IF;

    IF (SELECT COUNT(*)
          FROM bimbingan
         WHERE jadwal_bimbingan_id = NEW.jadwal_bimbingan_id
           AND status NOT IN ('ditolak', 'dibatalkan')) >= v_kuota THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kuota jadwal bimbingan sudah penuh';
    END IF;

    IF NOT EXISTS (
        SELECT 1
          FROM bimbingan_mahasiswa bm
         WHERE bm.mahasiswa_id = NEW.mahasiswa_id
           AND bm.dosen_id = v_dosen
           AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Mahasiswa hanya dapat bimbingan dengan dosen pembimbing yang telah menyetujui penugasan';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TRIGGER IF EXISTS `trg_persetujuan_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_persetujuan_bu`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_persetujuan_bi` BEFORE INSERT ON `persetujuan_pembimbing` FOR EACH ROW BEGIN
    IF NOT EXISTS (
        SELECT 1
          FROM bimbingan_mahasiswa
         WHERE mahasiswa_id = NEW.mahasiswa_id
           AND dosen_id = NEW.dosen_id
           AND status = 'aktif'
    ) THEN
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
       AND NOT EXISTS (
           SELECT 1
             FROM bimbingan_mahasiswa
            WHERE mahasiswa_id = NEW.mahasiswa_id
              AND dosen_id = NEW.dosen_id
              AND status = 'aktif'
       ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Persetujuan hanya dapat diberikan oleh dosen pembimbing aktif mahasiswa';
    END IF;

    IF NEW.status IN ('disetujui', 'ditolak') AND NEW.waktu_keputusan IS NULL THEN
        SET NEW.waktu_keputusan = NOW();
    END IF;
END
SQL);
        $this->execute('DROP TRIGGER IF EXISTS `trg_bimbingan_bi`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_bimbingan_bi` BEFORE INSERT ON `bimbingan` FOR EACH ROW BEGIN
    DECLARE v_kuota INT UNSIGNED;
    DECLARE v_dosen BIGINT UNSIGNED;
    DECLARE v_status VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    SELECT kuota_bimbingan, dosen_id, status
      INTO v_kuota, v_dosen, v_status
      FROM jadwal_bimbingan
     WHERE id = NEW.jadwal_bimbingan_id
     FOR UPDATE;

    IF v_status <> 'tersedia' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Jadwal bimbingan tidak tersedia';
    END IF;

    IF (SELECT COUNT(*)
          FROM bimbingan
         WHERE jadwal_bimbingan_id = NEW.jadwal_bimbingan_id
           AND status NOT IN ('ditolak', 'dibatalkan')) >= v_kuota THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kuota jadwal bimbingan sudah penuh';
    END IF;

    IF NOT EXISTS (
        SELECT 1
          FROM bimbingan_mahasiswa bm
         WHERE bm.mahasiswa_id = NEW.mahasiswa_id
           AND bm.dosen_id = v_dosen
           AND bm.status = 'aktif'
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Mahasiswa hanya dapat bimbingan dengan pembimbing aktifnya';
    END IF;
END
SQL);
    }
}
