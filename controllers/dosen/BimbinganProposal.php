<?php

class BimbinganProposal
{
    private $load;
    private $model;
    private $jadwalModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('Bimbingan');
        $this->jadwalModel = $this->load->model('JadwalBimbingan');
    }

    public function index()
    {
        $pageConfig = $this->getPageConfig();
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
        $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : '';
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

        $pageNumber = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $pageNumber = $pageNumber !== false && $pageNumber > 0 ? $pageNumber : 1;
        $pageSize = 10;
        $totalMahasiswa = $this->model->countSupervisedStudents($dosenId, $search);
        $totalPages = max(1, (int) ceil($totalMahasiswa / $pageSize));
        $pageNumber = min($pageNumber, $totalPages);
        $offset = ($pageNumber - 1) * $pageSize;
        $dataList = $this->model->getSupervisedStudents(
            $dosenId,
            $pageConfig['tahap'],
            $search,
            $sort,
            $pageSize,
            $offset
        );

        $monthEnd = $monthStart->modify('last day of this month');
        $agendaBimbingan = $this->jadwalModel->getBookedSlotsByStage(
            $dosenId,
            $pageConfig['tahap'],
            $monthStart->format('Y-m-d'),
            $monthEnd->format('Y-m-d')
        );
        $agendaTerdekat = $this->jadwalModel->getUpcomingBookedSlotsByStage(
            $dosenId,
            $pageConfig['tahap'],
            $today->format('Y-m-d')
        );

        $weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $agendaByDate = [];
        $modalAgenda = [];
        foreach (array_merge($agendaBimbingan, $agendaTerdekat) as $agenda) {
            $modalAgenda[$agenda['id']] = $agenda;
        }
        foreach ($agendaBimbingan as $agenda) {
            $agendaByDate[$agenda['tanggal']][] = $agenda;
        }

        $calendarStart = $monthStart->modify('-' . ((int) $monthStart->format('N') - 1) . ' days');
        $calendarDays = [];
        for ($offsetDay = 0; $offsetDay < 42; $offsetDay++) {
            $date = $calendarStart->modify('+' . $offsetDay . ' days');
            $dateKey = $date->format('Y-m-d');
            $calendarDays[] = [
                'date' => $dateKey,
                'day' => $date->format('j'),
                'is_current_month' => $date->format('Y-m') === $month,
                'is_today' => $dateKey === $today->format('Y-m-d'),
                'agendas' => $agendaByDate[$dateKey] ?? [],
            ];
        }

        $flashKey = $this->flashKey($pageConfig['tahap']);
        $flash = $_SESSION[$flashKey] ?? null;
        unset($_SESSION[$flashKey]);

        $this->load->view($pageConfig['list_view'], [
            'slug' => 'dosen/' . $pageConfig['route'],
            'menuKey' => 'dosen',
            'pageConfig' => $pageConfig,
            'dataList' => $dataList,
            'search' => $search,
            'sort' => $sort,
            'page' => $pageNumber,
            'totalPages' => $totalPages,
            'month' => $month,
            'monthLabel' => $monthNames[(int) $monthStart->format('n')] . ' ' . $monthStart->format('Y'),
            'previousMonth' => $monthStart->modify('-1 month')->format('Y-m'),
            'nextMonth' => $monthStart->modify('+1 month')->format('Y-m'),
            'weekdays' => $weekdays,
            'calendarDays' => $calendarDays,
            'agendaTerdekat' => $agendaTerdekat,
            'modalAgenda' => array_values($modalAgenda),
            'pageTitle' => $pageConfig['title'],
            'bimbinganLabel' => $pageConfig['label'],
            'routeSlug' => $pageConfig['route'],
            'totalMahasiswa' => $totalMahasiswa,
            'from' => $totalMahasiswa > 0 ? $offset + 1 : 0,
            'to' => min($offset + count($dataList), $totalMahasiswa),
            'minimalBimbingan' => $this->model->getMinimumSessions($pageConfig['tahap']),
        ]);
    }

    public function detail($id)
    {
        $pageConfig = $this->getPageConfig();
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $mahasiswaId = filter_var($id, FILTER_VALIDATE_INT);
        if ($mahasiswaId === false || $mahasiswaId === null || $mahasiswaId < 1) {
            http_response_code(404);
            echo '404 - Mahasiswa tidak ditemukan';
            return;
        }

        $student = $this->model->getSupervisedStudentDetail(
            $dosenId,
            $mahasiswaId,
            $pageConfig['tahap']
        );
        if ($student === null) {
            http_response_code(404);
            echo '404 - Mahasiswa bimbingan tidak ditemukan';
            return;
        }

        $approvedCount = count(array_filter(
            $student['logbook'],
            static fn($entry) => $entry['status_raw'] === 'disetujui'
        ));
        $minimumSessions = $this->model->getMinimumSessions($pageConfig['tahap']);
        $student['status'] = $minimumSessions === null
            ? 'Aturan minimal bimbingan ' . $pageConfig['label'] . ' belum diatur'
            : $approvedCount . ' dari ' . $minimumSessions . ' logbook disetujui';
        $student['status_type'] = $minimumSessions !== null && $approvedCount >= $minimumSessions
            ? 'success'
            : 'pending';

        $flashKey = $this->flashKey($pageConfig['tahap']);
        $flash = $_SESSION[$flashKey] ?? null;
        unset($_SESSION[$flashKey]);

        $this->load->view($pageConfig['detail_view'], [
            'slug' => 'dosen/' . $pageConfig['route'],
            'menuKey' => 'dosen',
            'pageConfig' => $pageConfig,
            'student' => $student,
            'flash' => $flash,
            'bimbinganLabel' => $pageConfig['label'],
            'routeSlug' => $pageConfig['route'],
        ]);
    }

    public function accept($id)
    {
        $this->review($id, 'disetujui');
    }

    public function reject($id)
    {
        $this->review($id, 'ditolak');
    }

    private function review($id, $status)
    {
        $pageConfig = $this->getPageConfig();
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $mahasiswaId = filter_var($id, FILTER_VALIDATE_INT);
        $logbookId = filter_var($_POST['logbook_id'] ?? null, FILTER_VALIDATE_INT);
        if (
            $mahasiswaId === false || $mahasiswaId === null || $mahasiswaId < 1
            || $logbookId === false || $logbookId === null || $logbookId < 1
        ) {
            $this->redirectWithFlash($pageConfig, $mahasiswaId, 'danger', 'Logbook yang dipilih tidak valid.');
        }

        $updated = $this->model->reviewLogbook(
            $dosenId,
            $mahasiswaId,
            $pageConfig['tahap'],
            $logbookId,
            $status
        );
        if (!$updated) {
            $this->redirectWithFlash(
                $pageConfig,
                $mahasiswaId,
                'warning',
                'Logbook tidak ditemukan, bukan milik bimbingan Anda, atau sudah ditinjau.'
            );
        }

        $message = $status === 'disetujui' ? 'Logbook berhasil disetujui.' : 'Logbook berhasil ditolak.';
        $this->redirectWithFlash($pageConfig, $mahasiswaId, 'success', $message);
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
            echo '403 - Profil dosen aktif tidak ditemukan';
            return null;
        }

        return $dosenId;
    }

    private function redirectWithFlash(array $pageConfig, $mahasiswaId, $type, $message)
    {
        if ($mahasiswaId === false || $mahasiswaId === null || (int) $mahasiswaId < 1) {
            $_SESSION[$this->flashKey($pageConfig['tahap'])] = [
                'type' => $type,
                'message' => $message,
            ];
            header('Location: ' . BASE_URL . '/dosen/' . $pageConfig['route']);
            exit();
        }

        $_SESSION[$this->flashKey($pageConfig['tahap'])] = [
            'type' => $type,
            'message' => $message,
        ];
        header(
            'Location: ' . BASE_URL . '/dosen/' . $pageConfig['route'] . '/' . rawurlencode((string) $mahasiswaId)
        );
        exit();
    }

    private function flashKey($tahap)
    {
        return 'flash_bimbingan_dosen_' . $tahap;
    }

    protected function getPageConfig()
    {
        return [
            'title' => 'Bimbingan Proposal',
            'label' => 'Proposal',
            'route' => 'bimbingan-proposal',
            'tahap' => 'proposal',
            'list_view' => 'views/dosen/bimbinganProposal/index.php',
            'detail_view' => 'views/dosen/bimbinganProposal/detail.php',
        ];
    }
}
