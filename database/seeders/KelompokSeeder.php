<?php

class KelompokSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('kelompok');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);

        $this->insert('kelompok', [
            [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => 'Demo Sistem Informasi Akademik',
                'jenis_penelitian'    => 'kelompok',
                'tanggal_pembentukan' => '2026-11-01',
                'status'              => 'menunggu_anggota',
            ],
        ], false);
    }
}
