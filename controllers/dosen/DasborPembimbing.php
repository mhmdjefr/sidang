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

        $this->load = new Loader();
        $this->model = $this->load->model('MahasiswaBimbingan');
    }

    public function index()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        $dosenId = $this->model->getDosenIdByAkunId($akunId);
        if ($dosenId === null) {
            $this->renderEmptyDashboard();
            return;
        }

        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $currentPage = $requestedPage === false ? 1 : max(1, (int) $requestedPage);
        $totalMahasiswa = $this->model->countStudents($dosenId);
        $totalPages = max(1, (int) ceil($totalMahasiswa / self::PER_PAGE));
        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * self::PER_PAGE;
        $mahasiswaList = $this->model->getStudents(
            $dosenId,
            '',
            '',
            self::PER_PAGE,
            $offset
        );

        foreach ($mahasiswaList as &$mahasiswa) {
            $mahasiswa['prodi_kelas'] = $mahasiswa['kode_prodi'] . ' - '
                . ($mahasiswa['kelas'] !== '' ? strtoupper($mahasiswa['kelas']) : 'KELAS BELUM TERSEDIA');
            $mahasiswa['total_bimbingan'] = $mahasiswa['total_selesai'] . ' Terlaksana';
        }
        unset($mahasiswa);

        $today = new DateTimeImmutable('today');
        $weekStart = $today->modify('monday this week');
        $weekEnd = $weekStart->modify('+6 days');
        $summary = $this->model->getDashboardSummary(
            $dosenId,
            $weekStart->format('Y-m-d'),
            $weekEnd->format('Y-m-d')
        );
        $period = $this->model->getActiveAcademicPeriod();
        $periodLabel = $period
            ? 'T.A. ' . $period['tahun_ajaran'] . ' · Semester ' . ucfirst($period['semester'])
            : 'Periode akademik aktif belum ditetapkan';
        $cycleLabel = $period
            ? 'Semester ' . ucfirst($period['semester']) . ' ' . $period['tahun_ajaran']
            : 'Periode akademik aktif belum ditetapkan';

        $progressItems = [
            [
                'title' => 'Pengajuan Topik',
                'count' => $summary['topik_diajukan'],
                'description' => $summary['topik_diajukan'] . ' dari ' . $totalMahasiswa . ' mahasiswa memiliki topik',
            ],
            [
                'title' => 'Seminar Proposal',
                'count' => $summary['sempro_lulus'],
                'description' => $summary['sempro_lulus'] . ' mahasiswa telah lulus seminar proposal',
            ],
            [
                'title' => 'Bimbingan dan Draf',
                'count' => $summary['bimbingan_skripsi_selesai'],
                'description' => $summary['bimbingan_skripsi_selesai'] . ' mahasiswa memiliki bimbingan skripsi selesai',
            ],
            [
                'title' => 'Siap Sidang Skripsi',
                'count' => $summary['siap_sidang'],
                'description' => $summary['siap_sidang'] . ' mahasiswa memenuhi syarat sidang skripsi',
            ],
        ];
        $progres = [];
        foreach ($progressItems as $item) {
            $item['percentage'] = $totalMahasiswa > 0
                ? (int) round($item['count'] * 100 / $totalMahasiswa)
                : 0;
            $item['bar_color'] = '#00A6A6';
            $item['text_color'] = '#059669';
            $progres[] = $item;
        }

        $this->load->view('views/dosen/dasborPembimbing/index.php', [
            'slug' => 'dosen/dasbor-pembimbing',
            'menuKey' => 'dosen',
            'stats' => [
                'mahasiswa_bimbingan' => $summary['total_mahasiswa'],
                'lulus_skripsi' => $summary['lulus_skripsi'],
                'menunggu_log' => $summary['menunggu_log'],
                'jadwal_minggu_ini' => $summary['jadwal_minggu_ini'] . ' Sesi',
            ],
            'progres' => $progres,
            'mahasiswaList' => $mahasiswaList,
            'totalMahasiswa' => $totalMahasiswa,
            'perPage' => self::PER_PAGE,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'from' => $totalMahasiswa > 0 ? $offset + 1 : 0,
            'to' => $totalMahasiswa > 0 ? min($totalMahasiswa, $offset + count($mahasiswaList)) : 0,
            'tahunAjaran' => $periodLabel,
            'siklusLabel' => $cycleLabel,
        ]);
    }

    private function renderEmptyDashboard()
    {
        $this->load->view('views/dosen/dasborPembimbing/index.php', [
            'slug' => 'dosen/dasbor-pembimbing',
            'menuKey' => 'dosen',
            'stats' => [
                'mahasiswa_bimbingan' => 0,
                'lulus_skripsi' => 0,
                'menunggu_log' => 0,
                'jadwal_minggu_ini' => '0 Sesi',
            ],
            'progres' => [],
            'mahasiswaList' => [],
            'totalMahasiswa' => 0,
            'perPage' => self::PER_PAGE,
            'currentPage' => 1,
            'totalPages' => 1,
            'from' => 0,
            'to' => 0,
            'tahunAjaran' => 'Profil dosen tidak tersedia',
            'siklusLabel' => 'Profil dosen tidak tersedia',
            'dashboardNotice' => 'Izin Lihat Dashboard Dosen aktif, tetapi akun ini belum terhubung ke profil Dosen. Data personal dan tindakan bimbingan tidak ditampilkan.',
        ]);
    }
}
