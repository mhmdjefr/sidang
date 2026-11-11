<?php

class Dashboard
{
    private $load;

    public function __construct()
    {
        $this->load = new Loader();
    }

    public function index()
    {
        $this->load->view('views/komite/dashboard/index.php', [
            'judul' => 'Dashboard Komite',
            'rows'  => [],
        ]);
    }
}
