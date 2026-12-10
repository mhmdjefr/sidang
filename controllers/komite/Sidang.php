<?php

class Sidang
{
    private $model;
    private $load;

    private const PER_PAGE   = 10;
    private const SORT_ALLOW = ['tanggal_asc', 'tanggal_desc', 'nama_asc', 'nama_desc'];
    private const BASE_PATH  = '/komite/sidang';

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model('Sidang');
    }

    public function index()
    {
        $search = trim($_GET['q'] ?? '');

        // sort: hanya kunci yang diizinkan (harus sama dengan $orderMap di model)
        $sort = $_GET['sort'] ?? '';
        if (!in_array($sort, self::SORT_ALLOW, true)) {
            $sort = '';
        }

        // pagination
        $perPage     = self::PER_PAGE;
        $total       = (int) $this->model->countAll($search);
        $totalPages  = max(1, (int) ceil($total / $perPage));
        $currentPage = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAll($search, $sort, $perPage, ($currentPage - 1) * $perPage);

        // format tanggal untuk tampilan tabel; nilai asli disimpan di tanggal_value (untuk input date di form)
        foreach ($rows as &$row) {
            $row['tanggal_value'] = $row['tanggal'];
            $row['tanggal']       = $this->formatTanggal($row['tanggal']);
            $row['waktu']         = substr((string) $row['waktu'], 0, 5);   // 13:30:00 -> 13:30
            $row['jam_selesai']   = substr((string) $row['jam_selesai'], 0, 5);
        }
        unset($row);

        // kalender: ?bulan=YYYY-MM (bawaan: bulan ini)
        $bulan = $_GET['bulan'] ?? date('Y-m');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = date('Y-m');
        }

        $this->load->view('views/komite/sidang/index.php', [
            'rows'        => $rows,
            'search'      => $search,
            'sort'        => $sort,
            'total'       => $total,
            'perPage'     => $perPage,
            'currentPage' => $currentPage,
            'totalPages'  => $totalPages,
            'flash'       => $this->pullFlash(),
            'applications' => $this->model->getApplicationsForScheduling(),
            'dosenList'    => $this->model->getDosenList(),
            'selectedApplicationId' => (int) ($_GET['pendaftaran_sidang_id'] ?? 0),

            // data kalender
            'events'      => $this->model->getEventsByMonth($bulan),
            'upcoming'    => $this->model->getUpcoming(),
            'periode'     => $this->model->getPeriode(),
        ]);
    }

    public function store()
    {
        $data = $this->collectInput();

        if ($data === null) {
            $this->flash('danger', 'Data sidang belum lengkap atau tidak valid.');
            $this->redirect();
        }

        try {
            $this->model->create($data);
            require_once __DIR__ . '/../../core/NotificationMailer.php';
            $mailRes = NotificationMailer::sendJadwalSidangByPendaftaran((int) $data['pendaftaran_sidang_id'], false);
            $msg = 'Jadwal sidang berhasil ditambahkan.';
            if ($mailRes['sent'] > 0) {
                $msg .= " Notifikasi email dikirim ke {$mailRes['sent']} penerima.";
            }
            $this->flash('success', $msg);
        } catch (PDOException $e) {
            $this->flash('danger', 'Database menolak penjadwalan sidang: ' . $e->getMessage());
        } catch (RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect();
    }

    public function update($id)
    {
        $sidang = ctype_digit((string) $id) ? $this->model->getById($id) : null;
        if ($sidang === null) {
            http_response_code(404);
            echo '404 - Data not found';
            return;
        }
        if ($sidang['waktu_finalisasi'] !== null) {
            $this->flash('danger', 'Sidang sudah difinalisasi dan tidak dapat diubah.');
            $this->redirect();
        }

        $data = $this->collectInput();

        if ($data === null) {
            $this->flash('danger', 'Data sidang belum lengkap atau tidak valid.');
            $this->redirect();
        }

        try {
            $this->model->update($id, $data);
            require_once __DIR__ . '/../../core/NotificationMailer.php';
            $mailRes = NotificationMailer::sendJadwalSidangById((int) $id, true);
            $msg = 'Jadwal sidang berhasil diperbarui.';
            if ($mailRes['sent'] > 0) {
                $msg .= " Notifikasi email dikirim ke {$mailRes['sent']} penerima.";
            }
            $this->flash('success', $msg);
        } catch (PDOException $e) {
            $this->flash('danger', 'Database menolak perubahan jadwal sidang: ' . $e->getMessage());
        } catch (RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect();
    }

    public function delete($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Data not found';
            return;
        }

        try {
            $this->model->delete($id);
            $this->flash('success', 'Jadwal sidang berhasil dihapus.');
        } catch (PDOException $e) {
            $this->flash('danger', 'Database menolak penghapusan jadwal sidang: ' . $e->getMessage());
        } catch (RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
        }
        $this->redirect();
    }

    // ------------------------------------------------------------------
    // helper
    // ------------------------------------------------------------------

    /** Ambil & validasi input form. Kembalikan null kalau tidak valid. */
    private function collectInput(): ?array
    {
        $data = [
            'pendaftaran_sidang_id' => trim($_POST['pendaftaran_sidang_id'] ?? ''),
            'lokasi' => trim($_POST['lokasi'] ?? ''),
            'tanggal' => trim($_POST['tanggal'] ?? ''),
            'jam_mulai' => trim($_POST['jam_mulai'] ?? ''),
            'jam_selesai' => trim($_POST['jam_selesai'] ?? ''),
            'penguji1' => trim($_POST['penguji1'] ?? ''),
            'penguji2' => trim($_POST['penguji2'] ?? ''),
            'penguji3' => trim($_POST['penguji3'] ?? ''),
        ];

        foreach (['pendaftaran_sidang_id', 'lokasi', 'tanggal', 'jam_mulai', 'jam_selesai', 'penguji1', 'penguji2', 'penguji3'] as $wajib) {
            if ($data[$wajib] === '') {
                return null;
            }
        }

        if (strlen($data['lokasi']) > 150) {
            return null;
        }

        if (!ctype_digit($data['pendaftaran_sidang_id']) || !ctype_digit($data['penguji1'])
            || !ctype_digit($data['penguji2']) || !ctype_digit($data['penguji3'])
            || count(array_unique([$data['penguji1'], $data['penguji2'], $data['penguji3']])) !== 3) {
            return null;
        }

        $d = DateTime::createFromFormat('!Y-m-d', $data['tanggal']);
        if (!$d || $d->format('Y-m-d') !== $data['tanggal']) {
            return null;
        }
        foreach (['jam_mulai', 'jam_selesai'] as $jam) {
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $data[$jam])) {
                return null;
            }
        }
        if (strtotime($data['jam_selesai']) <= strtotime($data['jam_mulai'])) {
            return null;
        }

        return $data;
    }

    private function formatTanggal(?string $tgl): string
    {
        if (!$tgl) {
            return '';
        }
        $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $t     = strtotime($tgl);
        return date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    }

    private function flash(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    private function redirect(): void
    {
        header('Location: ' . BASE_URL . self::BASE_PATH);
        exit;
    }
}