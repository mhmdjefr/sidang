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
        $filter  = trim($_GET['filter'] ?? '');
        $perPage = 10;

        $total      = $this->model->countAll($search, $filter);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAll($search, $filter, $perPage, ($page - 1) * $perPage);

        // pesan sukses / gagal dari proses sebelumnya (dipakai sekali lalu dihapus)
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/komite/dosen/index.php', [
            'rows'        => $rows,
            'search'      => $search,
            'filter'      => $filter,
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
        $mailRes = NotificationMailer::sendAkunBaruDosen($data);
        if ($mailRes['ok']) {
            $this->redirect('success', 'Data dosen berhasil ditambahkan dan informasi akun telah dikirim ke email.');
        }

        $this->redirect('warning', 'Data dosen berhasil ditambahkan, namun email notifikasi gagal dikirim (' . ($mailRes['error'] ?? 'gagal') . ').');
    }

    public function update($id)
    {
        if ($id === 'status') {
            $this->ubahStatus();
            return;
        }
        if ($id === 'kuota') {
            $this->ubahKuota();
            return;
        }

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

    public function delete($id)
    {
        if ($this->model->getById($id) === null) {
            $this->redirect('warning', 'Data dosen tidak ditemukan.');
        }

        try {
            $deleted = $this->model->delete($id);
            if (!$deleted) {
                $this->redirect('warning', 'Data dosen tidak ditemukan.');
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1451) {
                $this->redirect('danger', 'Akun dosen tidak dapat dihapus karena masih terkait dengan data bimbingan, pembimbing, atau penguji.');
            }
            $this->redirect('danger', 'Data dosen gagal dihapus.');
        }

        $this->redirect('success', 'Data akun dosen berhasil dihapus.');
    }

    private function ubahStatus()
    {
        $ids    = $_POST['ids'] ?? [];
        $status = trim($_POST['status'] ?? '');

        if (!is_array($ids) || empty($ids)) {
            $this->redirect('warning', 'Pilih minimal satu dosen terlebih dahulu.');
        }

        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            $this->redirect('danger', 'Status akun tidak valid.');
        }

        try {
            $updated = $this->model->updateStatusBulk($ids, $status);
            if ($updated === 0) {
                $this->redirect('warning', 'Tidak ada data dosen valid yang dipilih.');
            }

            $label = $status === 'aktif' ? 'Aktif' : 'Nonaktif';
            $this->redirect('success', "Status {$updated} akun dosen berhasil diubah menjadi {$label}.");
        } catch (Throwable $e) {
            $this->redirect('danger', 'Gagal mengubah status dosen.');
        }
    }

    private function ubahKuota()
    {
        $ids   = $_POST['ids'] ?? [];
        $kuota = trim((string) ($_POST['kuota_bimbingan'] ?? ''));

        if (!is_array($ids) || empty($ids)) {
            $this->redirect('warning', 'Pilih minimal satu dosen terlebih dahulu.');
        }

        if (!ctype_digit($kuota) || (int) $kuota < 0 || (int) $kuota > 1000) {
            $this->redirect('danger', 'Kuota bimbingan harus berupa angka bulat antara 0 sampai 1000.');
        }

        try {
            $kuotaInt = (int) $kuota;
            $updated  = $this->model->updateKuotaBulk($ids, $kuotaInt);
            $this->redirect('success', "Kuota bimbingan {$updated} dosen berhasil ditetapkan menjadi {$kuotaInt} mahasiswa.");
        } catch (Throwable $e) {
            $this->redirect('danger', 'Gagal menetapkan kuota bimbingan dosen.');
        }
    }

    public function export()
    {
        require_once __DIR__ . '/../../core/ExcelHelper.php';

        $search = trim($_GET['q'] ?? '');
        $filter = trim($_GET['filter'] ?? '');
        $data   = $this->model->getAllForExport($search, $filter);

        $headers = ['No', 'NIP', 'Nama Lengkap', 'Email', 'Role', 'Kuota Bimbingan', 'Status Akun'];
        $rows    = [];

        foreach ($data as $i => $row) {
            $rows[] = [
                $i + 1,
                $row['nip'],
                $row['nama'],
                $row['email'],
                $row['role'],
                (int) ($row['kuota_bimbingan'] ?? 10),
                ucfirst($row['status'] ?? 'aktif'),
            ];
        }

        $filename = 'Data_Dosen_' . date('Ymd_His') . '.xls';
        ExcelHelper::exportXml($filename, 'Data Dosen', $headers, $rows);
    }

    public function template()
    {
        require_once __DIR__ . '/../../core/ExcelHelper.php';

        $headers = ['NIP', 'Nama Lengkap', 'Email', 'Role', 'Kuota Bimbingan', 'Status'];

        ExcelHelper::exportTemplate('Template_Import_Dosen.xls', 'Template Dosen', $headers);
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
                if (NotificationMailer::sendAkunBaruDosen($credential)['ok']) {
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
                if (NotificationMailer::sendAkunBaruDosen($credential)['ok']) {
                    $sentCredentials++;
                }
            }
            $msg = "Pembuatan akun otomatis berhasil: {$res['created']} akun baru dibuat, {$res['updated']} akun disinkronkan dari total {$res['total']} dosen. Password acak dikirim melalui email untuk {$sentCredentials} akun baru.";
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
            'nama'            => trim($_POST['nama'] ?? ''),
            'nip'             => trim($_POST['nip'] ?? ''),
            'email'           => trim($_POST['email'] ?? ''),
            'kuota_bimbingan' => trim($_POST['kuota_bimbingan'] ?? '10'),
            'status'          => trim($_POST['status'] ?? ''),
            // hanya nilai yang dikenal yang diterima: pembimbing / penguji
            'roles'           => array_values(array_intersect((array) ($_POST['role'] ?? []), ['pembimbing', 'penguji'])),
        ];
    }

    // return pesan error, atau null kalau valid
    private function validate($data)
    {
        foreach (['nama', 'nip', 'email', 'kuota_bimbingan'] as $field) {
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

        if (!ctype_digit($data['kuota_bimbingan']) || (int) $data['kuota_bimbingan'] < 0 || (int) $data['kuota_bimbingan'] > 1000) {
            return 'Kuota bimbingan harus berupa angka bulat antara 0 sampai 1000.';
        }

        if (empty($data['roles'])) {
            return 'Pilih minimal satu role dosen.';
        }

        if (!in_array($data['status'], ['aktif', 'nonaktif'], true)) {
            return 'Status akun tidak valid.';
        }

        return null;
    }

    private function errorMessage(PDOException $e)
    {
        // 1062 = duplicate entry (NIP / email sudah dipakai)
        if (($e->errorInfo[1] ?? null) === 1062) {
            $msg = $e->getMessage();
            if (stripos($msg, 'username') !== false || stripos($msg, 'nip') !== false || stripos($msg, 'email') !== false) {
                return 'NIP atau email sudah terdaftar.';
            }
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