<?php

class MahasiswaSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('mahasiswa');

        $programStudiId = $this->idOf('program_studi', 'kode', 'TIF');
        $kelasId        = $this->idWhere('kelas', [
            'program_studi_id' => $programStudiId,
            'nama'             => 'TI-4A',
        ]);

        $this->insert('mahasiswa', [
            [
                'akun_id'         => $this->idOf('akun', 'username', 'demo.mhs01'),
                'tipe_profil'     => 'mahasiswa',
                'nim'             => '26010001',
                'nama'            => 'Nadia Pratama',
                'program_studi_id' => $programStudiId,
                'kelas_id'        => $kelasId,
                'angkatan'        => 2026,
                'status_mahasiswa' => 'aktif',
            ],
            [
                'akun_id'         => $this->idOf('akun', 'username', 'demo.mhs02'),
                'tipe_profil'     => 'mahasiswa',
                'nim'             => '26010002',
                'nama'            => 'Raka Saputra',
                'program_studi_id' => $programStudiId,
                'kelas_id'        => $kelasId,
                'angkatan'        => 2026,
                'status_mahasiswa' => 'aktif',
            ],
        ], false);
    }
}
