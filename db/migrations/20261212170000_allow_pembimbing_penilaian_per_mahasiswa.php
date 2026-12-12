<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AllowPembimbingPenilaianPerMahasiswa extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(
            'ALTER TABLE `penguji_sidang`
             DROP INDEX `uq_penguji_sidang_peran`,
             ADD INDEX `idx_penguji_sidang_peran` (`sidang_id`, `peran_penguji`)'
        );

        $this->execute(<<<'SQL'
INSERT INTO penguji_sidang (sidang_id, dosen_id, peran_penguji)
SELECT DISTINCT s.id, bm.dosen_id, 'pembimbing'
  FROM sidang s
  JOIN peserta_sidang ps ON ps.sidang_id = s.id
  JOIN bimbingan_mahasiswa bm ON bm.mahasiswa_id = ps.mahasiswa_id
 WHERE s.jenis_sidang = 'skripsi'
   AND s.waktu_finalisasi IS NULL
   AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
   AND bm.id = (
       SELECT bm2.id
         FROM bimbingan_mahasiswa bm2
        WHERE bm2.mahasiswa_id = ps.mahasiswa_id
          AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
        ORDER BY bm2.id DESC
        LIMIT 1
   )
   AND NOT EXISTS (
       SELECT 1
         FROM penguji_sidang existing
        WHERE existing.sidang_id = s.id
          AND existing.dosen_id = bm.dosen_id
   )
SQL);
    }

    public function down(): void
    {
        $pembimbingAssignments = (int) $this->fetchRow(
            "SELECT COUNT(*) AS jumlah
               FROM penguji_sidang
              WHERE peran_penguji = 'pembimbing'"
        )['jumlah'];
        if ($pembimbingAssignments > 0) {
            throw new RuntimeException(
                'Cannot safely remove pembimbing assignments; preserve assessment history before rolling back.'
            );
        }

        $this->execute(
            'ALTER TABLE `penguji_sidang`
             DROP INDEX `idx_penguji_sidang_peran`,
             ADD UNIQUE INDEX `uq_penguji_sidang_peran` (`sidang_id`, `peran_penguji`)'
        );
    }
}
