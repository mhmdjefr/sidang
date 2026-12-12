<?php

class KelompokSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('kelompok');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'genap',
        ]);

        $kelompok = [
            [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026',
                'tanggal_pembentukan' => '2026-12-12',
                'status'              => 'menunggu_anggota',
            ],
            [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026 B',
                'tanggal_pembentukan' => '2026-12-15',
                'status'              => 'menunggu_anggota',
            ],
            [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026 C',
                'tanggal_pembentukan' => '2026-12-18',
                'status'              => 'menunggu_anggota',
            ],
            [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026 D',
                'tanggal_pembentukan' => '2026-12-31',
                'status'              => 'menunggu_anggota',
            ],
        ];
        $this->insert('kelompok', $kelompok, false);
    }
}

class AnggotaKelompokSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('anggota_kelompok');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'genap',
        ]);
        $kelompokId = $this->idWhere('kelompok', [
            'periode_akademik_id' => $periodeId,
            'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026',
        ]);
        $kelompokIdB = $this->idWhere('kelompok', [
            'periode_akademik_id' => $periodeId,
            'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026 B',
        ]);
        $kelompokIdC = $this->idWhere('kelompok', [
            'periode_akademik_id' => $periodeId,
            'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026 C',
        ]);
        $kelompokIdD = $this->idWhere('kelompok', [
            'periode_akademik_id' => $periodeId,
            'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026 D',
        ]);
        $waktuKonfirmasi = [
            $kelompokId  => '2026-12-12 09:00:00',
            $kelompokIdB => '2026-12-15 09:00:00',
            $kelompokIdC => '2026-12-18 09:00:00',
            $kelompokIdD => '2026-12-31 09:00:00',
        ];
        $rows = [];
        foreach ([
            ['nim' => '2507411002', 'kelompok_id' => $kelompokId],
            ['nim' => '2507411004', 'kelompok_id' => $kelompokId],
            ['nim' => '2507411003', 'kelompok_id' => $kelompokIdB],
            ['nim' => '2507411005', 'kelompok_id' => $kelompokIdB],
            ['nim' => '2507411009', 'kelompok_id' => $kelompokIdC],
            ['nim' => '2507411010', 'kelompok_id' => $kelompokIdC],
            ['nim' => '2507411011', 'kelompok_id' => $kelompokIdD],
            ['nim' => '2507411012', 'kelompok_id' => $kelompokIdD],
        ] as $member) {
            $rows[] = [
                'kelompok_id'        => $member['kelompok_id'],
                'periode_akademik_id' => $periodeId,
                'mahasiswa_id'       => $this->idOf('mahasiswa', 'nim', $member['nim']),
                'status_konfirmasi'   => 'disetujui',
                'waktu_konfirmasi'    => $waktuKonfirmasi[$member['kelompok_id']],
            ];
        }

        $this->insert('anggota_kelompok', $rows, false);
    }
}

class BimbinganMahasiswaSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('bimbingan_mahasiswa');

        $andi  = $this->idOf('dosen', 'nip', '20390144503122011'); // pilihan dosen Bima, Citra & Alya
        $budi  = $this->idOf('dosen', 'nip', '20390144503122022'); // topik Jaringan (Indah & Fajar)

        $penugasan = [
            '2507411001' => $andi,
            '2507411002' => $andi,
            '2507411003' => $andi,
            '2507411004' => $andi,
            '2507411005' => $andi,
            '2507411006' => $budi,
            '2507411008' => $andi,
            '2507411009' => $budi,
            '2507411010' => $budi,
        ];

        $rows = [];
        foreach ($penugasan as $nim => $dosenId) {
            $rows[] = [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', $nim),
                'dosen_id'     => $dosenId,
                'status'       => 'diterima',
            ];
        }

        $this->insert('bimbingan_mahasiswa', $rows, false);
    }
}

class GrupKelompokSeeder extends Seeder
{
    public function run()
    {
        (new KelompokSeederComponent())->run();
        (new AnggotaKelompokSeederComponent())->run();
        (new BimbinganMahasiswaSeederComponent())->run();
    }
}