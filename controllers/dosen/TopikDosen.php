<?php

class TopikDosen
{
    private $load;
    private $model;
    private $slug = 'dosen/topik-dosen';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('TopikDosen');
    }

    public function index()
    {
        $dosenId = $this->resolveDosenId();
        if ($dosenId === false) {
            return;
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/dosen/topikDosen/index.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'proposals' => $this->model->getForDosen($dosenId),
            'flash' => $flash,
        ]);
    }

    public function store()
    {
        $dosenId = $this->resolveDosenId();
        if ($dosenId === false) {
            return;
        }

        $namaTopik = isset($_POST['nama_topik']) && is_string($_POST['nama_topik'])
            ? trim($_POST['nama_topik'])
            : '';
        $titles = isset($_POST['judul']) && is_array($_POST['judul']) ? $_POST['judul'] : [];

        try {
            $this->model->createProposal($dosenId, $namaTopik, $titles);
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Usulan topik dan judul berhasil dikirim ke komite untuk approval.',
            ];
        } catch (Throwable $e) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Gagal mengirim usulan: ' . $e->getMessage(),
            ];
        }

        $this->redirect();
    }

    private function resolveDosenId()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        $dosenId = $akunId !== false && $akunId > 0
            ? $this->model->getDosenIdByAkunId((int) $akunId)
            : false;
        if ($dosenId === false) {
            http_response_code(403);
            echo '403 - Akun dosen tidak ditemukan.';
            return false;
        }

        return $dosenId;
    }

    private function redirect()
    {
        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }
}
