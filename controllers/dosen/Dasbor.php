<?php
class Dasbor
{
    public function index()
    {
        header('Location: ' . BASE_URL . '/dosen/dasbor-pembimbing');
        exit();
    }
}