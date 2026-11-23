<?php

class BimbinganProposal
{
    private $load;
    private $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('Bimbingan');
    }

    public function index()
    {
        $page = $this->getPageConfig();
        $mahasiswaId = $this->requireMahasiswaId();
        if ($mahasiswaId === null) {
            return;
        }

        $flashKey = $this->flashKey($page['tahap']);
        $flash = $_SESSION[$flashKey] ?? null;
        unset($_SESSION[$flashKey]);

        $this->load->view('views/mahasiswa/bimbingan/index.php', [
            'slug' => 'mahasiswa/' . $page['route'],
            'menuKey' => 'mahasiswa',
            'page' => $page,
            'availableSlots' => $this->model->getAvailableSlotsForMahasiswa($mahasiswaId),
            'bookings' => $this->model->getBookingsForMahasiswa($mahasiswaId, $page['tahap']),
            'flash' => $flash,
        ]);
    }

    public function store()
    {
        $page = $this->getPageConfig();
        $mahasiswaId = $this->requireMahasiswaId();
        if ($mahasiswaId === null) {
            return;
        }

        $jadwalId = filter_var($_POST['jadwal_id'] ?? null, FILTER_VALIDATE_INT);
        if ($jadwalId === false || $jadwalId === null || $jadwalId < 1) {
            $this->redirectWithFlash($page, 'danger', 'Pilih jadwal bimbingan yang valid.');
        }

        try {
            $this->model->createBooking($mahasiswaId, $jadwalId, $page['tahap']);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000' && !empty($e->errorInfo[2])) {
                $message = $e->errorInfo[2];
            } elseif ($e->getCode() === '23000') {
                $message = 'Slot sudah tidak tersedia atau sudah pernah Anda pesan. Muat ulang halaman.';
            } else {
                $message = 'Pemesanan jadwal gagal. Silakan coba kembali.';
            }
            $this->redirectWithFlash($page, 'danger', $message);
        }

        $this->redirectWithFlash($page, 'success', 'Pemesanan jadwal berhasil dibuat dengan status Menunggu.');
    }

    protected function getPageConfig()
    {
        return [
            'title' => 'Bimbingan Proposal',
            'label' => 'Proposal',
            'route' => 'bimbingan-proposal',
            'tahap' => 'proposal',
        ];
    }

    private function requireMahasiswaId()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        if (strtolower((string) ($_SESSION['user_tipe'] ?? '')) !== 'mahasiswa') {
            http_response_code(403);
            echo '403 - Halaman ini hanya untuk mahasiswa';
            return null;
        }

        $mahasiswaId = $this->model->getMahasiswaIdByAkunId($akunId);
        if ($mahasiswaId === null) {
            http_response_code(403);
            echo '403 - Profil mahasiswa aktif tidak ditemukan';
            return null;
        }

        return $mahasiswaId;
    }

    private function redirectWithFlash(array $page, $type, $message)
    {
        $_SESSION[$this->flashKey($page['tahap'])] = [
            'type' => $type,
            'message' => $message,
        ];
        header('Location: ' . BASE_URL . '/mahasiswa/' . $page['route']);
        exit();
    }

    private function flashKey($tahap)
    {
        return 'flash_bimbingan_mahasiswa_' . $tahap;
    }
}
