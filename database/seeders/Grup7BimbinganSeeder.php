<?php

class Grup7BimbinganSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('persetujuan_pembimbing');
        $this->truncate('logbook_mahasiswa');
        $this->truncate('bimbingan');
        $this->truncate('jadwal_bimbingan');
        $this->truncate('dosen_pembimbing_kelompok');
        $this->truncate('aturan_tahap');

        // Reset tahap akademik mahasiswa sebelum sinkronisasi bimbingan proposal
        $this->db->exec("UPDATE mahasiswa SET status_mahasiswa = 'aktif'");

        $this->insert('aturan_tahap', [
            [
                'tahap' => 'proposal',
                'minimal_bimbingan' => 1,
                'jeda_bulan_setelah_proposal' => null,
            ],
            [
                'tahap' => 'skripsi',
                'minimal_bimbingan' => 1,
                'jeda_bulan_setelah_proposal' => 0,
            ],
        ], false);

        // 1. Bimbingan awal (proposal & skripsi) untuk Alya (demo.mhs2507411001 -> demo.dosen001) dan Fajar (demo.dosen002)
        $mahasiswa = [
            [
                'nama_kelompok' => 'Pendaftaran Individu Alya',
                'nim' => '2507411001',
                'nip' => '20390144503122011',
                'tahap' => 'proposal',
                'tanggal' => date('Y-m-d'),
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '09:00:00',
            ],
            [
                'nama_kelompok' => 'Pendaftaran Individu Alya',
                'nim' => '2507411001',
                'nip' => '20390144503122011',
                'tahap' => 'skripsi',
                'tanggal' => date('Y-m-d'),
                'jam_mulai' => '14:00:00',
                'jam_selesai' => '15:00:00',
            ],
            [
                'nama_kelompok' => 'Pendaftaran Individu Fajar',
                'nim' => '2507411006',
                'nip' => '20390144503122022',
                'tahap' => 'proposal',
                'tanggal' => date('Y-m-d'),
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '11:00:00',
            ],
            [
                'nama_kelompok' => 'Pendaftaran Individu Fajar',
                'nim' => '2507411006',
                'nip' => '20390144503122022',
                'tahap' => 'skripsi',
                'tanggal' => date('Y-m-d'),
                'jam_mulai' => '16:00:00',
                'jam_selesai' => '17:00:00',
            ],
        ];
        $kelompokDenganPembimbing = [];

        foreach ($mahasiswa as $data) {
            $kelompokId = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $dosenId = $this->idOf('dosen', 'nip', $data['nip']);

            if (!isset($kelompokDenganPembimbing[$kelompokId])) {
                $this->insert('dosen_pembimbing_kelompok', [[
                    'kelompok_id' => $kelompokId,
                    'dosen_id' => $dosenId,
                    'tanggal_penugasan' => date('Y-m-d'),
                    'status' => 'aktif',
                ]], false);
                $kelompokDenganPembimbing[$kelompokId] = true;
            }

            $this->insert('jadwal_bimbingan', [[
                'dosen_id' => $dosenId,
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'tempat' => 'Ruang Bimbingan TIK',
                'kuota_bimbingan' => 1,
                'status' => 'tersedia',
            ]], false);
            $jadwalId = $this->db->lastInsertId();

            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId,
                'mahasiswa_id' => $mahasiswaId,
                'tahap' => $data['tahap'],
                'status' => 'selesai',
            ]], false);

            $this->insert('persetujuan_pembimbing', [[
                'kelompok_id' => $kelompokId,
                'mahasiswa_id' => $mahasiswaId,
                'tahap' => $data['tahap'],
                'dosen_id' => $dosenId,
                'status' => 'disetujui',
                'catatan' => 'Persetujuan data demo seeder.',
            ]], false);
        }

        // 2. Penugasan pembimbing tambahan & bimbingan proposal untuk Pengajuan Seminar Proposal (minimal 3x terlaksana)
        $penugasanTambahan = [
            ['Kelompok Demo Pendaftaran 2026', '20390144503122011'], // demo.dosen001
            ['Pendaftaran Individu Gita',      '20390144503122022'], // demo.dosen002
            ['Pendaftaran Individu Hendra',    '20390144503122011'], // demo.dosen001
        ];

        foreach ($penugasanTambahan as [$namaKelompok, $nipDosen]) {
            $kelompokId = $this->idOf('kelompok', 'nama_kelompok', $namaKelompok);
            $dosenId = $this->idOf('dosen', 'nip', $nipDosen);

            if (!isset($kelompokDenganPembimbing[$kelompokId])) {
                $this->insert('dosen_pembimbing_kelompok', [[
                    'kelompok_id' => $kelompokId,
                    'dosen_id' => $dosenId,
                    'tanggal_penugasan' => '2026-10-01',
                    'status' => 'aktif',
                ]], false);
                $kelompokDenganPembimbing[$kelompokId] = true;
            }
        }

        $tanggalSlot = [
            '2026-10-05',
            '2026-10-08',
            '2026-10-12',
            '2026-10-15',
            '2026-10-19',
        ];
        $materiSlot = [
            'Pembahasan latar belakang masalah dan perumusan tujuan penelitian',
            'Review tinjauan pustaka dan penelitian terdahulu',
            'Finalisasi metodologi penelitian dan rancangan arsitektur sistem',
            'Validasi instrumen pengujian dan skenario studi kasus',
            'Pemeriksaan kelengkapan naskah proposal dan kesiapan presentasi',
        ];
        $capaianSlot = [
            'Bab I telah direvisi sesuai masukan dosen pembimbing.',
            'Referensi jurnal terbaru telah ditambahkan pada Bab II.',
            'Diagram arsitektur dan alur metode penelitian disetujui.',
            'Skenario pengujian aplikasi dan parameter evaluasi selesai disusun.',
            'Draft proposal lengkap dan siap diajukan untuk seminar proposal.',
        ];

        $jadwalByNip = [];
        foreach (['20390144503122011', '20390144503122022'] as $nipDosen) {
            $dosenId = $this->idOf('dosen', 'nip', $nipDosen);
            $jadwalByNip[$nipDosen] = [];
            foreach ($tanggalSlot as $tanggal) {
                $this->insert('jadwal_bimbingan', [[
                    'dosen_id' => $dosenId,
                    'tanggal' => $tanggal,
                    'jam_mulai' => '09:00:00',
                    'jam_selesai' => '10:30:00',
                    'tempat' => 'Ruang Bimbingan Proposal TIK',
                    'kuota_bimbingan' => 10,
                    'status' => 'tersedia',
                ]], false);
                $jadwalByNip[$nipDosen][] = (int) $this->db->lastInsertId();
            }
        }

        // Skenario bimbingan proposal mahasiswa demo:
        // - Alya (2507411001) & Fajar (2507411006) sudah punya 1 sesi proposal di atas (+2 = 3 Terlaksana, sudah 'disetujui')
        // - Eka (2507411005) hanya 2 sesi (< 3x) sehingga tetap 'aktif' dan tidak muncul di Pengajuan Seminar Proposal
        $pengajuanProposal = [
            [
                'nama_kelompok' => 'Pendaftaran Individu Alya',
                'nim' => '2507411001',
                'nip' => '20390144503122011',
                'tambah_sesi' => 2,
                'status_setuju' => null,
                'catatan' => null,
            ],
            [
                'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
                'nim' => '2507411002',
                'nip' => '20390144503122011',
                'tambah_sesi' => 3,
                'status_setuju' => null,
                'catatan' => null,
            ],
            [
                'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
                'nim' => '2507411003',
                'nip' => '20390144503122011',
                'tambah_sesi' => 4,
                'status_setuju' => null,
                'catatan' => null,
            ],
            [
                'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
                'nim' => '2507411004',
                'nip' => '20390144503122011',
                'tambah_sesi' => 3,
                'status_setuju' => 'ditolak',
                'catatan' => 'Lengkapi tinjauan pustaka dan diagram alur sistem sebelum seminar proposal.',
            ],
            [
                'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
                'nim' => '2507411005',
                'nip' => '20390144503122011',
                'tambah_sesi' => 2,
                'status_setuju' => null,
                'catatan' => null,
            ],
            [
                'nama_kelompok' => 'Pendaftaran Individu Fajar',
                'nim' => '2507411006',
                'nip' => '20390144503122022',
                'tambah_sesi' => 2,
                'status_setuju' => null,
                'catatan' => null,
            ],
            [
                'nama_kelompok' => 'Pendaftaran Individu Gita',
                'nim' => '2507411007',
                'nip' => '20390144503122022',
                'tambah_sesi' => 3,
                'status_setuju' => null,
                'catatan' => null,
            ],
            [
                'nama_kelompok' => 'Pendaftaran Individu Hendra',
                'nim' => '2507411008',
                'nip' => '20390144503122011',
                'tambah_sesi' => 5,
                'status_setuju' => 'disetujui',
                'catatan' => 'Proposal siap diajukan ke seminar proposal.',
            ],
        ];

        $hitungProposal = $this->db->prepare(
            "SELECT COUNT(*) FROM bimbingan WHERE mahasiswa_id = ? AND tahap = 'proposal' AND status = 'selesai'"
        );
        $updStatusMhs = $this->db->prepare("UPDATE mahasiswa SET status_mahasiswa = ? WHERE id = ?");

        foreach ($pengajuanProposal as $data) {
            $kelompokId = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $dosenId = $this->idOf('dosen', 'nip', $data['nip']);
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);

            for ($i = 0; $i < $data['tambah_sesi']; $i++) {
                $this->insert('bimbingan', [[
                    'jadwal_bimbingan_id' => $jadwalByNip[$data['nip']][$i],
                    'mahasiswa_id' => $mahasiswaId,
                    'tahap' => 'proposal',
                    'status' => 'selesai',
                ]], false);
                $bimbinganId = (int) $this->db->lastInsertId();

                $this->insert('logbook_mahasiswa', [[
                    'bimbingan_id' => $bimbinganId,
                    'materi_pembahasan' => $materiSlot[$i],
                    'capaian' => $capaianSlot[$i],
                    'status' => 'disetujui',
                    'catatan_dosen' => 'Bimbingan proposal terlaksana dengan baik.',
                    'waktu_verifikasi' => $tanggalSlot[$i] . ' 11:00:00',
                ]], false);
            }

            $hitungProposal->execute([$mahasiswaId]);
            $totalTerlaksana = (int) $hitungProposal->fetchColumn();
            $updStatusMhs->execute([
                $totalTerlaksana >= 3 ? 'pengajuan_proposal' : 'aktif',
                $mahasiswaId,
            ]);

            if ($data['status_setuju'] !== null) {
                $this->insert('persetujuan_pembimbing', [[
                    'kelompok_id' => $kelompokId,
                    'mahasiswa_id' => $mahasiswaId,
                    'tahap' => 'proposal',
                    'dosen_id' => $dosenId,
                    'status' => $data['status_setuju'],
                    'catatan' => $data['catatan'],
                ]], false);
            }
        }
    }
}
