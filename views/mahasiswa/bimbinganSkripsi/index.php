<?php
// ====================================================================
// PENGATURAN HALAMAN BIMBINGAN SKRIPSI (MAHASISWA)
// ====================================================================
$up = '../..';
$page = $page ?? [
    'title' => 'Logbook Bimbingan Skripsi',
    'label' => 'Skripsi',
    'syarat_label' => 'Sidang Skripsi',
    'ajukan_label' => 'Ajukan Sidang',
    'list_title' => 'Daftar Sesi Bimbingan Mahasiswa',
    'route' => 'bimbingan-skripsi',
    'tahap' => 'skripsi',
];
$slug             = $slug ?? 'mahasiswa/bimbingan-skripsi';
$menuKey          = $menuKey ?? 'mahasiswa';
$advisor          = $advisor ?? null;
$availableSlots   = $availableSlots ?? [];
$sessions         = $sessions ?? [];
$persetujuan      = $persetujuan ?? null;
$completedCount   = (int) ($completedCount ?? 0);
$minimalBimbingan = (int) ($minimalBimbingan ?? 10);
$stageBlockReason = $stageBlockReason ?? null;
$flash            = $flash ?? null;

$syaratLabel       = $page['syarat_label'] ?? 'Sidang Skripsi';
$ajukanLabel       = $page['ajukan_label'] ?? 'Ajukan Sidang';
$listTitle         = $page['list_title'] ?? 'Daftar Sesi Bimbingan Mahasiswa';
$canManageSkripsi  = ($stageBlockReason === null);
$memenuhiSyarat    = $canManageSkripsi && ($completedCount >= $minimalBimbingan);
$sisaPertemuan     = max(0, $minimalBimbingan - $completedCount);
$persetujuanStatus = strtolower((string) ($persetujuan['status'] ?? ''));

