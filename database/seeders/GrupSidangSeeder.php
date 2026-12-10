<?php

// DEPLOY TRACK: tanggal proposal demo Alya/Hendra dimundurkan agar lolos trigger kelayakan skripsi.
class SidangSeederComponent extends Seeder
{
    private $mahasiswa = [
        [
            'pendaftaran_key' => 'Pendaftaran Individu Alya',
            'nim'           => '2507411001',
            'tanggal'       => '2026-12-05',
            'jam_mulai'     => '09:00:00',
            'jam_selesai'   => '10:30:00',
            'lokasi'        => 'Ruang Seminar TIK 1',
        ],
        [
            'pendaftaran_key' => 'Kelompok Demo Pendaftaran 2026',
            'nim'           => '2507411002', // Bima
            'tanggal'       => '2027-02-03',
            'jam_mulai'     => '09:00:00',
            'jam_selesai'   => '10:30:00',
            'lokasi'        => 'Ruang Seminar TIK 1',
        ],
        [
            'pendaftaran_key' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'tanggal'       => '2026-12-06',
            'jam_mulai'     => '09:00:00',
            'jam_selesai'   => '10:30:00',
            'lokasi'        => 'Ruang Seminar TIK 1',
        ],
        [
            'pendaftaran_key' => 'Kelompok Demo Pendaftaran 2026 C',
            'nim'           => '2507411010', // Joko
            'tanggal'       => '2027-02-05',
            'jam_mulai'     => '09:00:00',
            'jam_selesai'   => '10:30:00',
            'lokasi'        => 'Ruang Seminar TIK 1',
        ],
    ];

    public function run()
    {
        // sidang = induk dari penguji, peserta, penilaian, dan revisi (diisi komponen berikutnya).
        // Dikosongkan lebih dulu, anak lebih dulu, karena memiliki FK ke sidang.
        $this->truncate('revisi');
        $this->truncate('riwayat_penilaian');
        $this->truncate('penilaian_sidang');
        $this->truncate('peserta_sidang');
        $this->truncate('penguji_sidang');
        $this->truncate('sidang');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'genap',
        ]);
        $versiProposalId = $this->idWhere('versi_kriteria', [
            'periode_akademik_id' => $periodeId,
            'jenis_sidang'        => 'proposal',
            'status'              => 'aktif',
        ]);

        foreach ($this->mahasiswa as $data) {
            $mahasiswaId         = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId       = PendaftaranSeederComponent::idForApplication($data['pendaftaran_key']);
            $pendaftaranSidangId = $this->idWhere('pendaftaran_sidang', [
                'pendaftaran_id' => $pendaftaranId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => 'proposal',
            ]);

            $this->insert('sidang', [[
                'pendaftaran_sidang_id' => $pendaftaranSidangId,
                'mahasiswa_id'          => $mahasiswaId,
                'jenis_sidang'          => 'proposal',
                'versi_kriteria_id'     => $versiProposalId,
                'periode_akademik_id'   => $periodeId,
                'tanggal'               => $data['tanggal'],
                'jam_mulai'             => $data['jam_mulai'],
                'jam_selesai'           => $data['jam_selesai'],
                'lokasi'                => $data['lokasi'],
                'status'                => 'diterima',
                'mode_penjadwalan'      => 'manual',
            ]], false);
        }

        $mahasiswaEkaId         = $this->idOf('mahasiswa', 'nim', '2507411005');
        $pendaftaranEkaId       = PendaftaranSeederComponent::idForApplication('Kelompok Demo Pendaftaran 2026 B');
        $pendaftaranSidangEkaId = $this->idWhere('pendaftaran_sidang', [
            'pendaftaran_id' => $pendaftaranEkaId,
            'mahasiswa_id'   => $mahasiswaEkaId,
            'jenis_sidang'   => 'proposal',
        ]);
        $this->insert('sidang', [[
                'pendaftaran_sidang_id' => $pendaftaranSidangEkaId,
                'mahasiswa_id'          => $mahasiswaEkaId,
                'jenis_sidang'          => 'proposal',
                'versi_kriteria_id'     => $versiProposalId,
                'periode_akademik_id'   => $periodeId,
                'tanggal'               => '2027-02-06',
                'jam_mulai'             => '11:00:00', // setelah sidang Alya (09:00-10:30) agar penguji tidak bentrok
                'jam_selesai'           => '12:00:00',
                'lokasi'                => "https://www.zoom.com/en/lp/my-notes?",
                'status'                => 'terjadwal',
                'mode_penjadwalan'      => 'manual',
            ]], false);
    }
}

