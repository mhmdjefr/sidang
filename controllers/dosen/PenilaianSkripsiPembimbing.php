<?php

class PenilaianSkripsiPembimbing
{
    private $load;
    private $model;
    private $slug = 'dosen/penilaian-skripsi-pembimbing';
    private $perPage = 10;

    private $sortOptions = [
        'tanggal_asc' => 'Jadwal Terdekat',
        'tanggal_desc' => 'Jadwal Terbaru',
    ];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('PenilaianSkripsi');
    }

    public function index()
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : '';
        if (!isset($this->sortOptions[$sort])) {
            $sort = '';
        }

        $total = $this->model->countAll($dosenId, $search, 'pembimbing');
        $totalPages = max(1, (int) ceil($total / $this->perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $currentPage = min(
            max(1, $requestedPage === false ? 1 : (int) $requestedPage),
            $totalPages
        );
        $rows = $this->model->getAll(
            $dosenId,
            $search,
            $sort,
            $this->perPage,
            ($currentPage - 1) * $this->perPage,
            'pembimbing'
        );
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/dosen/penilaianSkripsiPembimbing/index.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'title' => 'Penilaian Skripsi (Pembimbing)',
            'rows' => $rows,
            'search' => $search,
            'sort' => $sort,
            'sortOptions' => $this->sortOptions,
            'total' => $total,
            'perPage' => $this->perPage,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'flash' => $flash,
        ]);
    }

    public function detail($id)
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $sidangId = filter_var($id, FILTER_VALIDATE_INT);
        $assessment = $sidangId === false || $sidangId < 1
            ? null
            : $this->model->getAssessment((int) $sidangId, $dosenId, null, 'pembimbing');

        if ($assessment === null) {
            http_response_code(404);
        } elseif ($assessment['peserta']) {
            $requestedPesertaId = filter_var($_GET['peserta_sidang_id'] ?? null, FILTER_VALIDATE_INT);
            if ($requestedPesertaId !== false && $requestedPesertaId > 0) {
                foreach ($assessment['peserta'] as $peserta) {
                    if ((int) $peserta['peserta_sidang_id'] === (int) $requestedPesertaId) {
                        $assessment['peserta_terpilih'] = $peserta;
                        break;
                    }
                }
            }

            $pesertaTerpilih = $assessment['peserta_terpilih'];
            if (
                $pesertaTerpilih
                && $pesertaTerpilih['nilai_akhir'] !== null
                && empty($assessment['sidang']['waktu_finalisasi'])
            ) {
                $nextPesertaId = $this->model->getNextParticipantId(
                    (int) $assessment['sidang']['id'],
                    (int) $pesertaTerpilih['peserta_sidang_id']
                );
                if ($nextPesertaId !== null) {
                    $this->redirectToAssessment((int) $assessment['sidang']['id'], $nextPesertaId);
                }
            }
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/dosen/penilaianSkripsiPembimbing/assessment.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'title' => 'Penilaian Skripsi (Pembimbing)',
            'assessment' => $assessment,
            'flash' => $flash,
        ]);
    }

    public function finalize($id)
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $sidangId = filter_var($id, FILTER_VALIDATE_INT);
        $pesertaId = filter_var($_POST['peserta_sidang_id'] ?? null, FILTER_VALIDATE_INT);
        if ($sidangId === false || $sidangId < 1 || $pesertaId === false || $pesertaId < 1) {
            $_SESSION['flash'] = [
                'type' => 'warning',
                'message' => 'Data konfirmasi penilaian tidak valid.',
            ];
            header('Location: ' . BASE_URL . '/' . $this->slug);
            exit();
        }

        $sidangId = (int) $sidangId;
        $pesertaId = (int) $pesertaId;
        if (($_POST['konfirmasi_finalisasi'] ?? '') !== '1') {
            $_SESSION['flash'] = [
                'type' => 'warning',
                'message' => 'Konfirmasi diperlukan sebelum finalisasi penilaian.',
            ];
            $this->redirectToAssessment($sidangId, $pesertaId);
        }

        try {
            $saved = $this->model->confirmRoleCompletion(
                $sidangId,
                $pesertaId,
                $dosenId,
                'pembimbing'
            );
            $_SESSION['flash'] = [
                'type' => $saved ? 'success' : 'warning',
                'message' => $saved
                    ? 'Penilaian peserta telah dikonfirmasi lengkap.'
                    : 'Konfirmasi tidak dapat diproses. Pastikan seluruh nilai sudah diisi.',
            ];
        } catch (\Throwable $exception) {
            error_log($exception);
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Terjadi kesalahan saat mengonfirmasi penilaian.',
            ];
            $saved = false;
        }

        if (!$saved) {
            $this->redirectToAssessment($sidangId, $pesertaId);
        }

        $nextPesertaId = $this->model->getNextParticipantId($sidangId, $pesertaId);
        if ($nextPesertaId === null) {
            header('Location: ' . BASE_URL . '/' . $this->slug);
            exit();
        }
        $this->redirectToAssessment($sidangId, $nextPesertaId);
    }

    public function store()
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $sidangId = filter_var($_POST['sidang_id'] ?? null, FILTER_VALIDATE_INT);
        $pesertaId = filter_var($_POST['peserta_sidang_id'] ?? null, FILTER_VALIDATE_INT);
        if ($sidangId === false || $sidangId < 1 || $pesertaId === false || $pesertaId < 1) {
            $_SESSION['flash'] = [
                'type' => 'warning',
                'message' => 'Data penilaian tidak valid. Silakan coba kembali.',
            ];
            header('Location: ' . BASE_URL . '/' . $this->slug);
            exit();
        }

        $sidangId = (int) $sidangId;
        $pesertaId = (int) $pesertaId;
        if (($_POST['aksi'] ?? '') === 'kehadiran') {
            $statusKehadiran = $_POST['status_kehadiran'] ?? '';
            try {
                $berhasil = $this->model->confirmAttendance(
                    $sidangId,
                    $pesertaId,
                    $dosenId,
                    is_string($statusKehadiran) ? $statusKehadiran : '',
                    'pembimbing'
                );
                $_SESSION['flash'] = [
                    'type' => $berhasil ? 'success' : 'warning',
                    'message' => $berhasil
                        ? ($statusKehadiran === 'hadir'
                            ? 'Kehadiran peserta berhasil dikonfirmasi hadir.'
                            : 'Kehadiran peserta ditandai tidak hadir.')
                        : 'Status kehadiran tidak dapat diubah.',
                ];
            } catch (\Throwable $exception) {
                error_log($exception);
                $_SESSION['flash'] = [
                    'type' => 'danger',
                    'message' => 'Terjadi kesalahan saat mengonfirmasi kehadiran peserta.',
                ];
            }

            $this->redirectToAssessment($sidangId, $pesertaId);
        }

        if (!is_array($_POST['nilai'] ?? null)) {
            $_SESSION['flash'] = [
                'type' => 'warning',
                'message' => 'Data penilaian tidak valid. Silakan coba kembali.',
            ];
            $this->redirectToAssessment($sidangId, $pesertaId);
        }
        if (($_POST['konfirmasi_finalisasi'] ?? '') !== '1') {
            $_SESSION['flash'] = [
                'type' => 'warning',
                'message' => 'Konfirmasi diperlukan sebelum finalisasi penilaian.',
            ];
            $this->redirectToAssessment($sidangId, $pesertaId);
        }

        $saved = false;
        $roleComplete = false;
        try {
            $saved = $this->model->saveAssessment(
                $sidangId,
                $pesertaId,
                $dosenId,
                (int) $_SESSION['user_id'],
                $_POST['nilai'],
                [],
                'pembimbing'
            );
            if ($saved) {
                $roleComplete = $this->model->confirmRoleCompletion(
                    $sidangId,
                    $pesertaId,
                    $dosenId,
                    'pembimbing'
                );
            }
            $_SESSION['flash'] = [
                'type' => !$saved || !$roleComplete ? 'warning' : 'success',
                'message' => $saved
                    ? ($roleComplete
                        ? 'Penilaian tersimpan dan telah dinyatakan lengkap.'
                        : 'Penilaian tersimpan. Lengkapi seluruh nilai untuk menyelesaikan penilaian.')
                    : 'Penilaian tidak dapat disimpan. Periksa kembali data yang diisi.',
            ];
        } catch (\Throwable $exception) {
            error_log($exception);
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Terjadi kesalahan saat menyimpan penilaian. Silakan coba lagi.',
            ];
        }

        if ($saved && $roleComplete) {
            $nextPesertaId = $this->model->getNextParticipantId($sidangId, $pesertaId);
            if ($nextPesertaId === null) {
                header('Location: ' . BASE_URL . '/' . $this->slug);
                exit();
            }
            $this->redirectToAssessment($sidangId, $nextPesertaId);
        }

        $this->redirectToAssessment($sidangId, $pesertaId);
    }

    private function redirectToAssessment($sidangId, $pesertaId)
    {
        header(
            'Location: ' . BASE_URL . '/' . $this->slug . '/' . (int) $sidangId
            . '?peserta_sidang_id=' . (int) $pesertaId
        );
        exit();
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
            echo '403 - Profil dosen tidak ditemukan';
            return null;
        }

        return $dosenId;
    }
}