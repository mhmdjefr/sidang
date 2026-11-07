<?php

require_once __DIR__ . '/../models/MahasiswaModel.php';

class KomiteMahasiswa
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->model = new MahasiswaModel();
        $this->load  = new Loader();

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

        $mahasiswa = $this->model->getAll($search, $sort, $perPage, ($page - 1) * $perPage);

        // pesan sukses / gagal dari proses sebelumnya (dipakai sekali lalu dihapus)
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/komite/akun/mahasiswa/index.php', [
            'mahasiswa'    => $mahasiswa,
            'search'       => $search,
            'sort'         => $sort,
            'totalAktif'   => $this->model->countAktif(),
            'total'        => $total,
            'currentPage'  => $page,
            'totalPages'   => $totalPages,
            'perPage'      => $perPage,
            'prodiList'    => $this->model->getProdiList(),
            'kelasByProdi' => $this->model->getKelasByProdi(),
            'flash'        => $flash,
        ]);
    }

    // create() dan edit() tidak ada lagi: form tambah/edit sekarang berupa modal di index.php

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

        $this->redirect('success', 'Data mahasiswa berhasil ditambahkan.');
    }

    public function update($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Mahasiswa not found';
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

        $this->redirect('success', 'Data mahasiswa berhasil diperbarui.');
    }

    private function getFormData()
    {
        return [
            'nama'       => trim($_POST['nama'] ?? ''),
            'nim'        => trim($_POST['nim'] ?? ''),
            'email'      => trim($_POST['email'] ?? ''),
            'no_hp'      => trim($_POST['no_hp'] ?? ''),
            'prodi'      => trim($_POST['prodi'] ?? ''),
            'kelas'      => trim($_POST['kelas'] ?? ''),
            'status'     => trim($_POST['status'] ?? ''),
            'ortu_nama'  => trim($_POST['ortu_nama'] ?? ''),
            'ortu_no_hp' => trim($_POST['ortu_no_hp'] ?? ''),
        ];
    }

    // return pesan error, atau null kalau valid
    private function validate($data)
    {
        foreach (['nama', 'nim', 'email', 'no_hp', 'prodi', 'kelas', 'ortu_nama', 'ortu_no_hp'] as $field) {
            if ($data[$field] === '') {
                return 'Semua bidang bertanda bintang wajib diisi.';
            }
        }

        if (!preg_match('/^[0-9]{5,25}$/', $data['nim'])) {
            return 'NIM hanya boleh berisi angka.';
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Format email tidak valid.';
        }

        if (!in_array($data['status'], ['aktif', 'nonaktif'], true)) {
            return 'Status akun tidak valid.';
        }

        return null;
    }

    private function errorMessage(PDOException $e)
    {
        // 1062 = duplicate entry (NIM / email sudah dipakai)
        if (($e->errorInfo[1] ?? null) === 1062) {
            return 'NIM atau email sudah terdaftar.';
        }

        return 'Data gagal disimpan. Periksa kembali isian Anda.';
    }

    private function redirect($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . BASE_URL . '/komite-mahasiswa');
        exit;
    }
}