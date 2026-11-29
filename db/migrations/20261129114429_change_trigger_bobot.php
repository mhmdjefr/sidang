<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ChangeTriggerBobot extends AbstractMigration
{
    public function up(): void
    {
        $this->execute('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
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
        $this->execute('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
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
    }
}
