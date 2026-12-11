<?php

class PenilaianSkripsiPenguji
{
    private $load;
    private $model;

    private $slug = 'dosen/penilaian-skripsi-penguji';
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

        $total = $this->model->countAll($dosenId, $search);
        $totalPages = max(1, (int) ceil($total / $this->perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $currentPage = min(max(1, $requestedPage === false ? 1 : (int) $requestedPage), $totalPages);
        $rows = $this->model->getAll(
            $dosenId,
            $search,
            $sort,
            $this->perPage,
            ($currentPage - 1) * $this->perPage
        );
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/dosen/penilaianSkripsiPenguji/index.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'title' => 'Penilaian Skripsi (Penguji)',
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
            : $this->model->getAssessment((int) $sidangId, $dosenId);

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
                    $this->redirectToParticipant(
                        $assessment['sidang'],
                        $nextPesertaId,
                        $assessment['sidang']['peran_penguji'] === 'ketua_penguji'
                    );
                }
            }
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/dosen/penilaianSkripsiPenguji/assessment.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'title' => 'Penilaian Skripsi (Penguji)',
            'assessment' => $assessment,
            'flash' => $flash,
        ]);
    }

    public function recap($id)
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $sidangId = filter_var($id, FILTER_VALIDATE_INT);
        $requestedPesertaId = filter_var($_GET['peserta_sidang_id'] ?? null, FILTER_VALIDATE_INT);
        $pesertaId = $requestedPesertaId !== false && $requestedPesertaId > 0
            ? (int) $requestedPesertaId
            : null;
        $assessment = $sidangId === false || $sidangId < 1
            ? null
            : $this->model->getRecap(
                (int) $sidangId,
                $dosenId,
                $pesertaId,
                $_SESSION['status_skripsi'][(int) $sidangId] ?? []
            );

        if ($assessment === null) {
            http_response_code(404);
        } elseif ($assessment['peserta_terpilih']) {
            $pesertaTerpilih = $assessment['peserta_terpilih'];
            if (
                $pesertaTerpilih['sudah_final']
                && empty($assessment['sidang']['waktu_finalisasi'])
            ) {
                $nextPesertaId = $this->model->getNextParticipantId(
                    (int) $assessment['sidang']['id'],
                    (int) $pesertaTerpilih['peserta_sidang_id']
                );
                if ($nextPesertaId !== null) {
                    $this->redirectToParticipant($assessment['sidang'], $nextPesertaId, true);
                }
            }
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/dosen/penilaianSkripsiPenguji/recap.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'title' => 'Rekap Penilaian Sidang Skripsi',
            'assessment' => $assessment,
            'flash' => $flash,
        ]);
    }

    public function status($id)
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $sidangId = filter_var($id, FILTER_VALIDATE_INT);
        $pesertaId = filter_var($_POST['peserta_sidang_id'] ?? null, FILTER_VALIDATE_INT);
        $hasil = $_POST['hasil'] ?? '';
        if (
            $sidangId === false || $sidangId < 1
            || $pesertaId === false || $pesertaId < 1
            || !is_string($hasil)
        ) {
            $_SESSION['flash'] = [
                'type' => 'warning',
                'message' => 'Status skripsi tidak valid.',
            ];
            header('Location: ' . BASE_URL . '/' . $this->slug);
            exit();
        }

        try {
            $saved = $this->model->canSetStatusSkripsi(
                (int) $sidangId,
                (int) $pesertaId,
                $dosenId,
                $hasil
            );
            if ($saved) {
                $_SESSION['status_skripsi'][(int) $sidangId][(int) $pesertaId] = $hasil;
            }
            $_SESSION['flash'] = [
                'type' => $saved ? 'success' : 'warning',
                'message' => $saved
                    ? 'Pilihan status skripsi tersimpan sementara.'
                    : 'Status skripsi tidak dapat disimpan.',
            ];
        } catch (\Throwable $exception) {
            error_log($exception);
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Terjadi kesalahan saat menyimpan status skripsi.',
            ];
        }

        $this->redirectToRecap((int) $sidangId, (int) $pesertaId);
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
                'message' => 'Data finalisasi tidak valid.',
            ];
            header('Location: ' . BASE_URL . '/' . $this->slug);
            exit();
        }

        $sidangId = (int) $sidangId;
        $pesertaId = (int) $pesertaId;
        $peran = $this->model->getPeranDosen($sidangId, $dosenId);
        if (($_POST['konfirmasi_finalisasi'] ?? '') !== '1') {
            $_SESSION['flash'] = [
                'type' => 'warning',
                'message' => 'Konfirmasi diperlukan sebelum finalisasi penilaian.',
            ];
            if ($peran === 'ketua_penguji') {
                $this->redirectToRecap($sidangId, $pesertaId);
            }
            $this->redirectToAssessment($sidangId, $pesertaId);
        }

        try {
            if ($peran === 'ketua_penguji') {
                $saved = $this->model->finalizeSkripsiParticipant(
                    $sidangId,
                    $pesertaId,
                    $dosenId,
                    (int) $_SESSION['user_id'],
                    $_SESSION['status_skripsi'][$sidangId][$pesertaId] ?? null
                );
                if ($saved) {
                    unset($_SESSION['status_skripsi'][$sidangId][$pesertaId]);
                }
            } elseif (in_array($peran, ['anggota_1', 'anggota_2'], true)) {
                $saved = $this->model->confirmRoleCompletion(
                    $sidangId,
                    $pesertaId,
                    $dosenId
                );
            } else {
                $saved = false;
            }

            $_SESSION['flash'] = [
                'type' => $saved ? 'success' : 'warning',
                'message' => $saved
                    ? ($peran === 'ketua_penguji'
                        ? 'Nilai peserta berhasil difinalisasi.'
                        : 'Penilaian peserta telah dikonfirmasi lengkap.')
                    : 'Finalisasi tidak dapat diproses. Pastikan seluruh nilai dan status sudah lengkap.',
            ];
        } catch (\Throwable $exception) {
            error_log($exception);
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Terjadi kesalahan saat memfinalisasi penilaian.',
            ];
            $saved = false;
        }

        if (!$saved) {
            if ($peran === 'ketua_penguji') {
                $this->redirectToRecap($sidangId, $pesertaId);
            }
            $this->redirectToAssessment($sidangId, $pesertaId);
        }

        $nextPesertaId = $this->model->getNextParticipantId($sidangId, $pesertaId);
        if ($nextPesertaId === null) {
            header('Location: ' . BASE_URL . '/' . $this->slug);
            exit();
        }

        if (
            $peran === 'ketua_penguji'
            && $this->model->isPesertaSiapRekap($sidangId, $nextPesertaId)
        ) {
            $this->redirectToRecap($sidangId, $nextPesertaId);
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
                    is_string($statusKehadiran) ? $statusKehadiran : ''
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

        $peran = $this->model->getPeranDosen($sidangId, $dosenId);
        if (!is_array($_POST['nilai'] ?? null) || !is_array($_POST['catatan_revisi'] ?? null)) {
            $_SESSION['flash'] = [
                'type' => 'warning',
                'message' => 'Data penilaian tidak valid. Silakan coba kembali.',
            ];
            $this->redirectToAssessment($sidangId, $pesertaId);
        }
        if (
            in_array($peran, ['anggota_1', 'anggota_2'], true)
            && ($_POST['konfirmasi_finalisasi'] ?? '') !== '1'
        ) {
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
                $_POST['catatan_revisi']
            );
            if ($saved && in_array($peran, ['anggota_1', 'anggota_2'], true)) {
                $roleComplete = $this->model->confirmRoleCompletion(
                    $sidangId,
                    $pesertaId,
                    $dosenId
                );
            }
            $_SESSION['flash'] = [
                'type' => !$saved || (in_array($peran, ['anggota_1', 'anggota_2'], true) && !$roleComplete)
                    ? 'warning'
                    : 'success',
                'message' => $saved
                    ? ($peran === 'ketua_penguji'
                        ? 'Penilaian dan catatan revisi berhasil disimpan.'
                        : ($roleComplete
                            ? 'Penilaian tersimpan dan telah dinyatakan lengkap.'
                            : 'Penilaian tersimpan. Lengkapi seluruh nilai untuk menyelesaikan penilaian.'))
                    : 'Penilaian tidak dapat disimpan. Periksa kembali data yang diisi.',
            ];
        } catch (\Throwable $exception) {
            error_log($exception);
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Terjadi kesalahan saat menyimpan penilaian. Silakan coba lagi.',
            ];
        }

        if ($saved && $peran === 'ketua_penguji') {
            $this->redirectToRecap($sidangId, $pesertaId);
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

    private function redirectToRecap($sidangId, $pesertaId)
    {
        header(
            'Location: ' . BASE_URL . '/' . $this->slug . '/' . (int) $sidangId
            . '/recap?peserta_sidang_id=' . (int) $pesertaId
        );
        exit();
    }

    private function redirectToParticipant(array $sidang, $pesertaId, $ketua)
    {
        $sidangId = (int) $sidang['id'];
        if ($ketua && $this->model->isPesertaSiapRekap($sidangId, $pesertaId)) {
            $this->redirectToRecap($sidangId, $pesertaId);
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