class PengujiSidangSeederComponent extends Seeder
{
    // Pembimbing: Andi (...011) untuk Alya, Bima, Hendra; Budi (...022) untuk Joko.
    // Pembimbing tidak boleh menjadi penguji mahasiswa yang dibimbingnya.
    private $mahasiswa = [
        [
            'nim'           => '2507411001',
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002
                'anggota_1'     => '20390144503122033', // demo.dosen003
                'anggota_2'     => '20390144503122044', // demo.dosen004
            ],
        ],
        [
            'nim'           => '2507411002',
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002
                'anggota_1'     => '20390144503122033', // demo.dosen003
                'anggota_2'     => '20390144503122044', // demo.dosen004
            ],
        ],
        [
            'nim'           => '2507411008',
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002
                'anggota_1'     => '20390144503122033', // demo.dosen003
                'anggota_2'     => '20390144503122044', // demo.dosen004
            ],
        ],
        [
            // Eka: terjadwal proposal, belum dinilai. Pembimbing Andi (...011), jadi bukan penguji.
            'nim'           => '2507411005',
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002
                'anggota_1'     => '20390144503122033', // demo.dosen003
                'anggota_2'     => '20390144503122044', // demo.dosen004
            ],
        ],
        [
            'nim'           => '2507411010',
            'penguji'       => [
                'ketua_penguji' => '20390144503122011', // demo.dosen001
                'anggota_1'     => '20390144503122033', // demo.dosen003
                'anggota_2'     => '20390144503122044', // demo.dosen004
            ],            
        ],
        
    ];

    public function run()
    {
        foreach ($this->mahasiswa as $data) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId    = $this->idWhere('sidang', [
                'mahasiswa_id' => $mahasiswaId,
                'jenis_sidang' => 'proposal',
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
        ['nim' => '2507411001'],
        ['nim' => '2507411002'],
        ['nim' => '2507411008'],
        ['nim' => '2507411010'],
        ['nim' => '2507411005'], // Eka
    ];

    public function run()
    {
        foreach ($this->mahasiswa as $data) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId    = $this->idWhere('sidang', [
                'mahasiswa_id' => $mahasiswaId,
                'jenis_sidang' => 'proposal',
            ]);

            // nilai_akhir dan hasil dikosongkan: sidang belum difinalisasi.
            // Eka belum sidang: kehadiran default 'belum_dikonfirmasi', tanpa penilaian.
            $row = [
                'sidang_id'    => $sidangId,
                'mahasiswa_id' => $mahasiswaId,
            ];
            if (empty($data['belum_sidang'])) {
                $row['status_kehadiran'] = 'hadir';
            }
            $this->insert('peserta_sidang', [$row], false);
        }
    }
}

class PenilaianSidangSeederComponent extends Seeder
{
    // Hanya ketua penguji yang memberi nilai. Skala bilangan bulat 1-5 (batas rubrik proposal).
    private $mahasiswa = [
        [
            'nim'           => '2507411001',
            'nilai'         => [
                'Orientasi Permasalahan dan Pustaka' => 5,
                'Pola / Penyelesaian Masalah'        => 4,
                'Manfaat Hasil'                      => 4,
                'Fisibilitas Sumber Daya'            => 4,
                'Kebahasaan'                         => 5,
            ],
        ],
        [
            'nim'           => '2507411002',
            'nilai'         => [
                'Orientasi Permasalahan dan Pustaka' => 4,
                'Pola / Penyelesaian Masalah'        => 4,
                'Manfaat Hasil'                      => 5,
                'Fisibilitas Sumber Daya'            => 4,
                'Kebahasaan'                         => 4,
            ],
        ],
        [
            'nim'           => '2507411008',
            'nilai'         => [
                'Orientasi Permasalahan dan Pustaka' => 4,
                'Pola / Penyelesaian Masalah'        => 5,
                'Manfaat Hasil'                      => 4,
                'Fisibilitas Sumber Daya'            => 3,
                'Kebahasaan'                         => 4,
            ],
        ],
        [
            'nim'           => '2507411010',
            'nilai'         => [
                'Orientasi Permasalahan dan Pustaka' => 4,
                'Pola / Penyelesaian Masalah'        => 3,
                'Manfaat Hasil'                      => 4,
                'Fisibilitas Sumber Daya'            => 3,
                'Kebahasaan'                         => 4,
            ],
        ],
    ];

