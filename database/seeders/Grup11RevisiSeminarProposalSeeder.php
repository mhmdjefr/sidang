<?php

class SidangProposalRevisiSeederComponent extends Seeder
{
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

        $dosen001 = $this->idOf('dosen', 'nip', '20390144503122011'); // demo.dosen001 (Dr. Andi Pratama, M.Kom.)
        $dosen002 = $this->idOf('dosen', 'nip', '20390144503122022'); // demo.dosen002 (Siti Rahmawati, M.T.)
        $dosen003 = $this->idOf('dosen', 'nip', '20390144503122033'); // demo.dosen003 (Rudi Hartono, M.Kom.)
        $dosen004 = $this->idOf('dosen', 'nip', '20390144503122044'); // demo.dosen004 (Maya Kusuma, M.Kom.)

        // Data seminar proposal untuk mahasiswa demo:
        // - Alya Putri (demo.mhs2507411001, pembimbing demo.dosen001) -> Berjalan (lulus_revisi)
        // - Hendra Wijaya (2507411008, pembimbing demo.dosen001)      -> Selesai (lulus)
        // - Fajar Nugraha (2507411006, pembimbing demo.dosen002)      -> Selesai (lulus)
        $daftarSidang = [
            [
                'nama_kelompok' => 'Pendaftaran Individu Alya',
                'nim'           => '2507411001',
                'tanggal'       => '2026-11-24',
                'jam_mulai'     => '09:00:00',
                'jam_selesai'   => '10:30:00',
                'lokasi'        => 'Ruang Seminar TIK 1',
                'status_sidang' => 'berlangsung',
                'hasil'         => 'lulus_revisi',
                'nilai_akhir'   => 81.50,
                'penguji'       => [
                    'ketua_penguji' => $dosen002,
                    'anggota_1'     => $dosen003,
                    'anggota_2'     => $dosen004,
                ],
            ],
            [
                'nama_kelompok' => 'Pendaftaran Individu Hendra',
                'nim'           => '2507411008',
                'tanggal'       => '2026-11-23',
                'jam_mulai'     => '09:00:00',
                'jam_selesai'   => '10:30:00',
                'lokasi'        => 'Ruang Seminar TIK 2',
                'status_sidang' => 'selesai',
                'hasil'         => 'lulus',
                'nilai_akhir'   => 85.00,
                'penguji'       => [
                    'ketua_penguji' => $dosen002,
                    'anggota_1'     => $dosen003,
                    'anggota_2'     => $dosen004,
                ],
            ],
            [
                'nama_kelompok' => 'Pendaftaran Individu Fajar',
                'nim'           => '2507411006',
                'tanggal'       => '2026-11-23',
                'jam_mulai'     => '10:45:00',
                'jam_selesai'   => '12:15:00',
                'lokasi'        => 'Ruang Seminar TIK 1',
                'status_sidang' => 'selesai',
                'hasil'         => 'lulus',
                'nilai_akhir'   => 86.00,
                'penguji'       => [
                    'ketua_penguji' => $dosen003,
                    'anggota_1'     => $dosen004,
                    'anggota_2'     => $dosen001,
                ],
            ],
        ];

        $cekDaftarSidang = $this->db->prepare(
            "SELECT id FROM pendaftaran_sidang WHERE kelompok_id = ? AND mahasiswa_id = ? AND jenis_sidang = 'proposal' ORDER BY id ASC LIMIT 1"
        );
        $cekSidang = $this->db->prepare("SELECT id FROM sidang WHERE pendaftaran_sidang_id = ?");

