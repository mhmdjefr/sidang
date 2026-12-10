<?php
// controllers/komite/PembahasanSkripsi.php
// Halaman data pembahasan skripsi mahasiswa (pendaftaran yang diterima) untuk komite.
// Actions: index (GET), update (POST)

class PembahasanSkripsi
{
    private $model;
    private $load;

    // ================================================================
    // KONFIGURASI
    // ================================================================
    private $viewPath  = 'views/komite/pembahasanSkripsi/index.php';
    private $modelName = 'ManajemenSkripsi';
    private $perPage   = 10;
    private $slug      = 'komite/pembahasan-skripsi';
    // ================================================================

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model($this->modelName);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // ================================================================
    // INDEX (GET) — tampilkan pendaftaran yang sudah diterima
    // ================================================================
    public function index()
    {
        $search  = trim($_GET['q'] ?? '');
        $filter  = trim($_GET['filter'] ?? '');   // '', 'individu', 'kelompok'
        $perPage = $this->perPage;

        $total      = $this->model->countPembahasan($search, $filter);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAllPembahasan($search, $filter, $perPage, ($page - 1) * $perPage);

        // Flash message dari update
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view($this->viewPath, [
            'rows'           => $rows,
            'search'         => $search,
            'filter'         => $filter,
            'total'          => $total,
            'currentPage'    => $page,
            'totalPages'     => $totalPages,
            'perPage'        => $perPage,
            'flash'          => $flash,
        ]);
    }

    // ================================================================
    // UPDATE (POST) — perubahan data pengajuan hanya dapat dilakukan oleh pengaju
    // URL: /komite/pembahasan-skripsi/{id}/update
    // ================================================================
    public function update($id)
    {
        $_SESSION['flash'] = [
            'type' => 'warning',
            'message' => sprintf(
                'Komite hanya dapat meninjau data pengajuan #%d. Perubahan isi harus dilakukan oleh pengaju.',
                (int) $id
            ),
        ];
        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }
}