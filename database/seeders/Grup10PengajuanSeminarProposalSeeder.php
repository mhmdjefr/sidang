<?php

class PembimbingPengajuanSeminarSeederComponent extends Seeder
{
    public function run()
    {
        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);

        $dosen001 = $this->idOf('dosen', 'nip', '20390144503122011'); // demo.dosen001 (Dr. Andi Pratama, M.Kom.)
        $dosen002 = $this->idOf('dosen', 'nip', '20390144503122022'); // demo.dosen002 (Siti Rahmawati, M.T.)

        $penugasan = [
            ['Kelompok Demo Pendaftaran 2026', $dosen001],
            ['Pendaftaran Individu Alya',      $dosen001],
            ['Pendaftaran Individu Fajar',     $dosen002],
            ['Pendaftaran Individu Gita',      $dosen002],
            ['Pendaftaran Individu Hendra',    $dosen001],
        ];

        $cek = $this->db->prepare(
            "SELECT id FROM dosen_pembimbing_kelompok WHERE kelompok_id = ? AND status = 'aktif' LIMIT 1"
        );

        foreach ($penugasan as [$namaKelompok, $dosenId]) {
            $kelompokId = $this->idWhere('kelompok', [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => $namaKelompok,
            ]);

            $cek->execute([$kelompokId]);
            if ($cek->fetchColumn() !== false) {
                continue;
            }

            $this->insert('dosen_pembimbing_kelompok', [[
                'kelompok_id'       => $kelompokId,
                'dosen_id'          => $dosenId,
                'tanggal_penugasan' => '2026-10-01',
                'status'            => 'aktif',
            ]], false);
        }
    }
}

class BimbinganPengajuanSeminarSeederComponent extends Seeder
{
    public function run()
    {
        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);

        $dosen001 = $this->idOf('dosen', 'nip', '20390144503122011'); // demo.dosen001 (Dr. Andi Pratama, M.Kom.)
        $dosen002 = $this->idOf('dosen', 'nip', '20390144503122022'); // demo.dosen002 (Siti Rahmawati, M.T.)

        // Mahasiswa demo yang sudah ada di Grup2ProfilPenggunaSeeder:
        // - Alya (demo.mhs2507411001) & Fajar (2507411006) sudah punya 1 bimbingan proposal di Grup7,
        //   sehingga ditambah 2 bimbingan lagi agar total >= 3x terlaksana.
        // - Eka (2507411005) sengaja hanya 2 bimbingan (< 3x) untuk verifikasi batas minimal 3x.
        $daftarMahasiswa = [
            [
                'nim'           => '2507411001', // Alya Putri (demo.mhs2507411001 -> demo.dosen001)
                'nama_kelompok' => 'Pendaftaran Individu Alya',
                'dosen_id'      => $dosen001,
                'tambah_sesi'   => 2, // +1 dari Grup7 = 3 Terlaksana
                'status_setuju' => null, // sudah 'disetujui' di Grup7BimbinganSeeder
                'catatan'       => null,
            ],
            [
                'nim'           => '2507411002', // Bima Prasetya (-> demo.dosen001)
                'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
                'dosen_id'      => $dosen001,
                'tambah_sesi'   => 3, // 3 Terlaksana, Menunggu
                'status_setuju' => null,
                'catatan'       => null,
            ],
            [
                'nim'           => '2507411003', // Citra Lestari (-> demo.dosen001)
                'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
                'dosen_id'      => $dosen001,
                'tambah_sesi'   => 4, // 4 Terlaksana (tanpa batas maksimal), Menunggu
                'status_setuju' => null,
                'catatan'       => null,
            ],
            [
                'nim'           => '2507411004', // Danu Saputra (-> demo.dosen001)
                'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
                'dosen_id'      => $dosen001,
                'tambah_sesi'   => 3, // 3 Terlaksana, Ditolak
                'status_setuju' => 'ditolak',
                'catatan'       => 'Lengkapi tinjauan pustaka dan diagram alur sistem sebelum seminar proposal.',
            ],
            [
                'nim'           => '2507411005', // Eka Ramadhan (-> demo.dosen001) -> < 3x, tidak muncul
                'nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',
                'dosen_id'      => $dosen001,
                'tambah_sesi'   => 2,
                'status_setuju' => null,
                'catatan'       => null,
            ],
            [
                'nim'           => '2507411006', // Fajar Nugraha (-> demo.dosen002)
                'nama_kelompok' => 'Pendaftaran Individu Fajar',
                'dosen_id'      => $dosen002,
                'tambah_sesi'   => 2, // +1 dari Grup7 = 3 Terlaksana
                'status_setuju' => null, // sudah 'disetujui' di Grup7BimbinganSeeder
                'catatan'       => null,
            ],
            [
                'nim'           => '2507411007', // Gita Maharani (-> demo.dosen002)
                'nama_kelompok' => 'Pendaftaran Individu Gita',
                'dosen_id'      => $dosen002,
                'tambah_sesi'   => 3, // 3 Terlaksana, Menunggu
                'status_setuju' => null,
                'catatan'       => null,
            ],
            [
                'nim'           => '2507411008', // Hendra Wijaya (-> demo.dosen001)
                'nama_kelompok' => 'Pendaftaran Individu Hendra',
                'dosen_id'      => $dosen001,
                'tambah_sesi'   => 5, // 5 Terlaksana (tanpa batas maksimal), Diterima
                'status_setuju' => 'disetujui',
                'catatan'       => 'Proposal siap diajukan ke seminar proposal.',
            ],
        ];

