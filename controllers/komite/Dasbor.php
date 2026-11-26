<?php

class Dasbor
{
    private $load;
    private $model;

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
        $stats        = $this->model->getKomiteDashboardStats();
        $periode      = $this->model->getActivePeriode();
        $kegiatanList = $this->model->getActiveKegiatanList(5);
        $sidangList   = $this->model->getRecentSidangList(5);

        $periodeLabel = $periode !== null
            ? ('Tahun Ajaran ' . $periode['tahun_ajaran'] . ' — Semester ' . ucfirst((string) $periode['semester']))
            : 'Periode Akademik Belum Aktif';

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/komite/dasbor/index.php', [
            'slug'         => 'komite/dasbor',
            'menuKey'      => 'komite',
            'judul'        => 'Dasbor Komite',
            'totalAktif'   => $stats['total_dosen_aktif'],
            'stats'        => $stats,
            'periodeLabel' => $periodeLabel,
            'kegiatanList' => $kegiatanList,
            'sidangList'   => $sidangList,
            'flash'        => $flash,
        ]);
    }
}
