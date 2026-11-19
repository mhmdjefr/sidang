<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * TIDAK DIDUKUNG API Phinx: view (6). Alias rusak `y``y` dll dari dump sudah dibetulkan. kelompok.jenis_penelitian sudah dihapus: v_fakta_penilaian memakai jumlah_anggota, v_ketua_kelompok memakai jumlah_anggota_aktif.
 */
final class CreateViews extends AbstractMigration
{
    public function up(): void
    {
        foreach ([
            'v_validasi_nilai_akhir',
            'v_nilai_peserta',
            'v_kompen_skripsi',
            'v_ketua_kelompok',
            'v_kesiapan_sidang',
            'v_fakta_penilaian',
        ] as $viewName) {
            $this->execute("DROP VIEW IF EXISTS `{$viewName}`");
        }

        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_fakta_penilaian`  AS SELECT `pa`.`id` AS `periode_id`, `pa`.`tahun_ajaran` AS `tahun_ajaran`, `pa`.`semester` AS `semester`, `s`.`id` AS `sidang_id`, `s`.`jenis_sidang` AS `jenis_sidang`, `s`.`tanggal` AS `tanggal_sidang`, `kel`.`id` AS `kelompok_id`, `kel`.`nama_kelompok` AS `nama_kelompok`, (SELECT COUNT(*) FROM `anggota_kelompok` `ag` WHERE `ag`.`kelompok_id` = `kel`.`id` AND `ag`.`status_konfirmasi` = 'disetujui') AS `jumlah_anggota`, `kel`.`periode_akademik_id` AS `periode_kelompok_id`, `m`.`id` AS `mahasiswa_id`, `m`.`nim` AS `nim`, `m`.`angkatan` AS `angkatan`, `pr`.`nama` AS `program_studi`, `j`.`nama` AS `jurusan`, `d`.`id` AS `dosen_penguji_id`, `pj`.`peran_penguji` AS `peran_penguji`, `kn`.`id` AS `kriteria_id`, `kn`.`nama` AS `kriteria`, `kn`.`bobot` AS `bobot`, `pn`.`nilai` AS `nilai` FROM ((((((((((`penilaian_sidang` `pn` join `peserta_sidang` `p` on((`p`.`id` = `pn`.`peserta_sidang_id`))) join `sidang` `s` on((`s`.`id` = `pn`.`sidang_id`))) join `kelompok` `kel` on((`kel`.`id` = `s`.`kelompok_id`))) join `periode_akademik` `pa` on((`pa`.`id` = `s`.`periode_akademik_id`))) join `mahasiswa` `m` on((`m`.`id` = `p`.`mahasiswa_id`))) join `program_studi` `pr` on((`pr`.`id` = `m`.`program_studi_id`))) join `jurusan` `j` on((`j`.`id` = `pr`.`jurusan_id`))) join `penguji_sidang` `pj` on((`pj`.`id` = `pn`.`penguji_sidang_id`))) join `dosen` `d` on((`d`.`id` = `pj`.`dosen_id`))) join `kriteria_nilai` `kn` on((`kn`.`id` = `pn`.`kriteria_nilai_id`)))
SQL);

        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_kesiapan_sidang`  AS SELECT `y`.`kelompok_id` AS `kelompok_id`, `y`.`mahasiswa_id` AS `mahasiswa_id`, `y`.`nim` AS `nim`, `y`.`tahap` AS `tahap`, `y`.`minimal_bimbingan` AS `minimal_bimbingan`, `y`.`bimbingan_selesai` AS `bimbingan_selesai`, `y`.`disetujui_pembimbing` AS `disetujui_pembimbing`, `y`.`tanggal_layak_skripsi` AS `tanggal_layak_skripsi`, ((`y`.`bimbingan_selesai` >= `y`.`minimal_bimbingan`) and (`y`.`disetujui_pembimbing` = 1) and ((`y`.`tahap` = 'proposal') or ((`y`.`tanggal_layak_skripsi` is not null) and (`y`.`tanggal_layak_skripsi` <= curdate())))) AS `memenuhi_syarat` FROM (select `ak`.`kelompok_id` AS `kelompok_id`,`ak`.`mahasiswa_id` AS `mahasiswa_id`,`m`.`nim` AS `nim`,`t`.`tahap` AS `tahap`,`t`.`minimal_bimbingan` AS `minimal_bimbingan`,`fn_bimbingan_selesai`(`ak`.`mahasiswa_id`,`t`.`tahap`) AS `bimbingan_selesai`,`fn_disetujui_pembimbing`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`,`t`.`tahap`) AS `disetujui_pembimbing`,(case when (`t`.`tahap` = 'skripsi') then `fn_tanggal_layak_skripsi`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`) end) AS `tanggal_layak_skripsi` from ((`anggota_kelompok` `ak` join `mahasiswa` `m` on((`m`.`id` = `ak`.`mahasiswa_id`))) join `aturan_tahap` `t`) where (`ak`.`status_konfirmasi` = 'disetujui')) AS `y`
