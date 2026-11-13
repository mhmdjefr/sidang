<?php

require_once __DIR__ . '/../models/AuthModel.php';

class Auth
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->model = new AuthModel();
        $this->load = new Loader();
    }

    public function index()
    {
        $this->load->view('views/auth/index.php');
    }

    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';

            $user = $this->model->login($email, $password);

            if ($user) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_tipe'] = $user['tipe_profil'];
                // nama dari tabel profil (mahasiswa / dosen / komite), dipakai header.php
                $_SESSION['user_nama'] = $user['nama'] ?? '';

                $role = !empty($user['tipe_profil']) ? strtolower($user['tipe_profil']) : 'komite';
                // URL yang berhenti di folder membuka controller Dasbor
                header('Location: ' . BASE_URL . '/' . $role);
                exit();
            } else {
                $error_message = 'Email atau password salah.';
                $this->load->view('views/auth/index.php', ['error_message' => $error_message]);
            }
        } else {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }
    }

    public function logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_unset();
        session_destroy();

        header('Location: ' . BASE_URL . '/auth');
        exit();
    }
}