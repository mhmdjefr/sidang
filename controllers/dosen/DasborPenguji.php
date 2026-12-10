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

        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $currentPage = $requestedPage === false ? 1 : max(1, (int) $requestedPage);
        $totalMahasiswa = $this->model->countAssignedStudents($akunId);
        $totalPages = max(1, (int) ceil($totalMahasiswa / self::PER_PAGE));
        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * self::PER_PAGE;
        $jadwalList = $this->model->getAssignedStudents($akunId, self::PER_PAGE, $offset);

        $today = new DateTimeImmutable('today');
        $weekStart = $today->modify('monday this week');
        $weekEnd = $weekStart->modify('+6 days');
        $summary = $this->model->getDashboardSummary(
            $akunId,
            $weekStart->format('Y-m-d'),
            $weekEnd->format('Y-m-d')
        );
        $academicPeriod = $this->load->model('JadwalBimbingan')->getActiveAcademicPeriod();

        $progressItems = [
            ['title' => 'Belum Dinilai', 'count' => $summary['belum_dinilai']],
            ['title' => 'Menunggu Revisi', 'count' => $summary['menunggu_revisi']],
            ['title' => 'Revisi Perlu ACC', 'count' => $summary['revisi_perlu_acc']],
            ['title' => 'Selesai & Lulus', 'count' => $summary['selesai_lulus']],
        ];
        $progres = [];
        foreach ($progressItems as $item) {
            $item['percentage'] = $totalMahasiswa > 0
                ? (int) round($item['count'] * 100 / $totalMahasiswa)
                : 0;
            $item['description'] = $item['count'] . ' Mahasiswa';
            $progres[] = $item;
        }

        $this->load->view('views/dosen/dasborPenguji/index.php', [
            'slug' => 'dosen/dasbor-penguji',
            'menuKey' => 'dosen',
            'stats' => $summary,
            'progres' => $progres,
            'jadwalList' => $jadwalList,
            'totalMahasiswa' => $totalMahasiswa,
            'perPage' => self::PER_PAGE,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'from' => $totalMahasiswa > 0 ? $offset + 1 : 0,
            'to' => $totalMahasiswa > 0 ? min($totalMahasiswa, $offset + count($jadwalList)) : 0,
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
