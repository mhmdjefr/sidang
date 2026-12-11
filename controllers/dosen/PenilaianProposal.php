<?php

class PenilaianProposal
{
    private $load;
    private $model;

    private $slug = 'dosen/penilaian-proposal';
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
        $this->model = $this->load->model('PenilaianProposal');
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

        $this->load->view('views/dosen/penilaianProposal/index.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'title' => 'Penilaian Seminar Proposal',
            'rows' => $rows,
            'search' => $search,
            'sort' => $sort,
            'sortOptions' => $this->sortOptions,
            'total' => $total,
            'perPage' => $this->perPage,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
        ]);
    }

    public function detail($id)
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $sidangId = filter_var($id, FILTER_VALIDATE_INT);
        if ($sidangId === false || $sidangId < 1) {
            http_response_code(404);
            $assessment = null;
        } else {
            $drafts = $this->getDrafts($dosenId, (int) $sidangId);
            $assessment = $this->model->getAssessment((int) $sidangId, $dosenId, null, $drafts);
        }
        if ($assessment === null) {
            http_response_code(404);
        } elseif ($assessment['peserta']) {
            $requestedPesertaId = filter_var($_GET['peserta_sidang_id'] ?? null, FILTER_VALIDATE_INT);
            $pesertaTerpilih = $requestedPesertaId !== false && $requestedPesertaId > 0
                ? $this->findPeserta($assessment['peserta'], (int) $requestedPesertaId)
                : $this->getNextPeserta($assessment['peserta']);
            if ($pesertaTerpilih === null) {
                $pesertaTerpilih = $assessment['peserta'][0];
            }

            $pesertaBerikutnya = $this->getNextPeserta($assessment['peserta']);
            if (
                ($requestedPesertaId === false || $requestedPesertaId < 1)
                && ($pesertaTerpilih['hasil'] !== null || $pesertaTerpilih['status_kehadiran'] !== 'hadir')
                && $pesertaBerikutnya !== null
                && (int) $pesertaBerikutnya['peserta_sidang_id'] !== (int) $pesertaTerpilih['peserta_sidang_id']
            ) {
                $this->redirectToParticipant((int) $sidangId, $dosenId, $pesertaBerikutnya);
            }

            $assessment = $this->model->getAssessment(
                (int) $sidangId,
                $dosenId,
                (int) $pesertaTerpilih['peserta_sidang_id'],
                $drafts
            );
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/dosen/penilaianProposal/assessment.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'title' => 'Penilaian Seminar Proposal',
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
        $drafts = $sidangId !== false && $sidangId > 0
            ? $this->getDrafts($dosenId, (int) $sidangId)
            : [];
        $assessment = $sidangId === false || $sidangId < 1
            ? null
            : $this->model->getAssessment((int) $sidangId, $dosenId, null, $drafts);

        if ($assessment === null) {
            http_response_code(404);
        } elseif ($assessment['peserta']) {
            $requestedPesertaId = filter_var($_GET['peserta_sidang_id'] ?? null, FILTER_VALIDATE_INT);
            $pesertaTerpilih = $requestedPesertaId !== false && $requestedPesertaId > 0
                ? $this->findPeserta($assessment['peserta'], (int) $requestedPesertaId)
                : $this->getNextPeserta($assessment['peserta']);
            if ($pesertaTerpilih === null) {
                $pesertaTerpilih = $assessment['peserta'][0];
            }

            $pesertaBerikutnya = $this->getNextPeserta($assessment['peserta']);
            if (
                ($requestedPesertaId === false || $requestedPesertaId < 1)
                && ($pesertaTerpilih['hasil'] !== null || $pesertaTerpilih['status_kehadiran'] !== 'hadir')
                && $pesertaBerikutnya !== null
                && (int) $pesertaBerikutnya['peserta_sidang_id'] !== (int) $pesertaTerpilih['peserta_sidang_id']
            ) {
                $this->redirectToParticipant((int) $sidangId, $dosenId, $pesertaBerikutnya);
            }
            if (
                $pesertaTerpilih['hasil'] === null
                && empty($drafts[(int) $pesertaTerpilih['peserta_sidang_id']])
                && empty($pesertaTerpilih['penilaian_lengkap'])
            ) {
                header(
                    'Location: ' . BASE_URL . '/' . $this->slug . '/' . (int) $sidangId
                    . '?peserta_sidang_id=' . (int) $pesertaTerpilih['peserta_sidang_id']
                );
                exit();
            }

            $assessment = $this->model->getAssessment(
                (int) $sidangId,
                $dosenId,
                (int) $pesertaTerpilih['peserta_sidang_id'],
                $drafts
            );
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/dosen/penilaianProposal/recap.php', [
            'slug' => $this->slug,
            'menuKey' => 'dosen',
            'title' => 'Rekap Penilaian Seminar Proposal',
            'assessment' => $assessment,
            'flash' => $flash,
        ]);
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
            } catch (Throwable $exception) {
                error_log($exception);
                $_SESSION['flash'] = [
                    'type' => 'danger',
                    'message' => 'Terjadi kesalahan saat mengonfirmasi kehadiran peserta.',
                ];
            }

            header(
                'Location: ' . BASE_URL . '/' . $this->slug . '/' . $sidangId
                . '?peserta_sidang_id=' . $pesertaId
            );
            exit();
        }

        if (($_POST['aksi'] ?? '') === 'finalisasi') {
            $draft = $this->getDrafts($dosenId, $sidangId)[$pesertaId] ?? null;
            if ($draft === null) {
                $assessment = $this->model->getAssessment($sidangId, $dosenId, $pesertaId);
                $peserta = $assessment['peserta_terpilih'] ?? null;
                if ($peserta && !empty($peserta['penilaian_lengkap'])) {
                    $draft = [
                        'nilai' => $peserta['nilai_kriteria'],
                        'catatan_revisi' => $peserta['catatan_revisi'],
                    ];
                }
            }
            if ($draft === null) {
                $_SESSION['flash'] = [
                    'type' => 'warning',
                    'message' => 'Simpan penilaian peserta sebelum melakukan finalisasi.',
                ];
                header(
                    'Location: ' . BASE_URL . '/' . $this->slug . '/' . $sidangId
                    . '?peserta_sidang_id=' . $pesertaId
                );
                exit();
            }

            try {
                $berhasil = $this->model->finalizeAssessment(
                    $sidangId,
                    $pesertaId,
                    $dosenId,
                    (int) $_SESSION['user_id'],
                    $draft['nilai'],
                    $draft['catatan_revisi']
                );
                if (!$berhasil) {
                    $_SESSION['flash'] = [
                        'type' => 'warning',
                        'message' => 'Nilai belum dapat difinalisasi. Periksa kembali skor dan catatan revisi.',
                    ];
                    header(
                        'Location: ' . BASE_URL . '/' . $this->slug . '/' . $sidangId . '/recap'
                        . '?peserta_sidang_id=' . $pesertaId
                    );
                    exit();
                }

                unset($_SESSION['penilaian_proposal_draft'][$dosenId][$sidangId][$pesertaId]);
                $assessment = $this->model->getAssessment($sidangId, $dosenId);
                $pesertaBerikutnya = $assessment
                    ? $this->getNextPeserta($assessment['peserta'])
                    : null;
                $_SESSION['flash'] = [
                    'type' => 'success',
                    'message' => 'Nilai peserta berhasil difinalisasi.',
                ];
                if ($pesertaBerikutnya !== null) {
                    $this->redirectToParticipant($sidangId, $dosenId, $pesertaBerikutnya);
                }
            } catch (Throwable $exception) {
                error_log($exception);
                $_SESSION['flash'] = [
                    'type' => 'danger',
                    'message' => 'Terjadi kesalahan saat memfinalisasi nilai. Silakan coba lagi.',
                ];
                header(
                    'Location: ' . BASE_URL . '/' . $this->slug . '/' . $sidangId . '/recap'
                    . '?peserta_sidang_id=' . $pesertaId
                );
                exit();
            }

            header(
                'Location: ' . BASE_URL . '/' . $this->slug . '/' . $sidangId . '/recap'
                . '?peserta_sidang_id=' . $pesertaId
            );
            exit();
        }

        if (!is_array($_POST['nilai'] ?? []) || !is_array($_POST['catatan_revisi'] ?? [])) {
            $_SESSION['flash'] = [
                'type' => 'warning',
                'message' => 'Data penilaian tidak valid. Silakan coba kembali.',
            ];
            header(
                'Location: ' . BASE_URL . '/' . $this->slug . '/' . $sidangId
                . '?peserta_sidang_id=' . $pesertaId
            );
            exit();
        }

        try {
            $draft = $this->model->validateAssessmentDraft(
                $sidangId,
                $pesertaId,
                $dosenId,
                $_POST['nilai'] ?? [],
                $_POST['catatan_revisi'] ?? []
            );
            if ($draft === false) {
                $_SESSION['flash'] = [
                    'type' => 'warning',
                    'message' => 'Penilaian belum lengkap atau tidak sesuai rentang rubrik.',
                ];
                header(
                    'Location: ' . BASE_URL . '/' . $this->slug . '/' . $sidangId
                    . '?peserta_sidang_id=' . $pesertaId
                );
                exit();
            }
            $_SESSION['penilaian_proposal_draft'][$dosenId][$sidangId][$pesertaId] = $draft;
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Penilaian tersimpan sementara. Tinjau rekap sebelum finalisasi.',
            ];
        } catch (Throwable $exception) {
            error_log($exception);
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Terjadi kesalahan saat menyimpan penilaian. Silakan coba lagi.',
            ];
        }

        header(
            'Location: ' . BASE_URL . '/' . $this->slug . '/' . $sidangId . '/recap'
            . '?peserta_sidang_id=' . $pesertaId
        );
        exit();
    }

    private function getDrafts($dosenId, $sidangId)
    {
        $drafts = $_SESSION['penilaian_proposal_draft'][$dosenId][$sidangId] ?? [];
        return is_array($drafts) ? $drafts : [];
    }

    private function findPeserta(array $peserta, $pesertaId)
    {
        foreach ($peserta as $item) {
            if ((int) $item['peserta_sidang_id'] === (int) $pesertaId) {
                return $item;
            }
        }
        return null;
    }

    private function getNextPeserta(array $peserta)
    {
        foreach ($peserta as $item) {
            if ($item['status_kehadiran'] === 'hadir' && $item['hasil'] === null) {
                return $item;
            }
        }
        return null;
    }

    private function redirectToParticipant($sidangId, $dosenId, array $peserta)
    {
        $pesertaId = (int) $peserta['peserta_sidang_id'];
        $drafts = $this->getDrafts($dosenId, $sidangId);
        $url = BASE_URL . '/' . $this->slug . '/' . (int) $sidangId;
        if (isset($drafts[$pesertaId]) || !empty($peserta['penilaian_lengkap'])) {
            $url .= '/recap';
        }
        header('Location: ' . $url . '?peserta_sidang_id=' . $pesertaId);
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