    public function run()
    {
        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'genap',
        ]);
        $versiProposalId = $this->idWhere('versi_kriteria', [
            'periode_akademik_id' => $periodeId,
            'jenis_sidang'        => 'proposal',
            'status'              => 'aktif',
        ]);

        $akunIdByDosen = $this->db->prepare('SELECT akun_id FROM dosen WHERE id = ? LIMIT 1');
        $setPelaku     = $this->db->prepare('SET @app_akun_id = ?');
        $cariKetua     = $this->db->prepare(
            "SELECT id, dosen_id FROM penguji_sidang WHERE sidang_id = ? AND peran_penguji = 'ketua_penguji' LIMIT 1"
        );
        $cariKriteria  = $this->db->prepare(
            'SELECT id, bobot FROM kriteria_nilai WHERE versi_kriteria_id = ? AND nama = ? LIMIT 1'
        );
        $setNilaiAkhir = $this->db->prepare(
            'UPDATE peserta_sidang SET nilai_akhir = ? WHERE id = ?'
        );

        foreach ($this->mahasiswa as $data) {
            $mahasiswaId     = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId        = $this->idWhere('sidang', [
                'mahasiswa_id' => $mahasiswaId,
                'jenis_sidang' => 'proposal',
            ]);
            $pesertaSidangId = $this->idWhere('peserta_sidang', [
                'sidang_id'    => $sidangId,
                'mahasiswa_id' => $mahasiswaId,
            ]);

            $cariKetua->execute([$sidangId]);
            $ketua = $cariKetua->fetch(PDO::FETCH_ASSOC);

            // Pelaku yang tercatat di riwayat_penilaian = akun ketua penguji
            $akunIdByDosen->execute([(int) $ketua['dosen_id']]);
            $akunId = $akunIdByDosen->fetchColumn();
            $setPelaku->execute([$akunId !== false ? (int) $akunId : null]);

            $nilaiAkhir = 0.0;
            foreach ($data['nilai'] as $namaKriteria => $nilai) {
                $cariKriteria->execute([$versiProposalId, $namaKriteria]);
                $kriteria = $cariKriteria->fetch(PDO::FETCH_ASSOC);
                if (!$kriteria) {
                    throw new RuntimeException("Kriteria '{$namaKriteria}' tidak ditemukan pada versi proposal aktif.");
                }

                $this->insert('penilaian_sidang', [[
                    'peserta_sidang_id' => $pesertaSidangId,
                    'sidang_id'         => $sidangId,
                    'penguji_sidang_id' => (int) $ketua['id'],
                    'versi_kriteria_id' => $versiProposalId,
                    'kriteria_nilai_id' => (int) $kriteria['id'],
                    'nilai'             => $nilai,
                ]], false);

                $nilaiAkhir += (float) $nilai * (float) $kriteria['bobot'];
            }

            // Rumus proposal: jumlah (nilai kriteria * bobot), disimpan ke peserta_sidang.nilai_akhir
            $setNilaiAkhir->execute([round($nilaiAkhir, 2), $pesertaSidangId]);
        }
    }
}

