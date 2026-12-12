<?php

class AdminSeederComponent extends Seeder
{
    public function run()
    {
        $username = 'admin';
        $password = 'admin123';   // GANTI sebelum dipakai di server sungguhan

        $cek = $this->db->prepare('SELECT id FROM akun WHERE username = ?');
        $cek->execute([$username]);

        if ($cek->fetchColumn() !== false) {
            echo "    (akun '{$username}' sudah ada, dilewati)\n";
            return;
        }

        $stmt = $this->db->prepare('INSERT INTO akun (username, email, password, tipe_profil) VALUES (?, ?, ?, ?)');
        $stmt->execute([$username, 'admin@sidang.com', password_hash($password, PASSWORD_DEFAULT), 'komite']);
        $akunId = $this->db->lastInsertId();

        $stmt2 = $this->db->prepare('INSERT INTO komite (akun_id, nama) VALUES (?, ?)');
        $stmt2->execute([$akunId, 'Admin TIK']);

        $roleId = $this->idOf('role', 'nama', 'komite');
        $stmt3 = $this->db->prepare('INSERT INTO akun_role (akun_id, role_id) VALUES (?, ?)');
        $stmt3->execute([$akunId, $roleId]);
    }
}

class DosenSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('dosen');

        $this->insert('dosen', [
            [
                'akun_id'     => $this->idOf('akun', 'username', 'demo.dosen001'),
                'tipe_profil' => 'dosen',
                'nip'         => '20390144503122011',
                'nama'        => 'Dr. Andi Pratama, M.Kom.',
            ],
            [
                'akun_id'     => $this->idOf('akun', 'username', 'demo.dosen002'),
                'tipe_profil' => 'dosen',
                'nip'         => '20390144503122022',
                'nama'        => 'Budi Setiawan, M.T.',
            ],
            [
                'akun_id'     => $this->idOf('akun', 'username', 'demo.dosen003'),
                'tipe_profil' => 'dosen',
                'nip'         => '20390144503122033',
                'nama'        => 'Rudi Hartono, M.Kom.',
            ],
            [
                'akun_id'     => $this->idOf('akun', 'username', 'demo.dosen004'),
                'tipe_profil' => 'dosen',
                'nip'         => '20390144503122044',
                'nama'        => 'Maya Kusuma, M.Kom.',
            ],
            [
                'akun_id'     => $this->idOf('akun', 'username', 'demo.dosen005'),
                'tipe_profil' => 'dosen',
                'nip'         => '20390144503122055',
                'nama'        => 'Hendro Santoso, M.T.',
            ],
            [
                'akun_id'     => $this->idOf('akun', 'username', 'demo.dosen006'),
                'tipe_profil' => 'dosen',
                'nip'         => '20390144503122066',
                'nama'        => 'Lestari Wulandari, M.Kom.',
            ],
        ], false);
    }
}

