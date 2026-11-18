<?php

class Dasbor
{
    private $load;

    public function __construct()
    {
        $this->load = new Loader();
    }

    public function index()
    {
        $this->load->view('views/mahasiswa/dasbor/index.php', [
            'judul' => 'Dashboard Mahasiswa',
            'rows'  => [],
        ]);
    }
}
