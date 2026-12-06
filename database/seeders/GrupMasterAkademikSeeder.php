<?php

// DEPLOY TRACK: periode dimulai sebelum jadwal sidang demo Alya dan Hendra.
class AturanTahapSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('aturan_tahap');

        $this->insert('aturan_tahap', [
            [
                'tahap' => 'proposal',
                'minimal_bimbingan' => 3,
                'jeda_bulan_setelah_proposal' => null,
            ],
            [
                'tahap' => 'skripsi',
                'minimal_bimbingan' => 10,
                'jeda_bulan_setelah_proposal' => 0,
            ],
        ], false);
    }
}

class AturanKompenSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('aturan_kompen');

        $this->insert('aturan_kompen', [
            [
                'periode_akademik_id' => 1,
                'batas_waktu' => '2027-01-31',
                'satuan_hari' => 1,
                'kompen_per_satuan' => '1.00',
            ],
        ], false);
    }
}

class PeriodeAkademikSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('periode_akademik');

        $this->insert('periode_akademik', [
            [
                'tahun_ajaran'    => '2026/2027',//id=1
                'semester'        => 'genap',
                'tanggal_mulai'   => '2026-12-05',
                'tanggal_selesai' => '2027-08-13',
                'status'          => 'aktif',
            ],
            [
                'tahun_ajaran'    => '2027/2028',
                'semester'        => 'ganjil',
                'tanggal_mulai'   => '2027-08-14',
                'tanggal_selesai' => '2028-01-31',
                'status'          => 'direncanakan',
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
                'periode_akademik_id' => 1,
                'nama' => 'Pendaftaran',
                'deskripsi' => 'Periode pendaftaran dan pengajuan pembahasan.',
                'jenis_kegiatan' => 'pendaftaran',
                'tanggal_mulai'   => '2026-12-12 00:00:00',
                'tanggal_selesai' => '2026-12-31 23:59:59',
                'status'          => 'aktif',
            ],
            [
                'periode_akademik_id' => 1,
                'nama' => 'Pendaftaran Pembahasan',
                'deskripsi' => 'Periode pengajuan pembahasan untuk pendaftaran.',
                'jenis_kegiatan' => 'pendaftaran_pembahasan',
                'tanggal_mulai'   => '2026-12-12 00:00:00',
                'tanggal_selesai' => '2026-12-31 23:59:59',
                'status'          => 'aktif',
            ],            
        ], false);
    }
}

class GrupMasterAkademikSeeder extends Seeder
{
    public function run()
    {
        (new PeriodeAkademikSeederComponent())->run();
        (new JurusanSeederComponent())->run();
        (new ProgramStudiSeederComponent())->run();
        (new KelasSeederComponent())->run();
        (new JadwalKegiatanSeederComponent())->run();
        (new AturanTahapSeederComponent())->run();
        (new AturanKompenSeederComponent())->run();
    }
}