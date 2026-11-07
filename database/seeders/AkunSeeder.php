<?php

class AkunSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('akun');

        $password = password_hash('Demo123!', PASSWORD_DEFAULT);

        $this->insert('akun', [
            [
                'username'    => 'demo.mhs01',
                'email'       => 'demo.mhs01@example.invalid',
                'password'    => $password,
                'tipe_profil' => 'mahasiswa',
            ],
            [
                'username'    => 'demo.mhs02',
                'email'       => 'demo.mhs02@example.invalid',
                'password'    => $password,
                'tipe_profil' => 'mahasiswa',
            ],
            [
                'username'    => 'demo.dosen01',
                'email'       => 'demo.dosen01@example.invalid',
                'password'    => $password,
                'tipe_profil' => 'dosen',
            ],
        ], false);
    }
}
