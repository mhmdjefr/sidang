<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * TIDAK DIDUKUNG API Phinx: stored function (5).
 */
final class CreateFunctions extends AbstractMigration
{
    public function up(): void
    {
        // collation koneksi harus sama dengan tabel (utf8mb4_unicode_ci)
        $this->execute("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

        foreach ([
            'fn_tanggal_syarat_terpenuhi',
            'fn_tanggal_layak_skripsi',
            'fn_sidang_final',
            'fn_disetujui_pembimbing',
            'fn_bimbingan_selesai',
        ] as $functionName) {
            $this->execute("DROP FUNCTION IF EXISTS `{$functionName}`");
        }

        $this->execute(<<<'SQL'
CREATE FUNCTION `fn_bimbingan_selesai` (`p_mahasiswa_id` BIGINT UNSIGNED, `p_tahap` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci) RETURNS INT READS SQL DATA BEGIN
    DECLARE v_jumlah INT;
    SELECT COUNT(*) INTO v_jumlah FROM bimbingan
    WHERE mahasiswa_id = p_mahasiswa_id AND tahap = p_tahap AND status = 'selesai';
    RETURN v_jumlah;
END
SQL);

        $this->execute(<<<'SQL'
CREATE FUNCTION `fn_disetujui_pembimbing` (`p_kelompok_id` BIGINT UNSIGNED, `p_mahasiswa_id` BIGINT UNSIGNED, `p_tahap` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci) RETURNS TINYINT(1) READS SQL DATA BEGIN
    RETURN IF(EXISTS (
        SELECT 1 FROM persetujuan_pembimbing
        WHERE kelompok_id = p_kelompok_id AND mahasiswa_id = p_mahasiswa_id
          AND tahap = p_tahap AND status = 'disetujui'), 1, 0);
END
SQL);

        $this->execute(<<<'SQL'
CREATE FUNCTION `fn_sidang_final` (`p_sidang_id` BIGINT UNSIGNED) RETURNS TINYINT(1) READS SQL DATA BEGIN
    DECLARE v_final DATETIME;
    SELECT waktu_finalisasi INTO v_final FROM sidang WHERE id = p_sidang_id;
    RETURN IF(v_final IS NOT NULL, 1, 0);
END
SQL);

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
    }

    public function down(): void
    {
        $this->execute('DROP FUNCTION IF EXISTS `fn_tanggal_syarat_terpenuhi`');
        $this->execute('DROP FUNCTION IF EXISTS `fn_tanggal_layak_skripsi`');
        $this->execute('DROP FUNCTION IF EXISTS `fn_sidang_final`');
        $this->execute('DROP FUNCTION IF EXISTS `fn_disetujui_pembimbing`');
        $this->execute('DROP FUNCTION IF EXISTS `fn_bimbingan_selesai`');
    }
}