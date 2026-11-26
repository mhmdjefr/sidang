<?php

class DasborPembimbing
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
        $stats   = $this->model->getDosenDashboardStats($dosenId);
        $totalMahasiswa = (int) $stats['mahasiswa_bimbingan'];

        $progres = $this->model->getDosenProgressStats($dosenId, $totalMahasiswa);

        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $currentPage   = $requestedPage === false ? 1 : max(1, (int) $requestedPage);
        $totalPages    = max(1, (int) ceil($totalMahasiswa / self::PER_PAGE));
        $currentPage   = min($currentPage, $totalPages);
        $offset        = ($currentPage - 1) * self::PER_PAGE;

        $mahasiswaList = $this->model->getDosenSupervisedStudentsPage($dosenId, self::PER_PAGE, $offset);

        $periode = $this->model->getActivePeriode();
        if ($periode !== null) {
            $semesterLabel = ucfirst((string) $periode['semester']);
            $tahunAjaran   = 'Tahun Ajaran: ' . $periode['tahun_ajaran'] . ' — Semester ' . $semesterLabel;
            $siklusLabel   = 'Semester ' . $semesterLabel . ' ' . $periode['tahun_ajaran'];
        } else {
            $tahunAjaran = 'Periode Akademik Belum Aktif';
            $siklusLabel = '-';
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/dosen/dasborPembimbing/index.php', [
            'slug'           => 'dosen/dasbor-pembimbing',
            'menuKey'        => 'dosen',
            'dosenNama'      => $dosen['nama'] ?? 'Dosen Pembimbing',
            'stats'          => $stats,
            'progres'        => $progres,
            'mahasiswaList'  => $mahasiswaList,
            'totalMahasiswa' => $totalMahasiswa,
            'total'          => $totalMahasiswa,
            'perPage'        => self::PER_PAGE,
            'currentPage'    => $currentPage,
            'totalPages'     => $totalPages,
            'from'           => $totalMahasiswa > 0 ? $offset + 1 : 0,
            'to'             => $totalMahasiswa > 0 ? min($totalMahasiswa, $offset + count($mahasiswaList)) : 0,
            'tahunAjaran'    => $tahunAjaran,
            'siklusLabel'    => $siklusLabel,
            'flash'          => $flash,
        ]);
    }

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
