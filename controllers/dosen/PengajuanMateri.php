<?php

class PengajuanMateri
{
    private $load;
    private $model;

    private $slug = 'dosen/pengajuan-materi';
    private $perPage = 10;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('PengajuanMateriDosen');
    }

    public function index()
    {
        $dosenId = $this->resolveDosenId();
        if ($dosenId === false) {
            return;
        }

        $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $total = $this->model->countAll($dosenId, $search);
        $totalPages = max(1, (int) ceil($total / $this->perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $currentPage = min(max(1, $requestedPage === false ? 1 : (int) $requestedPage), $totalPages);
        $rows = $this->model->getAll(
            $dosenId,
            $search,
            $this->perPage,
            ($currentPage - 1) * $this->perPage
        );

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/dosen/pengajuanMateri/index.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'rows' => $rows,
            'search' => $search,
            'total' => $total,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'perPage' => $this->perPage,
            'flash' => $flash,
        ]);
    }

    public function detail($id)
    {
        $dosenId = $this->resolveDosenId();
        if ($dosenId === false) {
            return;
        }

        $pilihanDosenId = filter_var($id, FILTER_VALIDATE_INT);
        $detail = ($pilihanDosenId !== false && $pilihanDosenId > 0)
            ? $this->model->getById((int) $pilihanDosenId, $dosenId)
            : null;
        if ($detail === null) {
            http_response_code(404);
            echo '404 - Pengajuan materi tidak ditemukan atau sudah diproses';
            return;
        }

        $this->load->view('views/dosen/pengajuanMateri/detail.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'detail' => $detail,
        ]);
    }

    public function accept($id)
    {
        $this->processDecision($id, 'approve');
    }

    public function reject($id)
    {
        $this->processDecision($id, 'reject');
    }

    private function processDecision($id, $decision)
    {
        $dosenId = $this->resolveDosenId();
        if ($dosenId === false) {
            return;
        }

        $pilihanDosenId = filter_var($id, FILTER_VALIDATE_INT);
        try {
            $processed = $pilihanDosenId !== false
                && $pilihanDosenId > 0
                && ($decision === 'approve'
                    ? $this->model->approve((int) $pilihanDosenId, $dosenId)
                    : $this->model->reject((int) $pilihanDosenId, $dosenId));
            $_SESSION['flash'] = $processed
                ? [
                    'type' => 'success',
                    'message' => $decision === 'approve'
                        ? 'Mahasiswa berhasil disetujui sebagai mahasiswa bimbingan.'
                        : 'Pengajuan materi mahasiswa berhasil ditolak.',
                ]
                : ['type' => 'warning', 'message' => 'Pengajuan sudah diproses atau tidak lagi tersedia untuk dosen ini.'];
        } catch (Throwable $e) {
            $action = $decision === 'approve' ? 'menyetujui' : 'menolak';
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Gagal ' . $action . ' pengajuan materi: ' . $e->getMessage(),
            ];
        }

        $this->redirect();
    }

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

        $akunId = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
        $dosenId = ($akunId !== false && $akunId > 0)
            ? $this->model->getDosenIdByAkunId($akunId)
            : null;
        if ($dosenId === null) {
            http_response_code(403);
            echo '403 - Profil dosen tidak ditemukan';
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
