<?php

class RevisiSkripsi
{
    private $load;
    private $rekapModel;
    private $revisiDosenModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load             = new Loader();
        $this->rekapModel       = $this->load->model('RekapHasilSkripsi');
        $this->revisiDosenModel = $this->load->model('RevisiSkripsiDosen');
    }

    public function index()
    {
        $mhs = $this->requireMahasiswa();
        if ($mhs === null) {
            return;
        }

        $rekap = $this->rekapModel->getRekapSkripsiByMahasiswaId((int) $mhs['id']);

        $revisiAlat    = [];
        $revisiLaporan = [];
        $hasSidang     = ($rekap !== null);

        if ($hasSidang) {
            $pesertaSidangId = (int) ($rekap['header']['peserta_sidang_id'] ?? 0);
            if ($pesertaSidangId > 0) {
                $catatan       = $this->revisiDosenModel->getCatatanRevisi($pesertaSidangId, true);
                $revisiAlat    = $catatan['alat'] ?? [];
                $revisiLaporan = $catatan['laporan'] ?? [];
            }
        }

        $this->load->view('views/mahasiswa/revisiSkripsi/index.php', [
            'slug'          => 'mahasiswa/revisi-skripsi',
            'menuKey'       => 'mahasiswa',
            'mahasiswa'     => $mhs,
            'hasSidang'     => $hasSidang,
            'revisiAlat'    => $revisiAlat,
            'revisiLaporan' => $revisiLaporan,
        ]);
    }

    private function requireMahasiswa()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        if (strtolower((string) ($_SESSION['user_tipe'] ?? '')) !== 'mahasiswa') {
            http_response_code(403);
            echo '403 - Halaman ini hanya untuk mahasiswa';
            return null;
        }

        $mhs = $this->rekapModel->getMahasiswaByAkunId($akunId);
        if ($mhs === null) {
            http_response_code(403);
            echo '403 - Profil mahasiswa tidak ditemukan';
            return null;
        }

        return $mhs;
    }
}
