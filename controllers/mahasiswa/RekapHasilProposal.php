<?php

class RekapHasilProposal
{
    private $load;
    private $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load  = new Loader();
        $this->model = $this->load->model('RekapHasilProposal');
    }

    public function index()
    {
        $mhs = $this->requireMahasiswa();
        if ($mhs === null) {
            return;
        }

        $rekap = $this->model->getRekapProposalByMahasiswaId((int) $mhs['id']);
        $statusInfo = $this->resolveStatusInfo($rekap);
        $tanggalFormatted = $this->formatTanggalIndonesia($rekap['header']['tanggal'] ?? null);

        if (($_GET['cetak'] ?? '') === 'berita-acara' && $rekap !== null) {
            $this->load->view('views/mahasiswa/rekapHasilProposal/berita_acara.php', [
                'slug'             => 'mahasiswa/rekap-hasil-proposal',
                'menuKey'          => 'mahasiswa',
                'mahasiswa'        => $mhs,
                'rekap'            => $rekap,
                'statusInfo'       => $statusInfo,
                'tanggalFormatted' => $tanggalFormatted,
            ]);
            return;
        }

        $this->load->view('views/mahasiswa/rekapHasilProposal/index.php', [
            'slug'             => 'mahasiswa/rekap-hasil-proposal',
            'menuKey'          => 'mahasiswa',
            'mahasiswa'        => $mhs,
            'rekap'            => $rekap,
            'statusInfo'       => $statusInfo,
            'tanggalFormatted' => $tanggalFormatted,
        ]);
    }

    private function resolveStatusInfo($rekap)
    {
        if ($rekap === null) {
            return [
                'label' => 'BELUM ADA JADWAL',
                'tone'  => 'neutral',
            ];
        }

        $hasil = strtolower(trim((string) ($rekap['header']['hasil'] ?? '')));

        return match ($hasil) {
            'lulus', 'diterima' => [
                'label' => 'DITERIMA',
                'tone'  => 'success',
            ],
            'lulus_revisi', 'revisi' => [
                'label' => 'DITERIMA DENGAN REVISI',
                'tone'  => 'warning',
            ],
            'tidak_lulus', 'ditolak' => [
                'label' => 'TIDAK DITERIMA',
                'tone'  => 'danger',
            ],
            default => [
                'label' => 'MENUNGGU PENILAIAN',
                'tone'  => 'info',
            ],
        };
    }

    private function formatTanggalIndonesia($dateStr)
    {
        if (empty($dateStr)) {
            return '-';
        }
        $ts = strtotime((string) $dateStr);
        if ($ts === false) {
            return (string) $dateStr;
        }
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $d = (int) date('j', $ts);
        $m = $bulan[(int) date('n', $ts)] ?? date('F', $ts);
        $y = date('Y', $ts);

        return "{$d} {$m} {$y}";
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

        $mhs = $this->model->getMahasiswaByAkunId($akunId);
        if ($mhs === null) {
            http_response_code(403);
            echo '403 - Profil mahasiswa tidak ditemukan';
            return null;
        }

        return $mhs;
    }
}
