<?php
class PendaftaranSeederComponent extends Seeder
{
    public function run()
    {
        // Kosongkan tabel anak sebelum pendaftaran induk.
        $this->truncate('pilihan_dosen');
        $this->truncate('pendaftaran_pembahasan');
        $this->truncate('pendaftaran');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);

        $pendaftar = [
            'Kelompok Demo Pendaftaran 2026'   => ['tanggal' => '2026-11-14 09:00:00', 'nims' => ['2507411002', '2507411004'], 'individu' => false],
            'Kelompok Demo Pendaftaran 2026 B' => ['tanggal' => '2026-11-14 09:00:00', 'nims' => ['2507411003', '2507411005'], 'individu' => false],
            'Kelompok Demo Pendaftaran 2026 C' => ['tanggal' => '2026-11-14 09:00:00', 'nims' => ['2507411009', '2507411010'], 'individu' => false],
            'Kelompok Demo Pendaftaran 2026 D' => ['tanggal' => null, 'nims' => ['2507411011', '2507411012'], 'individu' => false],
            'Pendaftaran Individu Alya'        => ['tanggal' => '2026-11-14 09:00:00', 'nims' => ['2507411001'], 'individu' => true],
            'Pendaftaran Individu Fajar'       => ['tanggal' => '2026-11-14 09:00:00', 'nims' => ['2507411006'], 'individu' => true],
            'Pendaftaran Individu Gita'        => ['tanggal' => null, 'nims' => ['2507411007'], 'individu' => true],
            'Pendaftaran Individu Hendra'      => ['tanggal' => '2026-11-14 09:00:00', 'nims' => ['2507411008'], 'individu' => true],
        ];

        $pembahasanRows = [];
        foreach ($pendaftar as $namaKelompok => $data) {
            $kelompokId = $data['individu']
                ? null
                : $this->idWhere('kelompok', [
                    'periode_akademik_id' => $periodeId,
                    'nama_kelompok'       => $namaKelompok,
                ]);

            $this->insert('pendaftaran', [[
                'kelompok_id'       => $kelompokId,
                'tanggal_pengajuan' => $data['tanggal'],
                'status'            => 'draft',
                'catatan_admin'     => null,
            ]], false);
            $pendaftaranId = (int) $this->db->lastInsertId();

            foreach ($data['nims'] as $nim) {
                $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
                $pembahasanRows[] = [
                    'pendaftaran_id' => $pendaftaranId,
                    'mahasiswa_id'   => $mahasiswaId,
                    'pembahasan_id'  => $this->idWhere('pembahasan', ['mahasiswa_id' => $mahasiswaId]),
                ];
            }
        }

        $this->insert('pendaftaran_pembahasan', $pembahasanRows, false);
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

        $dosen1 = $this->idOf('dosen', 'nip', $nipAndi);
        $dosen2 = $this->idOf('dosen', 'nip', $nipBudi);
        $dosen3 = $this->idOf('dosen', 'nip', $nipRudi);

        // Setiap mahasiswa memilih tiga dosen pada pendaftaran yang diikutinya.
        $pilihanDosenRows = [];
        $pendaftaranMahasiswa = $this->db->prepare(
            'SELECT mahasiswa_id, pendaftaran_id FROM pendaftaran_pembahasan ORDER BY mahasiswa_id'
        );
        $pendaftaranMahasiswa->execute();
        foreach ($pendaftaranMahasiswa->fetchAll(PDO::FETCH_ASSOC) as $pendaftar) {
            foreach ([$dosen1, $dosen2, $dosen3] as $dId) {
                $pilihanDosenRows[] = [
                    'pendaftaran_id' => $pendaftar['pendaftaran_id'],
                    'mahasiswa_id'   => $pendaftar['mahasiswa_id'],
                    'dosen_id'       => $dId,
                ];
            }
        }
        $this->insert('pilihan_dosen', $pilihanDosenRows, false);
    }
}

class StatusPendaftaranSeederComponent extends Seeder
{
    public function run()
    {
        // Kelompok D dan Individu Gita tetap berstatus 'draft', sisanya 'diterima'.
        $nimDiterima = [
            '2507411002',
            '2507411003',
            '2507411009',
            '2507411001',
            '2507411006',
            '2507411008',
        ];
        $cariPendaftaran = $this->db->prepare(
            'SELECT pendaftaran_id FROM pendaftaran_pembahasan WHERE mahasiswa_id = ? LIMIT 1'
        );
        $upd = $this->db->prepare(
            "UPDATE pendaftaran SET status = 'diterima', catatan_admin = ? WHERE id = ?"
        );
        foreach ($nimDiterima as $nim) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
            $cariPendaftaran->execute([$mahasiswaId]);
            $pendaftaranId = $cariPendaftaran->fetchColumn();
            if ($pendaftaranId === false) {
                throw new RuntimeException("Pendaftaran mahasiswa dengan NIM {$nim} tidak ditemukan.");
            }
            $upd->execute(['Pendaftaran diterima untuk pengajuan demo.', $pendaftaranId]);
        }
    }
}

class PendaftaranSidangSeederComponent extends Seeder
{
    private $mahasiswa = [                        
        [
            'nim'           => '2507411002',
            'jenis_sidang'  => 'proposal',
        ],    
        [
            'nim'           => '2507411005',
            'jenis_sidang'  => 'proposal',
        ],        
        [
            'nim'           => '2507411001',
            'jenis_sidang'  => 'proposal',
        ],
        [
            'nim'           => '2507411008',
            'jenis_sidang'  => 'proposal',
        ],
        [
            'nim'           => '2507411010',
            'jenis_sidang'  => 'proposal',
        ],               
    ];

    private $mahasiswaPengajuan = [                
        [
            'nim'           => '2507411004',
            'jenis_sidang'  => 'proposal',
        ],        
        [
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
            $mahasiswaId   = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId = $this->pendaftaranIdForMahasiswa($mahasiswaId);

            $this->insert('pendaftaran_sidang', [[
                'pendaftaran_id' => $pendaftaranId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => $data['jenis_sidang'],
                'percobaan_ke'   => 1,
                'status'         => 'diajukan',
            ]], false);
        }

        foreach ($this->mahasiswa as $data) {
            $mahasiswaId   = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId = $this->pendaftaranIdForMahasiswa($mahasiswaId);

            $this->insert('pendaftaran_sidang', [[
                'pendaftaran_id' => $pendaftaranId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => $data['jenis_sidang'],
                'percobaan_ke'   => 1,
                'status'         => 'diterima',
            ]], false);
        }
    }

    private function pendaftaranIdForMahasiswa($mahasiswaId)
    {
        $stmt = $this->db->prepare(
            'SELECT pendaftaran_id FROM pendaftaran_pembahasan WHERE mahasiswa_id = ? LIMIT 1'
        );
        $stmt->execute([$mahasiswaId]);
        $pendaftaranId = $stmt->fetchColumn();
        if ($pendaftaranId === false) {
            throw new RuntimeException("Pendaftaran pembahasan untuk mahasiswa {$mahasiswaId} tidak ditemukan.");
        }

        return (int) $pendaftaranId;
    }
}

class GrupPendaftaranSeeder extends Seeder
{
    public function run()
    {
        (new PendaftaranSeederComponent())->run();
        (new PilihanDosenSeederComponent())->run();
        (new StatusPendaftaranSeederComponent())->run();
        (new PendaftaranSidangSeederComponent())->run();
    }
}