SQL);

        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_ketua_kelompok`  AS SELECT `k`.`id` AS `kelompok_id`, `k`.`periode_akademik_id` AS `periode_akademik_id`, `k`.`nama_kelompok` AS `nama_kelompok`, (SELECT COUNT(*) FROM `anggota_kelompok` `ag` WHERE `ag`.`kelompok_id` = `k`.`id` AND `ag`.`status_konfirmasi` IN ('menunggu','disetujui')) AS `jumlah_anggota_aktif`, `m`.`id` AS `ketua_mahasiswa_id`, `m`.`nim` AS `ketua_nim`, `m`.`nama` AS `ketua_nama`, (((SELECT COUNT(*) FROM `anggota_kelompok` `ag2` WHERE `ag2`.`kelompok_id` = `k`.`id` AND `ag2`.`status_konfirmasi` IN ('menunggu','disetujui')) > 1) AND (`m`.`id` is null)) AS `wajib_ketua_belum_ada` FROM ((`kelompok` `k` left join `anggota_kelompok` `ak` on(((`ak`.`kelompok_id` = `k`.`id`) and (`ak`.`peran` = 'ketua') and (`ak`.`status_konfirmasi` in ('menunggu','disetujui'))))) left join `mahasiswa` `m` on((`m`.`id` = `ak`.`mahasiswa_id`)))
SQL);

        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_kompen_skripsi`  AS SELECT `z`.`kelompok_id` AS `kelompok_id`, `z`.`mahasiswa_id` AS `mahasiswa_id`, `z`.`nim` AS `nim`, `z`.`batas_waktu` AS `batas_waktu`, `z`.`syarat_terpenuhi_pada` AS `syarat_terpenuhi_pada`, coalesce(`z`.`syarat_terpenuhi_pada`,curdate()) AS `tanggal_acuan`, greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) AS `hari_terlambat`, ceiling((greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) / `z`.`satuan_hari`)) AS `satuan_terlambat`, (ceiling((greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) / `z`.`satuan_hari`)) * `z`.`kompen_per_satuan`) AS `jumlah_kompen` FROM (select `ak`.`kelompok_id` AS `kelompok_id`,`ak`.`mahasiswa_id` AS `mahasiswa_id`,`m`.`nim` AS `nim`,`ako`.`batas_waktu` AS `batas_waktu`,`ako`.`satuan_hari` AS `satuan_hari`,`ako`.`kompen_per_satuan` AS `kompen_per_satuan`,`fn_tanggal_syarat_terpenuhi`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`,'skripsi') AS `syarat_terpenuhi_pada` from (((`anggota_kelompok` `ak` join `kelompok` `k` on((`k`.`id` = `ak`.`kelompok_id`))) join `aturan_kompen` `ako` on((`ako`.`periode_akademik_id` = `k`.`periode_akademik_id`))) join `mahasiswa` `m` on((`m`.`id` = `ak`.`mahasiswa_id`))) where ((`ak`.`status_konfirmasi` = 'disetujui') and (`fn_tanggal_layak_skripsi`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`) is not null))) AS `z`
SQL);

        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_nilai_peserta`  AS SELECT `x`.`peserta_sidang_id` AS `peserta_sidang_id`, `ps`.`sidang_id` AS `sidang_id`, `ps`.`mahasiswa_id` AS `mahasiswa_id`, round((sum((`x`.`rata_nilai` * `k`.`bobot`)) / sum(`k`.`bobot`)),2) AS `nilai_hitung`, min(`x`.`jumlah_penguji`) AS `jumlah_penguji_min` FROM (((select `penilaian_sidang`.`peserta_sidang_id` AS `peserta_sidang_id`,`penilaian_sidang`.`kriteria_nilai_id` AS `kriteria_nilai_id`,avg(`penilaian_sidang`.`nilai`) AS `rata_nilai`,count(0) AS `jumlah_penguji` from `penilaian_sidang` group by `penilaian_sidang`.`peserta_sidang_id`,`penilaian_sidang`.`kriteria_nilai_id`) `x` join `kriteria_nilai` `k` on((`k`.`id` = `x`.`kriteria_nilai_id`))) join `peserta_sidang` `ps` on((`ps`.`id` = `x`.`peserta_sidang_id`))) GROUP BY `x`.`peserta_sidang_id`, `ps`.`sidang_id`, `ps`.`mahasiswa_id`
SQL);

        $this->execute(<<<'SQL'
CREATE SQL SECURITY DEFINER VIEW `v_validasi_nilai_akhir`  AS SELECT `ps`.`id` AS `peserta_sidang_id`, `ps`.`sidang_id` AS `sidang_id`, `ps`.`mahasiswa_id` AS `mahasiswa_id`, `ps`.`nilai_akhir` AS `nilai_tersimpan`, `v`.`nilai_hitung` AS `nilai_hitung`, round((`ps`.`nilai_akhir` - `v`.`nilai_hitung`),2) AS `selisih` FROM (`peserta_sidang` `ps` join `v_nilai_peserta` `v` on((`v`.`peserta_sidang_id` = `ps`.`id`))) WHERE ((`ps`.`nilai_akhir` is not null) AND (`ps`.`nilai_akhir` <> `v`.`nilai_hitung`))
SQL);
    }

    public function down(): void
    {
        $this->execute('DROP VIEW IF EXISTS `v_validasi_nilai_akhir`');
        $this->execute('DROP VIEW IF EXISTS `v_nilai_peserta`');
        $this->execute('DROP VIEW IF EXISTS `v_kompen_skripsi`');
        $this->execute('DROP VIEW IF EXISTS `v_ketua_kelompok`');
        $this->execute('DROP VIEW IF EXISTS `v_kesiapan_sidang`');
        $this->execute('DROP VIEW IF EXISTS `v_fakta_penilaian`');
    }
}