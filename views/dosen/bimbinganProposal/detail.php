<?php
// ====================================================================
// PENGATURAN HALAMAN INI -- ubah 3 baris pertama sesuai halamanmu
// ====================================================================
$routeSlug   = $routeSlug ?? ($pageConfig['route'] ?? 'bimbingan-proposal');
$slug        = $slug ?? 'dosen/' . $routeSlug;
$modalName   = 'Bimbingan';
$up          = '../..';              // views/dosen/bimbinganProposal/ -> views/

// Pengaturan layout opsional
$menuKey     = $menuKey ?? 'dosen';    // memastikan menu dosen aktif pada sidebar
$breadcrumb  = $breadcrumb ?? 'Detail Logbook'; // level tambahan

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$flash       = $flash ?? null;
if (!empty($message) && empty($flash)) {
    $flash = ['type' => 'success', 'message' => $message];
}

$student       = $student ?? [];
$student['logbook'] = $student['logbook'] ?? [];
$totalSessions = count($student['logbook']);

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

<style>
.bp-detail-page { max-width: 1440px; margin: 0 auto; padding: 10px 4px 24px; }
.bp-detail-title { color: #101820; font-size: 1.45rem; font-weight: 700; margin: 0 0 2px; }
.bp-detail-subtitle { color: #718096; font-size: .82rem; margin: 0 0 17px; }
.bp-profile-card, .bp-session-card { background: #fff; border: 1px solid #e6edf5; border-radius: 9px; box-shadow: 0 1px 5px rgba(15, 23, 42, .04); }
.bp-profile-card { padding: 14px 16px; }
.bp-overline { color: #07508f; font-size: .62rem; font-weight: 700; letter-spacing: .04em; margin-bottom: 5px; }
.bp-profile-heading { align-items: center; display: flex; gap: 9px; }
.bp-avatar { align-items: center; background: #07508f; border-radius: 50%; color: #fff; display: inline-flex; flex: 0 0 30px; font-size: .68rem; height: 30px; justify-content: center; }
.bp-profile-name { color: #18212b; font-size: .76rem; font-weight: 700; margin: 0 0 2px; }
.bp-profile-meta, .bp-profile-team { color: #718096; font-size: .63rem; }
.bp-profile-team { margin-top: 2px; }
.bp-profile-sections { display: grid; gap: 10px 22px; grid-template-columns: repeat(2, minmax(0, 1fr)); margin-top: 12px; }
.bp-profile-field label { color: #718096; display: block; font-size: .61rem; margin-bottom: 2px; }
.bp-profile-field strong { color: #1f2937; display: block; font-size: .71rem; font-weight: 600; }
.bp-profile-field.full { grid-column: 1 / -1; }
.bp-profile-field em { color: #718096; display: block; font-size: .62rem; margin-top: 2px; }
.bp-status-line { align-items: center; display: flex; flex-wrap: wrap; gap: 10px; }
.bp-status-line strong { font-size: .73rem; }
.bp-status-line span { color: #718096; font-size: .67rem; }
.bp-requirement { color: #07966f; font-size: .63rem; font-weight: 700; margin-top: 4px; }
.bp-requirement.pending { color: #b7791f; }
.bp-requirement.danger { color: #ef3340; }
.bp-sessions-heading { align-items: center; color: #07508f; display: flex; justify-content: space-between; margin: 17px 0 9px; }
.bp-sessions-heading h2 { font-size: .95rem; font-weight: 700; margin: 0; }
.bp-sessions-heading span { color: #718096; font-size: .62rem; }
.bp-sessions-heading strong { color: #202a3a; }
.bp-session-card { margin-bottom: 11px; padding: 11px 12px 12px; }
.bp-session-head { align-items: flex-start; border-bottom: 1px solid #edf1f5; display: flex; gap: 9px; justify-content: space-between; padding-bottom: 9px; }
.bp-session-title { align-items: center; display: flex; gap: 8px; }
.bp-session-number { align-items: center; background: #eaf3fb; border-radius: 7px; color: #07508f; display: inline-flex; flex: 0 0 24px; font-size: .67rem; font-weight: 700; height: 24px; justify-content: center; }
.bp-session-title h3 { color: #07508f; font-size: .78rem; font-weight: 700; margin: 0; }
.bp-session-meta { color: #718096; font-size: .62rem; margin-top: 2px; }
.bp-review-badge { border: 1px solid #fed777; border-radius: 7px; color: #b45309; font-size: .6rem; padding: 3px 7px; white-space: nowrap; }
.bp-review-badge.accepted { background: #e8f8ef; border-color: #b9ebca; color: #128344; }
.bp-review-badge.rejected { background: #fff0f0; border-color: #facaca; color: #d32f2f; }
.bp-summary { background: #f8fafc; border: 1px solid #e5edf5; border-radius: 7px; margin-top: 9px; padding: 9px; }
.bp-summary label { color: #718096; display: block; font-size: .6rem; font-weight: 600; margin-bottom: 3px; }
.bp-summary p { color: #202a3a; font-size: .67rem; line-height: 1.45; margin: 0; }
.bp-session-actions { align-items: center; display: flex; justify-content: space-between; margin-top: 9px; }
.bp-action-group { display: flex; gap: 8px; }
.bp-btn-detail, .bp-btn-accept, .bp-btn-reject { border: 0; border-radius: 6px; color: #fff; font-size: .67rem; font-weight: 600; min-width: 74px; padding: 6px 10px; }
.bp-btn-detail { background: #07508f; }
.bp-btn-accept { background: #12a150; }
.bp-btn-reject { background: #e4242b; }
.bp-btn-detail:hover { background: #003d73; }
.bp-btn-accept:hover { background: #0b8540; }
.bp-btn-reject:hover { background: #c91e24; }
.bp-alert { border-radius: 7px; font-size: .75rem; }
.bp-session-modal .modal-content { border: 0; border-radius: 11px; }
.bp-session-modal .modal-header { border: 0; padding: 17px 20px 10px; }
.bp-session-modal .modal-body { padding: 7px 20px 15px; }
.bp-session-modal .modal-footer { border: 0; justify-content: space-between; padding: 0 20px 17px; }
.bp-modal-title { border-left: 4px solid #07508f; color: #07508f; font-size: .96rem; font-weight: 700; line-height: 1.3; padding-left: 9px; }
.bp-modal-subtitle { color: #718096; font-size: .63rem; margin: 2px 0 0 13px; }
.bp-modal-section { border: 1px solid #e7edf4; border-radius: 8px; margin-bottom: 9px; padding: 11px; }
.bp-modal-section h4 { border-bottom: 1px solid #edf1f5; color: #07508f; font-size: .73rem; font-weight: 700; margin: 0 0 8px; padding-bottom: 7px; }
.bp-modal-grid { display: grid; gap: 8px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
.bp-modal-field { background: #f8fafc; border: 1px solid #e5edf5; border-radius: 6px; color: #263445; font-size: .67rem; line-height: 1.5; padding: 8px 9px; }
.bp-modal-field small { color: #718096; display: block; font-size: .6rem; margin-bottom: 3px; }
.bp-modal-field.full { grid-column: 1 / -1; }
@media (max-width: 767.98px) {
    .bp-detail-page { padding-left: 0; padding-right: 0; }
    .bp-profile-sections { grid-template-columns: 1fr; }
    .bp-profile-field.full { grid-column: auto; }
    .bp-session-head { gap: 5px; }
    .bp-session-actions { align-items: flex-start; flex-direction: column; gap: 8px; }
    .bp-action-group { align-self: flex-end; }
    .bp-modal-grid { grid-template-columns: 1fr; }
    .bp-modal-field.full { grid-column: auto; }
}
</style>

    <div class="d-flex flex-column gap-4">

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">
            <main class="bp-detail-page">
    <h1 class="bp-detail-title">Logbook Bimbingan Mahasiswa</h1>
    <p class="bp-detail-subtitle">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>

    <?php if ($message): ?>
        <div class="alert alert-success bp-alert py-2 px-3" role="status"><?= $e($message) ?></div>
    <?php endif; ?>

    <section class="bp-profile-card" aria-label="Informasi mahasiswa">
        <div class="bp-overline">MAHASISWA</div>
        <div class="bp-profile-heading">
            <span class="bp-avatar"><?= $e($student['inisial']) ?></span>
            <div>
                <h2 class="bp-profile-name"><?= $e($student['nama']) ?></h2>
                <div class="bp-profile-meta"><?= $e($student['nim']) ?> · <?= $e($student['prodi']) ?> · <?= $e($student['kelas']) ?></div>
                <?php if ($student['anggota']): ?>
                    <div class="bp-profile-team">+<?= $e(count($student['anggota'])) ?> anggota tim: <?= $e(implode(', ', $student['anggota'])) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="bp-profile-sections">
            <div class="bp-profile-field">
                <div class="bp-overline mb-0">KONTAK</div>
                <div class="bp-modal-grid">
                    <div><label>Email</label><strong><?= $e($student['email']) ?></strong></div>
                    <div><label>No. Telepon / Whatsapp</label><strong><?= $e($student['telepon']) ?></strong></div>
                </div>
            </div>
            <div></div>
            <div class="bp-profile-field full">
                <div class="bp-overline mb-1">JUDUL</div>
                <strong>"<?= $e($student['judul']) ?>"</strong>
                <?php if ($student['subjudul'] !== ''): ?><em><?= $e($student['subjudul']) ?></em><?php endif; ?>
            </div>
            <div class="bp-profile-field full">
                <div class="bp-overline mb-1">STATUS</div>
                <div class="bp-status-line">
                    <strong>Bimbingan <?= $e($bimbinganLabel) ?></strong>
                    <span>(<?= $e($totalSessions) ?> Pertemuan Terlaksana)</span>
                </div>
                <div class="bp-requirement <?= $e($student['status_type'] ?? (strpos($student['status'], 'Belum') === 0 ? 'pending' : 'success')) ?>">
                    <i class="bi bi-circle-fill me-1" style="font-size:.48rem"></i><?= $e($student['status']) ?>
                </div>
            </div>
        </div>
    </section>

    <div class="bp-sessions-heading">
        <h2>Daftar Sesi Bimbingan Mahasiswa</h2>
        <span><strong>Total :</strong> <?= $e($totalSessions) ?> Sesi Tercatat</span>
    </div>

    <?php foreach ($student['logbook'] as $entry): ?>
        <?php
        $statusClass = $entry['status'] === 'Diterima' || $entry['status'] === 'Disetujui'
            ? 'accepted'
            : ($entry['status'] === 'Ditolak' ? 'rejected' : '');
        ?>
        <article class="bp-session-card">
            <div class="bp-session-head">
                <div class="bp-session-title">
                    <span class="bp-session-number"><?= $e($entry['no']) ?></span>
                    <div>
                        <h3>Bimbingan Ke-<?= $e($entry['no']) ?></h3>
                        <div class="bp-session-meta"><i class="bi bi-calendar3 me-1"></i><?= $e($entry['tanggal_pendek']) ?> · <?= $e($entry['tempat']) ?></div>
                    </div>
                </div>
                <span class="bp-review-badge <?= $e($statusClass) ?>"><?= $e($entry['status']) ?></span>
            </div>
            <div class="bp-summary">
                <label>Catatan Perbaikan:</label>
                <p><?= $e($entry['ringkasan']) ?></p>
            </div>
            <div class="bp-session-actions">
                <button type="button" class="bp-btn-detail" data-bs-toggle="modal" data-bs-target="#modalSesi<?= $e($entry['no']) ?>">Detail</button>
                <?php if ($entry['status'] === 'Menunggu Review'): ?>
                    <div class="bp-action-group">
                        <form method="post" action="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>/<?= $e($student['id']) ?>/reject">
                            <input type="hidden" name="session" value="<?= $e($entry['no']) ?>">
                            <button type="submit" class="bp-btn-reject">Tolak</button>
                        </form>
                        <form method="post" action="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>/<?= $e($student['id']) ?>/accept">
                            <input type="hidden" name="session" value="<?= $e($entry['no']) ?>">
                            <button type="submit" class="bp-btn-accept"><i class="bi bi-check-lg me-1"></i>Terima</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </article>

        <div class="modal fade bp-session-modal" id="modalSesi<?= $e($entry['no']) ?>" tabindex="-1" aria-labelledby="modalSesiLabel<?= $e($entry['no']) ?>" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <div class="bp-modal-title" id="modalSesiLabel<?= $e($entry['no']) ?>">Bimbingan Ke-<?= $e($entry['no']) ?></div>
                            <div class="bp-modal-subtitle"><?= $e($entry['tanggal']) ?> · <?= $e($entry['tempat']) ?></div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <section class="bp-modal-section">
                            <h4>Tempat dan Waktu</h4>
                            <div class="bp-modal-grid">
                                <div class="bp-modal-field"><strong><?= $e($entry['tanggal_jadwal'] ?? $entry['tanggal']) ?></strong><br><span class="text-secondary"><?= $e($entry['waktu']) ?></span></div>
                                <div class="bp-modal-field"><strong><?= $e($entry['ruang']) ?></strong></div>
                            </div>
                        </section>
                        <section class="bp-modal-section">
                            <h4>Hasil Bimbingan <?= $e($bimbinganLabel) ?></h4>
                            <div class="bp-modal-grid">
                                <div class="bp-modal-field full"><small>Uraian Bimbingan &amp; Catatan Diskusi</small><?= $e($entry['diskusi']) ?></div>
                                <div class="bp-modal-field full"><small>Rencana pencapaian</small><?= $e($entry['rencana']) ?></div>
                            </div>
                        </section>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-danger btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                        <?php if ($entry['status'] === 'Menunggu Review'): ?>
                            <div class="bp-action-group">
                                <form method="post" action="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>/<?= $e($student['id']) ?>/reject">
                                    <input type="hidden" name="session" value="<?= $e($entry['no']) ?>">
                                    <button type="submit" class="bp-btn-reject">Tolak</button>
                                </form>
                                <form method="post" action="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>/<?= $e($student['id']) ?>/accept">
                                    <input type="hidden" name="session" value="<?= $e($entry['no']) ?>">
                                    <button type="submit" class="bp-btn-accept">Terima</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
            </main>
        </div>
    </div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
