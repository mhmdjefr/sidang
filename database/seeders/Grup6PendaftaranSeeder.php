<?php

class PilihanDosenSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pilihan_dosen');

        $andi = $this->idOf('dosen', 'nip', '20390144503122011');
        $siti = $this->idOf('dosen', 'nip', '20390144503122022');
        $rudi = $this->idOf('dosen', 'nip', '20390144503122033');

        // Setiap pendaftaran memakai kombinasi UNIK supaya mudah dicari
        // lewat pilihan_dosen_id di PendaftaranSeeder / PendaftaranPembahasanSeeder.
        $this->insert('pilihan_dosen', [
            ['id_dosen_pertama' => $andi, 'id_dosen_kedua' => $siti, 'id_dosen_ketiga' => $rudi], // Alya (individu)
            ['id_dosen_pertama' => $siti, 'id_dosen_kedua' => $rudi, 'id_dosen_ketiga' => $andi], // Kelompok Bima
            ['id_dosen_pertama' => $siti, 'id_dosen_kedua' => $andi, 'id_dosen_ketiga' => $rudi], // Fajar (individu)
            ['id_dosen_pertama' => $rudi, 'id_dosen_kedua' => $andi, 'id_dosen_ketiga' => $siti], // Gita (individu)
            ['id_dosen_pertama' => $andi, 'id_dosen_kedua' => $rudi, 'id_dosen_ketiga' => $siti], // Hendra (individu)
        ], false);
    }
}

class PendaftaranSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pendaftaran');

        $nipAndi = '20390144503122011'; // Dr. Andi Pratama, M.Kom.
        $nipSiti = '20390144503122022'; // Siti Rahmawati, M.T.
        $nipRudi = '20390144503122033'; // Rudi Hartono, M.Kom.

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $kelompokId = $this->idWhere('kelompok', [
            'periode_akademik_id' => $periodeId,
            'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026',
        ]);

        // Pendaftaran individu (tanpa kelompok), urutan: pilihan pertama, kedua, ketiga.
        $individu = [
            [$nipAndi, $nipSiti, $nipRudi], // Alya
            [$nipSiti, $nipAndi, $nipRudi], // Fajar
            [$nipRudi, $nipAndi, $nipSiti], // Gita
            [$nipAndi, $nipRudi, $nipSiti], // Hendra
        ];

        $rows = [];

        foreach ($individu as $pilihan) {
            $rows[] = [
                'kelompok_id'      => null,
                'pilihan_dosen_id' => $this->pilihanDosenId(...$pilihan),
                'status'           => 'diajukan',
                'catatan_admin'    => null,
            ];
        }

        // Pendaftaran kelompok
        $rows[] = [
            'kelompok_id'      => $kelompokId,
            'pilihan_dosen_id' => $this->pilihanDosenId($nipSiti, $nipRudi, $nipAndi),
            'status'           => 'diajukan',
            'catatan_admin'    => null,
        ];

        $this->insert('pendaftaran', $rows, false);
    }

    private function pilihanDosenId($nipPertama, $nipKedua, $nipKetiga)
    {
        return $this->idWhere('pilihan_dosen', [
            'id_dosen_pertama' => $this->idOf('dosen', 'nip', $nipPertama),
            'id_dosen_kedua'   => $this->idOf('dosen', 'nip', $nipKedua),
            'id_dosen_ketiga'  => $this->idOf('dosen', 'nip', $nipKetiga),
        ]);
    }
}

class PendaftaranPembahasanSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pendaftaran_pembahasan');

        $now = '2026-11-14 09:00:00';

        $nipAndi = '20390144503122011'; // Dr. Andi Pratama, M.Kom.
        $nipSiti = '20390144503122022'; // Siti Rahmawati, M.T.
        $nipRudi = '20390144503122033'; // Rudi Hartono, M.Kom.

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $kelompokId = $this->idWhere('kelompok', [
            'periode_akademik_id' => $periodeId,
            'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026',
        ]);

        // nim => pilihan dosen (pertama, kedua, ketiga). Harus sama dengan PendaftaranSeeder.
        // Pendaftaran individu dikenali lewat pilihan_dosen_id-nya yang unik.
        $individu = [
            '2507411001' => [$nipAndi, $nipSiti, $nipRudi], // Alya
            '2507411006' => [$nipSiti, $nipAndi, $nipRudi], // Fajar
            '2507411007' => [$nipRudi, $nipAndi, $nipSiti], // Gita
            '2507411008' => [$nipAndi, $nipRudi, $nipSiti], // Hendra
        ];

        $rows = [];

        foreach ($individu as $nim => $pilihan) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);

            $rows[] = [
                'pendaftaran_id'    => $this->idWhere('pendaftaran', [
                    'pilihan_dosen_id' => $this->pilihanDosenId(...$pilihan),
                ]),
                'mahasiswa_id'      => $mahasiswaId,
                'pembahasan_id'     => $this->idWhere('pembahasan', ['mahasiswa_id' => $mahasiswaId]),
                'tanggal_pengajuan' => $now,
            ];
        }

        // Pendaftaran kelompok: diajukan oleh Bima (ketua)
        $bima = $this->idOf('mahasiswa', 'nim', '2507411002');

        $rows[] = [
            'pendaftaran_id'    => $this->idWhere('pendaftaran', ['kelompok_id' => $kelompokId]),
            'mahasiswa_id'      => $bima,
            'pembahasan_id'     => $this->idWhere('pembahasan', ['mahasiswa_id' => $bima]),
            'tanggal_pengajuan' => $now,
        ];

        $this->insert('pendaftaran_pembahasan', $rows, false);
    }

    private function pilihanDosenId($nipPertama, $nipKedua, $nipKetiga)
    {
        return $this->idWhere('pilihan_dosen', [
            'id_dosen_pertama' => $this->idOf('dosen', 'nip', $nipPertama),
            'id_dosen_kedua'   => $this->idOf('dosen', 'nip', $nipKedua),
            'id_dosen_ketiga'  => $this->idOf('dosen', 'nip', $nipKetiga),
        ]);
    }
}

class Grup6PendaftaranSeeder extends Seeder
{
    public function run()
    {
        (new PilihanDosenSeederComponent())->run();
        (new PendaftaranSeederComponent())->run();
        (new PendaftaranPembahasanSeederComponent())->run();
    }
}
