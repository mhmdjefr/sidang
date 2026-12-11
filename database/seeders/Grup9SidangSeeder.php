<?php
class SidangSeederComponent extends Seeder
{
    private $mahasiswa = [
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B',
            'nim'           => '2507411003',
            'jenis_sidang'  => 'proposal',
            'tanggal'       => '2026-12-23',
            'jam_mulai'     => '09:00:00',
            'jam_selesai'   => '10:30:00',
            'lokasi'        => 'Ruang Seminar TIK 1',
            'status_sidang' => 'terjadwal',
        ],
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B',
            'nim'           => '2507411005',
            'jenis_sidang'  => 'proposal',
            'tanggal'       => '2026-11-23',
            'jam_mulai'     => '10:45:00',
            'jam_selesai'   => '12:15:00',
            'lokasi'        => 'Ruang Seminar TIK 1',
            'status_sidang' => 'terjadwal',
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'jenis_sidang'  => 'proposal',
            'tanggal'       => '2026-11-16',
            'jam_mulai'     => '13:00:00',
            'jam_selesai'   => '14:30:00',
            'lokasi'        => 'Ruang Seminar TIK 2',
            'status_sidang' => 'terjadwal',
        ],
    ];

    public function run()
    {
        $this->truncate('riwayat_penilaian');
        $this->truncate('penilaian_sidang');
        $this->truncate('peserta_sidang');
        $this->truncate('penguji_sidang');
        $this->truncate('sidang');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);

        foreach ($this->mahasiswa as $data) {
            $kelompokId          = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId         = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId       = $this->idOf('pendaftaran', 'kelompok_id', $kelompokId);
            $pendaftaranSidangId = $this->idWhere('pendaftaran_sidang', [
                'pendaftaran_id' => $pendaftaranId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => $data['jenis_sidang'],
            ]);
            $versiKriteriaId = $this->idWhere('versi_kriteria', [
                'periode_akademik_id' => $periodeId,
                'jenis_sidang'        => $data['jenis_sidang'],
                'status'              => 'aktif',
            ]);

            $this->insert('sidang', [[
                'pendaftaran_sidang_id' => $pendaftaranSidangId,
                'kelompok_id'           => $kelompokId,
                'mahasiswa_id'          => $mahasiswaId,
                'jenis_sidang'          => $data['jenis_sidang'],
                'versi_kriteria_id'     => $versiKriteriaId,
                'periode_akademik_id'   => $periodeId,
                'tanggal'               => $data['tanggal'],
                'jam_mulai'             => $data['jam_mulai'],
                'jam_selesai'           => $data['jam_selesai'],
                'lokasi'                => $data['lokasi'],
                'status'                => $data['status_sidang'],
                'mode_penjadwalan'      => 'manual',
            ]], false);
        }
    }
}

class PengujiSidangSeederComponent extends Seeder
{
    private $mahasiswa = [
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B',
            'nim'           => '2507411003',
            'jenis_sidang'  => 'proposal',
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002 (Budi)
                'anggota_1'     => '20390144503122033', // demo.dosen003 (Rudi)
                'anggota_2'     => '20390144503122044', // demo.dosen004 (Maya)
            ],
        ],
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B',
            'nim'           => '2507411005',
            'jenis_sidang'  => 'proposal',
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002 (Budi)
                'anggota_1'     => '20390144503122033', // demo.dosen003 (Rudi)
                'anggota_2'     => '20390144503122044', // demo.dosen004 (Maya)
            ],
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'jenis_sidang'  => 'proposal',
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002 (Budi)
                'anggota_1'     => '20390144503122033', // demo.dosen003 (Rudi)
                'anggota_2'     => '20390144503122044', // demo.dosen004 (Maya)
            ],
        ],
    ];

    public function run()
    {
        foreach ($this->mahasiswa as $data) {
            $kelompokId  = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId    = $this->idWhere('sidang', [
                'kelompok_id'  => $kelompokId,
                'mahasiswa_id' => $mahasiswaId,
                'jenis_sidang' => $data['jenis_sidang'],
            ]);

            foreach ($data['penguji'] as $peran => $nipPenguji) {
                $dosenId = $this->idOf('dosen', 'nip', $nipPenguji);
                $this->insert('penguji_sidang', [[
                    'sidang_id'     => $sidangId,
                    'dosen_id'      => $dosenId,
                    'peran_penguji' => $peran,
                ]], false);
            }
        }
    }
}

