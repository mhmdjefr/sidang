<?php
class PendaftaranSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pilihan_dosen');
        $this->truncate('pendaftaran');

        $nipAndi = '20390144503122011'; // Dr. Andi Pratama, M.Kom.
        $nipSiti = '20390144503122022'; // Siti Rahmawati, M.T.
        $nipRudi = '20390144503122033'; // Rudi Hartono, M.Kom.

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $dosen1 = $this->idOf('dosen', 'nip', $nipAndi);
        $dosen2 = $this->idOf('dosen', 'nip', $nipSiti);
        $dosen3 = $this->idOf('dosen', 'nip', $nipRudi);

        $daftarKelompok = [
            'Kelompok Demo Pendaftaran 2026',
            'Pendaftaran Individu Alya',
            'Pendaftaran Individu Fajar',
            'Pendaftaran Individu Gita',
            'Pendaftaran Individu Hendra',
        ];

        // 1. Simpan data pendaftaran (1 pendaftaran per kelompok)
        $pendaftaranRows = [];
        foreach ($daftarKelompok as $namaKelompok) {
            $pendaftaranRows[] = [
                'kelompok_id' => $this->idWhere('kelompok', [
                    'periode_akademik_id' => $periodeId,
                    'nama_kelompok'       => $namaKelompok,
                ]),
                'tanggal_pengajuan' => '2026-11-14 09:00:00',
                'status'            => 'draft',
                'catatan_admin'     => null,
            ];
        }
        $this->insert('pendaftaran', $pendaftaranRows, false);

        // 2. Setiap kelompok pasti memilih tepat 3 dosen (3 baris di tabel pilihan_dosen)
        $pilihanDosenRows = [];
        foreach ($daftarKelompok as $namaKelompok) {
            $kelompokId = $this->idWhere('kelompok', [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => $namaKelompok,
            ]);
            $pendaftaranId = $this->idWhere('pendaftaran', ['kelompok_id' => $kelompokId]);

            foreach ([$dosen1, $dosen2, $dosen3] as $dId) {
                $pilihanDosenRows[] = [
                    'pendaftaran_id' => $pendaftaranId,
                    'dosen_id'       => $dId,
                ];
            }
        }
        $this->insert('pilihan_dosen', $pilihanDosenRows, false);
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