<?php

class Grup8RubrikSeeder extends Seeder
{
    public function run()
    {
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
            ]], false);

            $versiId = $this->idWhere('versi_kriteria', [
                'periode_akademik_id' => $periodeId,
                'jenis_sidang' => $jenis,
                'nama' => $nama,
            ]);

            $this->insert('kriteria_nilai', [
                [
                    'versi_kriteria_id' => $versiId,
                    'nama' => 'Penguasaan Materi',
                    'batas_bawah' => 0,
                    'batas_atas' => 100,
                    'bobot' => 30,
                ],
                [
                    'versi_kriteria_id' => $versiId,
                    'nama' => 'Metodologi Penelitian',
                    'batas_bawah' => 0,
                    'batas_atas' => 100,
                    'bobot' => 30,
                ],
                [
                    'versi_kriteria_id' => $versiId,
                    'nama' => 'Kualitas Penulisan',
                    'batas_bawah' => 0,
                    'batas_atas' => 100,
                    'bobot' => 40,
                ],
            ], false);
        }
    }
}
