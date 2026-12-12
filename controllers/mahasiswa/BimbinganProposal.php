<?php

require_once __DIR__ . '/../../core/NotificationMailer.php';

class BimbinganProposal
{
    protected $load;
    protected $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('BimbinganMahasiswa');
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

        $minimalBimbingan = $this->resolveMinimalBimbingan($page['tahap']);
        $stageBlockReason = $this->checkStageEligibility($mahasiswaId);

        $this->load->view($page['view'], [
            'slug' => 'mahasiswa/' . $page['route'],
            'menuKey' => 'mahasiswa',
            'page' => $page,
            'advisor' => $this->model->getAdvisorForMahasiswa($mahasiswaId),
            'availableSlots' => $stageBlockReason === null
                ? $this->model->getAvailableSlotsForMahasiswa($mahasiswaId)
                : [],
            'sessions' => $this->model->getLogbooksForMahasiswa($mahasiswaId, $page['tahap']),
            'bookings' => $this->model->getBookingsForMahasiswa($mahasiswaId, $page['tahap']),
            'persetujuan' => $this->model->getPersetujuanForMahasiswa($mahasiswaId, $page['tahap']),
            'completedCount' => $this->model->countCompletedSessionsForMahasiswa($mahasiswaId, $page['tahap']),
            'minimalBimbingan' => $minimalBimbingan,
            'stageBlockReason' => $stageBlockReason,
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

        $actionType = trim((string) ($_POST['action_type'] ?? 'booking'));
        if ($actionType === 'resubmit') {
            $this->resubmitLogbook($page, $mahasiswaId);
            return;
        }

        $stageBlockReason = $this->checkStageEligibility($mahasiswaId);
        if ($stageBlockReason !== null) {
            $this->redirectWithFlash($page, 'warning', $stageBlockReason);
        }

        if ($actionType === 'logbook') {
            $this->storeLogbook($page, $mahasiswaId);
            return;
        }
        if ($actionType === 'ajukan') {
            $this->storePengajuan($page, $mahasiswaId);
            return;
        }

        $jadwalId = filter_var($_POST['jadwal_id'] ?? null, FILTER_VALIDATE_INT);
        if ($jadwalId === false || $jadwalId === null || $jadwalId < 1) {
            $this->redirectWithFlash($page, 'danger', 'Pilih jadwal bimbingan yang valid.');
        }

        try {
            $bimbinganId = $this->model->createBooking($mahasiswaId, $jadwalId, $page['tahap']);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000' && !empty($e->errorInfo[2])) {
                $message = $e->errorInfo[2];
            } elseif ($e->getCode() === '23000') {
                $message = 'Slot sudah tidak tersedia atau sudah pernah Anda pesan. Muat ulang halaman.';
            } else {
                $message = 'Pengajuan jadwal bimbingan gagal. Silakan coba kembali.';
            }
            $this->redirectWithFlash($page, 'danger', $message);
        }

        // Kirim notifikasi email ke dosen pembimbing
        try {
            NotificationMailer::sendBimbinganDiajukan($bimbinganId);
        } catch (\Throwable $ignored) {
            // Jangan gagalkan proses jika email gagal terkirim
        }

        $this->redirectWithFlash($page, 'success', 'Pengajuan jadwal bimbingan berhasil dibuat dengan status Menunggu.');
    }

    private function storeLogbook(array $page, $mahasiswaId)
    {
        $tanggal = trim((string) ($_POST['tanggal_bimbingan'] ?? ''));
        $materi  = trim((string) ($_POST['materi_pembahasan'] ?? ''));
        $capaian = trim((string) ($_POST['capaian'] ?? ''));
        $rawBimbinganId = $_POST['bimbingan_id'] ?? '';
        if (!is_scalar($rawBimbinganId)) {
            $this->redirectWithFlash($page, 'danger', 'Sesi bimbingan yang dipilih tidak valid.');
        }
        $rawBimbinganId = trim((string) $rawBimbinganId);
        $bimbinganId = null;
        if ($rawBimbinganId !== '') {
            $bimbinganId = filter_var($rawBimbinganId, FILTER_VALIDATE_INT);
            if ($bimbinganId === false || $bimbinganId < 1) {
                $this->redirectWithFlash($page, 'danger', 'Sesi bimbingan yang dipilih tidak valid.');
            }
        }

        if ($tanggal === '' || $materi === '' || $capaian === '') {
            $this->redirectWithFlash($page, 'danger', 'Semua bidang bertanda bintang wajib diisi.');
        }

        $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $tanggal) {
            $this->redirectWithFlash($page, 'danger', 'Format tanggal bimbingan tidak valid.');
        }

