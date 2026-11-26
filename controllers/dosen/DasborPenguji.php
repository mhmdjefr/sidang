<?php

class DasborPenguji
{
    private $load;
    private $model;

    private const PER_PAGE = 5;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load  = new Loader();
        $this->model = $this->load->model('Dasbor');
    }

    public function index()
    {
        $dosen = $this->requireDosen();
        if ($dosen === null) {
            return;
        }

        $dosenId = (int) $dosen['id'];

        // --- Statistik utama ---
        $stats = $this->model->getDosenPengujiStats($dosenId);

        // --- Progres kelulusan ---
        $progres = $this->model->getDosenPengujiProgressStats($dosenId);

        // --- Daftar sidang dengan pagination ---
        $totalRows     = $this->model->countSidangListForPenguji($dosenId);
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $currentPage   = $requestedPage === false ? 1 : max(1, (int) $requestedPage);
        $totalPages    = max(1, (int) ceil($totalRows / self::PER_PAGE));
        $currentPage   = min($currentPage, $totalPages);
        $offset        = ($currentPage - 1) * self::PER_PAGE;

        $sidangList = $this->model->getSidangListForPenguji($dosenId, self::PER_PAGE, $offset);

        // --- Periode akademik aktif ---
        $periode = $this->model->getActivePeriode();
        if ($periode !== null) {
            $semesterLabel = ucfirst((string) $periode['semester']);
            $tahunAjaran   = 'Tahun Ajaran: ' . $periode['tahun_ajaran'] . ' — Semester ' . $semesterLabel;
        } else {
            $tahunAjaran = 'Periode Akademik Belum Aktif';
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/dosen/dasborPenguji/index.php', [
            'slug'        => 'dosen/dasbor-penguji',
            'menuKey'     => 'dosen',
            'dosenNama'   => $dosen['nama'] ?? 'Dosen Penguji',
            'stats'       => $stats,
            'progres'     => $progres,
            'sidangList'  => $sidangList,
            'total'       => $totalRows,
            'perPage'     => self::PER_PAGE,
            'currentPage' => $currentPage,
            'totalPages'  => $totalPages,
            'from'        => $totalRows > 0 ? $offset + 1 : 0,
            'to'          => $totalRows > 0 ? min($totalRows, $offset + count($sidangList)) : 0,
            'tahunAjaran' => $tahunAjaran,
            'flash'       => $flash,
        ]);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Validasi sesi: hanya dosen yang boleh mengakses.
     * Mengembalikan data dosen atau null (jika sudah redirect/exit).
     */
    private function requireDosen()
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

        $dosen = $this->model->getDosenByAkunId($akunId);
        if ($dosen === null) {
            http_response_code(403);
            echo '403 - Profil dosen tidak ditemukan';
            return null;
        }

        return $dosen;
    }
}
