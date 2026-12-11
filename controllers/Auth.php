<?php

require_once __DIR__ . '/../models/AuthModel.php';
require_once __DIR__ . '/../core/PasswordPolicy.php';

class Auth
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->model = new AuthModel();
        $this->load = new Loader();
    }

    /**
     * GET /auth — tampilkan halaman login.
     * Jika sudah login, langsung redirect ke dashboard role-nya.
     */
    public function index()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Sudah login? redirect ke dashboard
        if (!empty($_SESSION['user_id']) && !empty($_SESSION['user_tipe'])) {
            header('Location: ' . BASE_URL . '/' . $this->dashboardRoute($_SESSION['user_tipe']));
            exit();
        }

        $this->load->view('views/auth/index.php');
    }

    /**
     * POST /auth/login — proses login.
     */
    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        $identifier = trim($_POST['identifier'] ?? $_POST['email'] ?? '');
        $password   = $_POST['password'] ?? '';

        $user = $this->model->login($identifier, $password);

        if ($user) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            session_regenerate_id(true);

            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_tipe']  = $user['tipe_profil'];
            $_SESSION['user_nama']  = $user['nama'] ?? '';
            $_SESSION['password_must_change'] = (int) ($user['password_must_change'] ?? 0);
            $_SESSION['password_change_state_checked'] = 1;

            if ($_SESSION['password_must_change'] === 1) {
                header('Location: ' . BASE_URL . '/auth/change-password');
                exit();
            }

            header('Location: ' . BASE_URL . '/' . $this->dashboardRoute($user['tipe_profil']));
            exit();
        }

        $error_message = 'Email / NIM / NIP atau kata sandi salah.';
        $this->load->view('views/auth/index.php', ['error_message' => $error_message]);
    }

    public function changePassword()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }
        if (empty($_SESSION['password_must_change'])) {
            header('Location: ' . BASE_URL . '/' . $this->dashboardRoute($_SESSION['user_tipe'] ?? ''));
            exit();
        }

        $error_message = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $confirmation = is_string($_POST['password_confirmation'] ?? null)
                ? $_POST['password_confirmation']
                : '';
            $error_message = PasswordPolicy::validate($password);

            if ($error_message === null && $password !== $confirmation) {
                $error_message = 'Konfirmasi password tidak sama.';
            } elseif ($error_message === null) {
                $this->model->changePassword($_SESSION['user_id'], $password);
                $_SESSION['password_must_change'] = 0;
                $_SESSION['password_change_state_checked'] = 1;
                header('Location: ' . BASE_URL . '/' . $this->dashboardRoute($_SESSION['user_tipe']));
                exit();
            }
        }

        $this->load->view('views/auth/change-password.php', ['error_message' => $error_message]);
    }

    private function dashboardRoute($profile)
    {
        $profile = strtolower((string) $profile);
        return $profile === 'superadmin' ? 'komite' : $profile;
    }

    /**
     * GET|POST /auth/logout — destroy session, kembali ke login.
     */
    public function logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();

        header('Location: ' . BASE_URL . '/auth');
        exit();
    }
}
