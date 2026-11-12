<?php

class JadwalKegiatanSeeder extends Seeder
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

