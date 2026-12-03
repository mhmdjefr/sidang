<?php

class VersiKriteriaSeederComponent extends Seeder
{
    public function run()
    {
        // kriteria_nilai = anak dari versi_kriteria (diisi KriteriaNilaiSeederComponentDikosongkan
        // lebih dulu karena memiliki FK ke versi_kriteria.
        $this->truncate('kriteria_nilai');
        $this->truncate('versi_kriteria');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
        ]);

        foreach (['proposal' => 'Proposal Demo 2026/2027', 'skripsi' => 'Skripsi Demo 2026/2027'] as $jenis => $nama) {
            $this->insert('versi_kriteria', [[
                'periode_akademik_id' => $periodeId,
                'jenis_sidang' => $jenis,
                'nama' => $nama,
                'status' => 'aktif',
                'dikunci' => 0,
                'dikunci_pada' => '2027-01-29 23:59:59',
            ]], false);
        }
    }
}

class KriteriaNilaiSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('kriteria_nilai');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
        ]);

        foreach (['proposal' => 'Proposal Demo 2026/2027', 'skripsi' => 'Skripsi Demo 2026/2027'] as $jenis => $nama) {
            $versiId = $this->idWhere('versi_kriteria', [
                'periode_akademik_id' => $periodeId,
                'jenis_sidang' => $jenis,
                'nama' => $nama,
            ]);

            if ($jenis === 'proposal') {
                $this->insert('kriteria_nilai', [
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Orientasi Permasalahan dan Pustaka',
                        'deskripsi' => "Latar Belakang\nPerumusan Masalah\nBatasan Masalah\nTujuan dan Manfaat\nTinjauan Pustaka",
                        'batas_bawah' =>1,
                        'batas_atas' => 5,
                        'bobot' => 25,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Pola / Penyelesaian Masalah',
                        'deskripsi' => 'Metode Pelaksanaan Skripsi',
                        'batas_bawah' =>1,
                        'batas_atas' => 5,
                        'bobot' => 25,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Manfaat Hasil',
                        'deskripsi' => 'Manfaat',
                        'batas_bawah' =>1,
                        'batas_atas' => 5,
                        'bobot' => 25,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Fisibilitas Sumber Daya',
                        'deskripsi' => "Jadwal Pelaksanaan\nPersonalia Skripsi\nPerkiraan Biaya",
                        'batas_bawah' =>1,
                        'batas_atas' => 5,
                        'bobot' => 15,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Kebahasaan',
                        'deskripsi' => "Bahasa Proposal\nDaftar Pustaka (keserasian dan substansi kemutakhiran)",
                        'batas_bawah' =>1,
                        'batas_atas' => 5,
                        'bobot' => 10,
                    ],
                ], false);
            } else {
                $this->insert('kriteria_nilai', [
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Kesesuaian dengan Sistematika Penulisan',
                        'deskripsi' => 'Tata Tulis Laporan',
                        'batas_bawah' => 4.5,
                        'batas_atas' => 10,
                        'bobot' => 1,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Kesesuaian dengan isi laporan',
                        'deskripsi' => 'Tata Tulis Laporan',
                        'batas_bawah' => 4.5,
                        'batas_atas' => 15,
                        'bobot' => 1,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Sesuai dengan format penulisan',
                        'deskripsi' => 'Tata Tulis Laporan',
                        'batas_bawah' => 4.5,
                        'batas_atas' => 10,
                        'bobot' => 1,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Perancangan Alat/Program Aplikasi',
                        'deskripsi' => 'Keterampilan',
                        'batas_bawah' => 4.5,
                        'batas_atas' => 15,
                        'bobot' => 1,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Pembangunan Alat/Program Aplikasi',
                        'deskripsi' => 'Keterampilan',
                        'batas_bawah' => 4.5,
                        'batas_atas' => 10,
                        'bobot' => 1,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Pengujian Alat/Program Aplikasi',
                        'deskripsi' => 'Keterampilan',
                        'batas_bawah' => 4.5,
                        'batas_atas' => 10,
                        'bobot' => 1,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Pengoperasian Alat/Program Aplikasi',
                        'deskripsi' => 'Keterampilan',
                        'batas_bawah' => 4.5,
                        'batas_atas' => 15,
                        'bobot' => 1,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Penyajian Alat/Program Aplikasi',
                        'deskripsi' => 'Keterampilan',
                        'batas_bawah' => 5.5,
                        'batas_atas' => 15,
                        'bobot' => 1,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Konsistensi terhadap jadwal bimbingan',
                        'deskripsi' => 'Etika Kerja',
                        'batas_bawah' => 1.5,
                        'batas_atas' => 4.0,
                        'bobot' => 1,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Tanggung jawab',
                        'deskripsi' => 'Etika Kerja',
                        'batas_bawah' => 1.5,
                        'batas_atas' => 4.0,
                        'bobot' => 1,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Kemampuan bekerjasama',
                        'deskripsi' => 'Etika Kerja',
                        'batas_bawah' => 1.0,
                        'batas_atas' => 3.0,
                        'bobot' => 1,
                    ],
                    [
                        'versi_kriteria_id' => $versiId,
                        'nama' => 'Kepatuhan terhadap Instruksi Kerja / Standar Operasi Kerja',
                        'deskripsi' => 'Etika Kerja',
                        'batas_bawah' => 1.0,
                        'batas_atas' => 4.0,
                        'bobot' => 1,
                    ],
                ], false);
            }
        }
    }
}

class GrupRubrikSeeder extends Seeder
{
    public function run()
    {
        (new VersiKriteriaSeederComponent())->run();
        (new KriteriaNilaiSeederComponent())->run();
    }
}