<?php

class BimbinganSkripsi
{
    private $load;
    private $model;
    private $aturanModel;
    private $perPage = 10;

    public function __construct()
    {
        $this->load = new Loader();
        $this->model = $this->load->model('ManajemenBimbinganSkripsi');
        $this->aturanModel = $this->load->model('Bimbingan');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function index()
    {
        $search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
        $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : '';
        if (!in_array($sort, ['nama', 'status', 'jumlah'], true)) {
            $sort = '';
        }

        $minimumSessions = $this->aturanModel->getMinimumSessions('skripsi');
        $minimumSessions = $minimumSessions === null ? 10 : $minimumSessions;

        $total = $this->model->countBimbinganSkripsi($search);
        $totalPages = max(1, (int) ceil($total / $this->perPage));
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = $page !== false && $page > 0 ? $page : 1;
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $this->perPage;

        $rows = $this->model->getAllBimbinganSkripsi(
            $search,
            $sort,
            $this->perPage,
            $offset,
            $minimumSessions
        );

        $sessionsByStudent = [];
        $studentIds = array_column($rows, 'mahasiswa_id');
        foreach ($this->model->getBimbinganSkripsiSessions($studentIds) as $session) {
            $studentId = (int) $session['mahasiswa_id'];
            $sessionNumber = count($sessionsByStudent[$studentId] ?? []) + 1;
            $sessionsByStudent[$studentId][] = [
                'id' => (int) $session['id'],
                'logbook_id' => $session['logbook_id'] === null ? null : (int) $session['logbook_id'],
                'modal_id' => 'detailLogbookSkripsi-' . $studentId . '-'
                    . (int) ($session['logbook_id'] ?? $session['id']),
                'no' => $sessionNumber,
                'tanggal_pendek' => $this->formatTanggal($session['tanggal']),
                'hari_tanggal' => $this->formatHariTanggal($session['tanggal']),
                'jam_mulai' => $session['jam_mulai'] ?? '',
                'jam_selesai' => $session['jam_selesai'] ?? '',
                'tempat' => $session['tempat'] ?? '',
                'ringkasan' => $session['ringkasan'] ?? '',
                'capaian' => $session['capaian'] ?? '',
                'status_raw' => $session['status_logbook'] ?? $session['status_bimbingan'],
            ];
        }

        foreach ($rows as &$row) {
            $row['mahasiswa_id'] = (int) $row['mahasiswa_id'];
            $row['total_bimbingan'] = (int) $row['total_bimbingan'];
            $row['completed_sessions'] = (int) $row['completed_sessions'];
            $row['is_late'] = (int) $row['is_late'];
            $row['logbook'] = $sessionsByStudent[$row['mahasiswa_id']] ?? [];
            $row['status_label'] = $this->getStatusLabel($row, $minimumSessions);
        }
        unset($row);

        $this->load->view('views/komite/bimbinganSkripsi/index.php', [
            'slug' => 'komite/bimbingan-skripsi',
            'menuKey' => 'komite',
            'rows' => $rows,
            'stats' => $this->model->getBimbinganSkripsiSummary($minimumSessions),
            'search' => $search,
            'sort' => $sort,
            'total' => $total,
            'perPage' => $this->perPage,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'minimalBimbingan' => $minimumSessions,
            'flash' => $this->pullFlash(),
        ]);
    }

    private function getStatusLabel(array $row, $minimumSessions)
    {
        if ((int) $row['completed_sessions'] >= (int) $minimumSessions) {
            return 'Tercapai';
        }
        if ((int) $row['is_late'] === 1) {
            return 'Terlambat';
        }

        return 'Berlangsung';
    }

    private function formatTanggal($date)
    {
        $time = $date ? strtotime($date) : false;
        if ($time === false) {
            return '-';
        }

        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        return date('j', $time) . ' ' . $months[(int) date('n', $time)] . ' ' . date('Y', $time);
    }

    private function formatHariTanggal($date)
    {
        $time = $date ? strtotime($date) : false;
        if ($time === false) {
            return '-';
        }

        $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        return $days[(int) date('w', $time)] . ', ' . $this->formatTanggal($date);
    }

    private function pullFlash()
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $flash;
    }
}


