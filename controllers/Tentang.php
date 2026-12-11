<?php

class Tentang
{
    public function index()
    {
        $load = new Loader();
        $load->view('views/landing/tentang.php');
    }
}
