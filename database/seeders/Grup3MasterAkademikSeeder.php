<?php

class PeriodeAkademikSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('periode_akademik');

        $this->insert('periode_akademik', [
            [
                'tahun_ajaran'    => '2026/2027',//id=1
                'semester'        => 'ganjil',
                'tanggal_mulai'   => '2026-08-01',
                'tanggal_selesai' => '2027-01-31',
                'status'          => 'aktif',
            ],
        ], false);
    }
}

class JurusanSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('jurusan');

        $this->insert('jurusan', [
            ['kode' => 'TIK', 'nama' => 'Teknik Informatika dan Komputer'],
        ], false);
    }
}

class ProgramStudiSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('program_studi');

        $this->insert('program_studi', [
            ['jurusan_id' => 1, 'kode' => 'TI',  'nama' => 'Teknik Informatika'],
            ['jurusan_id' => 1, 'kode' => 'TMJ', 'nama' => 'Teknik Multimedia Jaringan'],
            ['jurusan_id' => 1, 'kode' => 'TMD', 'nama' => 'Teknik Multimedia digital'],
        ], false);
    }
}

class KelasSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('kelas');

        // program_studi_id: 1 = TI, 2 = TMJ, 3 = TMD
        $this->insert('kelas', [
            ['program_studi_id' => 1, 'nama' => 'Reguler A'],
            ['program_studi_id' => 1, 'nama' => 'Reguler B'],
            ['program_studi_id' => 1, 'nama' => 'Reguler C'],
            ['program_studi_id' => 2, 'nama' => 'Reguler A'],
            ['program_studi_id' => 2, 'nama' => 'Reguler B'],
            ['program_studi_id' => 2, 'nama' => 'Reguler C'],
            ['program_studi_id' => 3, 'nama' => 'Reguler A'],
            ['program_studi_id' => 3, 'nama' => 'Reguler B'],
            ['program_studi_id' => 3, 'nama' => 'Reguler C'],
        ], false);
    }
}

class JadwalKegiatanSeederComponent extends Seeder
{
    public function run()
    {        
        $this->truncate('jadwal_kegiatan');
     
        $this->insert('jadwal_kegiatan', [
            [
                'periode_akademik_id' => '1', 
                'nama' => 'Pengajuan Topik Skripsi dan Dosen Pembimbing',
                'deskripsi' => 'Pengajuan topik skripsi dan dosen pembimbing untuk mahasiswa yang akan memulai penelitian skripsi.',
                'jenis_kegiatan' => '-',
                'tanggal_mulai'   => '2026-12-01',
                'tanggal_selesai' => '2026-12-03',
                'status'          => 'Berlangsung'
            ],
            [
                'periode_akademik_id' => '1', 
                'nama' => 'Pembagian Dosen Pembimbing',
                'deskripsi' => 'Pembagian dosen pembimbing untuk mahasiswa yang telah mengajukan topik skripsi.',
                'jenis_kegiatan' => '-',
                'tanggal_mulai'   => '2026-12-06',
                'tanggal_selesai' => '2026-12-06',
                'status'          => 'Terjadwal'
            ],
            
        ], false);
    }
}

class Grup3MasterAkademikSeeder extends Seeder
{
    public function run()
    {
        (new PeriodeAkademikSeederComponent())->run();
        (new JurusanSeederComponent())->run();
        (new ProgramStudiSeederComponent())->run();
        (new KelasSeederComponent())->run();
        (new JadwalKegiatanSeederComponent())->run();
    }
}
