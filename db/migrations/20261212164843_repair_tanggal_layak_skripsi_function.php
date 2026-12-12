<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class RepairTanggalLayakSkripsiFunction extends AbstractMigration
{
    public function up(): void
    {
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
    }

    public function down(): void
    {
        throw new RuntimeException(
            'This repair cannot be safely rolled back: the previous function signature is incompatible with the active triggers.'
        );
    }
}
