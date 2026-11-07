<?php

class AkunRoleSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('akun_role');

        $mahasiswaRoleId = $this->idOf('role', 'nama', 'mahasiswa');
        $dosenRoleId     = $this->idOf('role', 'nama', 'dosen');

        $this->insert('akun_role', [
            [
                'akun_id' => $this->idOf('akun', 'username', 'demo.mhs01'),
                'role_id' => $mahasiswaRoleId,
            ],
            [
                'akun_id' => $this->idOf('akun', 'username', 'demo.mhs02'),
                'role_id' => $mahasiswaRoleId,
            ],
            [
                'akun_id' => $this->idOf('akun', 'username', 'demo.dosen01'),
                'role_id' => $dosenRoleId,
            ],
        ], false);
    }
}
