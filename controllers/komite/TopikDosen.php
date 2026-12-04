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

    public function update($id)
    {
        $titleId = filter_var($id, FILTER_VALIDATE_INT);
        $decision = $_POST['status'] ?? '';
        try {
            $processed = $titleId !== false && $titleId > 0
                && in_array($decision, ['disetujui', 'ditolak'], true)
                && $this->model->decideTitle((int) $titleId, $decision);
            $_SESSION['flash'] = $processed
                ? ['type' => 'success', 'message' => 'Keputusan judul berhasil disimpan.']
                : ['type' => 'warning', 'message' => 'Judul tidak ditemukan atau sudah diproses.'];
        } catch (Throwable $e) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Gagal menyimpan keputusan judul: ' . $e->getMessage(),
            ];
        }

        $this->redirect();
    }

    public function delete($id)
    {
        $titleId = filter_var($id, FILTER_VALIDATE_INT);
        try {
            $processed = $titleId !== false && $titleId > 0
                && $this->model->hideTitle((int) $titleId);
            $_SESSION['flash'] = $processed
                ? ['type' => 'success', 'message' => 'Judul dihilangkan dari pilihan mahasiswa; riwayat tetap tersimpan.']
                : ['type' => 'warning', 'message' => 'Judul tidak ditemukan atau sudah dihilangkan.'];
        } catch (Throwable $e) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Gagal menghilangkan judul: ' . $e->getMessage(),
            ];
        }

        $this->redirect();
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
                        ? 'Topik disetujui. Silakan lanjutkan approval judulnya.'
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
