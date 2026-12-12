<?php

class RoleSeederComponent extends Seeder
{
    public function run()
    {
        $find = $this->db->prepare('SELECT id FROM role WHERE nama = ? LIMIT 1');
        $insert = $this->db->prepare('INSERT INTO role (id, nama, deskripsi) VALUES (?, ?, ?)');
        $nextId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) FROM role')->fetchColumn();

        $roles = [
            ['mahasiswa', 'Pengguna dengan akses mahasiswa'],
            ['dosen', 'Dosen (pembimbing/penguji ditentukan oleh penugasan)'],
            ['komite', 'Pengelola administrasi sistem'],
        ];

        foreach ($roles as [$name, $description]) {
            $find->execute([$name]);
            if ($find->fetchColumn() === false) {
                $insert->execute([++$nextId, $name, $description]);
            }
        }
    }
}

class AkunSeederComponent extends Seeder
{
    public function run()
    {
        // komite = profil anak dari akun (diisi AdminSeeder). Dikosongkan bersama akun
        // supaya tidak ada baris yatim / dobel setelah AdminSeeder dijalankan lagi.
        $this->truncate('komite');
        $this->truncate('akun');

        $password = password_hash('Demo123!', PASSWORD_DEFAULT);

        $rows = [];

        foreach (['001', '002', '003', '004', '005', '006'] as $kode) {
            $username = 'demo.dosen' . $kode;
            $rows[] = [
                'username'    => $username,
                'email'       => $username . '@example.invalid',
                'password'    => $password,
                'tipe_profil' => 'dosen',
                'status'      => 'aktif',
            ];
        }

        foreach (['2507411001', '2507411002', '2507411003', '2507411004', '2507411005',
                  '2507411006', '2507411007', '2507411008','2507411009', '2507411010', '2507411011', '2507411012',
                  '2507411013', '2507411014'] as $nim) {
            $username = 'demo.mhs' . $nim;
            $rows[] = [
                'username'    => $username,
                'email'       => $username . '@example.invalid',
                'password'    => $password,
                'tipe_profil' => 'mahasiswa',
                'status'      => 'aktif',
            ];
        }

        $this->insert('akun', $rows, false);
    }
}

class AkunRoleSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('akun_role');

        $mahasiswaRoleId = $this->idOf('role', 'nama', 'mahasiswa');
        $dosenRoleId     = $this->idOf('role', 'nama', 'dosen');

        $rows = [];

        foreach (['2507411001', '2507411002', '2507411003', '2507411004', '2507411005',
                  '2507411006', '2507411007', '2507411008', '2507411009', '2507411010', '2507411011', '2507411012',
                  '2507411013', '2507411014'] as $nim) {
            $rows[] = [
                'akun_id' => $this->idOf('akun', 'username', 'demo.mhs' . $nim),
                'role_id' => $mahasiswaRoleId,
            ];
        }

        foreach (['001', '002', '003', '004', '005', '006'] as $kode) {
            $rows[] = [
                'akun_id' => $this->idOf('akun', 'username', 'demo.dosen' . $kode),
                'role_id' => $dosenRoleId,
            ];
        }

        $this->insert('akun_role', $rows, false);
    }
}

class GrupAkunAksesSeeder extends Seeder
{
    public function run()
    {
        (new RoleSeederComponent())->run();
        (new AkunSeederComponent())->run();
        (new AkunRoleSeederComponent())->run();
    }
}
