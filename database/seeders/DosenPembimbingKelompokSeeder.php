<?php

class DosenPembimbingKelompokSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('dosen_pembimbing_kelompok');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $kelompokId = $this->idWhere('kelompok', [
            'periode_akademik_id' => $periodeId,
            'nama_kelompok'       => 'Demo Sistem Informasi Akademik',
        ]);

        $this->insert('dosen_pembimbing_kelompok', [
            [
                'kelompok_id'      => $kelompokId,
                'dosen_id'         => $this->idOf('dosen', 'nip', 'DEMO-DOSEN-001'),
                'tanggal_penugasan' => '2026-11-01',
                'status'           => 'aktif',
            ],
        ], false);
    }
}
