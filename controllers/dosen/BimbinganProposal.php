<?php

require_once __DIR__ . '/../../core/NotificationMailer.php';

class BimbinganProposal
{
    private $load;
    private $model;
    private $jadwalModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('Bimbingan');
        $this->jadwalModel = $this->load->model('JadwalBimbingan');
    }

    public function index()
    {
        $pageConfig = $this->getPageConfig();
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
        $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : '';
        $pageNumber = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $pageNumber = $pageNumber !== false && $pageNumber > 0 ? $pageNumber : 1;
        $pageSize = 10;
        $totalMahasiswa = $this->model->countSupervisedStudents($dosenId, $search);
        $totalPages = max(1, (int) ceil($totalMahasiswa / $pageSize));
        $pageNumber = min($pageNumber, $totalPages);
        $offset = ($pageNumber - 1) * $pageSize;
        $dataList = $this->model->getSupervisedStudents(
            $dosenId,
            $pageConfig['tahap'],
            $search,
            $sort,
            $pageSize,
            $offset
        );

        $academicPeriod = $this->jadwalModel->getActiveAcademicPeriod();
        $flashKey = $this->flashKey($pageConfig['tahap']);
        $flash = $_SESSION[$flashKey] ?? null;
        unset($_SESSION[$flashKey]);

        $this->load->view($pageConfig['list_view'], [
            'slug' => 'dosen/' . $pageConfig['route'],
            'menuKey' => 'dosen',
            'pageConfig' => $pageConfig,
            'flash' => $flash,
            'academicPeriodLabel' => $academicPeriod
                ? 'T.A. ' . $academicPeriod['tahun_ajaran'] . ' · Semester ' . ucfirst($academicPeriod['semester'])
                : 'Periode akademik aktif belum ditetapkan',
            'dataList' => $dataList,
            'search' => $search,
            'sort' => $sort,
            'page' => $pageNumber,
            'totalPages' => $totalPages,
            'pageTitle' => $pageConfig['title'],
            'bimbinganLabel' => $pageConfig['label'],
            'routeSlug' => $pageConfig['route'],
            'totalMahasiswa' => $totalMahasiswa,
            'from' => $totalMahasiswa > 0 ? $offset + 1 : 0,
            'to' => min($offset + count($dataList), $totalMahasiswa),
            'minimalBimbingan' => $this->model->getMinimumSessions($pageConfig['tahap']),
        ]);
    }

    public function detail($id)
    {
        $pageConfig = $this->getPageConfig();
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $mahasiswaId = filter_var($id, FILTER_VALIDATE_INT);
        if ($mahasiswaId === false || $mahasiswaId === null || $mahasiswaId < 1) {
            http_response_code(404);
            echo '404 - Mahasiswa tidak ditemukan';
            return;
        }

        $student = $this->model->getSupervisedStudentDetail(
            $dosenId,
            $mahasiswaId,
            $pageConfig['tahap']
        );
        if ($student === null) {
            http_response_code(404);
            echo '404 - Mahasiswa bimbingan tidak ditemukan';
            return;
        }

        $approvedCount = count(array_filter(
            $student['logbook'],
            static fn($entry) => $entry['status_raw'] === 'disetujui'
        ));
        $minimumSessions = $this->model->getMinimumSessions($pageConfig['tahap']);
        $requirementLabel = $pageConfig['tahap'] === 'proposal'
            ? 'Seminar Proposal'
            : 'Sidang Skripsi';
        $student['status'] = $minimumSessions === null
            ? 'Aturan minimal bimbingan ' . $pageConfig['label'] . ' belum diatur'
            : (($approvedCount >= $minimumSessions ? 'Memenuhi' : 'Belum Memenuhi')
                . ' Syarat ' . $requirementLabel);
        $student['status_type'] = $minimumSessions !== null && $approvedCount >= $minimumSessions
            ? 'success'
            : 'pending';

        $flashKey = $this->flashKey($pageConfig['tahap']);
        $flash = $_SESSION[$flashKey] ?? null;
        unset($_SESSION[$flashKey]);

        $this->load->view($pageConfig['detail_view'], [
            'slug' => 'dosen/' . $pageConfig['route'],
            'menuKey' => 'dosen',
            'pageConfig' => $pageConfig,
            'student' => $student,
            'flash' => $flash,
            'bimbinganLabel' => $pageConfig['label'],
            'routeSlug' => $pageConfig['route'],
        ]);
    }

    public function accept($id)
    {
        $this->review($id, 'disetujui');
    }

    public function reject($id)
    {
        $this->review($id, 'ditolak');
    }

    private function review($id, $status)
    {
        $pageConfig = $this->getPageConfig();
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $mahasiswaId = filter_var($id, FILTER_VALIDATE_INT);
        $logbookId = filter_var($_POST['logbook_id'] ?? null, FILTER_VALIDATE_INT);
        if (
            $mahasiswaId === false || $mahasiswaId === null || $mahasiswaId < 1
            || $logbookId === false || $logbookId === null || $logbookId < 1
        ) {
            $this->redirectWithFlash($pageConfig, $mahasiswaId, 'danger', 'Logbook yang dipilih tidak valid.');
        }

        $updated = $this->model->reviewLogbook(
            $dosenId,
            $mahasiswaId,
            $pageConfig['tahap'],
            $logbookId,
            $status
        );
        if (!$updated) {
            $this->redirectWithFlash(
                $pageConfig,
                $mahasiswaId,
                'warning',
                'Logbook tidak ditemukan, bukan milik bimbingan Anda, atau sudah ditinjau.'
            );
        }

        // Kirim notifikasi email ke mahasiswa
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        try {
            NotificationMailer::sendLogbookReviewed($logbookId, $status, $catatan);
        } catch (\Throwable $ignored) {}

        // Auto-persetujuan: cek apakah mahasiswa sudah memenuhi syarat minimal bimbingan
        if ($status === 'disetujui') {
            try {
                $minimal = $this->model->getMinimumSessions($pageConfig['tahap']);
                if ($minimal !== null) {
                    // Hitung logbook disetujui menggunakan BimbinganMahasiswaModel (lewat subquery)
                    $approvedCount = $this->countApprovedLogbooks($mahasiswaId, $dosenId, $pageConfig['tahap']);
                    if ($approvedCount >= $minimal) {
                        $this->maybeCreateAutoPersetujuan($mahasiswaId, $dosenId, $pageConfig['tahap'], $approvedCount, $minimal);
                    }
                }
            } catch (\Throwable $ignored) {}
        }

        $message = $status === 'disetujui' ? 'Logbook berhasil disetujui.' : 'Logbook berhasil ditolak.';
        $this->redirectWithFlash($pageConfig, $mahasiswaId, 'success', $message);
    }

    private function requireDosenId()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        if (strtolower((string) ($_SESSION['user_tipe'] ?? '')) !== 'dosen') {
            http_response_code(403);
            echo '403 - Halaman ini hanya untuk dosen';
            return null;
        }

        $dosenId = $this->model->getDosenIdByAkunId($akunId);
        if ($dosenId === null) {
            http_response_code(403);
            echo '403 - Profil dosen aktif tidak ditemukan';
            return null;
        }

        return $dosenId;
    }

    private function redirectWithFlash(array $pageConfig, $mahasiswaId, $type, $message)
    {
        if ($mahasiswaId === false || $mahasiswaId === null || (int) $mahasiswaId < 1) {
            $_SESSION[$this->flashKey($pageConfig['tahap'])] = [
                'type' => $type,
                'message' => $message,
            ];
            header('Location: ' . BASE_URL . '/dosen/' . $pageConfig['route']);
            exit();
        }

        $_SESSION[$this->flashKey($pageConfig['tahap'])] = [
            'type' => $type,
            'message' => $message,
        ];
        header(
            'Location: ' . BASE_URL . '/dosen/' . $pageConfig['route'] . '/' . rawurlencode((string) $mahasiswaId)
        );
        exit();
    }

    private function flashKey($tahap)
    {
        return 'flash_bimbingan_dosen_' . $tahap;
    }

    /**
     * Hitung logbook 'disetujui' milik mahasiswa yang diajar dosen ini.
     */
    private function countApprovedLogbooks($mahasiswaId, $dosenId, $tahap)
    {
        global $conn;
        $stmt = $conn->prepare(
            "SELECT COUNT(DISTINCT l.id)
               FROM logbook_mahasiswa l
               JOIN bimbingan b ON b.id = l.bimbingan_id
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
              WHERE b.mahasiswa_id = :mhs
                AND b.tahap = :tahap
                AND j.dosen_id = :dosen
                AND l.status = 'disetujui'"
        );
        $stmt->execute([
            ':mhs'   => (int) $mahasiswaId,
            ':tahap' => $tahap,
            ':dosen' => (int) $dosenId,
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Buat persetujuan pembimbing otomatis jika belum ada yang menunggu/disetujui.
     */
    private function maybeCreateAutoPersetujuan($mahasiswaId, $dosenId, $tahap, $approvedCount, $minimal)
    {
        global $conn;

        // Cari kelompok_id mahasiswa
        $stmtKelompok = $conn->prepare(
            "SELECT ak.kelompok_id
               FROM anggota_kelompok ak
              WHERE ak.mahasiswa_id = :mhs
                AND ak.status_konfirmasi = 'disetujui'
              ORDER BY ak.id DESC LIMIT 1"
        );
        $stmtKelompok->execute([':mhs' => (int) $mahasiswaId]);
        $kelompokId = (int) $stmtKelompok->fetchColumn();
        if ($kelompokId < 1) {
            return;
        }

        // Cek apakah sudah ada persetujuan aktif (menunggu atau disetujui)
        $stmtCek = $conn->prepare(
            "SELECT COUNT(*) FROM persetujuan_pembimbing
              WHERE mahasiswa_id = :mhs AND tahap = :tahap
                AND status IN ('menunggu','disetujui')"
        );
        $stmtCek->execute([':mhs' => (int) $mahasiswaId, ':tahap' => $tahap]);
        if ((int) $stmtCek->fetchColumn() > 0) {
            return; // Sudah ada, skip
        }

        // Buat persetujuan otomatis
        $stmtInsert = $conn->prepare(
            "INSERT INTO persetujuan_pembimbing
                 (kelompok_id, mahasiswa_id, tahap, dosen_id, status, catatan, waktu_keputusan)
             VALUES
                 (:kelompok_id, :mhs, :tahap, :dosen, 'menunggu', NULL, NULL)
             ON DUPLICATE KEY UPDATE
                 dosen_id = VALUES(dosen_id),
                 status = 'menunggu',
                 catatan = NULL,
                 waktu_keputusan = NULL"
        );
        $stmtInsert->execute([
            ':kelompok_id' => $kelompokId,
            ':mhs'         => (int) $mahasiswaId,
            ':tahap'       => $tahap,
            ':dosen'       => (int) $dosenId,
        ]);

        // Update status mahasiswa
        $targetStatus = $tahap === 'proposal' ? 'pengajuan_proposal' : 'pengajuan_skripsi';
        $conn->prepare("UPDATE mahasiswa SET status_mahasiswa = :s WHERE id = :id")
             ->execute([':s' => $targetStatus, ':id' => (int) $mahasiswaId]);

        // Kirim notifikasi ke mahasiswa
        try {
            NotificationMailer::sendAutoPersetujuanDibuat($mahasiswaId, $tahap, $approvedCount, $minimal);
        } catch (\Throwable $ignored) {}
    }

    protected function getPageConfig()
    {
        return [
            'title' => 'Bimbingan Proposal',
            'label' => 'Proposal',
            'route' => 'bimbingan-proposal',
            'tahap' => 'proposal',
            'list_view' => 'views/dosen/bimbinganProposal/index.php',
            'detail_view' => 'views/dosen/bimbinganProposal/detail.php',
        ];
    }
}
