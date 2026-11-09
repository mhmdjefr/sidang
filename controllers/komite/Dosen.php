<?php

class Dosen
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model('Dosen');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // ---- AUTENTIKASI DIMATIKAN SEMENTARA (masa pengembangan) ----
        // Aktifkan lagi nanti dengan menghapus tanda komentar di bawah:
        //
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

        // pesan sukses / gagal dari proses sebelumnya (dipakai sekali lalu dihapus)
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/komite/dosen/index.php', [
            'rows'        => $rows,
            'search'      => $search,
            'sort'        => $sort,
            'totalAktif'  => $this->model->countAktif(),
            'total'       => $total,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'perPage'     => $perPage,
            'flash'       => $flash,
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

        $this->redirect('success', 'Data dosen berhasil ditambahkan.');
    }

    public function update($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Dosen not found';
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

        $this->redirect('success', 'Data dosen berhasil diperbarui.');
    }

    private function getFormData()
    {
        return [
            'nama'  => trim($_POST['nama'] ?? ''),
            'nip'   => trim($_POST['nip'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            // hanya nilai yang dikenal yang diterima: pembimbing / penguji
            'roles' => array_values(array_intersect((array) ($_POST['role'] ?? []), ['pembimbing', 'penguji'])),
        ];
    }

    // return pesan error, atau null kalau valid
    private function validate($data)
    {
        foreach (['nama', 'nip', 'email'] as $field) {
            if ($data[$field] === '') {
                return 'Semua bidang bertanda bintang wajib diisi.';
            }
        }

        if (!preg_match('/^[0-9]{8,30}$/', $data['nip'])) {
            return 'NIP hanya boleh berisi angka.';
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Format email tidak valid.';
        }

        if (empty($data['roles'])) {
            return 'Pilih minimal satu role dosen.';
        }

        return null;
    }

    private function errorMessage(PDOException $e)
    {
        // 1062 = duplicate entry (NIP / email sudah dipakai)
        if (($e->errorInfo[1] ?? null) === 1062) {
            return 'NIP atau email sudah terdaftar.';
        }

        return 'Data gagal disimpan. Periksa kembali isian Anda.';
    }

    private function redirect($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . BASE_URL . '/komite/dosen');
        exit;
    }
}