        $tempatDemo  = 'Ruang Bimbingan Proposal TIK';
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

        // Bersihkan bimbingan/jadwal khusus seeder ini agar aman dijalankan ulang tanpa merusak Grup7
        $this->db->prepare(
            "DELETE l FROM logbook_mahasiswa l
               JOIN bimbingan b ON b.id = l.bimbingan_id
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
              WHERE j.tempat = ?"
        )->execute([$tempatDemo]);

        $this->db->prepare(
            "DELETE b FROM bimbingan b
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
              WHERE j.tempat = ?"
        )->execute([$tempatDemo]);

        $this->db->prepare("DELETE FROM jadwal_bimbingan WHERE tempat = ?")->execute([$tempatDemo]);

        $jadwalByDosen = [];
        foreach ([$dosen001, $dosen002] as $dosenId) {
            $jadwalByDosen[$dosenId] = [];
            foreach ($tanggalSlot as $tanggal) {
                $this->insert('jadwal_bimbingan', [[
                    'dosen_id'        => $dosenId,
                    'tanggal'         => $tanggal,
                    'jam_mulai'       => '09:00:00',
                    'jam_selesai'     => '10:30:00',
                    'tempat'          => $tempatDemo,
                    'kuota_bimbingan' => 10,
                    'status'          => 'tersedia',
                ]], false);
                $jadwalByDosen[$dosenId][] = (int) $this->db->lastInsertId();
            }
        }

        $hitungProposal = $this->db->prepare(
            "SELECT COUNT(*) FROM bimbingan WHERE mahasiswa_id = ? AND tahap = 'proposal' AND status = 'selesai'"
        );
        $updStatusMhs = $this->db->prepare("UPDATE mahasiswa SET status_mahasiswa = ? WHERE id = ?");
        $delSetuju    = $this->db->prepare(
            "DELETE FROM persetujuan_pembimbing WHERE kelompok_id = ? AND mahasiswa_id = ? AND tahap = 'proposal'"
        );

        foreach ($daftarMahasiswa as $data) {
            $kelompokId  = $this->idWhere('kelompok', [
                'periode_akademik_id' => $periodeId,
                'nama_kelompok'       => $data['nama_kelompok'],
            ]);
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $dosenId     = $data['dosen_id'];

            for ($i = 0; $i < $data['tambah_sesi']; $i++) {
                $this->insert('bimbingan', [[
                    'jadwal_bimbingan_id' => $jadwalByDosen[$dosenId][$i],
                    'mahasiswa_id'        => $mahasiswaId,
                    'tahap'               => 'proposal',
                    'status'              => 'selesai',
                ]], false);
                $bimbinganId = (int) $this->db->lastInsertId();

                $this->insert('logbook_mahasiswa', [[
                    'bimbingan_id'      => $bimbinganId,
                    'materi_pembahasan' => $materiSlot[$i],
                    'capaian'           => $capaianSlot[$i],
                    'status'            => 'disetujui',
                    'catatan_dosen'     => 'Bimbingan proposal terlaksana dengan baik.',
                    'waktu_verifikasi'  => $tanggalSlot[$i] . ' 11:00:00',
                ]], false);
            }

            // Sinkronkan status_mahasiswa berdasarkan total bimbingan proposal terlaksana (>= 3)
            $hitungProposal->execute([$mahasiswaId]);
            $totalTerlaksana = (int) $hitungProposal->fetchColumn();
            $updStatusMhs->execute([
                $totalTerlaksana >= 3 ? 'pengajuan_proposal' : 'aktif',
                $mahasiswaId,
            ]);

            if ($data['status_setuju'] !== null) {
                $delSetuju->execute([$kelompokId, $mahasiswaId]);
                $this->insert('persetujuan_pembimbing', [[
                    'kelompok_id'     => $kelompokId,
                    'mahasiswa_id'    => $mahasiswaId,
                    'tahap'           => 'proposal',
                    'dosen_id'        => $dosenId,
                    'status'          => $data['status_setuju'],
                    'catatan'         => $data['catatan'],
                    'waktu_keputusan' => '2026-10-20 10:00:00',
                ]], false);
            }
        }
    }
}

class Grup10PengajuanSeminarProposalSeeder extends Seeder
{
    public function run()
    {
        (new PembimbingPengajuanSeminarSeederComponent())->run();
        (new BimbinganPengajuanSeminarSeederComponent())->run();
    }
}
