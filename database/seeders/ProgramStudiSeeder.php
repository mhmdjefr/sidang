<?php

class ProgramStudiSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('program_studi');

        $jurusanId = $this->idOf('jurusan', 'kode', 'TIK');

        $this->insert('program_studi', [
            [
                'jurusan_id' => $jurusanId,
                'kode'       => 'TIF',
                'nama'       => 'Teknik Informatika',
                'jenjang'    => 'D4',
            ],
        ], false);
    }
}
