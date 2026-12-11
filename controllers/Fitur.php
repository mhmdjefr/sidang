<?php

class Fitur
{
    public function index()
    {
        $load = new Loader();
        $load->view('views/landing/fitur.php');
    }
}
