<?php

class AdminSeeder extends Seeder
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

        [$akunId] = $this->insert('akun', [[
            'username'    => $username,
            'email'       => 'admin@sidang.com',
            'password'    => password_hash($password, PASSWORD_DEFAULT),
            'tipe_profil' => 'komite',
        ]]);

        $this->insert('komite', [
            ['akun_id' => $akunId, 'nama' => 'Admin TIK'],
        ]);

        $this->insert('akun_role', [
            ['akun_id' => $akunId, 'role_id' => $this->idOf('role', 'nama', 'komite')],
        ]);
    }
}