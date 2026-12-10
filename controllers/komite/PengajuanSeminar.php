<?php

class PengajuanSeminar
{
    private $model;
    private $load;

    private const PER_PAGE = 10;
    private const SORT_ALLOW = ['tanggal_asc', 'tanggal_desc', 'nama_asc', 'nama_desc'];
    private const BASE_PATH = '/komite/pengajuan-seminar';

    public function __construct()
    {
        $this->load = new Loader();
        $this->model = $this->load->model('ManajemenSeminar');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function index()
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $sort = (string) ($_GET['sort'] ?? '');
        if (!in_array($sort, self::SORT_ALLOW, true)) {
            $sort = '';
        }

        $total = $this->model->countPengajuanSeminar($search);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $currentPage = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
        $rows = $this->model->getAllPengajuanSeminar(
            $search,
            $sort,
            self::PER_PAGE,
            ($currentPage - 1) * self::PER_PAGE
        );

        $this->load->view('views/komite/pengajuanSeminar/index.php', [
            'slug' => 'komite/pengajuan-seminar',
            'pageTitle' => 'Pengajuan Seminar Proposal',
            'scheduledView' => false,
            'rows' => $rows,
            'applications' => $this->model->getAllPengajuanSeminar(
                '',
                'tanggal_asc',
                max(1, $this->model->countPengajuanSeminar()),
                0
            ),
            'dosenList' => $this->model->getDosenList(),
            'search' => $search,
            'sort' => $sort,
            'total' => $total,
            'perPage' => self::PER_PAGE,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'flash' => $this->pullFlash(),
            'formatTanggal' => fn($date) => $this->formatTanggal($date),
        ]);
    }

    public function jadwalkan($id)
    {
        if (!ctype_digit((string) $id) || (int) $id < 1) {
            http_response_code(404);
            echo '404 - Pengajuan seminar tidak ditemukan';
            return;
        }

        $application = $this->model->getPengajuanSeminarById($id);
        if ($application === null) {
            http_response_code(404);
            echo '404 - Pengajuan seminar tidak ditemukan';
            return;
        }

        $this->redirect('/komite/seminar?pendaftaran_sidang_id=' . rawurlencode((string) $application['pendaftaran_sidang_id']));
    }

    private function formatTanggal($date)
    {
        if (!$date) {
            return '-';
        }

        $time = strtotime($date);
        if ($time === false) {
            return '-';
        }

        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return date('j', $time) . ' ' . $months[(int) date('n', $time) - 1] . ' ' . date('Y', $time);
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

    private function redirect($path = self::BASE_PATH)
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}