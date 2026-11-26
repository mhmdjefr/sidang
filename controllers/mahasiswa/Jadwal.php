<?php

class Jadwal
{
    private $load;
    private $dasborModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load        = new Loader();
        $this->dasborModel = $this->load->model('Dasbor');
    }

    public function index()
    {
        $mahasiswaId = $this->requireMahasiswaId();
        if ($mahasiswaId === null) {
            return;
        }

        $today = new DateTimeImmutable('today');
        $month = $this->getRequestedMonth($today);

        $monthStart = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
        if ($monthStart === false) {
            $monthStart = DateTimeImmutable::createFromFormat('!Y-m-d', $today->format('Y-m') . '-01');
            $month = $today->format('Y-m');
        }

        // Bangun 42 sel kalender (Senin - Minggu) seperti tampilan kalender akademik
        $calendarStart = $monthStart->modify('-' . ((int) $monthStart->format('N') - 1) . ' days');
        $events = $this->dasborModel->getCalendarEventsForMahasiswa($mahasiswaId);

        $eventsByDate = [];
        foreach ($events as $ev) {
            $d = (string) ($ev['date'] ?? '');
            if ($d === '') {
                continue;
            }
            $eventsByDate[$d][] = $ev;
        }

        $calendarDays = [];
        for ($offset = 0; $offset < 42; $offset++) {
            $date    = $calendarStart->modify('+' . $offset . ' days');
            $dateKey = $date->format('Y-m-d');
            $calendarDays[] = [
                'date'             => $dateKey,
                'day'              => $date->format('j'),
                'day_of_week'      => (int) $date->format('N'), // 1=Sen .. 7=Min
                'is_current_month' => $date->format('Y-m') === $month,
                'is_today'         => $dateKey === $today->format('Y-m-d'),
                'is_first_of_month'=> $date->format('j') === '1',
                'short_month'      => $this->shortMonthName((int) $date->format('n')),
                'events'           => $eventsByDate[$dateKey] ?? [],
            ];
        }

        // Data pendukung
        $stageSummary  = $this->dasborModel->getMahasiswaStageSummary($mahasiswaId);
        $bimbinganRoute = ($stageSummary['tahap'] === 'skripsi')
            ? 'mahasiswa/bimbingan-skripsi'
            : 'mahasiswa/bimbingan-proposal';

        $upcomingBimbingan = $this->dasborModel->getUpcomingBimbinganForMahasiswa($mahasiswaId);
        $kegiatanList      = $this->dasborModel->getActiveKegiatanList(20);

        // Cari kegiatan seminar proposal / sidang untuk legenda
        $semproKegiatan = null;
        foreach ($kegiatanList as &$keg) {
            $keg['rentang_teks'] = $this->formatRentangSingkat($keg['tanggal_mulai'], $keg['tanggal_selesai']);
            $namaLower = strtolower((string) ($keg['nama'] ?? ''));
            $jenisLower = strtolower((string) ($keg['jenis_kegiatan'] ?? ''));
            if ($semproKegiatan === null && (strpos($namaLower, 'seminar') !== false || strpos($namaLower, 'sempro') !== false || strpos($jenisLower, 'proposal') !== false)) {
                $semproKegiatan = $keg;
            }
        }
        unset($keg);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/mahasiswa/jadwal/index.php', [
            'slug'              => 'mahasiswa/jadwal',
            'menuKey'           => 'mahasiswa',
            'hariIniLabel'      => $this->formatHariTanggal($today),
            'month'             => $month,
            'monthLabel'        => $this->monthName((int) $monthStart->format('n')) . ' ' . $monthStart->format('Y'),
            'previousMonth'     => $monthStart->modify('-1 month')->format('Y-m'),
            'nextMonth'         => $monthStart->modify('+1 month')->format('Y-m'),
            'calendarDays'      => $calendarDays,
            'bimbinganRoute'    => $bimbinganRoute,
            'upcomingBimbingan' => $upcomingBimbingan
                ? $this->formatTanggalLengkap($upcomingBimbingan['tanggal'])
                : null,
            'semproRangeLabel'  => $semproKegiatan ? $semproKegiatan['rentang_teks'] : null,
            'kegiatanList'      => $kegiatanList,
            'flash'             => $flash,
        ]);
    }

    private function requireMahasiswaId()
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

        $mahasiswaId = $this->dasborModel->getMahasiswaIdByAkunId($akunId);
        if ($mahasiswaId === null) {
            http_response_code(403);
            echo '403 - Profil mahasiswa tidak ditemukan';
            return null;
        }

        return $mahasiswaId;
    }

    private function getRequestedMonth(DateTimeImmutable $today)
    {
        $raw = trim((string) ($_GET['month'] ?? ''));
        if ($raw !== '' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $raw)) {
            return $raw;
        }
        return $today->format('Y-m');
    }

    private function monthName($monthNumber)
    {
        $names = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return $names[$monthNumber] ?? 'Bulan';
    }

    private function shortMonthName($monthNumber)
    {
        $names = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        return $names[$monthNumber] ?? '';
    }

    private function formatHariTanggal(DateTimeImmutable $date)
    {
        $hari = [
            1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
            5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
        ];
        return ($hari[(int) $date->format('N')] ?? '') . ', '
            . $date->format('j') . ' '
            . $this->monthName((int) $date->format('n'));
    }

    private function formatTanggalLengkap($dateStr)
    {
        $ts = strtotime((string) $dateStr);
        if (!$ts) {
            return (string) $dateStr;
        }
        return date('j', $ts) . ' ' . $this->monthName((int) date('n', $ts)) . ' ' . date('Y', $ts);
    }

    private function formatRentangSingkat($start, $end)
    {
        $ts1 = strtotime((string) $start);
        $ts2 = strtotime((string) $end);
        if (!$ts1 && !$ts2) {
            return '-';
        }
        if (!$ts2 || date('Y-m-d', $ts1) === date('Y-m-d', $ts2)) {
            return date('j', $ts1) . ' ' . $this->shortMonthName((int) date('n', $ts1)) . ' ' . date('Y', $ts1);
        }
        return date('j', $ts1) . ' ' . $this->shortMonthName((int) date('n', $ts1)) . ' ' . date('Y', $ts1)
            . ' - '
            . date('j', $ts2) . ' ' . $this->shortMonthName((int) date('n', $ts2)) . ' ' . date('Y', $ts2);
    }
}
