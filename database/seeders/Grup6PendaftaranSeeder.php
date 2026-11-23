<?php
class PendaftaranSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pendaftaran');

        $nipAndi = '20390144503122011'; // Dr. Andi Pratama, M.Kom.

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $dosenId = $this->idOf('dosen', 'nip', $nipAndi);

        // Skema membatasi satu pendaftaran untuk setiap kelompok.
        $rows = [];
        foreach ([
            'Kelompok Demo Pendaftaran 2026',
            'Pendaftaran Individu Alya',
            'Pendaftaran Individu Fajar',
            'Pendaftaran Individu Gita',
            'Pendaftaran Individu Hendra',
        ] as $namaKelompok) {
            $rows[] = [
                'kelompok_id' => $this->idWhere('kelompok', [
                    'periode_akademik_id' => $periodeId,
                    'nama_kelompok'       => $namaKelompok,
                ]),
                'pilihan_dosen_id'  => $dosenId,
                'tanggal_pengajuan' => '2026-11-14 09:00:00',
                'status'            => 'draft',
                'catatan_admin'     => null,
            ];
        }

        $this->insert('pendaftaran', $rows, false);
    }
}

class PendaftaranPembahasanSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pendaftaran_pembahasan');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $rows = [];
        $pendaftar = [
            'Kelompok Demo Pendaftaran 2026' => ['2507411002', '2507411003', '2507411004', '2507411005'],
            'Pendaftaran Individu Alya'      => ['2507411001'],
            'Pendaftaran Individu Fajar'     => ['2507411006'],
            'Pendaftaran Individu Gita'      => ['2507411007'],
            'Pendaftaran Individu Hendra'    => ['2507411008'],
        ];

        foreach ($pendaftar as $namaKelompok => $nims) {
            $kelompokId = $this->idWhere('kelompok', [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => $namaKelompok,
            ]);
            $pendaftaranId = $this->idWhere('pendaftaran', ['kelompok_id' => $kelompokId]);

            foreach ($nims as $nim) {
                $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
                $rows[] = [
                    'pendaftaran_id' => $pendaftaranId,
                    'kelompok_id'    => $kelompokId,
                    'mahasiswa_id'   => $mahasiswaId,
                    'pembahasan_id'  => $this->idWhere('pembahasan', ['mahasiswa_id' => $mahasiswaId]),
                ];
            }
        }

        $this->insert('pendaftaran_pembahasan', $rows, false);

        $this->db->exec("UPDATE pendaftaran SET status = 'diajukan'");
    }
}

class Grup6PendaftaranSeeder extends Seeder
{
    public function run()
    {
        (new PendaftaranSeederComponent())->run();
        (new PendaftaranPembahasanSeederComponent())->run();
    }
}