        foreach ($daftarSidang as $data) {
            $kelompokId    = $this->idWhere('kelompok', [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => $data['nama_kelompok'],
            ]);
            $mahasiswaId   = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId = $this->idOf('pendaftaran', 'kelompok_id', $kelompokId);

            // Pastikan pendaftaran_sidang proposal tersedia (Hendra belum dibuat di Grup9SidangSeeder)
            $cekDaftarSidang->execute([$kelompokId, $mahasiswaId]);
            $pendaftaranSidangId = $cekDaftarSidang->fetchColumn();
            if ($pendaftaranSidangId === false) {
                $this->db->prepare(
                    "UPDATE pendaftaran SET status = 'diterima', catatan_admin = ? WHERE id = ?"
                )->execute(['Pendaftaran diterima untuk pengajuan sidang demo.', $pendaftaranId]);

                $this->insert('pendaftaran_sidang', [[
                    'pendaftaran_id' => $pendaftaranId,
                    'kelompok_id'    => $kelompokId,
                    'mahasiswa_id'   => $mahasiswaId,
                    'jenis_sidang'   => 'proposal',
                    'percobaan_ke'   => 1,
                    'status'         => 'diajukan',
                ]], false);
                $pendaftaranSidangId = (int) $this->db->lastInsertId();
            }

            // Bersihkan sidang lama milik pendaftaran_sidang ini agar aman dijalankan ulang
            $cekSidang->execute([$pendaftaranSidangId]);
            foreach ($cekSidang->fetchAll(PDO::FETCH_COLUMN) as $oldSidangId) {
                $oldSidangId = (int) $oldSidangId;
                $this->db->prepare("DELETE FROM penilaian_sidang WHERE sidang_id = ?")->execute([$oldSidangId]);
                $this->db->prepare("DELETE FROM peserta_sidang WHERE sidang_id = ?")->execute([$oldSidangId]);
                $this->db->prepare("DELETE FROM penguji_sidang WHERE sidang_id = ?")->execute([$oldSidangId]);
                $this->db->prepare("DELETE FROM sidang WHERE id = ?")->execute([$oldSidangId]);
            }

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
                'status'                => $data['status_sidang'],
                'mode_penjadwalan'      => 'manual',
            ]], false);
            $sidangId = (int) $this->db->lastInsertId();

            foreach ($data['penguji'] as $peran => $dosenId) {
                $this->insert('penguji_sidang', [[
                    'sidang_id'     => $sidangId,
                    'dosen_id'      => $dosenId,
                    'peran_penguji' => $peran,
                ]], false);
            }

            $this->insert('peserta_sidang', [[
                'sidang_id'        => $sidangId,
                'kelompok_id'      => $kelompokId,
                'mahasiswa_id'     => $mahasiswaId,
                'nilai_akhir'      => $data['nilai_akhir'],
                'hasil'            => $data['hasil'],
                'status_kehadiran' => 'hadir',
            ]], false);
        }
    }
}

class CatatanRevisiProposalSeederComponent extends Seeder
{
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

        $kriteriaMateri    = $this->idWhere('kriteria_nilai', ['versi_kriteria_id' => $versiProposalId, 'nama' => 'Penguasaan Materi']);
        $kriteriaMetode    = $this->idWhere('kriteria_nilai', ['versi_kriteria_id' => $versiProposalId, 'nama' => 'Metodologi Penelitian']);
        $kriteriaPenulisan = $this->idWhere('kriteria_nilai', ['versi_kriteria_id' => $versiProposalId, 'nama' => 'Kualitas Penulisan']);