class PesertaSidangSeederComponent extends Seeder
{
    private $mahasiswa = [
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B',
            'nim'           => '2507411003',
            'jenis_sidang'  => 'proposal',
            'hasil'         => null,
            'nilai_akhir'   => null,
        ],
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B',
            'nim'           => '2507411005',
            'jenis_sidang'  => 'proposal',
            'hasil'         => null,
            'nilai_akhir'   => null,
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'jenis_sidang'  => 'proposal',
            'hasil'         => null,
            'nilai_akhir'   => null,
        ],
    ];

    public function run()
    {
        foreach ($this->mahasiswa as $data) {
            $kelompokId  = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId    = $this->idWhere('sidang', [
                'kelompok_id'  => $kelompokId,
                'mahasiswa_id' => $mahasiswaId,
                'jenis_sidang' => $data['jenis_sidang'],
            ]);

            $this->insert('peserta_sidang', [[
                'sidang_id'        => $sidangId,
                'kelompok_id'      => $kelompokId,
                'mahasiswa_id'     => $mahasiswaId,
                'nilai_akhir'      => $data['nilai_akhir'],
                'hasil'            => $data['hasil'],
                'status_kehadiran' => 'belum_dikonfirmasi',
            ]], false);
        }
    }
}

class HendraProposalFinalSeederComponent extends Seeder
{
    public function run()
    {
        $kelompokId  = $this->idOf('kelompok', 'nama_kelompok', 'Pendaftaran Individu Hendra');
        $mahasiswaId = $this->idOf('mahasiswa', 'nim', '2507411008');

        $stmtSidang = $this->db->prepare(
            "SELECT id, versi_kriteria_id
               FROM sidang
              WHERE kelompok_id = ? AND mahasiswa_id = ? AND jenis_sidang = 'proposal'
              LIMIT 1"
        );
        $stmtSidang->execute([$kelompokId, $mahasiswaId]);
        $sidang = $stmtSidang->fetch(PDO::FETCH_ASSOC);
        if (!$sidang) {
            throw new RuntimeException('Sidang proposal Hendra belum tersedia untuk difinalisasi.');
        }

        $sidangId        = (int) $sidang['id'];
        $versiKriteriaId = (int) $sidang['versi_kriteria_id'];

        $pesertaSidangId = (int) $this->idWhere('peserta_sidang', [
            'sidang_id'    => $sidangId,
            'mahasiswa_id' => $mahasiswaId,
        ]);

        // 1) Konfirmasi kehadiran peserta sebelum penilaian
        $this->db->prepare("UPDATE peserta_sidang SET status_kehadiran = 'hadir' WHERE id = ?")
            ->execute([$pesertaSidangId]);

        // 2) Ambil 3 penguji dan seluruh kriteria pada versi_kriteria
        $stmtPenguji = $this->db->prepare(
            "SELECT ps.id AS penguji_sidang_id, d.akun_id
               FROM penguji_sidang ps
               JOIN dosen d ON d.id = ps.dosen_id
              WHERE ps.sidang_id = ?
              ORDER BY ps.id"
        );
        $stmtPenguji->execute([$sidangId]);
        $pengujiList = $stmtPenguji->fetchAll(PDO::FETCH_ASSOC);

        $stmtKriteria = $this->db->prepare(
            "SELECT id, bobot FROM kriteria_nilai WHERE versi_kriteria_id = ? ORDER BY id"
        );
        $stmtKriteria->execute([$versiKriteriaId]);
        $kriteriaList = $stmtKriteria->fetchAll(PDO::FETCH_ASSOC);

        // 3) Isi penilaian_sidang: 3 penguji x semua kriteria
        $nilaiPenguji = [84.00, 85.00, 86.00];
        $setPelaku = $this->db->prepare("SET @app_akun_id = ?");

        $totalBobotNilai = 0.0;
        foreach ($kriteriaList as $kriteria) {
            $sumNilai = 0.0;
            foreach ($pengujiList as $idx => $penguji) {
                $nilai = $nilaiPenguji[$idx % count($nilaiPenguji)];
                $sumNilai += $nilai;

                $setPelaku->execute([$penguji['akun_id'] !== null ? (int) $penguji['akun_id'] : null]);
                $this->insert('penilaian_sidang', [[
                    'peserta_sidang_id' => $pesertaSidangId,
                    'sidang_id'         => $sidangId,
                    'penguji_sidang_id' => (int) $penguji['penguji_sidang_id'],
                    'versi_kriteria_id' => $versiKriteriaId,
                    'kriteria_nilai_id' => (int) $kriteria['id'],
                    'nilai'             => $nilai,
                    'catatan'           => null,
                ]], false);
            }
            $rataKriteria = $sumNilai / count($pengujiList);
            $totalBobotNilai += ((float) $kriteria['bobot'] * $rataKriteria) / 100.0;
        }

        // 4) Set nilai_akhir dan hasil lulus
        $nilaiAkhir = round($totalBobotNilai, 2);
        $this->db->prepare("UPDATE peserta_sidang SET nilai_akhir = ?, hasil = 'lulus' WHERE id = ?")
            ->execute([$nilaiAkhir, $pesertaSidangId]);

        // 5) Finalisasi sidang (trigger otomatis mengubah status menjadi 'selesai')
        $this->db->prepare("UPDATE sidang SET waktu_finalisasi = '2026-10-16 15:00:00' WHERE id = ?")
            ->execute([$sidangId]);
    }
}

