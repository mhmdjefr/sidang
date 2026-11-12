<?php
// controllers/komite/PendaftaranPembahasan.php
// Nama class HARUS sama dengan nama file (aturan router).
// Halaman ini hanya menampilkan daftar + modal Detail, jadi hanya ada index().

class PendaftaranPembahasan
{
    private $model;
    private $load;

    // ================================================================
    // KONFIGURASI
    // ================================================================
    private $viewPath  = 'views/komite/pendaftaranPembahasan/index.php';
    private $modelName = 'PendaftaranPembahasan';   // -> models/PendaftaranPembahasanModel.php
    private $perPage   = 10;
    // ================================================================

    public function __construct()
    {
        // urutan penting: $this->load harus dibuat dulu sebelum dipakai
        $this->load  = new Loader();
        $this->model = $this->load->model($this->modelName);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // if (!isset($_SESSION['user_id'])) {
        //     header('Location: ' . BASE_URL . '/auth');
        //     exit;
        // }
        // if (($_SESSION['user_tipe'] ?? '') !== 'komite') {
        //     http_response_code(403);
        //     echo '403 - Anda tidak memiliki akses ke halaman ini';
        //     exit;
        // }
    }

    public function index()
    {
        $search  = trim($_GET['q'] ?? '');
        $sort    = $_GET['sort'] ?? '';
        $perPage = $this->perPage;

        $total      = $this->model->countAll($search);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAll($search, $sort, $perPage, ($page - 1) * $perPage);

        $this->load->view($this->viewPath, [
            'rows'        => $rows,
            'search'      => $search,
            'sort'        => $sort,
            'total'       => $total,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'perPage'     => $perPage,
        ]);
    }
}