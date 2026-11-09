<?php

class KelasSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('kelas');

        $programStudiId = $this->idOf('program_studi', 'kode', 'TIF');

        $this->insert('kelas', [
            ['program_studi_id' => $programStudiId, 'nama' => 'TI-4A'],
        ], false);
    }
}