class HendraSkripsiSeederComponent extends Seeder
{
    public function run()
    {
        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $versiSkripsiId = $this->idWhere('versi_kriteria', [
            'periode_akademik_id' => $periodeId,
            'jenis_sidang'        => 'skripsi',
            'status'              => 'aktif',
        ]);

        $kelompokId    = $this->idOf('kelompok', 'nama_kelompok', 'Pendaftaran Individu Hendra');
        $mahasiswaId   = $this->idOf('mahasiswa', 'nim', '2507411008');
        $pendaftaranId = $this->idOf('pendaftaran', 'kelompok_id', $kelompokId);

        // 1) Reuse an existing registration or create one for the demo sidang.
        $stmtPendaftaranSidang = $this->db->prepare(
            "SELECT id FROM pendaftaran_sidang
              WHERE pendaftaran_id = ? AND mahasiswa_id = ?
                AND jenis_sidang = 'skripsi' AND percobaan_ke = 1
              LIMIT 1"
        );
        $stmtPendaftaranSidang->execute([$pendaftaranId, $mahasiswaId]);
        $pendaftaranSidangId = $stmtPendaftaranSidang->fetchColumn();

        if ($pendaftaranSidangId === false) {
            $this->insert('pendaftaran_sidang', [[
                'pendaftaran_id' => $pendaftaranId,
                'kelompok_id'    => $kelompokId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => 'skripsi',
                'percobaan_ke'   => 1,
                'status'         => 'diajukan',
            ]], false);
            $pendaftaranSidangId = $this->db->lastInsertId();
        }
        $pendaftaranSidangId = (int) $pendaftaranSidangId;

        // 2) Jadwalkan sidang skripsi Hendra (terjadwal, tanpa finalisasi)
        $this->insert('sidang', [[
            'pendaftaran_sidang_id' => $pendaftaranSidangId,
            'kelompok_id'           => $kelompokId,
            'mahasiswa_id'          => $mahasiswaId,
            'jenis_sidang'          => 'skripsi',
            'versi_kriteria_id'     => $versiSkripsiId,
            'periode_akademik_id'   => $periodeId,
            'tanggal'               => '2026-11-25',
            'jam_mulai'             => '09:00:00',
            'jam_selesai'           => '10:30:00',
            'lokasi'                => 'Ruang Seminar TIK 2',
            'status'                => 'terjadwal',
            'mode_penjadwalan'      => 'manual',
        ]], false);
        $sidangId = (int) $this->db->lastInsertId();

        // 3) Tugaskan 3 penguji (Budi, Rudi, Maya — bukan pembimbing Andi)
        $penguji = [
            'ketua_penguji' => '20390144503122022', // demo.dosen002 (Budi)
            'anggota_1'     => '20390144503122033', // demo.dosen003 (Rudi)
            'anggota_2'     => '20390144503122044', // demo.dosen004 (Maya)
        ];
        foreach ($penguji as $peran => $nipPenguji) {
            $this->insert('penguji_sidang', [[
                'sidang_id'     => $sidangId,
                'dosen_id'      => $this->idOf('dosen', 'nip', $nipPenguji),
                'peran_penguji' => $peran,
            ]], false);
        }

        // 4) Daftarkan peserta sidang skripsi (belum dikonfirmasi, tanpa nilai)
        $this->insert('peserta_sidang', [[
            'sidang_id'        => $sidangId,
            'kelompok_id'      => $kelompokId,
            'mahasiswa_id'     => $mahasiswaId,
            'nilai_akhir'      => null,
            'hasil'            => null,
            'status_kehadiran' => 'belum_dikonfirmasi',
        ]], false);
    }
}

class PenilaianSidangSeederComponent extends Seeder
{
    public function run()
    {
        // Penilaian sidang dikosongkan sesuai kebutuhan data demo.
    }
}

class Grup9SidangSeeder extends Seeder
{
    public function run()
    {
        (new SidangSeederComponent())->run();
        (new PengujiSidangSeederComponent())->run();
        (new PesertaSidangSeederComponent())->run();
        (new HendraProposalFinalSeederComponent())->run();
        (new HendraSkripsiSeederComponent())->run();
        (new PenilaianSidangSeederComponent())->run();
    }
}
