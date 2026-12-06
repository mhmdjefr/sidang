<?php

class Mahasiswa
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model('Mahasiswa');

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
        $filter  = trim($_GET['filter'] ?? '');
        $perPage = 10;

        $total      = $this->model->countAll($search, $filter);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAll($search, $filter, $perPage, ($page - 1) * $perPage);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/komite/mahasiswa/index.php', [
            'rows'         => $rows,
            'search'       => $search,
            'filter'       => $filter,
            'total'        => $total,
            'currentPage'  => $page,
            'totalPages'   => $totalPages,
            'perPage'      => $perPage,
            'flash'        => $flash,

            'totalAktif'        => $this->model->countAktif(),
            'prodiList'         => $this->model->getProdiList(),
            'kelasByProdi'      => $this->model->getKelasByProdi(),
            'tahunAkademikList' => $this->model->getTahunAkademikList(),
        ]);
    }

    public function store()
    {
        require_once __DIR__ . '/../../core/CredentialHelper.php';
        $data = $this->getFormData();
        $data['password_awal'] = CredentialHelper::generateTemporaryPassword();

        if ($error = $this->validate($data)) {
            $this->redirect('danger', $error);
        }

        try {
            $this->model->create($data);
        } catch (PDOException $e) {
            $this->redirect('danger', $this->errorMessage($e));
        }

        require_once __DIR__ . '/../../core/NotificationMailer.php';
        $mailRes = NotificationMailer::sendAkunBaruMahasiswa($data);
        if ($mailRes['ok']) {
            $this->redirect('success', 'Data mahasiswa berhasil ditambahkan dan informasi akun telah dikirim ke email.');
        }

        $this->redirect('warning', 'Data mahasiswa berhasil ditambahkan, namun email notifikasi gagal dikirim (' . ($mailRes['error'] ?? 'gagal') . ').');
    }

    public function update($id)
    {
        if ($id === 'status') {
            $this->ubahStatus();
            return;
        }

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

    public function delete($id)
    {
        if ($this->model->getById($id) === null) {
            $this->redirect('warning', 'Data mahasiswa tidak ditemukan.');
        }

        try {
            $deleted = $this->model->delete($id);
            if (!$deleted) {
                $this->redirect('warning', 'Data mahasiswa tidak ditemukan.');
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1451) {
                $this->redirect('danger', 'Akun mahasiswa tidak dapat dihapus karena masih terkait dengan data kelompok, pembahasan, atau bimbingan.');
            }
            $this->redirect('danger', 'Data mahasiswa gagal dihapus.');
        }

        $this->redirect('success', 'Data akun mahasiswa berhasil dihapus.');
    }

    private function ubahStatus()
    {
        $ids    = $_POST['ids'] ?? [];
        $status = trim($_POST['status'] ?? '');

        if (!is_array($ids) || empty($ids)) {
            $this->redirect('warning', 'Pilih minimal satu mahasiswa terlebih dahulu.');
        }

        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            $this->redirect('danger', 'Status akun tidak valid.');
        }

        try {
            $updated = $this->model->updateStatusBulk($ids, $status);
            if ($updated === 0) {
                $this->redirect('warning', 'Tidak ada data mahasiswa valid yang dipilih.');
            }

            $label = $status === 'aktif' ? 'Aktif' : 'Nonaktif';
            $this->redirect('success', "Status {$updated} akun mahasiswa berhasil diubah menjadi {$label}.");
        } catch (Throwable $e) {
            $this->redirect('danger', 'Gagal mengubah status mahasiswa.');
        }
    }

    public function export()
    {
        require_once __DIR__ . '/../../core/ExcelHelper.php';

        $search = trim($_GET['q'] ?? '');
        $filter = trim($_GET['filter'] ?? '');
        $data   = $this->model->getAllForExport($search, $filter);

        $headers = [
            'No', 'NIM', 'Nama Lengkap', 'Email', 'No. HP', 'Tanggal Lahir', 'Alamat',
            'Program Studi', 'Kelas', 'Semester', 'Tahun Akademik', 'Status Mahasiswa',
            'Nama Orang Tua / Wali', 'No. HP Orang Tua / Wali'
        ];
        $rows = [];

        foreach ($data as $i => $row) {
            $rows[] = [
                $i + 1,
                $row['nim'],
                $row['nama'],
                $row['email'],
                $row['no_hp'] ?? '-',
                $row['tanggal_lahir'] ?? '-',
                $row['alamat'] ?? '-',
                $row['prodi'] ?? '-',
                $row['kelas'] ?? '-',
                $row['semester'] ?? '-',
                $row['tahun_akademik'] ?? '-',
                ucfirst($row['status'] ?? 'aktif'),
                $row['ortu_nama'] ?? '-',
                $row['ortu_no_hp'] ?? '-',
            ];
        }

        $filename = 'Data_Mahasiswa_' . date('Ymd_His') . '.xls';
        ExcelHelper::exportXml($filename, 'Data Mahasiswa', $headers, $rows);
    }

    public function template()
    {
        require_once __DIR__ . '/../../core/ExcelHelper.php';

        $headers = [
            'NIM', 'Nama Lengkap', 'Email', 'No HP', 'Tanggal Lahir (YYYY-MM-DD)', 'Alamat',
            'Program Studi', 'Kelas', 'Semester', 'Tahun Akademik', 'Status',
            'Nama Orang Tua / Wali', 'No HP Wali'
        ];

        ExcelHelper::exportTemplate('Template_Import_Mahasiswa.xls', 'Template Mahasiswa', $headers);
    }

    public function import()
    {
        require_once __DIR__ . '/../../core/ExcelHelper.php';
        require_once __DIR__ . '/../../core/NotificationMailer.php';

        if (empty($_FILES['file_excel']['tmp_name'])) {
            $this->redirect('danger', 'Silakan pilih file Excel (.xls) atau CSV untuk diimpor.');
        }

        try {
            $rows = ExcelHelper::parseUploadedFile($_FILES['file_excel']['tmp_name']);
            if (empty($rows)) {
                $this->redirect('warning', 'File yang diunggah tidak memiliki data atau format tidak sesuai template.');
            }

            $res = $this->model->importFromRows($rows);
            $sentCredentials = 0;
            foreach ($res['credentials'] as $credential) {
                if (NotificationMailer::sendAkunBaruMahasiswa($credential)['ok']) {
                    $sentCredentials++;
                }
            }

            $msg = "Impor selesai: {$res['success']} data baru berhasil disimpan dan akun otomatis dibuat.";
            if ($res['success'] > 0) {
                $msg .= " Kredensial password acak dikirim melalui email untuk {$sentCredentials} akun.";
            }
            $failedEmails = count($res['credentials']) - $sentCredentials;
            if ($failedEmails > 0) {
                $msg .= " {$failedEmails} email gagal dikirim; periksa konfigurasi email.";
            }
            if ($res['skipped'] > 0) {
                $msg .= " ({$res['skipped']} data telah diperbarui/dilewati).";
            }
            if (!empty($res['errors'])) {
                $msg .= " Catatan kendala: " . implode(', ', array_slice($res['errors'], 0, 3));
            }

            $this->redirect(
                $sentCredentials === count($res['credentials']) ? 'success' : 'warning',
                $msg
            );
        } catch (Throwable $e) {
            $this->redirect('danger', 'Gagal memproses file: ' . $e->getMessage());
        }
    }

    public function generateAkun()
    {
        try {
            $res = $this->model->generateAkunOtomatis();
            require_once __DIR__ . '/../../core/NotificationMailer.php';
            $sentCredentials = 0;
            foreach ($res['credentials'] as $credential) {
                if (NotificationMailer::sendAkunBaruMahasiswa($credential)['ok']) {
                    $sentCredentials++;
                }
            }
            $msg = "Pembuatan akun otomatis berhasil: {$res['created']} akun baru dibuat, {$res['updated']} akun disinkronkan dari total {$res['total']} mahasiswa. Password acak dikirim melalui email untuk {$sentCredentials} akun baru.";
            $failedEmails = count($res['credentials']) - $sentCredentials;
            if ($failedEmails > 0) {
                $msg .= " {$failedEmails} email gagal dikirim; periksa konfigurasi email.";
            }
            $this->redirect(
                $sentCredentials === count($res['credentials']) ? 'success' : 'warning',
                $msg
            );
        } catch (Throwable $e) {
            $this->redirect('danger', 'Gagal membuat akun otomatis: ' . $e->getMessage());
        }
    }

    private function getFormData()
    {
        return [
            'nama'           => trim($_POST['nama'] ?? ''),
            'nim'            => trim($_POST['nim'] ?? ''),
            'email'          => trim($_POST['email'] ?? ''),
            'no_hp'          => trim($_POST['no_hp'] ?? ''),
            'tanggal_lahir'  => trim($_POST['tanggal_lahir'] ?? ''),
            'alamat'         => trim($_POST['alamat'] ?? ''),
            'prodi'          => trim($_POST['prodi'] ?? ''),
            'kelas'          => trim($_POST['kelas'] ?? ''),
            'semester'       => trim($_POST['semester'] ?? ''),
            'tahun_akademik' => trim($_POST['tahun_akademik'] ?? ''),
            'status'         => trim($_POST['status'] ?? ''),
            'ortu_nama'      => trim($_POST['ortu_nama'] ?? ''),
            'ortu_no_hp'     => trim($_POST['ortu_no_hp'] ?? ''),
        ];
    }

    // return pesan error, atau null kalau valid
    private function validate($data)
    {
        foreach (['nama', 'nim', 'email', 'no_hp', 'prodi', 'kelas', 'semester', 'tahun_akademik', 'ortu_nama', 'ortu_no_hp'] as $field) {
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

        if ($data['tanggal_lahir'] !== '') {
            $tanggalLahir = DateTime::createFromFormat('!Y-m-d', $data['tanggal_lahir']);
            if (!$tanggalLahir || $tanggalLahir->format('Y-m-d') !== $data['tanggal_lahir']) {
                return 'Format tanggal lahir tidak valid.';
            }
        }

        if (!ctype_digit($data['semester']) || (int) $data['semester'] < 1 || (int) $data['semester'] > 14) {
            return 'Semester tidak valid (harus 1 sampai 14).';
        }

        if (!preg_match('/^\d{4}\/\d{4}$/', $data['tahun_akademik'])) {
            return 'Format tahun akademik tidak valid (contoh: 2026/2027).';
        }

        $prodiList = $this->model->getProdiList();
        if (!array_key_exists($data['prodi'], $prodiList)) {
            return 'Program studi tidak valid.';
        }

        $kelasByProdi = $this->model->getKelasByProdi();
        $validKelas   = array_map('strtolower', $kelasByProdi[$data['prodi']] ?? []);
        if (!in_array(strtolower($data['kelas']), $validKelas, true)) {
            return 'Kelas tidak sesuai dengan program studi yang dipilih.';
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
            $msg = $e->getMessage();
            if (stripos($msg, 'username') !== false || stripos($msg, 'nim') !== false || stripos($msg, 'email') !== false) {
                return 'NIM atau email sudah terdaftar.';
            }
        }

        return 'Data gagal disimpan. Periksa kembali isian Anda.';
    }

    private function redirect($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . BASE_URL . '/komite/mahasiswa');
        exit;
    }
}