        try {
            $this->model->createLogbookForMahasiswa(
                $mahasiswaId,
                $page['tahap'],
                $tanggal,
                $materi,
                $capaian,
                $bimbinganId
            );
        } catch (PDOException $e) {
            $message = ($e->getCode() === '45000' && !empty($e->errorInfo[2]))
                ? $e->errorInfo[2]
                : 'Gagal menyimpan logbook bimbingan. Silakan coba kembali.';
            $this->redirectWithFlash($page, 'danger', $message);
        } catch (Throwable $e) {
            $this->redirectWithFlash($page, 'danger', $e->getMessage());
        }

        $this->redirectWithFlash($page, 'success', 'Logbook bimbingan berhasil ditambahkan dan menunggu review dosen pembimbing.');
    }

    private function resubmitLogbook(array $page, $mahasiswaId)
    {
        $logbookId = filter_var($_POST['logbook_id'] ?? null, FILTER_VALIDATE_INT);
        $materi = trim((string) ($_POST['materi_pembahasan'] ?? ''));
        $capaian = trim((string) ($_POST['capaian'] ?? ''));

        if ($logbookId === false || $logbookId === null || $logbookId < 1) {
            $this->redirectWithFlash($page, 'danger', 'Logbook yang dipilih tidak valid.');
        }
        if ($materi === '' || $capaian === '') {
            $this->redirectWithFlash($page, 'danger', 'Uraian bimbingan dan rencana pencapaian wajib diisi.');
        }

        try {
            $updated = $this->model->updateLogbookForResubmission(
                $mahasiswaId,
                $page['tahap'],
                $logbookId,
                $materi,
                $capaian
            );
        } catch (Throwable $e) {
            $this->redirectWithFlash($page, 'danger', 'Gagal mengajukan ulang logbook. ' . $e->getMessage());
        }

        if (!$updated) {
            $this->redirectWithFlash($page, 'warning', 'Logbook tidak ditemukan atau tidak sedang menunggu perbaikan.');
        }

        $this->redirectWithFlash($page, 'success', 'Perbaikan logbook berhasil diajukan ulang kepada dosen pembimbing.');
    }

    private function storePengajuan(array $page, $mahasiswaId)
    {
        $minimalBimbingan = $this->resolveMinimalBimbingan($page['tahap']);

        try {
            $this->model->submitPengajuanForMahasiswa($mahasiswaId, $page['tahap'], $minimalBimbingan);
        } catch (PDOException $e) {
            $message = ($e->getCode() === '45000' && !empty($e->errorInfo[2]))
                ? $e->errorInfo[2]
                : 'Gagal mengirim pengajuan. Silakan coba kembali.';
            $this->redirectWithFlash($page, 'danger', $message);
        } catch (Throwable $e) {
            $this->redirectWithFlash($page, 'danger', $e->getMessage());
        }

        $syaratLabel = $page['syarat_label'] ?? ($page['tahap'] === 'skripsi' ? 'Sidang Skripsi' : 'Seminar Proposal');
        $this->redirectWithFlash($page, 'success', "Pengajuan {$syaratLabel} berhasil dikirim dan menunggu persetujuan dosen pembimbing.");
    }

    protected function checkStageEligibility($mahasiswaId)
    {
        return null;
    }

    protected function resolveMinimalBimbingan($tahap)
    {
        $minRule = $this->model->getMinimumSessions($tahap);
        if ($tahap === 'proposal') {
            return max(3, (int) ($minRule ?? 3));
        }

        return max(10, (int) ($minRule ?? 10));
    }

    protected function getPageConfig()
    {
        return [
            'title' => 'Logbook Bimbingan Proposal',
            'label' => 'Proposal',
            'syarat_label' => 'Seminar Proposal',
            'ajukan_label' => 'Ajukan Seminar',
            'list_title' => 'Daftar Sesi Bimbingan Proposal',
            'route' => 'bimbingan-proposal',
            'tahap' => 'proposal',
            'view' => 'views/mahasiswa/bimbinganProposal/index.php',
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
