<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class LockPenilaianSkripsiAfterSubmission extends AbstractMigration
{
    public function up(): void
    {
        $this->table('penilaian_skripsi_terkunci', [
            'id' => false,
            'primary_key' => ['peserta_sidang_id', 'penguji_sidang_id'],
            'encoding' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ])
            ->addColumn('sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('peserta_sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('penguji_sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('dikunci_oleh_akun_id', 'biginteger', ['signed' => false, 'null' => true])
            ->addColumn('waktu_penguncian', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['peserta_sidang_id', 'sidang_id'], ['name' => 'idx_penilaian_terkunci_peserta_sidang'])
            ->addIndex(['penguji_sidang_id', 'sidang_id'], ['name' => 'idx_penilaian_terkunci_penguji_sidang'])
            ->addForeignKey(['peserta_sidang_id', 'sidang_id'], 'peserta_sidang', ['id', 'sidang_id'], [
                'constraint' => 'fk_penilaian_terkunci_peserta',
                'delete' => 'RESTRICT',
            ])
            ->addForeignKey(['penguji_sidang_id', 'sidang_id'], 'penguji_sidang', ['id', 'sidang_id'], [
                'constraint' => 'fk_penilaian_terkunci_penguji',
                'delete' => 'RESTRICT',
            ])
            ->addForeignKey('dikunci_oleh_akun_id', 'akun', 'id', [
                'constraint' => 'fk_penilaian_terkunci_akun',
                'delete' => 'RESTRICT',
            ])
            ->create();

        $this->execute(<<<'SQL'
INSERT INTO `penilaian_skripsi_terkunci`
    (`sidang_id`, `peserta_sidang_id`, `penguji_sidang_id`)
SELECT s.id, ps.id, pj.id
  FROM sidang s
  JOIN peserta_sidang ps ON ps.sidang_id = s.id
  JOIN penguji_sidang pj ON pj.sidang_id = s.id
  JOIN kriteria_nilai kn
    ON kn.versi_kriteria_id = s.versi_kriteria_id
   AND (
       (pj.peran_penguji = 'pembimbing'
        AND LOWER(TRIM(COALESCE(kn.nama, ''))) <> 'penyajian alat/program aplikasi')
       OR
       (pj.peran_penguji <> 'pembimbing'
        AND LOWER(TRIM(COALESCE(kn.deskripsi, ''))) <> 'etika kerja')
   )
  LEFT JOIN penilaian_sidang pn
    ON pn.sidang_id = s.id
   AND pn.peserta_sidang_id = ps.id
   AND pn.penguji_sidang_id = pj.id
   AND pn.kriteria_nilai_id = kn.id
 WHERE s.jenis_sidang = 'skripsi'
   AND pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2', 'pembimbing')
   AND (
       pj.peran_penguji <> 'pembimbing'
       OR EXISTS (
           SELECT 1
             FROM bimbingan_mahasiswa bm
            WHERE bm.mahasiswa_id = ps.mahasiswa_id
              AND bm.dosen_id = pj.dosen_id
              AND bm.status = 'aktif'
       )
   )
 GROUP BY s.id, ps.id, pj.id
HAVING COUNT(DISTINCT kn.id) > 0
   AND COUNT(DISTINCT pn.kriteria_nilai_id) = COUNT(DISTINCT kn.id)
SQL);
    }

    public function down(): void
    {
        $this->table('penilaian_skripsi_terkunci')->drop()->save();
    }
}
