<?php

class TopikDosen
{
    private $load;
    private $model;
    private $slug = 'komite/topik-dosen';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('TopikDosen');
    }

    public function index()
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/komite/topikDosen/index.php', [
            'slug' => $this->slug,
            'menuKey' => 'komite',
            'proposals' => $this->model->getForKomite(),
            'flash' => $flash,
        ]);
    }

    public function accept($id)
    {
        $this->processTopicDecision($id, 'disetujui');
    }

    public function reject($id)
    {
        $this->processTopicDecision($id, 'ditolak');
    }

    private function processTopicDecision($id, $decision)
    {
        $proposalId = filter_var($id, FILTER_VALIDATE_INT);
        try {
            $processed = $proposalId !== false && $proposalId > 0
                && $this->model->decideTopic((int) $proposalId, $decision);
            $_SESSION['flash'] = $processed
                ? [
                    'type' => 'success',
                    'message' => $decision === 'disetujui'
                        ? 'Topik disetujui dan tersedia untuk dipilih mahasiswa.'
                        : 'Usulan topik ditolak.',
                ]
                : ['type' => 'warning', 'message' => 'Usulan topik tidak ditemukan atau sudah diproses.'];
        } catch (Throwable $e) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Gagal memproses usulan topik: ' . $e->getMessage(),
            ];
        }

        $this->redirect();
    }

    private function redirect()
    {
        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }
}
