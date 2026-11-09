<?php

class DosenSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('dosen');

        $this->insert('dosen', [
            [
                'akun_id'     => $this->idOf('akun', 'username', 'demo.dosen01'),
                'tipe_profil' => 'dosen',
                'nip'         => 'DEMO-DOSEN-001',
                'nama'        => 'Dr. Budi Santoso',
            ],
        ], false);
    }
}
