<?php

class Grup9SidangSeeder extends Seeder
{
    private $mahasiswa = [
        [
            'nama_kelompok' => 'Pendaftaran Individu Alya',
            'nim' => '2507411001',
            'tanggal' => '2026-11-24',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:30:00',
            'lokasi' => 'Ruang Seminar TIK 1',
            'status_sidang' => 'berlangsung',
            'hasil' => 'lulus_revisi',
            'nilai_akhir' => 81.00,
            'penguji' => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002
                'anggota_1' => '20390144503122033',     // demo.dosen003
                'anggota_2' => '20390144503122044',     // demo.dosen004
            ],
            'catatan' => [
                [
                    'peran' => 'ketua_penguji',
                    'kriteria' => 'Penguasaan Materi',
                    'nilai' => 82.00,
                    'isi' => [
                        'alat' => [
                            [
                                'judul' => 'Pengujian Beban Layanan Web Services KRS',
                                'deskripsi' => 'Menambahkan pengujian response time dan concurrency saat banyak mahasiswa mengakses endpoint KRS secara bersamaan.',
                                'hasil_perbaikan' => 'Pengujian beban dengan 200 pengguna paralel telah dilakukan dan dicatat pada tabel hasil pengujian.',
                            ],
                            [
                                'judul' => 'Penambahan Mekanisme Keamanan API dan Failover',
                                'deskripsi' => 'Menambahkan validasi token autentikasi dan penanganan retry ketika layanan akademik sedang sibuk.',
                                'hasil_perbaikan' => '',
                            ],
                        ],
                    ],
                ],
                [
                    'peran' => 'anggota_1',
                    'kriteria' => 'Metodologi Penelitian',
                    'nilai' => 80.00,
                    'isi' => [
                        'laporan' => [
                            [
                                'judul' => 'Penyempurnaan Diagram Arsitektur Web Services',
                                'deskripsi' => 'Lengkapi diagram alur komunikasi antara klien, API gateway, dan basis data akademik pada Bab III.',
                                'hasil_perbaikan' => 'Diagram arsitektur dan urutan request-response telah diperbarui pada Bab III.',
                            ],
                            [
                                'judul' => 'Penyesuaian Format Daftar Pustaka dan Sitasi',
                                'deskripsi' => 'Seragamkan format sitasi pada Bab II serta tambahkan referensi jurnal terbaru terkait REST API akademik.',
                                'hasil_perbaikan' => '',
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Hendra',
            'nim' => '2507411008',
            'tanggal' => '2026-11-23',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:30:00',
            'lokasi' => 'Ruang Seminar TIK 2',
            'status_sidang' => 'selesai',
            'hasil' => 'lulus',
            'nilai_akhir' => 84.86,
            'penguji' => [
                'ketua_penguji' => '20390144503122022', // demo.dosen002
                'anggota_1' => '20390144503122033',     // demo.dosen003
                'anggota_2' => '20390144503122044',     // demo.dosen004
            ],
            'catatan' => [
                [
                    'peran' => 'ketua_penguji',
                    'kriteria' => 'Penguasaan Materi',
                    'nilai' => 86.00,
                    'isi' => [
                        'alat' => [
                            [
                                'judul' => 'Evaluasi Parameter Crossover dan Mutasi Algoritma Genetika',
                                'deskripsi' => 'Tambahkan perbandingan nilai fitness dan waktu eksekusi pada beberapa kombinasi probabilitas mutasi.',
                                'hasil_perbaikan' => 'Perbandingan 3 skenario parameter algoritma genetika telah ditambahkan pada modul pengujian aplikasi.',
                            ],
                        ],
                    ],
                ],
                [
                    'peran' => 'anggota_1',
                    'kriteria' => 'Kualitas Penulisan',
                    'nilai' => 84.00,
                    'isi' => [
                        'laporan' => [
                            [
                                'judul' => 'Penjelasan Hard Constraint dan Soft Constraint Penjadwalan',
                                'deskripsi' => 'Rinci definisi matematis fungsi penalti untuk bentrok dosen, ruang, dan kelas pada Bab III.',
                                'hasil_perbaikan' => 'Formulasi fungsi fitness beserta bobot penalti constraint telah dilengkapi pada Bab III.',
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Fajar',
            'nim' => '2507411006',
            'tanggal' => '2026-11-23',
            'jam_mulai' => '10:45:00',
            'jam_selesai' => '12:15:00',
            'lokasi' => 'Ruang Seminar TIK 1',
            'status_sidang' => 'selesai',
            'hasil' => 'lulus',
            'nilai_akhir' => 85.86,
            'penguji' => [
                'ketua_penguji' => '20390144503122033', // demo.dosen003
                'anggota_1' => '20390144503122044',     // demo.dosen004
                'anggota_2' => '20390144503122011',     // demo.dosen001
            ],
            'catatan' => [
                [
                    'peran' => 'ketua_penguji',
                    'kriteria' => 'Penguasaan Materi',
                    'nilai' => 87.00,
                    'isi' => [
                        'alat' => [
                            [
                                'judul' => 'Validasi Skenario Pengujian Deteksi Serangan Jaringan',
                                'deskripsi' => 'Sertakan pengukuran akurasi deteksi dan false positive pada skenario trafik normal serta serangan DDoS.',
                                'hasil_perbaikan' => 'Tabel metrik akurasi dan false positive dari pengujian IDS telah ditambahkan pada demo prototipe.',
                            ],
                        ],
                    ],
                ],
                [
                    'peran' => 'anggota_1',
                    'kriteria' => 'Kualitas Penulisan',
                    'nilai' => 85.00,
                    'isi' => [
                        'laporan' => [
                            [
                                'judul' => 'Perbaikan Abstrak dan Batasan Masalah',
                                'deskripsi' => 'Perjelas batasan ruang lingkup topologi jaringan yang diuji pada Bab I dan abstrak.',
                                'hasil_perbaikan' => 'Abstrak dan subbab batasan masalah telah direvisi sesuai arahan penguji.',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    public function run()
    {
        $this->truncate('riwayat_penilaian');
        $this->truncate('penilaian_sidang');
        $this->truncate('peserta_sidang');
        $this->truncate('penguji_sidang');
        $this->truncate('sidang');
        $this->truncate('pendaftaran_sidang');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
        ]);
        $versiProposalId = $this->idWhere('versi_kriteria', [
            'periode_akademik_id' => $periodeId,
            'jenis_sidang' => 'proposal',
            'status' => 'aktif',
        ]);

        $akunIdByDosen = $this->db->prepare("SELECT akun_id FROM dosen WHERE id = ? LIMIT 1");
        $setPelaku = $this->db->prepare("SET @app_akun_id = ?");

        foreach ($this->mahasiswa as $data) {
            $kelompokId = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId = $this->idOf('pendaftaran', 'kelompok_id', $kelompokId);

            $stmt = $this->db->prepare(
                "UPDATE pendaftaran
                    SET status = 'diterima', catatan_admin = ?
                  WHERE id = ?"
            );
            $stmt->execute(['Pendaftaran diterima untuk pengajuan sidang demo.', $pendaftaranId]);

            $this->insert('pendaftaran_sidang', [[
                'pendaftaran_id' => $pendaftaranId,
                'kelompok_id' => $kelompokId,
                'mahasiswa_id' => $mahasiswaId,
                'jenis_sidang' => 'proposal',
                'percobaan_ke' => 1,
                'status' => 'diajukan',
            ]], false);
            $pendaftaranSidangId = (int) $this->db->lastInsertId();

            $this->insert('sidang', [[
                'pendaftaran_sidang_id' => $pendaftaranSidangId,
                'kelompok_id' => $kelompokId,
                'mahasiswa_id' => $mahasiswaId,
                'jenis_sidang' => 'proposal',
                'versi_kriteria_id' => $versiProposalId,
                'periode_akademik_id' => $periodeId,
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'lokasi' => $data['lokasi'],
                'status' => $data['status_sidang'],
                'mode_penjadwalan' => 'manual',
            ]], false);
            $sidangId = (int) $this->db->lastInsertId();

            $pengujiByPeran = [];
            foreach ($data['penguji'] as $peran => $nipPenguji) {
                $dosenId = $this->idOf('dosen', 'nip', $nipPenguji);
                $this->insert('penguji_sidang', [[
                    'sidang_id' => $sidangId,
                    'dosen_id' => $dosenId,
                    'peran_penguji' => $peran,
                ]], false);
                $pengujiByPeran[$peran] = [
                    'penguji_sidang_id' => (int) $this->db->lastInsertId(),
                    'dosen_id' => (int) $dosenId,
                ];
            }

            $this->insert('peserta_sidang', [[
                'sidang_id' => $sidangId,
                'kelompok_id' => $kelompokId,
                'mahasiswa_id' => $mahasiswaId,
                'nilai_akhir' => $data['nilai_akhir'],
                'hasil' => $data['hasil'],
                'status_kehadiran' => 'hadir',
            ]], false);
            $pesertaSidangId = (int) $this->db->lastInsertId();

            foreach ($data['catatan'] as $catatan) {
                $kriteriaId = $this->idWhere('kriteria_nilai', [
                    'versi_kriteria_id' => $versiProposalId,
                    'nama' => $catatan['kriteria'],
                ]);
                $penguji = $pengujiByPeran[$catatan['peran']];

                $akunIdByDosen->execute([$penguji['dosen_id']]);
                $akunId = $akunIdByDosen->fetchColumn();
                $setPelaku->execute([$akunId !== false ? (int) $akunId : null]);

                $this->insert('penilaian_sidang', [[
                    'peserta_sidang_id' => $pesertaSidangId,
                    'sidang_id' => $sidangId,
                    'penguji_sidang_id' => $penguji['penguji_sidang_id'],
                    'versi_kriteria_id' => $versiProposalId,
                    'kriteria_nilai_id' => $kriteriaId,
                    'nilai' => $catatan['nilai'],
                    'catatan' => json_encode($catatan['isi'], JSON_UNESCAPED_UNICODE),
                ]], false);
            }
        }
    }
}