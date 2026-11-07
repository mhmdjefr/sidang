<?php

class JurusanSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('jurusan');

        $this->insert('jurusan', [
            ['kode' => 'TIK', 'nama' => 'Teknik Informatika dan Komputer'],
        ], false);
    }
}
