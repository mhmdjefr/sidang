<?php
// controllers/komite/PendaftaranPembahasan.php
// Halaman pendaftaran pembahasan untuk komite.
// Actions: index (GET), accept (POST), reject (POST)

class PendaftaranPembahasan
{
    private $model;
    private $load;

    // ================================================================
    // KONFIGURASI
    // ================================================================
    private $viewPath  = 'views/komite/pendaftaranPembahasan/index.php';
    private $modelName = 'ManajemenSkripsi';
    private $perPage   = 10;
    private $slug      = 'komite/pendaftaran-pembahasan';
    // ================================================================

    public function __construct()
    {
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

    // ================================================================
    // INDEX (GET) — tampilkan daftar pendaftaran berstatus 'diajukan'
    // ================================================================
    public function index()
    {
        $search  = trim($_GET['q'] ?? '');
        $sort    = $_GET['sort'] ?? '';
        $perPage = $this->perPage;

        $total      = $this->model->countAll($search);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAll($search, $sort, $perPage, ($page - 1) * $perPage);

        // Flash message dari accept/reject
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view($this->viewPath, [
            'rows'        => $rows,
            'search'      => $search,
            'sort'        => $sort,
            'total'       => $total,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'perPage'     => $perPage,
            'flash'       => $flash,
        ]);
    }

    // ================================================================
    // ACCEPT (POST) — terima pendaftaran
    // URL: /komite/pendaftaran-pembahasan/{id}/accept
    // ================================================================
    public function accept($id)
    {
        try {
            $result = $this->model->terima($id);
            if ($result) {
                require_once __DIR__ . '/../../core/NotificationMailer.php';
                $mailRes = NotificationMailer::sendPendaftaranPembahasanResult((int) $id, true);
                $msg = 'Pendaftaran berhasil diterima.';
                if ($mailRes['sent'] > 0) {
                    $msg .= " Notifikasi email dikirim ke {$mailRes['sent']} mahasiswa.";
                }
                $_SESSION['flash'] = ['type' => 'success', 'message' => $msg];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Pendaftaran tidak ditemukan atau sudah diproses.'];
            }
        } catch (\Throwable $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Gagal menerima pendaftaran: ' . $e->getMessage()];
        }

        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }

    // ================================================================
    // REJECT (POST) — tolak pendaftaran
    // URL: /komite/pendaftaran-pembahasan/{id}/reject
    // ================================================================
    public function reject($id)
    {
        $alasan = trim($_POST['alasan_penolakan'] ?? '');

        if ($alasan === '') {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Alasan penolakan harus diisi.'];
            header('Location: ' . BASE_URL . '/' . $this->slug);
            exit;
        }

        try {
            $result = $this->model->tolak($id, $alasan);
            if ($result) {
                require_once __DIR__ . '/../../core/NotificationMailer.php';
                $mailRes = NotificationMailer::sendPendaftaranPembahasanResult((int) $id, false, $alasan);
                $msg = 'Pendaftaran telah ditolak.';
                if ($mailRes['sent'] > 0) {
                    $msg .= " Notifikasi email dikirim ke {$mailRes['sent']} mahasiswa.";
                }
                $_SESSION['flash'] = ['type' => 'success', 'message' => $msg];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Pendaftaran tidak ditemukan atau sudah diproses.'];
            }
        } catch (\Throwable $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Gagal menolak pendaftaran: ' . $e->getMessage()];
        }

        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }
}
