<?php

class RoleSeeder extends Seeder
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
