<?php
class PendaftaranSeederComponent extends Seeder
{
    public function run()
    {
        // pilihan_dosen = anak dari pendaftaran (diisi PilihanDosenSeederComponent). Dikosongkan
        // lebih dulu karena memiliki FK ke pendaftaran.
        $this->truncate('pilihan_dosen');
        $this->truncate('pendaftaran');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);

        $daftarKelompok = [
            'Kelompok Demo Pendaftaran 2026'   => '2026-11-14 09:00:00',
            'Kelompok Demo Pendaftaran 2026 B' => '2026-11-14 09:00:00',
            'Kelompok Demo Pendaftaran 2026 C' => '2026-11-14 09:00:00',
            'Kelompok Demo Pendaftaran 2026 D' => null,
            'Pendaftaran Individu Alya'        => '2026-11-14 09:00:00',
            'Pendaftaran Individu Fajar'       => '2026-11-14 09:00:00',
            'Pendaftaran Individu Gita'        => null,
            'Pendaftaran Individu Hendra'      => '2026-11-14 09:00:00',
        ];

        // Simpan data pendaftaran (1 pendaftaran per kelompok), dimulai dari status 'draft'
        $pendaftaranRows = [];
        foreach ($daftarKelompok as $namaKelompok => $tanggalPengajuan) {
            $pendaftaranRows[] = [
                'kelompok_id' => $this->idWhere('kelompok', [
                    'periode_akademik_id' => $periodeId,
                    'nama_kelompok'       => $namaKelompok,
                ]),
                'tanggal_pengajuan' => $tanggalPengajuan,
                'status'            => 'draft',
                'catatan_admin'     => null,
            ];
        }
        $this->insert('pendaftaran', $pendaftaranRows, false);
    }
}

class PilihanDosenSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pilihan_dosen');

        $nipAndi = '20390144503122011'; // Dr. Andi Pratama, M.Kom.
        $nipBudi = '20390144503122022'; // Budi Setiawan, M.T.
        $nipRudi = '20390144503122033'; // Rudi Hartono, M.Kom.

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $dosen1 = $this->idOf('dosen', 'nip', $nipAndi);
        $dosen2 = $this->idOf('dosen', 'nip', $nipBudi);
        $dosen3 = $this->idOf('dosen', 'nip', $nipRudi);

        $daftarKelompok = [
            'Kelompok Demo Pendaftaran 2026',
            'Kelompok Demo Pendaftaran 2026 B',
            'Kelompok Demo Pendaftaran 2026 C',
            'Kelompok Demo Pendaftaran 2026 D',
            'Pendaftaran Individu Alya',
            'Pendaftaran Individu Fajar',
            'Pendaftaran Individu Gita',
            'Pendaftaran Individu Hendra',
        ];

        // Setiap kelompok pasti memilih tepat 3 dosen (3 baris di tabel pilihan_dosen)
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
            'Kelompok Demo Pendaftaran 2026'   => ['2507411002', '2507411004'],
            'Kelompok Demo Pendaftaran 2026 B' => ['2507411003', '2507411005'],
            'Kelompok Demo Pendaftaran 2026 C' => ['2507411009', '2507411010'],
            'Kelompok Demo Pendaftaran 2026 D' => ['2507411011', '2507411012'],
            'Pendaftaran Individu Alya'        => ['2507411001'],
            'Pendaftaran Individu Fajar'       => ['2507411006'],
            'Pendaftaran Individu Gita'        => ['2507411007'],
            'Pendaftaran Individu Hendra'      => ['2507411008'],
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

        // Kelompok D dan Individu Gita tetap berstatus 'draft', sisanya 'diterima'
        $kelompokDiterima = [
            'Kelompok Demo Pendaftaran 2026',
            'Kelompok Demo Pendaftaran 2026 B',
            'Kelompok Demo Pendaftaran 2026 C',
            'Pendaftaran Individu Alya',
            'Pendaftaran Individu Fajar',
            'Pendaftaran Individu Hendra',
        ];
        $upd = $this->db->prepare(
            "UPDATE pendaftaran SET status = 'diterima', catatan_admin = ? WHERE kelompok_id = ?"
        );
        foreach ($kelompokDiterima as $namaKelompok) {
            $kelompokId = $this->idWhere('kelompok', [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => $namaKelompok,
            ]);
            $upd->execute(['Pendaftaran diterima untuk pengajuan demo.', $kelompokId]);
        }
    }
}

class PendaftaranSidangSeederComponent extends Seeder
{
    private $mahasiswa = [                        
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
            'nim'           => '2507411002',
            'jenis_sidang'  => 'proposal',
        ],    
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B',
            'nim'           => '2507411005',
            'jenis_sidang'  => 'proposal',
        ],        
        [
            'nama_kelompok' => 'Pendaftaran Individu Alya',
            'nim'           => '2507411001',
            'jenis_sidang'  => 'proposal',
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'jenis_sidang'  => 'proposal',
        ],
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 C',
            'nim'           => '2507411010',
            'jenis_sidang'  => 'proposal',
        ],               
    ];

    private $mahasiswaPengajuan = [                
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
            'nim'           => '2507411004',
            'jenis_sidang'  => 'proposal',
        ],        
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B',
            'nim'           => '2507411003',
            'jenis_sidang'  => 'proposal',
        ],                  
    ];

    public function run()
    {
        // pendaftaran_sidang = induk dari sidang dan turunannya (diisi komponen berikutnya). Semuanya
        // dikosongkan lebih dulu, anak lebih dulu, karena memiliki FK ke pendaftaran_sidang.
        $this->truncate('revisi');
        $this->truncate('riwayat_penilaian');
        $this->truncate('penilaian_sidang');
        $this->truncate('peserta_sidang');
        $this->truncate('penguji_sidang');
        $this->truncate('sidang');
        $this->truncate('pendaftaran_sidang');

        foreach ($this->mahasiswaPengajuan as $data) {
            $kelompokId    = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId   = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId = $this->idOf('pendaftaran', 'kelompok_id', $kelompokId);

            $this->insert('pendaftaran_sidang', [[
                'pendaftaran_id' => $pendaftaranId,
                'kelompok_id'    => $kelompokId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => $data['jenis_sidang'],
                'percobaan_ke'   => 1,
                'status'         => 'diajukan',
            ]], false);
        }

        foreach ($this->mahasiswa as $data) {
            $kelompokId    = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId   = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId = $this->idOf('pendaftaran', 'kelompok_id', $kelompokId);

            $this->insert('pendaftaran_sidang', [[
                'pendaftaran_id' => $pendaftaranId,
                'kelompok_id'    => $kelompokId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => $data['jenis_sidang'],
                'percobaan_ke'   => 1,
                'status'         => 'diterima',
            ]], false);
        }
    }
}

class GrupPendaftaranSeeder extends Seeder
{
    public function run()
    {
        (new PendaftaranSeederComponent())->run();
        (new PilihanDosenSeederComponent())->run();
        (new PendaftaranPembahasanSeederComponent())->run();
        (new PendaftaranSidangSeederComponent())->run();
    }
}
