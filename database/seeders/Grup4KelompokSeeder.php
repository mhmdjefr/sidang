<?php

class KelompokSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('kelompok');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);

        $kelompok = [
            [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026',
                'jenis_penelitian'    => 'kelompok',
                'tanggal_pembentukan' => '2026-11-14',
                'status'              => 'menunggu_anggota',
            ],
        ];

        foreach (['Alya', 'Fajar', 'Gita', 'Hendra'] as $nama) {
            $kelompok[] = [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => 'Pendaftaran Individu ' . $nama,
                'jenis_penelitian'    => 'perorangan',
                'tanggal_pembentukan' => '2026-11-14',
                'status'              => 'menunggu_anggota',
            ];
        }

        $this->insert('kelompok', $kelompok, false);
    }
}

class AnggotaKelompokSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('anggota_kelompok');

        $now = '2026-11-14 09:00:00';

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $kelompokId = $this->idWhere('kelompok', [
            'periode_akademik_id' => $periodeId,
            'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026',
        ]);
        $rows = [];
        foreach ([
            ['nim' => '2507411002', 'kelompok_id' => $kelompokId, 'peran' => 'ketua'],
            ['nim' => '2507411003', 'kelompok_id' => $kelompokId, 'peran' => 'anggota'],
            ['nim' => '2507411004', 'kelompok_id' => $kelompokId, 'peran' => 'anggota'],
            ['nim' => '2507411005', 'kelompok_id' => $kelompokId, 'peran' => 'anggota'],
        ] as $member) {
            $rows[] = [
                'kelompok_id'        => $member['kelompok_id'],
                'periode_akademik_id' => $periodeId,
                'mahasiswa_id'       => $this->idOf('mahasiswa', 'nim', $member['nim']),
                'peran'               => $member['peran'],
                'status_konfirmasi'   => 'disetujui',
                'waktu_konfirmasi'    => $now,
            ];
        }

        foreach ([
            '2507411001' => 'Alya',
            '2507411006' => 'Fajar',
            '2507411007' => 'Gita',
            '2507411008' => 'Hendra',
        ] as $nim => $nama) {
            $rows[] = [
                'kelompok_id' => $this->idWhere('kelompok', [
                    'periode_akademik_id' => $periodeId,
                    'nama_kelompok'       => 'Pendaftaran Individu ' . $nama,
                ]),
                'periode_akademik_id' => $periodeId,
                'mahasiswa_id'        => $this->idOf('mahasiswa', 'nim', $nim),
                'peran'               => 'individu',
                'status_konfirmasi'   => 'disetujui',
                'waktu_konfirmasi'    => $now,
            ];
        }

        $this->insert('anggota_kelompok', $rows, false);
    }
}

// class DosenPembimbingKelompokSeederComponent extends Seeder
// {
//     public function run()
//     {
//         $this->truncate('dosen_pembimbing_kelompok');

//         $periodeId = $this->idWhere('periode_akademik', [
//             'tahun_ajaran' => '2026/2027',
//             'semester'     => 'ganjil',
//         ]);

//         $andi  = $this->idOf('dosen', 'nip', '20390144503122011'); // pilihan dosen Bima & Alya
//         $budi  = $this->idOf('dosen', 'nip', '20390144503122022'); // topik Jaringan (Fajar)

//         $penugasan = [
//             // 1 kelompok
//             ['Kelompok Demo Pendaftaran 2026', $andi],
//             // 2 individu
//             ['Pendaftaran Individu Alya',      $andi],
//             ['Pendaftaran Individu Fajar',     $budi],
//         ];

//         $rows = [];
//         foreach ($penugasan as [$namaKelompok, $dosenId]) {
//             $rows[] = [
//                 'kelompok_id'       => $this->idWhere('kelompok', [
//                     'periode_akademik_id' => $periodeId,
//                     'nama_kelompok'       => $namaKelompok,
//                 ]),
//                 'dosen_id'          => $dosenId,
//                 'tanggal_penugasan' => '2026-11-14',
//                 'status'            => 'aktif',
//             ];
//         }

//         $this->insert('dosen_pembimbing_kelompok', $rows, false);
//     }
// }

class Grup4KelompokSeeder extends Seeder
{
    public function run()
    {
        (new KelompokSeederComponent())->run();
        (new AnggotaKelompokSeederComponent())->run();
        
    }
}
