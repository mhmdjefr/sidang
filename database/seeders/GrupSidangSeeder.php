<?php

class SidangSeederComponent extends Seeder
{
    private $mahasiswa = [
        [
            'nama_kelompok' => 'Pendaftaran Individu Alya',
            'nim'           => '2507411001',
            'tanggal'       => '2026-10-12',
            'jam_mulai'     => '09:00:00',
            'jam_selesai'   => '10:30:00',
            'lokasi'        => 'Ruang Seminar TIK 1',
        ],
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
            'nim'           => '2507411002', // Bima
            'tanggal'       => '2026-10-13',
            'jam_mulai'     => '09:00:00',
            'jam_selesai'   => '10:30:00',
            'lokasi'        => 'Ruang Seminar TIK 1',
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'tanggal'       => '2026-10-14',
            'jam_mulai'     => '09:00:00',
            'jam_selesai'   => '10:30:00',
            'lokasi'        => 'Ruang Seminar TIK 1',
        ],
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 C',
            'nim'           => '2507411010', // Joko
            'tanggal'       => '2026-11-29',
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
            'semester'     => 'ganjil',
        ]);
        $versiProposalId = $this->idWhere('versi_kriteria', [
            'periode_akademik_id' => $periodeId,
            'jenis_sidang'        => 'proposal',
            'status'              => 'aktif',
        ]);

        foreach ($this->mahasiswa as $data) {
            $kelompokId          = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId         = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId       = $this->idOf('pendaftaran', 'kelompok_id', $kelompokId);
            $pendaftaranSidangId = $this->idWhere('pendaftaran_sidang', [
                'pendaftaran_id' => $pendaftaranId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => 'proposal',
            ]);

            $this->insert('sidang', [[
                'pendaftaran_sidang_id' => $pendaftaranSidangId,
                'kelompok_id'           => $kelompokId,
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

        $kelompokEkaId          = $this->idOf('kelompok', 'nama_kelompok', 'Kelompok Demo Pendaftaran 2026 B');
        $mahasiswaEkaId         = $this->idOf('mahasiswa', 'nim', '2507411005');
        $pendaftaranEkaId       = $this->idOf('pendaftaran', 'kelompok_id', $kelompokEkaId);
        $pendaftaranSidangEkaId = $this->idWhere('pendaftaran_sidang', [
            'pendaftaran_id' => $pendaftaranEkaId,
            'mahasiswa_id'   => $mahasiswaEkaId,
            'jenis_sidang'   => 'proposal',
        ]);
        $this->insert('sidang', [[
                'pendaftaran_sidang_id' => $pendaftaranSidangEkaId,
                'kelompok_id'           => $kelompokEkaId,
                'mahasiswa_id'          => $mahasiswaEkaId,
                'jenis_sidang'          => 'proposal',
                'versi_kriteria_id'     => $versiProposalId,
                'periode_akademik_id'   => $periodeId,
                'tanggal'               => '2026-10-12',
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
            'nama_kelompok' => 'Pendaftaran Individu Alya',
            'nim'           => '2507411001',
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002
                'anggota_1'     => '20390144503122033', // demo.dosen003
                'anggota_2'     => '20390144503122044', // demo.dosen004
            ],
        ],
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
            'nim'           => '2507411002',
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002
                'anggota_1'     => '20390144503122033', // demo.dosen003
                'anggota_2'     => '20390144503122044', // demo.dosen004
            ],
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002
                'anggota_1'     => '20390144503122033', // demo.dosen003
                'anggota_2'     => '20390144503122044', // demo.dosen004
            ],
        ],
        [
            // Eka: terjadwal proposal, belum dinilai. Pembimbing Andi (...011), jadi bukan penguji.
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B',
            'nim'           => '2507411005',
            'penguji'       => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002
                'anggota_1'     => '20390144503122033', // demo.dosen003
                'anggota_2'     => '20390144503122044', // demo.dosen004
            ],
        ],
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 C',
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
            $kelompokId  = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId    = $this->idWhere('sidang', [
                'kelompok_id'  => $kelompokId,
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
        ['nama_kelompok' => 'Pendaftaran Individu Alya',            'nim' => '2507411001'],
        ['nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',       'nim' => '2507411002'],
        ['nama_kelompok' => 'Pendaftaran Individu Hendra',          'nim' => '2507411008'],
        ['nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 C',     'nim' => '2507411010'],
        ['nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B',     'nim' => '2507411005'], // Eka
    ];

    public function run()
    {
        foreach ($this->mahasiswa as $data) {
            $kelompokId  = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $kelompokId  = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId    = $this->idWhere('sidang', [
                'kelompok_id'  => $kelompokId,
                'mahasiswa_id' => $mahasiswaId,
                'jenis_sidang' => 'proposal',
            ]);

            // nilai_akhir dan hasil dikosongkan: sidang belum difinalisasi.
            // Eka belum sidang: kehadiran default 'belum_dikonfirmasi', tanpa penilaian.
            $row = [
                'sidang_id'    => $sidangId,
                'kelompok_id'  => $kelompokId,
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
            'nama_kelompok' => 'Pendaftaran Individu Alya',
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
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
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
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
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
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 C',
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
            'semester'     => 'ganjil',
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
            $kelompokId      = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId     = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId        = $this->idWhere('sidang', [
                'kelompok_id'  => $kelompokId,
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
            'nama_kelompok' => 'Pendaftaran Individu Alya',
            'nim'           => '2507411001',
            'revisi'        => [
                'ketua_penguji' => ['tipe' => 'Revisi Alat/Program Aplikasi Skripsi
', 'catatan' => 'Perjelas rumusan masalah dan tujuan penelitian pada Bab I agar sejalan dengan metode yang dipilih.'],
            ],
        ],
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
            'nim'           => '2507411002',
            'revisi'        => [
                'ketua_penguji' => ['tipe' => 'Revisi Alat/Program Aplikasi Skripsi
', 'catatan' => 'Tambahkan skenario pengujian dan parameter evaluasi pada metode penelitian.'],
            ],
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'revisi'        => [
                'ketua_penguji' => ['tipe' => 'Revisi Alat/Program Aplikasi Skripsi
', 'catatan' => 'Rinci diagram arsitektur dan alur kerja sistem pada Bab III.'],
            ],
        ],
        [
            'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 C',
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
            $kelompokId      = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId     = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId        = $this->idWhere('sidang', [
                'kelompok_id'  => $kelompokId,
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
            'nama_kelompok' => 'Pendaftaran Individu Alya',
            'nim'           => '2507411001',
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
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
        $finalisasi    = $this->db->prepare('UPDATE sidang SET waktu_finalisasi = NOW(), difinalisasi_oleh_akun_id = ? WHERE id = ?');
        
        foreach ($this->mahasiswa as $data) {
            $kelompokId  = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $sidangId    = $this->idWhere('sidang', [
                'kelompok_id'  => $kelompokId,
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
    // Pendaftaran skripsi hanya bisa dibuat setelah proposal mahasiswa itu difinalisasi 'lulus'
    // dan jeda aturan_tahap('skripsi') terlewati (trg_pendaftaran_sidang_bi).
    private $mahasiswa = [
        [
            'nama_kelompok' => 'Pendaftaran Individu Alya',
            'nim'           => '2507411001',
            'status'        => 'diajukan',
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'status'        => 'diterima',
        ],
    ];

    public function run()
    {
        foreach ($this->mahasiswa as $data) {
            $kelompokId    = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId   = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId = $this->idOf('pendaftaran', 'kelompok_id', $kelompokId);

            $this->insert('pendaftaran_sidang', [[
                'pendaftaran_id' => $pendaftaranId,
                'kelompok_id'    => $kelompokId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => 'skripsi',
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
    // Tanggal dipilih cukup jauh setelah sidang proposal (2026-10-14) agar jeda
    // aturan_tahap('skripsi') terlewati (sampai 2 bulan).
    private $mahasiswa = [
        [
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'tanggal'       => '2026-11-30',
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
            'semester'     => 'ganjil',
        ]);
        $versiSkripsiId = $this->idWhere('versi_kriteria', [
            'periode_akademik_id' => $periodeId,
            'jenis_sidang'        => 'skripsi',
            'status'              => 'aktif',
        ]);

        foreach ($this->mahasiswa as $data) {
            $kelompokId          = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId         = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId       = $this->idOf('pendaftaran', 'kelompok_id', $kelompokId);
            $pendaftaranSidangId = $this->idWhere('pendaftaran_sidang', [
                'pendaftaran_id' => $pendaftaranId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => 'skripsi',
            ]);

            $this->insert('sidang', [[
                'pendaftaran_sidang_id' => $pendaftaranSidangId,
                'kelompok_id'           => $kelompokId,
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
                'kelompok_id'  => $kelompokId,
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