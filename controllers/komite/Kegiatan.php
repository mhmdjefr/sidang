<?php

class Kegiatan
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model('Kegiatan');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // if (!isset($_SESSION['user_id'])) {
        //     header('Location: ' . BASE_URL . '/auth');
        //     exit;
        // }
        // if (($_SESSION['user_tipe'] ?? '') !== 'komite') {
        //     http_response_code(403);
        //     echo '403 - Anda tidak memiliki akses ke halaman ini';
        //     exit;
        // }
    }

    public function index()
    {
        $search  = trim($_GET['q'] ?? '');
        $sort    = $_GET['sort'] ?? '';
        $perPage = 10;

        $total      = $this->model->countAll($search);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAll($search, $sort, $perPage, ($page - 1) * $perPage);
        $rows = $this->withStatus($rows);

        // semua kegiatan (tanpa pagination) untuk kalender & kartu statistik
        $semua = $this->withStatus($this->model->getAllForCalendar());

        $berlangsung = array_values(array_filter($semua, function ($k) {
            return $k['status'] === 'berlangsung';
        }));

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/komite/kegiatan/index.php', [
            'rows'             => $rows,
            'search'           => $search,
            'sort'             => $sort,
            'total'            => $total,
            'currentPage'      => $page,
            'totalPages'       => $totalPages,
            'perPage'          => $perPage,
            'flash'            => $flash,

            'totalKegiatan'    => count($semua),
            'totalAktif'       => count($berlangsung),
            'kegiatanSaatIni'  => $berlangsung[0]['nama_kegiatan'] ?? '-',
            'kegiatanKalender' => $semua,
        ]);
    }

    public function store()
    {
        $data = $this->getFormData();

        if ($error = $this->validate($data)) {
            $this->redirect('danger', $error);
        }

        try {
            $this->model->create($data);
        } catch (PDOException $e) {
            $this->redirect('danger', $this->errorMessage($e));
        }

        $this->redirect('success', 'Data kegiatan berhasil ditambahkan.');
    }

    public function update($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Kegiatan not found';
            return;
        }

        $data = $this->getFormData();

        if ($error = $this->validate($data)) {
            $this->redirect('danger', $error);
        }

        try {
            $this->model->update($id, $data);
        } catch (PDOException $e) {
            $this->redirect('danger', $this->errorMessage($e));
        }

        $this->redirect('success', 'Data kegiatan berhasil diperbarui.');
    }

    public function delete($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Kegiatan not found';
            return;
        }

        try {
            $this->model->delete($id);
        } catch (PDOException $e) {
            $this->redirect('danger', 'Data kegiatan gagal dihapus.');
        }

        $this->redirect('success', 'Data kegiatan berhasil dihapus.');
    }

    private function getFormData()
    {
        return [
            'nama_kegiatan' => trim($_POST['nama_kegiatan'] ?? ''),
            'mulai'         => trim($_POST['mulai'] ?? ''),
            'selesai'       => trim($_POST['selesai'] ?? ''),
            'deskripsi'     => trim($_POST['deskripsi'] ?? ''),
        ];
    }

    // return pesan error, atau null kalau valid
    private function validate($data)
    {
        foreach (['nama_kegiatan', 'mulai', 'selesai'] as $field) {
            if ($data[$field] === '') {
                return 'Semua bidang bertanda bintang wajib diisi.';
            }
        }

        if (mb_strlen($data['nama_kegiatan']) > 150) {   // sesuaikan dengan panjang kolom di database
            return 'Nama kegiatan maksimal 150 karakter.';
        }

        $mulai   = DateTime::createFromFormat('Y-m-d', $data['mulai']);
        $selesai = DateTime::createFromFormat('Y-m-d', $data['selesai']);

        if (!$mulai || $mulai->format('Y-m-d') !== $data['mulai']
            || !$selesai || $selesai->format('Y-m-d') !== $data['selesai']) {
            return 'Format tanggal tidak valid.';
        }

        if ($selesai < $mulai) {
            return 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
        }

        return null;
    }

    // status tidak disimpan di database: dihitung dari tanggal supaya selalu up to date
    private function hitungStatus($mulai, $selesai)
    {
        $hariIni = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');

        if ($hariIni < $mulai)   return 'terjadwal';
        if ($hariIni > $selesai) return 'selesai';
        return 'berlangsung';
    }

    private function withStatus(array $rows)
        {
            foreach ($rows as &$row) {
                // Pastikan kuncinya ada agar tidak muncul warning/error
                $mulai = $row['mulai'] ?? null;
                $selesai = $row['selesai'] ?? null;

                // Jalankan hitungStatus hanya jika data tanggalnya ada
                $row['status'] = ($mulai && $selesai) ? $this->hitungStatus($mulai, $selesai) : '-';
            }
            unset($row);

            return $rows;
        }

    private function errorMessage(PDOException $e)
    {
        // 1062 = duplicate entry (kalau kolom nama_kegiatan dibuat UNIQUE)
        if (($e->errorInfo[1] ?? null) === 1062) {
            return 'Nama kegiatan sudah terdaftar.';
        }

        return 'Data gagal disimpan. Periksa kembali isian Anda.';
    }

    private function redirect($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . BASE_URL . '/komite/kegiatan');
        exit;
    }
}