        $catatanPerNim = [
            // Alya Putri (demo.mhs2507411001, Modul KRS Web Services -> pembimbing demo.dosen001)
            '2507411001' => [
                [
                    'peran'       => 'ketua_penguji',
                    'kriteria_id' => $kriteriaMateri,
                    'nilai'       => 82.00,
                    'catatan'     => json_encode([
                        'alat' => [
                            [
                                'judul'           => 'Pengujian Beban Layanan Web Services KRS',
                                'deskripsi'       => 'Menambahkan pengujian response time dan concurrency saat banyak mahasiswa mengakses endpoint KRS secara bersamaan.',
                                'hasil_perbaikan' => 'Pengujian beban dengan 200 pengguna paralel telah dilakukan dan dicatat pada tabel hasil pengujian.',
                            ],
                            [
                                'judul'           => 'Penambahan Mekanisme Keamanan API dan Failover',
                                'deskripsi'       => 'Menambahkan validasi token autentikasi dan penanganan retry ketika layanan akademik sedang sibuk.',
                                'hasil_perbaikan' => '',
                            ],
                        ],
                    ], JSON_UNESCAPED_UNICODE),
                ],
                [
                    'peran'       => 'anggota_1',
                    'kriteria_id' => $kriteriaMetode,
                    'nilai'       => 81.00,
                    'catatan'     => json_encode([
                        'laporan' => [
                            [
                                'judul'           => 'Penyempurnaan Diagram Arsitektur Web Services',
                                'deskripsi'       => 'Lengkapi diagram alur komunikasi antara klien, API gateway, dan basis data akademik pada Bab III.',
                                'hasil_perbaikan' => 'Diagram arsitektur dan urutan request-response telah diperbarui pada Bab III.',
                            ],
                            [
                                'judul'           => 'Penyesuaian Format Daftar Pustaka dan Sitasi',
                                'deskripsi'       => 'Seragamkan format sitasi pada Bab II serta tambahkan referensi jurnal terbaru terkait REST API akademik.',
                                'hasil_perbaikan' => '',
                            ],
                        ],
                    ], JSON_UNESCAPED_UNICODE),
                ],
            ],

            // Hendra Wijaya (2507411008, Optimasi Penjadwalan Algoritma Genetika -> pembimbing demo.dosen001)
            '2507411008' => [
                [
                    'peran'       => 'ketua_penguji',
                    'kriteria_id' => $kriteriaMateri,
                    'nilai'       => 86.00,
                    'catatan'     => json_encode([
                        'alat' => [
                            [
                                'judul'           => 'Evaluasi Parameter Crossover dan Mutasi Algoritma Genetika',
                                'deskripsi'       => 'Tambahkan perbandingan nilai fitness dan waktu eksekusi pada beberapa kombinasi probabilitas mutasi.',
                                'hasil_perbaikan' => 'Perbandingan 3 skenario parameter algoritma genetika telah ditambahkan pada modul pengujian aplikasi.',
                            ],
                        ],
                    ], JSON_UNESCAPED_UNICODE),
                ],
                [
                    'peran'       => 'anggota_1',
                    'kriteria_id' => $kriteriaPenulisan,
                    'nilai'       => 84.00,
                    'catatan'     => json_encode([
                        'laporan' => [
                            [
                                'judul'           => 'Penjelasan Hard Constraint dan Soft Constraint Penjadwalan',
                                'deskripsi'       => 'Rinci definisi matematis fungsi penalti untuk bentrok dosen, ruang, dan kelas pada Bab III.',
                                'hasil_perbaikan' => 'Formulasi fungsi fitness beserta bobot penalti constraint telah dilengkapi pada Bab III.',
                            ],
                        ],
                    ], JSON_UNESCAPED_UNICODE),
                ],
            ],

            // Fajar Nugraha (2507411006, IDS Jaringan -> pembimbing demo.dosen002)
            '2507411006' => [
                [
                    'peran'       => 'ketua_penguji',
                    'kriteria_id' => $kriteriaMateri,
                    'nilai'       => 87.00,
                    'catatan'     => json_encode([
                        'alat' => [
                            [
                                'judul'           => 'Validasi Skenario Pengujian Deteksi Serangan Jaringan',
                                'deskripsi'       => 'Sertakan pengukuran akurasi deteksi dan false positive pada skenario trafik normal serta serangan DDoS.',
                                'hasil_perbaikan' => 'Tabel metrik akurasi dan false positive dari pengujian IDS telah ditambahkan pada demo prototipe.',
                            ],
                        ],
                    ], JSON_UNESCAPED_UNICODE),
                ],
                [
                    'peran'       => 'anggota_1',
                    'kriteria_id' => $kriteriaPenulisan,
                    'nilai'       => 85.00,
                    'catatan'     => json_encode([
                        'laporan' => [
                            [
                                'judul'           => 'Perbaikan Abstrak dan Batasan Masalah',
                                'deskripsi'       => 'Perjelas batasan ruang lingkup topologi jaringan yang diuji pada Bab I dan abstrak.',
                                'hasil_perbaikan' => 'Abstrak dan subbab batasan masalah telah direvisi sesuai arahan penguji.',
                            ],
                        ],
                    ], JSON_UNESCAPED_UNICODE),
                ],
            ],
        ];

        $findPeserta = $this->db->prepare(
            "SELECT ps.id AS peserta_id, ps.sidang_id
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
              WHERE ps.mahasiswa_id = ? AND s.jenis_sidang = 'proposal'
              ORDER BY ps.id DESC LIMIT 1"
        );
        $findPenguji = $this->db->prepare(
            "SELECT id FROM penguji_sidang WHERE sidang_id = ? AND peran_penguji = ? LIMIT 1"
        );

        foreach ($catatanPerNim as $nim => $daftarCatatan) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
            $findPeserta->execute([$mahasiswaId]);
            $peserta = $findPeserta->fetch(PDO::FETCH_ASSOC);
            if (!$peserta) {
                continue;
            }

            $pesertaId = (int) $peserta['peserta_id'];
            $sidangId  = (int) $peserta['sidang_id'];

            $this->db->prepare("DELETE FROM penilaian_sidang WHERE peserta_sidang_id = ?")->execute([$pesertaId]);

            foreach ($daftarCatatan as $item) {
                $findPenguji->execute([$sidangId, $item['peran']]);
                $pengujiSidangId = $findPenguji->fetchColumn();
                if ($pengujiSidangId === false) {
                    continue;
                }

                $this->insert('penilaian_sidang', [[
                    'peserta_sidang_id' => $pesertaId,
                    'sidang_id'         => $sidangId,
                    'penguji_sidang_id' => (int) $pengujiSidangId,
                    'versi_kriteria_id' => $versiProposalId,
                    'kriteria_nilai_id' => $item['kriteria_id'],
                    'nilai'             => $item['nilai'],
                    'catatan'           => $item['catatan'],
                ]], false);
            }
        }
    }
}

class Grup11RevisiSeminarProposalSeeder extends Seeder
{
    public function run()
    {
        (new SidangProposalRevisiSeederComponent())->run();
        (new CatatanRevisiProposalSeederComponent())->run();
    }
}