class MahasiswaSeederComponent extends Seeder
{
    public function run()
    {
        // Tabel anak dikosongkan dulu sebelum tabel induk.
        $this->truncate('data_pribadi_mahasiswa');
        $this->truncate('mahasiswa');

        $ti  = $this->idOf('program_studi', 'kode', 'TI');
        $tmj = $this->idOf('program_studi', 'kode', 'TMJ');
        $tmd = $this->idOf('program_studi', 'kode', 'TMD');

        $this->insert('mahasiswa', [
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411001'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411001',
                'nama'             => 'Alya Putri',
                'program_studi_id' => $ti,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $ti, 'nama' => 'Reguler A']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411002'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411002',
                'nama'             => 'Bima Prasetya',
                'program_studi_id' => $ti,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $ti, 'nama' => 'Reguler B']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411003'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411003',
                'nama'             => 'Citra Lestari',
                'program_studi_id' => $tmj,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $tmj, 'nama' => 'Reguler A']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411004'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411004',
                'nama'             => 'Danu Saputra',
                'program_studi_id' => $tmd,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $tmd, 'nama' => 'Reguler B']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411005'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411005',
                'nama'             => 'Eka Ramadhan',
                'program_studi_id' => $tmd,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $tmd, 'nama' => 'Reguler C']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],

            // ===== Mahasiswa tambahan: semuanya mendaftar secara individu =====
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411006'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411006',
                'nama'             => 'Fajar Nugraha',
                'program_studi_id' => $ti,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $ti, 'nama' => 'Reguler C']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411007'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411007',
                'nama'             => 'Gita Maharani',
                'program_studi_id' => $tmj,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $tmj, 'nama' => 'Reguler B']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411008'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411008',
                'nama'             => 'Hendra Wijaya',
                'program_studi_id' => $tmd,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $tmd, 'nama' => 'Reguler A']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411009'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411009',
                'nama'             => 'Indah Permata',
                'program_studi_id' => $ti,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $ti, 'nama' => 'Reguler A']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411010'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411010',
                'nama'             => 'Joko Santoso',
                'program_studi_id' => $tmj,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $tmj, 'nama' => 'Reguler A']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411011'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411011',
                'nama'             => 'Kartika Dewi',
                'program_studi_id' => $tmd,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $tmd, 'nama' => 'Reguler B']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411012'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411012',
                'nama'             => 'Lukman Hakim',
                'program_studi_id' => $ti,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $ti, 'nama' => 'Reguler B']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411013'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411013',
                'nama'             => 'Maya Sari',
                'program_studi_id' => $ti,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $ti, 'nama' => 'Reguler A']),
                'angkatan'         => 2023,
                'semester'          => 8,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'          => $this->idOf('akun', 'username', 'demo.mhs2507411014'),
                'tipe_profil'      => 'mahasiswa',
                'nim'              => '2507411014',
                'nama'             => 'Nadia Kusuma',
                'program_studi_id' => $tmj,
                'kelas_id'         => $this->idWhere('kelas', ['program_studi_id' => $tmj, 'nama' => 'Reguler B']),
                'angkatan'         => 2023,
                'semester'         => 8,
                'status_mahasiswa' => 'aktif',
            ],
        ], false);

        // data_pribadi_mahasiswa: PK-nya mahasiswa_id (tanpa kolom id), updated_at terisi otomatis.
        $dataPribadi = [
            '2507411001' => [
                'alamat'        => 'Jl. Margonda Raya No. 12, Depok, Jawa Barat',
                'nomor_telepon' => '081234560001',
                'tanggal_lahir' => '2004-03-15',
            ],
            '2507411002' => [
                'alamat'        => 'Jl. Kelapa Dua No. 8, Depok, Jawa Barat',
                'nomor_telepon' => '081234560002',
                'tanggal_lahir' => '2004-07-22',
            ],
            '2507411003' => [
                'alamat'        => 'Jl. Raya Bogor Km 30 No. 5, Jakarta Timur',
                'nomor_telepon' => '081234560003',
                'tanggal_lahir' => '2004-11-02',
            ],
            '2507411004' => [
                'alamat'        => 'Jl. Cinere Raya No. 21, Depok, Jawa Barat',
                'nomor_telepon' => '081234560004',
                'tanggal_lahir' => '2005-01-30',
            ],
            '2507411005' => [
                'alamat'        => 'Jl. Pangkalan Jati No. 3, Jakarta Timur',
                'nomor_telepon' => '081234560005',
                'tanggal_lahir' => '2004-09-09',
            ],
            '2507411006' => [
                'alamat'        => 'Jl. Sawangan Raya No. 17, Depok, Jawa Barat',
                'nomor_telepon' => '081234560006',
                'tanggal_lahir' => '2004-05-18',
            ],
            '2507411007' => [
                'alamat'        => 'Jl. Tanah Baru No. 9, Depok, Jawa Barat',
                'nomor_telepon' => '081234560007',
                'tanggal_lahir' => '2004-12-04',
            ],
            '2507411008' => [
                'alamat'        => 'Jl. Raya Jatiwaringin No. 44, Bekasi, Jawa Barat',
                'nomor_telepon' => '081234560008',
                'tanggal_lahir' => '2004-08-27',
            ],
            '2507411009' => [
                'alamat'        => 'Jl. Beji Timur No. 6, Depok, Jawa Barat',
                'nomor_telepon' => '081234560009',
                'tanggal_lahir' => '2004-02-11',
            ],
            '2507411010' => [
                'alamat'        => 'Jl. Kukusan Raya No. 14, Depok, Jawa Barat',
                'nomor_telepon' => '081234560010',
                'tanggal_lahir' => '2004-06-25',
            ],
            '2507411011' => [
                'alamat'        => 'Jl. Juanda No. 30, Depok, Jawa Barat',
                'nomor_telepon' => '081234560011',
                'tanggal_lahir' => '2004-10-19',
            ],
            '2507411012' => [
                'alamat'        => 'Jl. Kalimalang No. 52, Bekasi, Jawa Barat',
                'nomor_telepon' => '081234560012',
                'tanggal_lahir' => '2005-04-03',
            ],
            '2507411013' => [
                'alamat'        => 'Jl. Pesona Khayangan No. 11, Depok, Jawa Barat',
                'nomor_telepon' => '081234560013',
                'tanggal_lahir' => '2004-04-08',
            ],
            '2507411014' => [
                'alamat'        => 'Jl. Raya Sawangan No. 25, Depok, Jawa Barat',
                'nomor_telepon' => '081234560014',
                'tanggal_lahir' => '2004-09-21',
            ],
        ];

        $rows = [];

        foreach ($dataPribadi as $nim => $data) {
            $rows[] = ['mahasiswa_id' => $this->idOf('mahasiswa', 'nim', $nim)] + $data;
        }

        // false: tabel ini tidak punya kolom id, jadi jangan dibuatkan UUID.
        $this->insert('data_pribadi_mahasiswa', $rows, false);
    }
}

class GrupProfilPenggunaSeeder extends Seeder
{
    public function run()
    {
        (new AdminSeederComponent())->run();
        (new DosenSeederComponent())->run();
        (new MahasiswaSeederComponent())->run();
    }
}
