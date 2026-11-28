<?php

class RekapSeminarProposalPenguji
{
    private $load;
    private $model;

    private $listViewPath = 'views/dosen/rekapSeminarProposalPenguji/index.php';
    private $slug         = 'dosen/rekap-seminar-proposal-penguji';
    private $perPage      = 10;

    private $sortOptions = [
        'status_revisi'  => 'Status Revisi Dahulu',
        'status_selesai' => 'Status Selesai Dahulu',
        'nama_asc'       => 'Nama A - Z',
        'nama_desc'      => 'Nama Z - A',
        'tanggal_desc'   => 'Tanggal Terbaru',
        'tanggal_asc'    => 'Tanggal Terlama',
    ];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load  = new Loader();
        $this->model = $this->load->model('RekapSeminarDosen');
    }

    public function index()
    {
        $dosenId = $this->resolveDosenId();
        if ($dosenId === false) {
            return;
        }

        $search = trim((string) ($_GET['q'] ?? ''));
        $sort   = trim((string) ($_GET['sort'] ?? ''));
        if ($sort !== '' && !isset($this->sortOptions[$sort])) {
            $sort = '';
        }

        $perPage    = $this->perPage;
        $total      = $this->model->countAllPenguji($dosenId, $search);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
        $offset     = ($page - 1) * $perPage;

        $rows = $this->model->getAllPenguji($dosenId, $search, $sort, $perPage, $offset);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view($this->listViewPath, [
            'slug'        => $this->slug,
            'menuKey'     => 'dosen',
            'rows'        => $rows,
            'search'      => $search,
            'sort'        => $sort,
            'sortOptions' => $this->sortOptions,
            'total'       => $total,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'perPage'     => $perPage,
            'flash'       => $flash,
        ]);
    }

    public function detail($id)
    {
        $dosenId = $this->resolveDosenId();
        if ($dosenId === false) {
            return;
        }

        $pesertaId = filter_var($id, FILTER_VALIDATE_INT);
        if ($pesertaId === false || $pesertaId === null || $pesertaId < 1) {
            http_response_code(404);
            echo '404 - Rekap nilai seminar proposal tidak ditemukan';
            return;
        }

        $detail = $this->model->getByIdPenguji($pesertaId, $dosenId);
        if ($detail === null) {
            http_response_code(404);
            echo '404 - Rekap nilai seminar proposal tidak ditemukan';
            return;
        }

        // Placeholder sementara untuk halaman detail Rekap Nilai
        $this->load->view('views/errors/under-construction.php', [
            'slug'       => $this->slug,
            'menuKey'    => 'dosen',
            'breadcrumb' => 'Rekap Nilai',
        ]);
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
}
