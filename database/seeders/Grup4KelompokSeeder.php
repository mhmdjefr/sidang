<?php

class KelompokSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('kelompok');

        $this->insert('kelompok', [
            [
                'periode_akademik_id' => 1,
                'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026',
                'tanggal_pembentukan' => '2026-11-14',
                'status'              => 'menunggu_anggota',
            ],
        ], false);
    }
}

class AnggotaKelompokSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('anggota_kelompok');

        $now = '2026-11-14 09:00:00';

        // Alya (mahasiswa_id 1) sengaja tidak masuk kelompok (pendaftaran individu).
        $this->insert('anggota_kelompok', [
            ['kelompok_id' => 1,'periode_akademik_id' => 1, 'mahasiswa_id' => 2, 'peran' => 'ketua',   'status_konfirmasi' => 'disetujui', 'waktu_konfirmasi' => $now],
            ['kelompok_id' => 1,'periode_akademik_id' => 1, 'mahasiswa_id' => 3, 'peran' => 'anggota', 'status_konfirmasi' => 'disetujui', 'waktu_konfirmasi' => $now],
            ['kelompok_id' => 1,'periode_akademik_id' => 1, 'mahasiswa_id' => 4, 'peran' => 'anggota', 'status_konfirmasi' => 'disetujui', 'waktu_konfirmasi' => $now],
            ['kelompok_id' => 1,'periode_akademik_id' => 1, 'mahasiswa_id' => 5, 'peran' => 'anggota', 'status_konfirmasi' => 'disetujui', 'waktu_konfirmasi' => $now],
        ], false);
    }
}

class DosenPembimbingKelompokSeederComponent extends Seeder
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
            'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026',
        ]);

        $this->insert('dosen_pembimbing_kelompok', [
            [
                'kelompok_id'       => $kelompokId,
                'dosen_id'          => $this->idOf('dosen', 'nip', '20390144503122011'),
                'tanggal_penugasan' => '2026-11-01',
                'status'            => 'aktif',
            ],
        ], false);
    }
}

class Grup4KelompokSeeder extends Seeder
{
    public function run()
    {
        (new KelompokSeederComponent())->run();
        (new AnggotaKelompokSeederComponent())->run();
        (new DosenPembimbingKelompokSeederComponent())->run();
    }
}
