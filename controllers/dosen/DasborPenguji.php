<?php

class DasborPenguji
{
    private $load;
    private $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('JadwalPenguji');
    }

    public function index()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        if ($this->model->getDosenIdByAkunId($akunId) === null) {
            $this->renderEmptyDashboard();
            return;
        }

        $today = new DateTimeImmutable('today');
        $weekStart = $today->modify('monday this week');
        $weekEnd = $weekStart->modify('+6 days');
        $stats = $this->model->getStats(
            $akunId,
            $weekStart->format('Y-m-d'),
            $weekEnd->format('Y-m-d')
        );
        $upcoming = $this->model->getUpcoming($akunId, $today->format('Y-m-d'));
        $academicPeriod = $this->load->model('JadwalBimbingan')->getActiveAcademicPeriod();

        $this->load->view('views/dosen/dasborPenguji/index.php', [
            'slug' => 'dosen/dasbor-penguji',
            'menuKey' => 'dosen',
            'stats' => $stats,
            'upcoming' => $upcoming,
            'academicPeriodLabel' => $academicPeriod
                ? 'T.A. ' . $academicPeriod['tahun_ajaran'] . ' · Semester ' . ucfirst($academicPeriod['semester'])
                : 'Periode akademik aktif belum ditetapkan',
        ]);
    }

    private function renderEmptyDashboard()
    {
        $this->load->view('views/dosen/dasborPenguji/index.php', [
            'slug' => 'dosen/dasbor-penguji',
            'menuKey' => 'dosen',
            'stats' => [
                'agenda_minggu_ini' => 0,
                'seminar_proposal' => 0,
                'sidang_skripsi' => 0,
            ],
            'upcoming' => [],
            'academicPeriodLabel' => 'Profil dosen tidak tersedia',
            'dashboardNotice' => 'Izin Lihat Dashboard Dosen aktif, tetapi akun ini belum terhubung ke profil Dosen. Data agenda personal tidak ditampilkan.',
        ]);
    }
}
