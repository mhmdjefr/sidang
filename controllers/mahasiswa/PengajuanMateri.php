<?php

require_once __DIR__ . '/../../core/MailHelper.php';

class PengajuanMateri
{
    private $load;
    private $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load  = new Loader();
        $this->model = $this->load->model('PengajuanMateri');
    }

    public function index()
    {
        $mhs = $this->requireMahasiswa();
        if ($mhs === null) {
            return;
        }

        $mahasiswaId = (int) $mhs['id'];
        $existing    = $this->model->getExistingPengajuan($mahasiswaId);
        $pendingInvitations = $this->model->getPendingInvitations($mahasiswaId);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        // Jika sudah ada pengajuan di DB (dan bukan klik Ajukan Ulang / konfirmasi ulang saat ditolak)
        $isConfirmFromRejected = $existing !== null
            && ($existing['status_pendaftaran'] ?? '') === 'ditolak'
            && (($_GET['step'] ?? '') === 'confirm')
            && is_array($_SESSION['pengajuan_materi_draft'] ?? null);

        $isAjukanUlang = ((($_GET['ulang'] ?? '') === '1') || $isConfirmFromRejected)
            && $existing !== null
            && ($existing['status_pendaftaran'] ?? '') === 'ditolak';

        $dosenList = $this->model->getDosenList();

        if ($existing !== null && !$isAjukanUlang) {
            $accSteps = $this->buildAccSteps($existing);
            $this->load->view('views/mahasiswa/pengajuanMateri/index.php', [
                'slug'               => 'mahasiswa/pengajuan-materi',
                'menuKey'            => 'mahasiswa',
                'step'               => 'status',
                'mahasiswa'          => $mhs,
                'dosenList'          => $dosenList,
                'existing'           => $existing,
                'accSteps'           => $accSteps,
                'pendingInvitations' => $pendingInvitations,
                'flash'              => $flash,
            ]);
            return;
        }

        $topikList = $this->model->getTopikDosenList();
        $mahasiswaList = $this->model->getAvailableMahasiswa($mahasiswaId);

        $draft = $_SESSION['pengajuan_materi_draft'] ?? null;
        $requestedStep = ($_GET['step'] ?? '') === 'confirm' && is_array($draft) ? 'confirm' : 'form';

        // Map nama untuk tampilan konfirmasi
        $dosenMap = [];
        foreach ($dosenList as $d) {
            $dosenMap[(int) $d['id']] = $d['nama'];
        }
        $topikMap = [];
        foreach ($topikList as $t) {
            $topikMap[(int) $t['id']] = $t['nama_topik'];
        }
        $mhsMap = [
            $mahasiswaId => [
                'id'   => $mahasiswaId,
                'nama' => $mhs['nama'],
                'nim'  => $mhs['nim'],
            ],
        ];
        foreach ($mahasiswaList as $row) {
            $mhsMap[(int) $row['id']] = $row;
        }

        $this->load->view('views/mahasiswa/pengajuanMateri/index.php', [
            'slug'               => 'mahasiswa/pengajuan-materi',
            'menuKey'            => 'mahasiswa',
            'step'               => $requestedStep,
            'mahasiswa'          => $mhs,
            'dosenList'          => $dosenList,
            'topikList'          => $topikList,
            'mahasiswaList'      => $mahasiswaList,
            'dosenMap'           => $dosenMap,
            'topikMap'           => $topikMap,
            'mhsMap'             => $mhsMap,
            'draft'              => $draft,
            'pendingInvitations' => $pendingInvitations,
            'flash'              => $flash,
        ]);
    }

    /**
     * Tahap 1 -> Tahap 2: Validasi form dan simpan draft ke session untuk halaman konfirmasi.
     */
    public function preview()
    {
        $mhs = $this->requireMahasiswa();
        if ($mhs === null) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
            exit();
        }

        $dosenIds = [
            (int) ($_POST['dosen_1'] ?? 0),
            (int) ($_POST['dosen_2'] ?? 0),
            (int) ($_POST['dosen_3'] ?? 0),
        ];

        $anggotaRaw = $_POST['anggota_ids'] ?? [];
        $anggotaIds = array_values(array_unique(array_filter(array_map('intval', (array) $anggotaRaw))));

        $topikDosenId = filter_var($_POST['topik_dosen_id'] ?? null, FILTER_VALIDATE_INT);
        $topikDosenId = $topikDosenId !== false && $topikDosenId > 0 ? (int) $topikDosenId : 0;
        $topikUsulan = isset($_POST['topik_usulan']) && is_string($_POST['topik_usulan'])
            ? trim($_POST['topik_usulan'])
            : '';
        $selection = $topikDosenId > 0
            ? $this->model->getApprovedTopikDosenSelection($topikDosenId)
            : null;
        $topikId = $selection !== null ? (int) $selection['topik_id'] : 0;
        $judul = isset($_POST['judul']) && is_string($_POST['judul'])
            ? trim($_POST['judul'])
            : '';
        $subJudul   = trim((string) ($_POST['sub_judul'] ?? ''));
        $abstrak    = trim((string) ($_POST['abstrak'] ?? ''));
        $studiKasus = trim((string) ($_POST['studi_kasus'] ?? ''));

        $refNasJudul = (array) ($_POST['ref_nas_judul'] ?? []);
        $refNasUrl   = (array) ($_POST['ref_nas_url'] ?? []);
        $refIntJudul = (array) ($_POST['ref_int_judul'] ?? []);
        $refIntUrl   = (array) ($_POST['ref_int_url'] ?? []);

        $refNasional = [];
        for ($i = 0; $i < count($refNasJudul); $i++) {
            $j = trim((string) ($refNasJudul[$i] ?? ''));
            $u = trim((string) ($refNasUrl[$i] ?? ''));
            if ($j !== '' || $u !== '') {
                $refNasional[] = ['judul' => $j, 'url' => $u];
            }
        }

        $refInternasional = [];
        for ($i = 0; $i < count($refIntJudul); $i++) {
            $j = trim((string) ($refIntJudul[$i] ?? ''));
            $u = trim((string) ($refIntUrl[$i] ?? ''));
            if ($j !== '' || $u !== '') {
                $refInternasional[] = ['judul' => $j, 'url' => $u];
            }
        }

        $draft = [
            'dosen_ids'               => $dosenIds,
            'anggota_ids'             => $anggotaIds,
            'topik_dosen_id'          => $topikDosenId,
            'topik_usulan'            => $topikUsulan,
            'topik_id'                => $topikId,
            'judul'                   => $judul,
            'sub_judul'               => $subJudul,
            'abstrak'                 => $abstrak,
            'studi_kasus'             => $studiKasus,
            'referensi_nasional'      => $refNasional,
            'referensi_internasional' => $refInternasional,
        ];
        $_SESSION['pengajuan_materi_draft'] = $draft;

        // Validasi
        $errors = [];
        if (count(array_filter($dosenIds, static function ($id) {
            return $id > 0;
        })) !== 3) {
            $errors[] = 'Semua 3 pilihan dosen pembimbing wajib dipilih.';
        } elseif (count(array_unique($dosenIds)) < 3) {
            $errors[] = 'Ketiga pilihan dosen pembimbing harus berbeda.';
        }

        if ($topikDosenId === 0 && $topikUsulan === '') {
            $errors[] = 'Topik dari dosen atau topik usulan wajib diisi salah satunya.';
        } elseif ($topikDosenId > 0 && $topikUsulan !== '') {
            $errors[] = 'Pilih salah satu saja: topik dari dosen atau topik usulan.';
        } elseif ($topikDosenId > 0 && $selection === null) {
            $errors[] = 'Topik dari dosen sudah tidak tersedia. Silakan pilih topik lain.';
        }
        if ($topikUsulan !== '' && (function_exists('mb_strlen') ? mb_strlen($topikUsulan, 'UTF-8') : strlen($topikUsulan)) > 120) {
            $errors[] = 'Topik usulan maksimal 120 karakter.';
        }
        if ($judul === '') {
            $errors[] = 'Judul penelitian wajib diisi.';
        } elseif ((function_exists('mb_strlen') ? mb_strlen($judul, 'UTF-8') : strlen($judul)) > 255) {
            $errors[] = 'Judul penelitian maksimal 255 karakter.';
        }
        if ((function_exists('mb_strlen') ? mb_strlen($subJudul, 'UTF-8') : strlen($subJudul)) > 255) {
            $errors[] = 'Sub judul penelitian maksimal 255 karakter.';
        }
        if ($abstrak === '') {
            $errors[] = 'Abstrak ringkas wajib diisi.';
        }

        if (count($refNasional) < 3) {
            $errors[] = 'Minimal 3 referensi Jurnal Nasional wajib diisi.';
        } else {
            foreach ($refNasional as $idx => $r) {
                if ($r['judul'] === '' || $r['url'] === '') {
                    $errors[] = 'Judul dan tautan Jurnal Nasional #' . ($idx + 1) . ' harus lengkap.';
                    break;
                }
            }
        }

        if (count($refInternasional) < 2) {
            $errors[] = 'Minimal 2 referensi Jurnal Internasional wajib diisi.';
        } else {
            foreach ($refInternasional as $idx => $r) {
                if ($r['judul'] === '' || $r['url'] === '') {
                    $errors[] = 'Judul dan tautan Jurnal Internasional #' . ($idx + 1) . ' harus lengkap.';
                    break;
                }
            }
        }

        if (!empty($errors)) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => implode(' ', $errors)];
            $existing = $this->model->getExistingPengajuan((int) $mhs['id']);
            $ulangQuery = ($existing !== null && ($existing['status_pendaftaran'] ?? '') === 'ditolak') ? '?ulang=1' : '';
            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi' . $ulangQuery);
            exit();
        }

        header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi?step=confirm');
        exit();
    }

    /**
     * Tahap 2 -> Tahap 3: Simpan pengajuan ke DB dan munculkan proses ACC.
     */
    public function submit()
    {
        $mhs = $this->requireMahasiswa();
        if ($mhs === null) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
            exit();
        }

        $draft = $_SESSION['pengajuan_materi_draft'] ?? null;
        if (!is_array($draft)) {
            $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Data pengajuan tidak ditemukan. Silakan isi form kembali.'];
            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
            exit();
        }

        try {
            $invitedRows = $this->model->submitPengajuan((int) $mhs['id'], $draft);
            unset($_SESSION['pengajuan_materi_draft']);

            if (!empty($invitedRows)) {
                $judulEmail = trim((string) ($draft['judul'] ?? ''));
                if ($judulEmail === '' && !empty($draft['topik_id'])) {
                    $judulEmail = 'Topik Pilihan #' . (int) $draft['topik_id'];
                }
                $mailSummary = $this->sendInvitationEmails($mhs, $judulEmail !== '' ? $judulEmail : '-', $invitedRows);
                $sentCount   = $mailSummary['sent'];
                $failedCount = count($mailSummary['errors']);
                if ($failedCount === 0) {
                    $_SESSION['flash'] = [
                        'type'    => 'success',
                        'message' => 'Pengajuan disimpan. Notifikasi email berhasil dikirim ke ' . $sentCount . ' anggota untuk konfirmasi bergabung.',
                    ];
                } else {
                    $_SESSION['flash'] = [
                        'type'    => 'warning',
                        'message' => 'Pengajuan disimpan (' . $sentCount . ' email terkirim, ' . $failedCount . ' gagal: ' . implode('; ', $mailSummary['errors']) . '). Anggota tetap dapat mengonfirmasi lewat portal.',
                    ];
                }
            } else {
                $_SESSION['flash'] = [
                    'type'    => 'success',
                    'message' => 'Pengajuan materi berhasil dikonfirmasi dan dikirim untuk proses verifikasi (ACC).',
                ];
            }
        } catch (\Throwable $e) {
            $_SESSION['flash'] = [
                'type'    => 'danger',
                'message' => 'Gagal menyimpan pengajuan: ' . $e->getMessage(),
            ];
            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi?step=confirm');
            exit();
        }

        header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
        exit();
    }

    /**
     * Endpoint konfirmasi undangan anggota kelompok (dari tautan email GET atau tombol aplikasi POST).
     * Jika menerima undangan, anggota wajib mengisi sub judul dan 3 dosen pembimbing.
     */
    public function responUndangan()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $akId = (int) ($_POST['anggota_kelompok_id'] ?? 0);
            $aksi = ($_POST['aksi'] ?? '') === 'terima' ? 'terima' : 'tolak';
            $sig  = (string) ($_POST['sig'] ?? '');

            $viaEmailToken = false;
            $targetMahasiswaId = 0;

            if ($sig !== '') {
                $inv = $this->model->getInvitationById($akId);
                if ($inv === null || !hash_equals($this->signInvitation($akId, (int) $inv['mahasiswa_id'], $aksi), $sig)) {
                    http_response_code(400);
                    echo 'Token konfirmasi undangan tidak valid.';
                    return;
                }
                $viaEmailToken = true;
                $targetMahasiswaId = (int) $inv['mahasiswa_id'];
            } else {
                $mhs = $this->requireMahasiswa();
                if ($mhs === null) {
                    return;
                }
                $targetMahasiswaId = (int) $mhs['id'];
            }

            try {
                $memberData = [];
                if ($aksi === 'terima') {
                    $subJudul = trim((string) ($_POST['sub_judul'] ?? ''));
                    $dosenIds = [
                        (int) ($_POST['dosen_1'] ?? 0),
                        (int) ($_POST['dosen_2'] ?? 0),
                        (int) ($_POST['dosen_3'] ?? 0),
                    ];
                    if ($subJudul === '') {
                        throw new \RuntimeException('Sub judul wajib diisi sebelum menerima undangan.');
                    }
                    if ((function_exists('mb_strlen') ? mb_strlen($subJudul, 'UTF-8') : strlen($subJudul)) > 255) {
                        throw new \RuntimeException('Sub judul maksimal 255 karakter.');
                    }
                    if (count(array_filter($dosenIds, static function ($id) {
                        return $id > 0;
                    })) !== 3 || count(array_unique($dosenIds)) < 3) {
                        throw new \RuntimeException('Wajib memilih 3 dosen pembimbing yang berbeda.');
                    }
                    $memberData = [
                        'sub_judul' => $subJudul,
                        'dosen_ids' => $dosenIds,
                    ];
                }

                $statusBaru = $this->model->respondInvitation($akId, $targetMahasiswaId, $aksi, $memberData);
                $_SESSION['flash'] = [
                    'type'    => $statusBaru === 'disetujui' ? 'success' : 'info',
                    'message' => $statusBaru === 'disetujui'
                        ? 'Anda bergabung dalam kelompok dengan sub judul & 3 pilihan dosen pembimbing Anda. Proses bimbingan dan sidang selanjutnya tetap berjalan mandiri.'
                        : 'Anda telah menolak undangan kelompok tersebut.',
                ];
            } catch (\Throwable $e) {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
                if ($viaEmailToken && $aksi === 'terima') {
                    header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi/respon-undangan?' . http_build_query([
                        'id'   => $akId,
                        'aksi' => 'terima',
                        'sig'  => $sig,
                    ]));
                    exit();
                }
            }

            if ($viaEmailToken && empty($_SESSION['user_id'])) {
                header('Location: ' . BASE_URL . '/auth');
            } else {
                header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
            }
            exit();
        }

        // GET dari tautan email
        $akId = (int) ($_GET['id'] ?? 0);
        $aksi = ($_GET['aksi'] ?? '') === 'terima' ? 'terima' : 'tolak';
        $sig  = (string) ($_GET['sig'] ?? '');

        $inv = $this->model->getInvitationById($akId);
        if ($inv === null || !hash_equals($this->signInvitation($akId, (int) $inv['mahasiswa_id'], $aksi), $sig)) {
            http_response_code(400);
            echo 'Tautan konfirmasi undangan tidak valid atau telah kedaluwarsa.';
            return;
        }

        if ($aksi === 'terima' && $inv['status_konfirmasi'] === 'menunggu') {
            $flash = $_SESSION['flash'] ?? null;
            unset($_SESSION['flash']);
            $this->load->view('views/mahasiswa/pengajuanMateri/terima_undangan.php', [
                'slug'       => 'mahasiswa/pengajuan-materi',
                'invitation' => $inv,
                'dosenList'  => $this->model->getDosenList(),
                'sig'        => $sig,
                'flash'      => $flash,
            ]);
            return;
        }

        try {
            $statusBaru = $this->model->respondInvitation($akId, (int) $inv['mahasiswa_id'], $aksi);
            $_SESSION['flash'] = [
                'type'    => $statusBaru === 'disetujui' ? 'success' : 'info',
                'message' => $statusBaru === 'disetujui'
                    ? 'Undangan kelompok sudah diterima sebelumnya.'
                    : 'Undangan kelompok ditolak.',
            ];
        } catch (\Throwable $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        }

        if (!empty($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
        } else {
            header('Location: ' . BASE_URL . '/auth');
        }
        exit();
    }

    private function sendInvitationEmails(array $ketua, $judulUsulan, array $invitedRows)
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base   = (strpos(BASE_URL, 'http') === 0) ? BASE_URL : ($scheme . '://' . $host . BASE_URL);

        $logDir = __DIR__ . '/../../storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        $sent   = 0;
        $errors = [];

        foreach ($invitedRows as $row) {
            $akId  = (int) $row['anggota_kelompok_id'];
            $mhsId = (int) $row['mahasiswa_id'];
            $email = trim((string) ($row['email'] ?? ''));
            if ($email === '') {
                $errors[] = ($row['nama'] ?? 'Anggota') . ' tidak memiliki email';
                continue;
            }

            $sigTerima = $this->signInvitation($akId, $mhsId, 'terima');
            $sigTolak  = $this->signInvitation($akId, $mhsId, 'tolak');

            $urlTerima = $base . '/mahasiswa/pengajuan-materi/respon-undangan?' . http_build_query([
                'id'   => $akId,
                'aksi' => 'terima',
                'sig'  => $sigTerima,
            ]);
            $urlTolak = $base . '/mahasiswa/pengajuan-materi/respon-undangan?' . http_build_query([
                'id'   => $akId,
                'aksi' => 'tolak',
                'sig'  => $sigTolak,
            ]);

            $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
            $subject = 'Undangan Bergabung Kelompok Pendaftaran Skripsi';

            $htmlBody = '
            <div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;border:1px solid #e2e8f0;border-radius:12px;padding:24px;color:#0f172a;">
                <h2 style="color:#004684;margin-top:0;">Undangan Kelompok Pendaftaran</h2>
                <p>Halo <strong>' . $e($row['nama']) . '</strong> (' . $e($row['nim']) . '),</p>
                <p><strong>' . $e($ketua['nama']) . '</strong> (' . $e($ketua['nim']) . ') mengundang Anda untuk bergabung dalam kelompok pendaftaran awal pengajuan materi skripsi:</p>
                <div style="background:#eef5fc;border-left:4px solid #004684;padding:12px 16px;border-radius:6px;margin:16px 0;">
                    <div style="font-size:12px;color:#475569;">Judul Usulan:</div>
                    <div style="font-weight:bold;color:#0f172a;margin-top:4px;">' . $e($judulUsulan) . '</div>
                </div>
                <p style="font-size:13px;color:#475569;">
                    <em>Catatan: Kelompok ini hanya untuk pendaftaran awal; proses bimbingan dan sidang selanjutnya tetap berjalan sendiri-sendiri.</em>
                </p>
                <div style="margin-top:20px;">
                    <a href="' . $e($urlTerima) . '" style="display:inline-block;background:#059669;color:#ffffff;text-decoration:none;padding:10px 20px;border-radius:8px;font-weight:bold;margin-right:8px;">Terima &amp; Gabung</a>
                    <a href="' . $e($urlTolak) . '" style="display:inline-block;background:#dc2626;color:#ffffff;text-decoration:none;padding:10px 20px;border-radius:8px;font-weight:bold;">Tolak Undangan</a>
                </div>
            </div>';

            $textBody = "Halo {$row['nama']} ({$row['nim']}),\r\n\r\n"
                . "{$ketua['nama']} ({$ketua['nim']}) mengundang Anda bergabung dalam kelompok pendaftaran awal:\r\n"
                . "Judul Usulan: {$judulUsulan}\r\n\r\n"
                . "Catatan: Kelompok ini hanya untuk pendaftaran awal; proses bimbingan dan sidang selanjutnya tetap berjalan sendiri-sendiri.\r\n\r\n"
                . "Terima undangan: {$urlTerima}\r\n"
                . "Tolak undangan : {$urlTolak}\r\n";

            $res = MailHelper::sendHtml($email, $subject, $htmlBody, $textBody);
            if ($res['ok']) {
                $sent++;
            } else {
                $errors[] = $email . ': ' . ($res['error'] ?? 'Gagal kirim');
            }

            @file_put_contents(
                $logDir . '/email_undangan.log',
                '[' . date('Y-m-d H:i:s') . "] TO: {$email} | STATUS: " . ($res['ok'] ? 'SENT' : 'FAILED (' . $res['error'] . ')') . " | TERIMA: {$urlTerima} | TOLAK: {$urlTolak}\n",
                FILE_APPEND
            );
        }

        return ['sent' => $sent, 'errors' => $errors];
    }

    private function signInvitation($anggotaKelompokId, $mahasiswaId, $aksi)
    {
        $secret = defined('APP_SECRET') ? APP_SECRET : 'pwl_sidang_invitation_secret_key';
        return hash_hmac('sha256', $anggotaKelompokId . '|' . $mahasiswaId . '|' . $aksi, $secret);
    }

    private function buildAccSteps(array $existing)
    {
        $statusPend = strtolower((string) ($existing['status_pendaftaran'] ?? 'diajukan'));
        $pembimbing = is_array($existing['pembimbing'] ?? null) ? $existing['pembimbing'] : [];
        $hasPembimbing = $pembimbing !== [];
        $hasPembimbingApproval = false;
        foreach ($pembimbing as $assignment) {
            $status = strtolower(trim((string) ($assignment['status'] ?? '')));
            if ($status !== '' && !in_array($status, ['diajukan', 'selesai'], true)) {
                $hasPembimbingApproval = true;
                break;
            }
        }

        // Step 1: Verifikasi Pendaftaran (Komite)
        if ($statusPend === 'diterima') {
            $s1 = ['state' => 'done', 'badge' => 'DISETUJUI'];
        } elseif ($statusPend === 'ditolak') {
            $s1 = ['state' => 'rejected', 'badge' => 'DITOLAK'];
        } elseif ($statusPend === 'menunggu_konfirmasi') {
            $s1 = ['state' => 'active', 'badge' => 'MENUNGGU ANGGOTA'];
        } else {
            $s1 = ['state' => 'active', 'badge' => 'MENUNGGU'];
        }

        // Step 2: Penetapan Dosen Pembimbing oleh Komite
        if ($statusPend === 'diterima' && $hasPembimbing) {
            $s2 = ['state' => 'done', 'badge' => 'DITETAPKAN'];
        } elseif ($statusPend === 'diterima') {
            $s2 = ['state' => 'active', 'badge' => 'MENUNGGU'];
        } else {
            $s2 = ['state' => 'pending', 'badge' => 'MENUNGGU'];
        }

        // Step 3: Persetujuan Dosen Pembimbing
        if ($statusPend === 'diterima' && $hasPembimbingApproval) {
            $s3 = ['state' => 'done', 'badge' => 'DISETUJUI'];
        } else {
            $s3 = [
                'state' => $statusPend === 'diterima' && $hasPembimbing ? 'active' : 'pending',
                'badge' => 'MENUNGGU',
            ];
        }

        return [
            [
                'num'      => 1,
                'title'    => 'Verifikasi Pendaftaran',
                'subtitle' => 'Komite',
                'state'    => $s1['state'],
                'badge'    => $s1['badge'],
            ],
            [
                'num'      => 2,
                'title'    => 'Penetapan Dosen Pembimbing',
                'subtitle' => 'Komite',
                'state'    => $s2['state'],
                'badge'    => $s2['badge'],
            ],
            [
                'num'      => 3,
                'title'    => 'Persetujuan Dosen Pembimbing',
                'subtitle' => 'Dosen Pembimbing',
                'state'    => $s3['state'],
                'badge'    => $s3['badge'],
            ],
        ];
    }

    private function requireMahasiswa()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        if (strtolower((string) ($_SESSION['user_tipe'] ?? '')) !== 'mahasiswa') {
            renderForbidden('Halaman ini hanya dapat diakses oleh mahasiswa.');
        }

        $mhs = $this->model->getMahasiswaByAkunId($akunId);
        if ($mhs === null) {
            renderForbidden('Profil mahasiswa tidak ditemukan atau belum terhubung ke akun.');
        }

        return $mhs;
    }
}
