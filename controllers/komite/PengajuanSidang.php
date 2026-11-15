<?php

class PengajuanSidang
{
    private $model;
    private $load;

    private const PER_PAGE   = 10;
    private const SORT_ALLOW = ['tanggal_asc', 'tanggal_desc', 'nama_asc', 'nama_desc'];
    private const BASE_PATH  = '/komite/pengajuanSidang';

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model('PengajuanSidang');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // ---- AUTENTIKASI DIMATIKAN SEMENTARA (masa pengembangan) ----
        // Aktifkan lagi nanti dengan menghapus tanda komentar di bawah:
        //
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

    // GET /komite/pengajuan-sidang
    public function index()
    {
        $search = trim($_GET['q'] ?? '');

        // sort: hanya kunci yang diizinkan (harus sama dengan $orderMap di model)
        $sort = $_GET['sort'] ?? '';
        if (!in_array($sort, self::SORT_ALLOW, true)) {
            $sort = '';
        }

        // pagination
        $perPage     = self::PER_PAGE;
        $total       = (int) $this->model->countAll($search);
        $totalPages  = max(1, (int) ceil($total / $perPage));
        $currentPage = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAll($search, $sort, $perPage, ($currentPage - 1) * $perPage);

        $this->load->view('views/komite/pengajuanSidang/index.php', [
            'rows'          => $rows,
            'search'        => $search,
            'sort'          => $sort,
            'total'         => $total,
            'perPage'       => $perPage,
            'currentPage'   => $currentPage,
            'totalPages'    => $totalPages,
            'flash'         => $this->pullFlash(),
            'formatTanggal' => fn($tgl) => $this->formatTanggal($tgl),
        ]);
    }

    // GET /komite/pengajuan-sidang/{id}/jadwalkan
    // TODO: halaman/form penjadwalan sidang belum dibuat.
    // Untuk sementara hanya memastikan pengajuannya ada, lalu kembali ke daftar.
    public function jadwalkan($id)
    {
        if (!ctype_digit((string) $id) || $this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Pengajuan not found';
            return;
        }

        $this->flash('info', 'Fitur penjadwalan sidang belum tersedia.');
        $this->redirect();
    }

    // ------------------------------------------------------------------
    // helper
    // ------------------------------------------------------------------

    private function formatTanggal($tgl)
    {
        if (!$tgl) {
            return '-';
        }
        $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $t     = strtotime($tgl);
        return date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    }

    private function flash($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash()
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    private function redirect()
    {
        header('Location: ' . BASE_URL . self::BASE_PATH);
        exit;
    }
}