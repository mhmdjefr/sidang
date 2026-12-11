<?php

class Landing
{
    public function index()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!empty($_SESSION['user_id']) && !empty($_SESSION['user_tipe'])) {
            $profile = strtolower((string) $_SESSION['user_tipe']);
            $dashboard = $profile === 'superadmin' ? 'komite' : $profile;
            header('Location: ' . BASE_URL . '/' . $dashboard);
            exit();
        }

        $load = new Loader();
        $load->view('views/landing/index.php');
    }
}
