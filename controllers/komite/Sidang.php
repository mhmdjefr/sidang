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

        $rows = $this->model->getAll($search, $sort, $currentPage, $perPage);

        // format tanggal untuk tampilan tabel; nilai asli disimpan di tanggal_value (untuk input date di form)
        foreach ($rows as &$row) {
            $row['tanggal_value'] = $row['tanggal'];
            $row['tanggal']       = $this->formatTanggal($row['tanggal']);
            $row['waktu']         = substr((string) $row['waktu'], 0, 5);   // 13:30:00 -> 13:30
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

        $this->model->create($data);
        $this->flash('success', 'Jadwal sidang berhasil ditambahkan.');
        $this->redirect();
    }

    public function update($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Data not found';
            return;
        }

        $data = $this->collectInput();

        if ($data === null) {
            $this->flash('danger', 'Data sidang belum lengkap atau tidak valid.');
            $this->redirect();
        }

        $this->model->update($id, $data);
        $this->flash('success', 'Jadwal sidang berhasil diperbarui.');
        $this->redirect();
    }

    public function delete($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Data not found';
            return;
        }

        $this->model->delete($id);
        $this->flash('success', 'Jadwal sidang berhasil dihapus.');
        $this->redirect();
    }

    // ------------------------------------------------------------------
    // helper
    // ------------------------------------------------------------------

    /** Ambil & validasi input form. Kembalikan null kalau tidak valid. */
    private function collectInput(): ?array
    {
        $data = [
            'nim'      => trim($_POST['nim']           ?? ''),
            'tempat'   => trim($_POST['tempat']        ?? ''),
            'tanggal'  => trim($_POST['tanggal_value'] ?? ''),
            'waktu'    => trim($_POST['waktu']         ?? ''),
            'judul'    => trim($_POST['judul']         ?? ''),
            'penguji1' => trim($_POST['penguji1']      ?? ''),
            'penguji2' => trim($_POST['penguji2']      ?? ''),
            'penguji3' => trim($_POST['penguji3']      ?? ''),
        ];

        foreach (['nim', 'tempat', 'tanggal', 'waktu', 'penguji1'] as $wajib) {
            if ($data[$wajib] === '') {
                return null;
            }
        }

        // validasi format tanggal (YYYY-MM-DD) dan jam (HH:MM)
        $d = DateTime::createFromFormat('Y-m-d', $data['tanggal']);
        if (!$d || $d->format('Y-m-d') !== $data['tanggal']) {
            return null;
        }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $data['waktu'])) {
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