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
            'topikDosenList' => $this->model->getAllTopikDosen(),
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
    // UPDATE (POST) — perbarui rincian topik & judul penelitian
    // URL: /komite/pembahasan-skripsi/{id}/update
    // ================================================================
    public function update($id)
    {
        try {
            $data = [
                'topik_id'     => !empty($_POST['topik_id']) ? (int) $_POST['topik_id'] : null,
                'topik_usulan' => trim($_POST['judul'] ?? ''),
                'sub_judul'    => trim($_POST['sub_judul'] ?? ''),
                'abstrak'      => trim($_POST['abstrak'] ?? ''),
                'studi_kasus'  => trim($_POST['studi_kasus'] ?? ''),
            ];

            if ($data['topik_usulan'] === '') {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Topik / judul usulan harus diisi.'];
                header('Location: ' . BASE_URL . '/' . $this->slug);
                exit;
            }

            $result = $this->model->updatePembahasan($id, $data);
            if ($result) {
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Rincian topik & judul pembahasan skripsi berhasil diperbarui.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Data pembahasan skripsi tidak ditemukan atau gagal diperbarui.'];
            }
        } catch (\Throwable $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Gagal memperbarui data: ' . $e->getMessage()];
        }

        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }
}