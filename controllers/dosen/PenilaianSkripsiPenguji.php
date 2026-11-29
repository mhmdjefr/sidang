<?php

class PenilaianSkripsiPenguji
{
    private $load;
    private $model;

    private $slug = 'dosen/penilaian-skripsi-penguji';
    private $perPage = 10;

    private $sortOptions = [
        'tanggal_asc' => 'Jadwal Terdekat',
        'tanggal_desc' => 'Jadwal Terbaru',
    ];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('PenilaianSkripsi');
    }

    public function index()
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : '';
        if (!isset($this->sortOptions[$sort])) {
            $sort = '';
        }

        $total = $this->model->countAll($dosenId, $search);
        $totalPages = max(1, (int) ceil($total / $this->perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $currentPage = min(max(1, $requestedPage === false ? 1 : (int) $requestedPage), $totalPages);
        $rows = $this->model->getAll(
            $dosenId,
            $search,
            $sort,
            $this->perPage,
            ($currentPage - 1) * $this->perPage
        );

        $this->load->view('views/dosen/penilaianSkripsiPenguji/index.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'title' => 'Penilaian Sidang Skripsi',
            'rows' => $rows,
            'search' => $search,
            'sort' => $sort,
            'sortOptions' => $this->sortOptions,
            'total' => $total,
            'perPage' => $this->perPage,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
        ]);
    }

    private function requireDosenId()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        if (strtolower((string) ($_SESSION['user_tipe'] ?? '')) !== 'dosen') {
            http_response_code(403);
            echo '403 - Halaman ini hanya untuk dosen';
            return null;
        }

        $dosenId = $this->model->getDosenIdByAkunId($akunId);
        if ($dosenId === null) {
            http_response_code(403);
            echo '403 - Profil dosen tidak ditemukan';
            return null;
        }

        return $dosenId;
    }
}