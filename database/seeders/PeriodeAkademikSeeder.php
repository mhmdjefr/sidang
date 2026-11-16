<?php

class PeriodeAkademikSeeder extends Seeder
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
