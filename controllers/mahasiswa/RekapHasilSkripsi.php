<?php

class RekapHasilSkripsi
{
    private $load;
    private $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load  = new Loader();
        $this->model = $this->load->model('RekapHasilSkripsi');
    }

    public function index()
    {
        $mhs = $this->requireMahasiswa();
        if ($mhs === null) {
            return;
        }

        $rekap            = $this->model->getRekapSkripsiByMahasiswaId((int) $mhs['id']);
        $statusInfo       = $this->resolveStatusInfo($rekap);
        $tanggalSidang    = $rekap['header']['tanggal'] ?? null;
        $tanggalFormatted = $this->formatTanggalIndonesia($tanggalSidang);
        $batasRevisi      = $this->addWorkingDaysFormatted($tanggalSidang, 10);

        if (($_GET['cetak'] ?? '') === 'berita-acara' && $rekap !== null) {
            $this->load->view('views/mahasiswa/rekapHasilSkripsi/berita_acara.php', [
                'slug'             => 'mahasiswa/rekap-hasil-skripsi',
                'menuKey'          => 'mahasiswa',
                'mahasiswa'        => $mhs,
                'rekap'            => $rekap,
                'statusInfo'       => $statusInfo,
                'tanggalFormatted' => $tanggalFormatted,
                'batasRevisi'      => $batasRevisi,
            ]);
            return;
        }

        $this->load->view('views/mahasiswa/rekapHasilSkripsi/index.php', [
            'slug'             => 'mahasiswa/rekap-hasil-skripsi',
            'menuKey'          => 'mahasiswa',
            'mahasiswa'        => $mhs,
            'rekap'            => $rekap,
            'statusInfo'       => $statusInfo,
            'tanggalFormatted' => $tanggalFormatted,
            'batasRevisi'      => $batasRevisi,
        ]);
    }

    private function resolveStatusInfo($rekap)
    {
        if ($rekap === null) {
            return [
                'label'        => 'BELUM ADA JADWAL',
                'tone'         => 'neutral',
                'revisi_state' => 'Belum Terjadwal',
            ];
        }

        $hasil = strtolower(trim((string) ($rekap['header']['hasil'] ?? '')));

        return match ($hasil) {
            'lulus', 'diterima' => [
                'label'        => 'LULUS',
                'tone'         => 'success',
                'revisi_state' => 'Selesai / Lulus',
            ],
            'lulus_revisi', 'revisi' => [
                'label'        => 'LULUS DENGAN REVISI',
                'tone'         => 'warning',
                'revisi_state' => 'Menunggu Pemenuhan Revisi',
            ],
            'tidak_lulus', 'ditolak' => [
                'label'        => 'TIDAK LULUS',
                'tone'         => 'danger',
                'revisi_state' => 'Sidang Ulang',
            ],
            default => [
                'label'        => 'MENUNGGU PENILAIAN',
                'tone'         => 'info',
                'revisi_state' => 'Menunggu Finalisasi Nilai',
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
        return date('j', $ts) . ' ' . ($bulan[(int) date('n', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
    }

    private function addWorkingDaysFormatted($dateStr, $workingDays = 10)
    {
        if (empty($dateStr)) {
            return '-';
        }
        try {
            $dt = new DateTimeImmutable((string) $dateStr);
        } catch (\Throwable $e) {
            return '-';
        }

        $added = 0;
        while ($added < $workingDays) {
            $dt = $dt->modify('+1 day');
            if ((int) $dt->format('N') <= 5) {
                $added++;
            }
        }

        return $this->formatTanggalIndonesia($dt->format('Y-m-d'));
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
