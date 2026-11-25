<?php

class JadwalPenguji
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
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        if (strtolower((string) ($_SESSION['user_tipe'] ?? '')) !== 'dosen') {
            http_response_code(403);
            echo '403 - Halaman ini hanya untuk dosen';
            return;
        }

        $akunId = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId < 1) {
            http_response_code(403);
            echo '403 - Akun dosen tidak valid';
            return;
        }

        if ($this->model->getDosenIdByAkunId($akunId) === null) {
            http_response_code(403);
            echo '403 - Profil dosen tidak ditemukan';
            return;
        }

        $today = new DateTimeImmutable('today');
        $month = $_GET['month'] ?? $today->format('Y-m');
        if (!is_string($month) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            http_response_code(400);
            echo '400 - Format bulan harus YYYY-MM';
            return;
        }

        $monthStart = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (
            $monthStart === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        ) {
            http_response_code(400);
            echo '400 - Bulan tidak valid';
            return;
        }

        $monthEnd = $monthStart->modify('last day of this month');
        $weekStart = $today->modify('monday this week');
        $weekEnd = $weekStart->modify('+6 days');

        $events = $this->model->getEventsByMonth(
            $akunId,
            $monthStart->format('Y-m-d'),
            $monthEnd->format('Y-m-d')
        );
        $academicPeriod = $this->load->model('JadwalBimbingan')->getActiveAcademicPeriod();
        $upcoming = $this->model->getUpcoming($akunId, $today->format('Y-m-d'));
        $stats = $this->model->getStats(
            $akunId,
            $weekStart->format('Y-m-d'),
            $weekEnd->format('Y-m-d')
        );

        $eventsByDate = [];
        $modalEvents = [];
        foreach (array_merge($events, $upcoming) as $event) {
            $modalEvents[$event['id']] = $event;
        }
        foreach ($events as $event) {
            $eventsByDate[$event['tanggal']][] = $event;
        }

        $weekdays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $calendarStart = $monthStart->modify('-' . ((int) $monthStart->format('N') - 1) . ' days');
        $calendarDays = [];

        for ($offset = 0; $offset < 42; $offset++) {
            $date = $calendarStart->modify('+' . $offset . ' days');
            $dateKey = $date->format('Y-m-d');
            $calendarDays[] = [
                'date' => $dateKey,
                'day' => $date->format('j'),
                'is_current_month' => $date->format('Y-m') === $month,
                'is_today' => $dateKey === $today->format('Y-m-d'),
                'events' => $eventsByDate[$dateKey] ?? [],
            ];
        }

        $this->load->view('views/dosen/jadwalPenguji/index.php', [
            'slug' => 'dosen/jadwal-penguji',
            'menuKey' => 'dosen',
            'hariIni' => $this->formatIndonesianDate($today, $monthNames),
            'academicPeriodLabel' => $academicPeriod
                ? 'T.A. ' . $academicPeriod['tahun_ajaran'] . ' · Semester ' . ucfirst($academicPeriod['semester'])
                : 'Periode akademik aktif belum ditetapkan',
            'month' => $month,
            'monthLabel' => $monthNames[(int) $monthStart->format('n')] . ' ' . $monthStart->format('Y'),
            'previousMonth' => $monthStart->modify('-1 month')->format('Y-m'),
            'nextMonth' => $monthStart->modify('+1 month')->format('Y-m'),
            'weekdays' => $weekdays,
            'calendarDays' => $calendarDays,
            'events' => $events,
            'upcoming' => $upcoming,
            'modalEvents' => array_values($modalEvents),
            'stats' => $stats,
        ]);
    }

    private function formatIndonesianDate(DateTimeImmutable $date, array $monthNames)
    {
        $weekdays = [
            1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
            5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
        ];

        return $weekdays[(int) $date->format('N')] . ', '
            . $date->format('j') . ' '
            . $monthNames[(int) $date->format('n')] . ' '
            . $date->format('Y');
    }
}
