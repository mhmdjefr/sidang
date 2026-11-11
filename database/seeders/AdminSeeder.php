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