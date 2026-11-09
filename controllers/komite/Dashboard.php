<?php

class Dashboard
{
    // sementara
    public function index()
    {
        header('Location: ' . BASE_URL . '/komite/dashboard');
        exit;
    }
}