class RevisiSeederComponent extends Seeder
{
    // Revisi hanya diisi oleh ketua penguji (satu revisi per peserta). status = 'diterima'.
    // tipe: 'mayor' (perbaikan substansi) atau 'minor' (perbaikan penulisan).
    private $mahasiswa = [
        [
            'nim'           => '2507411001',
            'revisi'        => [
                'ketua_penguji' => ['tipe' => 'Revisi Alat/Program Aplikasi Skripsi
', 'catatan' => 'Perjelas rumusan masalah dan tujuan penelitian pada Bab I agar sejalan dengan metode yang dipilih.'],
            ],
        ],
        [
            'nim'           => '2507411002',
            'revisi'        => [
                'ketua_penguji' => ['tipe' => 'Revisi Alat/Program Aplikasi Skripsi
', 'catatan' => 'Tambahkan skenario pengujian dan parameter evaluasi pada metode penelitian.'],
            ],
        ],
        [
            'nim'           => '2507411008',
            'revisi'        => [
                'ketua_penguji' => ['tipe' => 'Revisi Alat/Program Aplikasi Skripsi
', 'catatan' => 'Rinci diagram arsitektur dan alur kerja sistem pada Bab III.'],
            ],
        ],
        [
            'nim'           => '2507411010',
            'revisi'        => [
                'ketua_penguji' => ['tipe' => 'Revisi Alat/Program Aplikasi Skripsi
', 'catatan' => 'Perkuat tinjauan pustaka dan jelaskan perbedaan penelitian ini dengan penelitian terdahulu.'],
            ],
        ],
    ];

    public function run()
    {
        $cariPenguji = $this->db->prepare(
            'SELECT id FROM penguji_sidang WHERE sidang_id = ? AND peran_penguji = ? LIMIT 1'
        );

        foreach ($this->mahasiswa as $data) {
            $mahasiswaId     = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId        = $this->idWhere('sidang', [
                'mahasiswa_id' => $mahasiswaId,
                'jenis_sidang' => 'proposal',
            ]);
            $pesertaSidangId = $this->idWhere('peserta_sidang', [
                'sidang_id'    => $sidangId,
                'mahasiswa_id' => $mahasiswaId,
            ]);

            foreach ($data['revisi'] as $peran => $revisi) {
                $cariPenguji->execute([$sidangId, $peran]);
                $pengujiSidangId = (int) $cariPenguji->fetchColumn();

                $this->insert('revisi', [[
                    'sidang_id'         => $sidangId,
                    'peserta_sidang_id' => $pesertaSidangId,
                    'penguji_sidang_id' => $pengujiSidangId,
                    'catatan'           => $revisi['catatan'],
                    'tipe'              => $revisi['tipe'],
                    'status'            => 'diterima',
                ]], false);
            }
        }
    }
}

class FinalisasiSidangSeederComponent extends Seeder
{    
    private $mahasiswa = [
        [
            'nim'           => '2507411001',
        ],
        [
            'nim'           => '2507411008',
        ],
    ];

    public function run()
    {
        $akunIdByDosen = $this->db->prepare('SELECT akun_id FROM dosen WHERE id = ? LIMIT 1');
        $cariKetua     = $this->db->prepare(
            "SELECT dosen_id FROM penguji_sidang WHERE sidang_id = ? AND peran_penguji = 'ketua_penguji' LIMIT 1"
        );
        $setHasil      = $this->db->prepare("UPDATE peserta_sidang SET hasil = 'lulus' WHERE sidang_id = ? AND mahasiswa_id = ?");
        $finalisasi    = $this->db->prepare(
            'UPDATE sidang
                SET waktu_finalisasi = DATE_ADD(tanggal, INTERVAL 1 DAY),
                    difinalisasi_oleh_akun_id = ?
              WHERE id = ?'
        );
        
        foreach ($this->mahasiswa as $data) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId    = $this->idWhere('sidang', [
                'mahasiswa_id' => $mahasiswaId,
                'jenis_sidang' => 'proposal',
            ]);

            // Yang memfinalisasi = akun ketua penguji
            $cariKetua->execute([$sidangId]);
            $akunIdByDosen->execute([(int) $cariKetua->fetchColumn()]);
            $akunId = $akunIdByDosen->fetchColumn();

            $setHasil->execute([$sidangId, $mahasiswaId]);
            $finalisasi->execute([$akunId !== false ? (int) $akunId : null, $sidangId]);
        }
    }
}

class PendaftaranSkripsiSeederComponent extends Seeder
{
    // Data demo langsung dibuat untuk menguji tampilan pengajuan dan jadwal sidang skripsi.
    private $mahasiswa = [
        [
            'pendaftaran_key' => 'Pendaftaran Individu Alya',
            'nim'           => '2507411001',
            'status'        => 'diajukan',
            'tanggal_pengajuan' => '2027-04-01 09:00:00',
        ],
        [
            'pendaftaran_key' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'status'        => 'diterima',
            'tanggal_pengajuan' => '2027-04-02 09:00:00',
        ],
    ];

    public function run()
    {
        foreach ($this->mahasiswa as $data) {
            $mahasiswaId   = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId = PendaftaranSeederComponent::idForApplication($data['pendaftaran_key']);

            $this->insert('pendaftaran_sidang', [[
                'pendaftaran_id' => $pendaftaranId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => 'skripsi',
                'tanggal_pengajuan' => $data['tanggal_pengajuan'],
                'percobaan_ke'   => 1,
                'status'         => $data['status'],
            ]], false);
        }
    }
}

class SidangSkripsiSeederComponent extends Seeder
{
    // Jadwal sidang skripsi Hendra. Ditambahkan di akhir (setelah pendaftaran skripsi dibuat) dan
    // tidak men-truncate apa pun, sehingga sidang proposal di atas tidak terpengaruh.
    // Jadwal berada di dalam periode sidang skripsi yang ditetapkan.
    private $mahasiswa = [
        [
            'pendaftaran_key' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'tanggal'       => '2027-06-17',
            'jam_mulai'     => '09:00:00',
            'jam_selesai'   => '23:00:00',
            'lokasi'        => 'Ruang Sidang Skripsi TIK',
            // Pembimbing Hendra = Andi (...011), jadi tidak boleh menjadi penguji
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002
                'anggota_1'     => '20390144503122033', // demo.dosen003
                'anggota_2'     => '20390144503122044', // demo.dosen004
                'pembimbing' => '20390144503122011', // demo.dosen001
            ],
        ],
    ];

    public function run()
    {
        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'genap',
        ]);
        $versiSkripsiId = $this->idWhere('versi_kriteria', [
            'periode_akademik_id' => $periodeId,
            'jenis_sidang'        => 'skripsi',
            'status'              => 'aktif',
        ]);

        $cariPendaftaranSidang = $this->db->prepare(
            "SELECT id, status
               FROM pendaftaran_sidang
              WHERE pendaftaran_id = ?
                AND mahasiswa_id = ?
                AND jenis_sidang = 'skripsi'
              LIMIT 1"
        );

        foreach ($this->mahasiswa as $data) {
            $mahasiswaId         = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId       = PendaftaranSeederComponent::idForApplication($data['pendaftaran_key']);
            $cariPendaftaranSidang->execute([$pendaftaranId, $mahasiswaId]);
            $pendaftaranSidang = $cariPendaftaranSidang->fetch(PDO::FETCH_ASSOC);
            if (!$pendaftaranSidang) {
                throw new RuntimeException("Pendaftaran sidang skripsi {$data['nim']} tidak ditemukan.");
            }
            if ($pendaftaranSidang['status'] !== 'diterima') {
                throw new RuntimeException("Pendaftaran sidang skripsi {$data['nim']} harus berstatus diterima.");
            }
            $pendaftaranSidangId = (int) $pendaftaranSidang['id'];

            $this->insert('sidang', [[
                'pendaftaran_sidang_id' => $pendaftaranSidangId,
                'mahasiswa_id'          => $mahasiswaId,
                'jenis_sidang'          => 'skripsi',
                'versi_kriteria_id'     => $versiSkripsiId,
                'periode_akademik_id'   => $periodeId,
                'tanggal'               => $data['tanggal'],
                'jam_mulai'             => $data['jam_mulai'],
                'jam_selesai'           => $data['jam_selesai'],
                'lokasi'                => $data['lokasi'],
                'status'                => 'terjadwal',
                'mode_penjadwalan'      => 'manual',
            ]], false);
            $sidangId = (int) $this->db->lastInsertId();

            foreach ($data['penguji'] as $peran => $nipPenguji) {
                $this->insert('penguji_sidang', [[
                    'sidang_id'     => $sidangId,
                    'dosen_id'      => $this->idOf('dosen', 'nip', $nipPenguji),
                    'peran_penguji' => $peran,
                ]], false);
            }

            // Kehadiran belum dikonfirmasi (default): dikonfirmasi pada hari sidang
            $this->insert('peserta_sidang', [[
                'sidang_id'    => $sidangId,
                'mahasiswa_id' => $mahasiswaId,
                'status_kehadiran' => 'hadir',
            ]], false);
        }
    }
}

class GrupSidangSeeder extends Seeder
{
    public function run()
    {
        (new SidangSeederComponent())->run();
        (new PengujiSidangSeederComponent())->run();
        (new PesertaSidangSeederComponent())->run();
        (new PenilaianSidangSeederComponent())->run();
        (new RevisiSeederComponent())->run();
        (new FinalisasiSidangSeederComponent())->run();
        (new PendaftaranSkripsiSeederComponent())->run();
        (new SidangSkripsiSeederComponent())->run();
    }
}