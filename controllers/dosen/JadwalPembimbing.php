<?php

class JadwalPembimbing
{
    private $load;
    private $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('JadwalBimbingan');
    }

    public function index()
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $today = new DateTimeImmutable('today');
        $month = $this->getRequestedMonth($today);
        if ($month === null) {
            return;
        }

        $monthStart = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
        $monthEnd = $monthStart->modify('last day of this month');
        $weekStart = $today->modify('monday this week');
        $weekEnd = $weekStart->modify('+6 days');

        $slots = $this->model->getSlotsByRange(
            $dosenId,
            $monthStart->format('Y-m-d'),
            $monthEnd->format('Y-m-d')
        );
        $sidangModel = $this->load->model('JadwalPenguji');
        $sidangEvents = $sidangModel->getAdvisingEventsByMonth(
            $dosenId,
            $monthStart->format('Y-m-d'),
            $monthEnd->format('Y-m-d')
        );
        $upcomingSlots = $this->model->getUpcomingSlots($dosenId, $today->format('Y-m-d'));
        $upcomingSidangEvents = $sidangModel->getUpcomingAdvisingEvents(
            $dosenId,
            $today->format('Y-m-d')
        );
        $slotsByDate = [];
        $sidangEventsByDate = [];
        $modalSlots = [];
        $modalSidangEvents = [];
        foreach (array_merge($slots, $upcomingSlots) as $slot) {
            $modalSlots[$slot['id']] = $slot;
        }
        foreach ($slots as $slot) {
            $slotsByDate[$slot['tanggal']][] = $slot;
        }
        foreach (array_merge($sidangEvents, $upcomingSidangEvents) as $event) {
            $modalSidangEvents[$event['id']] = $event;
        }
        foreach ($sidangEvents as $event) {
            $sidangEventsByDate[$event['tanggal']][] = $event;
        }

        $upcomingItems = [];
        foreach ($upcomingSlots as $slot) {
            $upcomingItems[] = ['type' => 'bimbingan', 'data' => $slot];
        }
        foreach ($upcomingSidangEvents as $event) {
            $upcomingItems[] = ['type' => 'sidang', 'data' => $event];
        }
        usort($upcomingItems, static function ($left, $right) {
            $leftData = $left['data'];
            $rightData = $right['data'];

            return [$leftData['tanggal'], $leftData['jam_mulai'], $left['type']]
                <=> [$rightData['tanggal'], $rightData['jam_mulai'], $right['type']];
        });
        $upcomingItems = array_slice($upcomingItems, 0, 5);

        $monthNames = $this->monthNames();
        $academicPeriod = $this->model->getActiveAcademicPeriod();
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
                'slots' => $slotsByDate[$dateKey] ?? [],
                'sidang_events' => $sidangEventsByDate[$dateKey] ?? [],
            ];
        }

        $flash = $_SESSION['flash'] ?? null;
        $oldSlots = $_SESSION['old_jadwal_slots'] ?? [];
        unset($_SESSION['flash'], $_SESSION['old_jadwal_slots']);

        $this->load->view('views/dosen/jadwalPembimbing/index.php', [
            'slug' => 'dosen/jadwal-pembimbing',
            'menuKey' => 'dosen',
            'hariIni' => $this->formatIndonesianDate($today, $monthNames),
            'academicPeriodLabel' => $academicPeriod
                ? 'T.A. ' . $academicPeriod['tahun_ajaran'] . ' · Semester ' . ucfirst($academicPeriod['semester'])
                : 'Periode akademik aktif belum ditetapkan',
            'month' => $month,
            'monthLabel' => $monthNames[(int) $monthStart->format('n')] . ' ' . $monthStart->format('Y'),
            'previousMonth' => $monthStart->modify('-1 month')->format('Y-m'),
            'nextMonth' => $monthStart->modify('+1 month')->format('Y-m'),
            'calendarDays' => $calendarDays,
            'stats' => $this->model->getSummary(
                $dosenId,
                $weekStart->format('Y-m-d'),
                $weekEnd->format('Y-m-d')
            ),
            'upcomingItems' => $upcomingItems,
            'modalSlots' => array_values($modalSlots),
            'sidangModalEvents' => array_values($modalSidangEvents),
            'flash' => $flash,
            'oldSlots' => $oldSlots,
            'minDate' => $today->format('Y-m-d'),
        ]);
    }

    public function store()
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $rawSlots = $_POST['slots'] ?? [];
        if (!is_array($rawSlots)) {
            $this->fail('Format data jadwal tidak valid.', []);
        }

        $slots = [];
        $oldSlots = [];
        foreach ($rawSlots as $slot) {
            if (!is_array($slot)) {
                $this->fail('Format salah satu slot jadwal tidak valid.', $oldSlots);
            }

            $oldSlot = [];
            foreach (['tanggal', 'jam_mulai', 'jam_selesai', 'tempat', 'kuota'] as $field) {
                $value = $slot[$field] ?? '';
                if (!is_scalar($value)) {
                    $this->fail('Format salah satu data slot jadwal tidak valid.', $oldSlots);
                }
                $oldSlot[$field] = trim((string) $value);
            }
            $oldSlots[] = $oldSlot;

            $tanggal = $oldSlot['tanggal'];
            $jamMulai = $oldSlot['jam_mulai'];
            $jamSelesai = $oldSlot['jam_selesai'];
            $tempat = $oldSlot['tempat'];
            $kuota = filter_var($oldSlot['kuota'], FILTER_VALIDATE_INT);

            if ($tanggal === '' && $jamMulai === '' && $jamSelesai === '' && $tempat === '' && $oldSlot['kuota'] === '') {
                continue;
            }

            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (
                $date === false
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                || $date->format('Y-m-d') !== $tanggal
            ) {
                $this->fail('Tanggal jadwal tidak valid.', $oldSlots);
            }
            if ($tanggal < (new DateTimeImmutable('today'))->format('Y-m-d')) {
                $this->fail('Tanggal jadwal tidak boleh di masa lalu.', $oldSlots);
            }
            if (
                !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $jamMulai)
                || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $jamSelesai)
                || $jamMulai >= $jamSelesai
            ) {
                $this->fail('Jam mulai dan selesai tidak valid.', $oldSlots);
            }
            if (mb_strlen($tempat) > 150) {
                $this->fail('Lokasi maksimal 150 karakter.', $oldSlots);
            }
            if ($kuota === false || $kuota < 1 || $kuota > 8) {
                $this->fail('Kuota harus antara 1 dan 8 mahasiswa per sesi.', $oldSlots);
            }

            $slots[] = [
                'tanggal' => $tanggal,
                'jam_mulai' => $jamMulai . ':00',
                'jam_selesai' => $jamSelesai . ':00',
                'tempat' => $tempat === '' ? null : $tempat,
                'kuota_bimbingan' => $kuota,
            ];
        }

        if (!$slots) {
            $this->fail('Tambahkan setidaknya satu slot jadwal.', $oldSlots);
        }

        try {
            $this->model->createSlots($dosenId, $slots);
        } catch (PDOException $e) {
            $message = 'Jadwal gagal disimpan. Periksa kembali waktu dan data slot.';
            if ($e->getCode() === '45000' && !empty($e->errorInfo[2])) {
                $message = $e->errorInfo[2];
            }
            $this->fail($message, $oldSlots);
        }

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => count($slots) . ' jadwal bimbingan berhasil ditambahkan.',
        ];
        $month = substr($slots[0]['tanggal'], 0, 7);
        header('Location: ' . BASE_URL . '/dosen/jadwal-pembimbing?month=' . rawurlencode($month));
        exit();
    }

    private function requireDosenId()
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

        $dosenId = $this->model->getDosenIdByAkunId($akunId);
        if ($dosenId === null) {
            http_response_code(403);
            echo '403 - Profil dosen tidak ditemukan';
            return null;
        }

        return $dosenId;
    }

    private function getRequestedMonth(DateTimeImmutable $today)
    {
        $month = $_GET['month'] ?? $today->format('Y-m');
        if (!is_string($month) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            http_response_code(400);
            echo '400 - Format bulan harus YYYY-MM';
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        ) {
            http_response_code(400);
            echo '400 - Bulan tidak valid';
            return null;
        }

        return $month;
    }

    private function fail($message, array $oldSlots)
    {
        $_SESSION['flash'] = ['type' => 'danger', 'message' => $message];
        $_SESSION['old_jadwal_slots'] = $oldSlots;
        header('Location: ' . BASE_URL . '/dosen/jadwal-pembimbing');
        exit();
    }

    private function monthNames()
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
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

