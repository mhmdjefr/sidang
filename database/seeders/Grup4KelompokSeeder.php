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
            [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026 B',
                'jenis_penelitian'    => 'kelompok',
                'tanggal_pembentukan' => '2026-11-14',
                'status'              => 'menunggu_anggota',
            ],
            [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026 C',
                'jenis_penelitian'    => 'kelompok',
                'tanggal_pembentukan' => '2026-11-14',
                'status'              => 'menunggu_anggota',
            ],
            [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026 D',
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
        $rows = [];
        foreach ([
            ['nim' => '2507411002', 'kelompok_id' => $kelompokId,  'peran' => 'ketua'],
            ['nim' => '2507411004', 'kelompok_id' => $kelompokId,  'peran' => 'anggota'],
            ['nim' => '2507411003', 'kelompok_id' => $kelompokIdB, 'peran' => 'ketua'],
            ['nim' => '2507411005', 'kelompok_id' => $kelompokIdB, 'peran' => 'anggota'],
            ['nim' => '2507411009', 'kelompok_id' => $kelompokIdC, 'peran' => 'ketua'],
            ['nim' => '2507411010', 'kelompok_id' => $kelompokIdC, 'peran' => 'anggota'],
            ['nim' => '2507411011', 'kelompok_id' => $kelompokIdD, 'peran' => 'ketua'],
            ['nim' => '2507411012', 'kelompok_id' => $kelompokIdD, 'peran' => 'anggota'],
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

class DosenPembimbingKelompokSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('dosen_pembimbing_kelompok');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);

        $andi  = $this->idOf('dosen', 'nip', '20390144503122011'); // pilihan dosen Bima, Citra & Alya
        $budi  = $this->idOf('dosen', 'nip', '20390144503122022'); // topik Jaringan (Indah & Fajar)

        $penugasan = [
            // 3 kelompok (Kelompok D sengaja belum punya pembimbing)
            ['Kelompok Demo Pendaftaran 2026',   $andi],
            ['Kelompok Demo Pendaftaran 2026 B', $andi],
            ['Kelompok Demo Pendaftaran 2026 C', $budi],
            // 3 individu (Gita sengaja belum punya pembimbing)
            ['Pendaftaran Individu Alya',      $andi],
            ['Pendaftaran Individu Fajar',     $budi],
            ['Pendaftaran Individu Hendra',    $andi],
        ];

        $rows = [];
        foreach ($penugasan as [$namaKelompok, $dosenId]) {
            $rows[] = [
                'kelompok_id'       => $this->idWhere('kelompok', [
                    'periode_akademik_id' => $periodeId,
                    'nama_kelompok'       => $namaKelompok,
                ]),
                'dosen_id'          => $dosenId,
                'tanggal_penugasan' => '2026-11-14',
                'status'            => 'aktif',
            ];
        }

        $this->insert('dosen_pembimbing_kelompok', $rows, false);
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