$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$truncate = static function ($text, $limit = 110) {
    $text = trim((string) $text);
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit)) . '...';
};

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold"><?= $e($page['title']) ?></h3>
            <p class="small m-0 text-secondary">Agenda Sidang Skripsi, Seminar Proposal, dan Konsultasi Bimbingan Dosen</p>
        </div>

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= $e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">

            <?php if (!$canManageSkripsi): ?>
                <div class="alert alert-warning d-flex align-items-start gap-2 mb-0" role="alert">
                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                    <div class="small"><?= $e($stageBlockReason) ?></div>
                </div>
            <?php endif; ?>

            <!-- ===================== CARD 1: DOSEN PEMBIMBING & KONTAK ===================== -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="small fw-bold text-uppercase text-primary mb-3">Dosen Pembimbing</div>

                    <?php if (!$advisor): ?>
                        <p class="text-muted small mb-0">Dosen pembimbing aktif belum ditetapkan untuk Anda.</p>
                    <?php else: ?>
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <span class="mhs-avatar rounded-circle text-white d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0">
                                <?= $e($advisor['inisial'] ?? 'DP') ?>
                            </span>
                            <div>
                                <div class="fw-bold text-dark fs-6"><?= $e($advisor['nama'] ?? '-') ?></div>
                                <div class="small text-secondary"><?= $e($advisor['nip'] ?? '-') ?></div>
                            </div>
                        </div>

                        <div class="small fw-bold text-uppercase text-primary mb-2">Kontak</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="small text-secondary">Email</div>
                                <div class="fw-semibold text-dark text-break"><?= $e($advisor['email'] ?? '-') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-secondary">No. Telepon / Whatsapp</div>
                                <div class="fw-semibold text-dark"><?= $e($advisor['telepon'] ?? '-') ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ===================== CARD 2: STATUS & TOMBOL AJUKAN SIDANG ===================== -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <div class="small fw-bold text-uppercase text-primary mb-2">Status</div>
                        <?php if ($memenuhiSyarat): ?>
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="d-inline-flex align-items-center gap-2 text-success fw-semibold small">
                                    <span class="mhs-dot mhs-dot-sidang"></span>
                                    <span>Memenuhi Syarat <?= $e($syaratLabel) ?></span>
                                </span>
                                <?php if ($persetujuanStatus === 'menunggu'): ?>
                                    <span class="badge badge-terjadwal fw-semibold px-2 py-1 rounded-pill">Menunggu Persetujuan</span>
                                <?php elseif ($persetujuanStatus === 'disetujui'): ?>
                                    <span class="badge badge-selesai">Disetujui Pembimbing</span>
                                <?php elseif ($persetujuanStatus === 'ditolak'): ?>
                                    <span class="badge badge-nonaktif">Pengajuan Ditolak</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($persetujuanStatus === 'ditolak' && trim((string) ($persetujuan['catatan'] ?? '')) !== ''): ?>
                                <div class="small text-danger mt-1">
                                    Catatan penolakan: <?= $e($persetujuan['catatan']) ?>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="d-flex align-items-center gap-2 text-danger fw-semibold small">
                                <span class="mhs-dot mhs-dot-deadline"></span>
                                <?php if (!$canManageSkripsi): ?>
                                    <span>Menunggu Kelulusan &amp; Penyelesaian Revisi Seminar Proposal</span>
                                <?php else: ?>
                                    <span><?= $sisaPertemuan ?> Pertemuan Tersisa Untuk Memenuhi Syarat <?= $e($syaratLabel) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <?php if (!$memenuhiSyarat || !$advisor): ?>
                            <button type="button" class="btn btn-secondary px-4 py-2 fw-semibold" disabled>
                                <?= $e($ajukanLabel) ?>
                            </button>
                        <?php elseif ($persetujuanStatus === 'menunggu'): ?>
                            <button type="button" class="btn btn-secondary px-4 py-2 fw-semibold" disabled>
                                Menunggu Persetujuan
                            </button>
                        <?php elseif ($persetujuanStatus === 'disetujui'): ?>
                            <button type="button" class="btn btn-secondary px-4 py-2 fw-semibold" disabled>
                                Sudah Disetujui
                            </button>
                        <?php else: ?>
                            <button type="button"
                                    class="btn btn-sidang px-4 py-2 fw-semibold"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalKonfirmasiAjukan">
                                <?= $e($ajukanLabel) ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ===================== CARD 3: KETERSEDIAAN JADWAL BIMBINGAN ===================== -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="small fw-bold text-uppercase text-primary mb-3">Ketersediaan Jadwal Bimbingan</div>

                    <?php if (!$canManageSkripsi): ?>
                        <div class="bg-light border rounded-3 p-4 text-center text-muted small">
                            <?= $e($stageBlockReason) ?>
                        </div>
                    <?php elseif (empty($availableSlots)): ?>
                        <div class="bg-light border rounded-3 p-4 text-center text-muted small">
                            Belum ada jadwal bimbingan tersedia dari dosen pembimbing aktif saat ini.
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($availableSlots as $slot): ?>
                                <?php $sisaKuota = max(0, (int) $slot['kuota'] - (int) $slot['jumlah_terisi']); ?>
                                <div class="border rounded-3 p-3 bg-white d-flex justify-content-between align-items-center flex-wrap gap-3">
                                    <div>
                                        <div class="fw-bold text-dark mb-1"><?= $e($slot['tanggal_lengkap'] ?? $slot['tanggal']) ?></div>
                                        <div class="small text-secondary"><?= $e($slot['waktu_range'] ?? ($slot['jam_mulai'] . ' s.d ' . $slot['jam_selesai'] . ' WIB')) ?></div>
                                        <div class="small text-secondary">
                                            <?= $e($slot['tempat'] ?: 'Lokasi belum ditentukan') ?>
                                            &bull; Sisa kuota <?= $sisaKuota ?> dari <?= (int) $slot['kuota'] ?>
                                        </div>
                                    </div>
                                    <form method="POST" action="<?= $e(BASE_URL . '/mahasiswa/' . $page['route'] . '/store') ?>" class="mb-0">
                                        <input type="hidden" name="action_type" value="booking">
                                        <input type="hidden" name="jadwal_id" value="<?= (int) $slot['id'] ?>">
                                        <button type="submit" class="btn btn-sidang px-4 py-2 fw-semibold">
                                            Ajukan Bimbingan
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ===================== TOMBOL TAMBAH LOGBOOK ===================== -->
            <div class="d-flex justify-content-end">
                <button type="button"
                        class="btn text-white px-3 py-2 d-inline-flex align-items-center gap-2 fw-semibold"
                        style="background-color: var(--color-tertiary); border-color: var(--color-tertiary);"
                        data-bs-toggle="modal"
                        data-bs-target="#modalTambahLogbook"
                        <?= (!$advisor || !$canManageSkripsi) ? 'disabled' : '' ?>>
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Logbook di Luar Jadwal</span>
                </button>
            </div>

            <!-- ===================== DAFTAR SESI BIMBINGAN SKRIPSI ===================== -->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="fw-bold text-primary mb-0"><?= $e($listTitle) ?></h5>
                <small class="text-secondary">
                    Total : <strong class="text-dark"><?= count($sessions) ?> Sesi Tercatat</strong>
                </small>
            </div>

            <?php if (empty($sessions)): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-5 text-center text-muted">
                        <i class="bi bi-journal-text fs-1"></i>
                        <p class="mt-3 mb-0 small">Belum ada sesi bimbingan skripsi yang tercatat.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($sessions as $session): ?>
                        <?php
                        $statusRaw = $session['status_raw'] ?? 'menunggu';
                        $preview   = $truncate($session['ringkasan'] ?? '', 110);
                        ?>
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                                    <div class="d-flex align-items-start gap-3">
                                        <span class="mhs-stat-icon mhs-icon-blue fw-bold flex-shrink-0">
                                            <?= (int) $session['no'] ?>
                                        </span>
                                        <div>
                                            <h6 class="fw-bold text-primary mb-1">Bimbingan Ke-<?= (int) $session['no'] ?></h6>
                                            <div class="small text-secondary">
                                                <i class="bi bi-calendar3 me-1"></i><?= $e($session['tanggal_kartu']) ?> &bull; <?= $e($session['tempat']) ?>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if ($statusRaw === 'menunggu'): ?>
                                        <span class="badge badge-terjadwal fw-semibold px-3 py-2 rounded-2">Menunggu Review</span>
                                    <?php elseif ($statusRaw === 'dijadwalkan' || $statusRaw === 'terjadwal'): ?>
                                        <span class="badge badge-terjadwal fw-semibold px-3 py-2 rounded-2">Terjadwal</span>
                                    <?php elseif ($statusRaw === 'logbook_belum_diisi'): ?>
                                        <span class="badge bg-secondary-subtle text-secondary fw-semibold px-3 py-2 rounded-2">Logbook Belum Diisi</span>
                                    <?php elseif ($statusRaw === 'revisi'): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold px-3 py-2 rounded-2">Perlu Perbaikan</span>
                                    <?php elseif ($statusRaw === 'ditolak'): ?>
                                        <span class="badge badge-nonaktif fw-semibold">Ditolak</span>
                                    <?php endif; ?>
                                </div>

                                <div class="bg-light border rounded-3 p-3 mb-3">
                                    <div class="small text-secondary mb-1"><?= !empty($session['has_logbook']) ? 'Ringkasan Logbook:' : 'Status Sesi:' ?></div>
                                    <div class="small text-dark"><?= $e($preview) ?></div>
                                </div>

                                <?php if ($statusRaw === 'revisi'): ?>
                                    <div class="alert alert-warning py-2 px-3 mb-3">
                                        <div class="small fw-semibold mb-1">Catatan Revisi Dosen</div>
                                        <div class="small"><?= trim((string) ($session['catatan_dosen'] ?? '')) !== '' ? nl2br($e($session['catatan_dosen'])) : 'Belum ada catatan revisi dari dosen.' ?></div>
                                    </div>
                                <?php endif; ?>

                                <div class="d-flex justify-content-end gap-2 flex-wrap">
                                    <?php if ($canManageSkripsi && empty($session['has_logbook'])): ?>
                                        <button type="button"
                                                class="btn btn-success px-4"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalTambahLogbook"
                                                data-bimbingan-id="<?= (int) $session['bimbingan_id'] ?>"
                                                data-tanggal="<?= $e($session['tanggal_jadwal']) ?>"
                                                data-session-no="<?= (int) $session['no'] ?>">
                                            Isi Logbook
                                        </button>
                                    <?php endif; ?>
                                    <button type="button"
                                            class="btn btn-sidang px-4"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalDetailBimbingan-<?= $e($session['uid']) ?>">
                                        Detail
                                    </button>
                                    <?php if ($statusRaw === 'revisi' && !empty($session['has_logbook']) && !empty($session['logbook_id'])): ?>
                                        <button type="button"
                                                class="btn btn-warning px-4"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalPerbaikiLogbook"
                                                data-logbook-id="<?= (int) $session['logbook_id'] ?>"
                                                data-session-no="<?= (int) $session['no'] ?>"
                                                data-materi="<?= $e($session['diskusi'] ?? '') ?>"
                                                data-capaian="<?= $e($session['rencana'] ?? '') ?>"
                                                data-catatan="<?= $e($session['catatan_dosen'] ?? '') ?>">
                                            Perbaiki &amp; Ajukan Ulang
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
