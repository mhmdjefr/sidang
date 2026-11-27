<?php

class PengajuanSidangSkripsi
{
    private $load;
    private $model;

    private $viewPath = 'views/dosen/pengajuanSidangSkripsi/index.php';
    private $slug     = 'dosen/pengajuan-sidang-skripsi';
    private $perPage  = 10;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load  = new Loader();
        $this->model = $this->load->model('PengajuanSkripsiDosen');
    }

    public function index()
    {
        $dosenId = $this->resolveDosenId();
        if ($dosenId === false) {
            return;
        }

        $this->model->syncStatusPengajuanSkripsi($dosenId);

        $search  = trim((string) ($_GET['q'] ?? ''));
        $perPage = $this->perPage;

        $total      = $this->model->countAll($dosenId, $search);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
        $offset     = ($page - 1) * $perPage;

        $rows = $this->model->getAll($dosenId, $search, $perPage, $offset);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view($this->viewPath, [
            'slug'        => $this->slug,
            'menuKey'     => 'dosen',
            'rows'        => $rows,
            'search'      => $search,
            'total'       => $total,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'perPage'     => $perPage,
            'flash'       => $flash,
        ]);
    }

    public function accept($id)
    {
        $dosenId = $this->resolveDosenId();
        if ($dosenId === false) {
            return;
        }

        $this->model->syncStatusPengajuanSkripsi($dosenId);

        try {
            $result = $this->model->terima($id, $dosenId);
            if ($result) {
                $this->redirect('success', 'Pengajuan sidang skripsi berhasil diterima.');
            }
            $this->redirect('danger', 'Pengajuan tidak ditemukan atau sudah diproses.');
        } catch (Throwable $e) {
            $this->redirect('danger', 'Gagal menerima pengajuan sidang skripsi: ' . $e->getMessage());
        }
    }

    public function reject($id)
    {
        $dosenId = $this->resolveDosenId();
        if ($dosenId === false) {
            return;
        }

        $this->model->syncStatusPengajuanSkripsi($dosenId);

        $alasan = trim((string) ($_POST['alasan_penolakan'] ?? ''));
        if ($alasan === '') {
            $this->redirect('danger', 'Alasan penolakan harus diisi.');
        }

        try {
            $result = $this->model->tolak($id, $alasan, $dosenId);
            if ($result) {
                $this->redirect('success', 'Pengajuan sidang skripsi berhasil ditolak.');
            }
            $this->redirect('danger', 'Pengajuan tidak ditemukan atau sudah diproses.');
        } catch (Throwable $e) {
            $this->redirect('danger', 'Gagal menolak pengajuan sidang skripsi: ' . $e->getMessage());
        }
    }

    /**
     * Kembalikan int dosen_id jika login sebagai dosen,
     * null jika sedang mode pengembangan tanpa sesi login,
     * atau false jika sesi login bukan dosen (sudah mengirim 403).
     */
    private function resolveDosenId()
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        if (strtolower((string) ($_SESSION['user_tipe'] ?? '')) !== 'dosen') {
            http_response_code(403);
            echo '403 - Halaman ini hanya untuk dosen';
            return false;
        }

        $akunId  = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
        $dosenId = ($akunId !== false && $akunId > 0) ? $this->model->getDosenIdByAkunId($akunId) : null;
        if ($dosenId === null) {
            http_response_code(403);
            echo '403 - Profil dosen tidak ditemukan';
            return false;
        }

        return $dosenId;
    }

    private function redirect($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }
}
