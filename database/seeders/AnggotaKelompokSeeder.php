<?php

class AnggotaKelompokSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('anggota_kelompok');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $kelompokId = $this->idWhere('kelompok', [
            'periode_akademik_id' => $periodeId,
            'nama_kelompok'       => 'Demo Sistem Informasi Akademik',
        ]);

        $this->insert('anggota_kelompok', [
            [
                'kelompok_id'        => $kelompokId,
                'periode_akademik_id' => $periodeId,
                'mahasiswa_id'       => $this->idOf('mahasiswa', 'nim', '26010001'),
                'peran'              => 'ketua',
                'status_konfirmasi'  => 'menunggu',
            ],
            [
                'kelompok_id'        => $kelompokId,
                'periode_akademik_id' => $periodeId,
                'mahasiswa_id'       => $this->idOf('mahasiswa', 'nim', '26010002'),
                'peran'              => 'anggota',
                'status_konfirmasi'  => 'menunggu',
            ],
        ], false);
    }
}
