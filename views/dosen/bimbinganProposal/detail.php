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
$judulLabel  = 'JUDUL ' . strtoupper($bimbinganLabel ?? 'Proposal');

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
$approvedSessions = count(array_filter(
    $student['logbook'],
    static fn($entry) => ($entry['status_raw'] ?? '') === 'disetujui'
));

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

<style>
.bp-detail-page { width:100%; min-width:0; margin:0; padding:10px 4px 24px; color:var(--color-text); font-family:inherit; font-size:14px; }
.bp-profile-card, .bp-session-card { background: #fff; border: 1px solid var(--color-border); border-radius: var(--radius-md); box-shadow: var(--shadow-sm); }
.bp-profile-card { padding: 14px 16px; }
.bp-overline { color: var(--primary); font-size: 12px; font-weight: 700; letter-spacing: .04em; margin-bottom: 5px; }
.bp-profile-heading { align-items: center; display: flex; gap: 9px; }
.bp-avatar { align-items: center; background: var(--primary); border-radius: 8px; color: #fff; display: inline-flex; flex: 0 0 30px; font-size: 12px; height: 30px; justify-content: center; }
.bp-profile-name { color: var(--color-text); font-size: 14px; font-weight: 700; margin: 0 0 2px; }
.bp-profile-meta, .bp-profile-team { color: var(--color-text-desc); font-size: 12px; }
.bp-profile-team { margin-top: 2px; }
.bp-profile-sections { display: grid; gap: 10px 22px; grid-template-columns: repeat(2, minmax(0, 1fr)); margin-top: 12px; }
.bp-profile-field label { color: var(--color-text-desc); display: block; font-size: 12px; margin-bottom: 2px; }
.bp-profile-field strong { color: var(--color-text); display: block; font-size: 14px; font-weight: 600; overflow-wrap:anywhere; }
.bp-profile-field.full { grid-column: 1 / -1; }
.bp-profile-field em { color: var(--color-text-desc); display: block; font-size: 12px; margin-top: 2px; }
.bp-profile-field .bp-modal-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
.bp-profile-field .bp-modal-grid > div { min-width:0; }
.bp-status-line { align-items: center; display: flex; flex-wrap: wrap; gap: 10px; }
.bp-status-line strong { font-size: 14px; }
.bp-status-line span { color: var(--color-text-desc); font-size: 12px; }
.bp-requirement { color: var(--success); font-size: 12px; font-weight: 700; margin-top: 4px; }
.bp-requirement.pending { color: var(--color-text-desc); }
.bp-requirement.danger { color: var(--danger); }
.bp-sessions-heading { align-items: center; color: var(--primary); display: flex; justify-content: space-between; margin: 17px 0 9px; }
.bp-sessions-heading h2 { color: var(--primary); font-size: 18px; font-weight: 700; margin: 0; }
.bp-sessions-heading span { color: var(--color-text-desc); font-size: 12px; }
.bp-sessions-heading strong { color: var(--color-text); }
.bp-session-card { margin-bottom: 11px; padding: 11px 12px 12px; }
.bp-session-head { align-items: flex-start; border-bottom: 1px solid var(--color-secondary); display: flex; gap: 9px; justify-content: space-between; padding-bottom: 9px; }
.bp-session-title { align-items: center; display: flex; gap: 8px; }
.bp-session-number { align-items: center; background: var(--color-secondary); border-radius: 8px; color: var(--primary); display: inline-flex; flex: 0 0 24px; font-size: 12px; font-weight: 700; height: 24px; justify-content: center; }
.bp-session-title h3 { color: var(--primary); font-size: 14px; font-weight: 700; margin: 0; }
.bp-session-meta { color: var(--color-text-desc); font-size: 12px; margin-top: 2px; }
.bp-summary { background: var(--bg-input); border: 1px solid var(--color-border); border-radius: 8px; margin-top: 9px; padding: 9px; }
.bp-summary label { color: var(--color-text-desc); display: block; font-size: 12px; font-weight: 600; margin-bottom: 3px; }
.bp-summary p { color: var(--color-text); font-size: 14px; line-height: 1.45; margin: 0; }
.bp-session-actions { align-items: center; display: flex; justify-content: space-between; margin-top: 9px; }
.bp-action-group { display: flex; gap: 8px; }
.bp-btn-detail, .bp-btn-accept, .bp-btn-revision { border: 0; border-radius: 8px; color: #fff; font-size: 14px; font-weight: 600; min-width: 74px; padding: 6px 10px; }
.bp-btn-detail { background: var(--primary); }
.bp-btn-accept { background: var(--success); }
.bp-btn-revision { background: #d97706; }
.bp-btn-detail:hover { background: var(--primary); }
.bp-btn-accept:hover { background: #047857; }
.bp-btn-revision:hover { background: #b45309; }
.bp-session-modal { font-family:inherit; }
.bp-session-modal .modal-dialog { max-width: min(828px, calc(100vw - 1rem)); }
.bp-session-modal .modal-content { background:#fff; border:1px solid var(--color-border); border-radius:12px; overflow:hidden; }
.bp-session-modal .modal-header,.bp-session-modal .modal-footer { background:#fff; border-color:var(--color-border); color:var(--color-text); }
.bp-session-modal .modal-header { padding: 17px 20px 10px; }
.bp-session-modal .modal-body { background:#fff; color:var(--color-text); padding: 12px 20px 15px; }
.bp-session-modal .btn-close { filter:none; }
.bp-modal-title { border-left: 4px solid var(--primary); color: var(--primary); font-size: 18px; font-weight: 700; line-height: 1.3; padding-left: 9px; }
.bp-modal-subtitle { color: var(--color-text-desc); font-size: 12px; margin: 2px 0 0 13px; }
.bp-modal-section { border: 1px solid var(--color-border); border-radius: 8px; margin-bottom: 9px; padding: 11px; }
.bp-modal-section h4 { border-bottom: 1px solid var(--color-border); color: var(--primary); font-size: 12px; font-weight: 700; margin: 0 0 8px; padding-bottom: 7px; }
.bp-modal-grid { display: grid; gap: 8px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
.bp-modal-field { background: var(--bg-input); border: 1px solid var(--color-border); border-radius: 8px; color: var(--color-text); font-size: 14px; line-height: 1.5; padding: 8px 9px; }
.bp-modal-field small { color: var(--color-text-desc); display: block; font-size: 12px; margin-bottom: 3px; }
.bp-modal-field.full { grid-column: 1 / -1; }
.bp-history-version { background: var(--bg-input); border: 1px solid var(--color-border); border-radius: 8px; margin-top: 8px; padding: 10px; }
.bp-history-version:first-of-type { margin-top: 0; }
.bp-history-version-head { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; justify-content: space-between; margin-bottom: 8px; }
.bp-history-version-head strong { color: var(--color-text); font-size: 13px; }
.bp-history-version-head small { color: var(--color-text-desc); font-size: 12px; }
.bp-empty { background: var(--bg-input); border: 1px dashed var(--color-border); border-radius: 8px; color: var(--color-text-desc); font-size: 14px; padding: 14px; }
@media (max-width: 850px) {
    .bp-detail-page { padding-left: 0; padding-right: 0; }
    .bp-profile-sections { grid-template-columns: 1fr; }
    .bp-profile-field.full { grid-column: auto; }
    .bp-profile-field .bp-modal-grid { grid-template-columns:1fr; }
    .bp-session-head { gap: 5px; }
    .bp-session-actions { align-items: flex-start; flex-direction: column; gap: 8px; }
    .bp-action-group { align-self: flex-end; }
    .bp-modal-grid { grid-template-columns: 1fr; }
    .bp-modal-field.full { grid-column: auto; }
}
</style>

    <div class="d-flex flex-column gap-4">

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">
            <main class="bp-detail-page">
    <div class="d-flex flex-column gap-1 mb-3">
        <h3 class="mb-0 fw-bold">Logbook Bimbingan Mahasiswa</h3>
        <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
    </div>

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
                <div class="bp-overline mb-1"><?= $e($judulLabel) ?></div>
                <?php if ($student['judul'] !== ''): ?>
                    <strong>"<?= $e($student['judul']) ?>"</strong>
                <?php else: ?>
                    <strong>Judul proposal belum tersedia.</strong>
                <?php endif; ?>
                <?php if ($student['subjudul'] !== ''): ?><em><?= $e($student['subjudul']) ?></em><?php endif; ?>
            </div>
            <div class="bp-profile-field full">
                <div class="bp-overline mb-1">STATUS</div>
                <div class="bp-status-line">
                    <strong>Bimbingan <?= $e($bimbinganLabel) ?></strong>
                    <span>(<?= $e($approvedSessions) ?> Pertemuan Terlaksana)</span>
                </div>
                <div class="bp-requirement <?= $e($student['status_type'] ?? (strpos($student['status'], 'Belum') === 0 ? 'pending' : 'success')) ?>">
                    <i class="bi <?= ($student['status_type'] ?? '') === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?> me-1"></i><?= $e($student['status']) ?>
                </div>
            </div>
        </div>
    </section>

    <div class="bp-sessions-heading">
        <h2>Daftar Sesi Bimbingan Mahasiswa</h2>
        <span><strong>Total :</strong> <?= $e($totalSessions) ?> Sesi Tercatat</span>
    </div>

    <?php if (!$student['logbook']): ?>
        <div class="bp-empty">
            Belum ada logbook <?= $e(strtolower($bimbinganLabel)) ?> yang diajukan mahasiswa ini.
            Pengajuan sesi bimbingan dapat dilihat pada menu Jadwal Pembimbing. Logbook akan tampil di sini setelah mahasiswa mengisi dan mengajukannya setelah sesi berlangsung.
        </div>
    <?php endif; ?>

    <?php foreach ($student['logbook'] as $entry): ?>
        <?php
        $statusClass = $entry['status'] === 'Diterima' || $entry['status'] === 'Disetujui'
            ? 'badge-aktif'
            : (($entry['status_raw'] ?? '') === 'revisi'
                ? 'badge-terjadwal'
                : (($entry['status_raw'] ?? '') === 'ditolak' ? 'badge-nonaktif' : 'badge-berjalan'));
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
                <span class="badge rounded-pill fw-semibold <?= $e($statusClass) ?>"><?= $e($entry['status']) ?></span>
            </div>
            <div class="bp-summary">
                <label>Ringkasan Logbook:</label>
                <p><?= $e($entry['ringkasan']) ?></p>
            </div>
            <?php if (($entry['status_raw'] ?? '') === 'revisi' && trim((string) ($entry['catatan_dosen'] ?? '')) !== ''): ?>
                <div class="bp-summary">
                    <label>Catatan Revisi:</label>
                    <p><?= nl2br($e($entry['catatan_dosen'])) ?></p>
                </div>
            <?php endif; ?>
            <div class="bp-session-actions">
                <button type="button" class="bp-btn-detail" data-bs-toggle="modal" data-bs-target="#modalSesi<?= $e($entry['no']) ?>">Detail</button>
                <?php if (($entry['status_raw'] ?? '') === 'menunggu'): ?>
                    <div class="bp-action-group">
                        <button type="button" class="bp-btn-revision" data-bs-toggle="modal" data-bs-target="#modalCatatanRevisi<?= (int) $entry['id'] ?>">Catatan Revisi</button>
                        <form method="post" action="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>/<?= $e($student['id']) ?>/accept">
                            <input type="hidden" name="logbook_id" value="<?= (int) $entry['id'] ?>">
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
                            <h4>Hasil Bimbingan <?= $e($bimbinganLabel) ?> · Versi <?= $e($entry['versi']) ?> (Terbaru)</h4>
                            <div class="bp-modal-subtitle mb-2">Diajukan <?= $e($entry['waktu_versi']) ?></div>
                            <div class="bp-modal-grid">
                                <div class="bp-modal-field full"><small>Uraian Bimbingan &amp; Catatan Diskusi</small><?= $e($entry['diskusi']) ?></div>
                                <div class="bp-modal-field full"><small>Rencana pencapaian</small><?= $e($entry['rencana'] ?: '-') ?></div>
                                <?php if ($entry['catatan_dosen'] !== ''): ?>
                                    <div class="bp-modal-field full"><small>Catatan dosen</small><?= nl2br($e($entry['catatan_dosen'])) ?></div>
                                <?php endif; ?>
                            </div>
                        </section>
                        <?php if (!empty($entry['riwayat'])): ?>
                            <section class="bp-modal-section">
                                <h4>Riwayat Pengajuan dan Revisi</h4>
                                <?php foreach ($entry['riwayat'] as $version): ?>
                                    <div class="bp-history-version">
                                        <div class="bp-history-version-head">
                                            <strong>Versi <?= $e($version['versi']) ?> · <?= $e($version['status']) ?></strong>
                                            <small>Diajukan <?= $e($version['waktu']) ?></small>
                                        </div>
                                        <div class="bp-modal-grid">
                                            <div class="bp-modal-field full"><small>Uraian Bimbingan &amp; Catatan Diskusi</small><?= nl2br($e($version['diskusi'])) ?></div>
                                            <div class="bp-modal-field full"><small>Rencana pencapaian</small><?= nl2br($e($version['rencana'] ?: '-')) ?></div>
                                            <?php if ($version['catatan_dosen'] !== ''): ?>
                                                <div class="bp-modal-field full">
                                                    <small>Catatan dosen<?= $version['waktu_review'] !== '' ? ' · Ditinjau ' . $e($version['waktu_review']) : '' ?></small>
                                                    <?= nl2br($e($version['catatan_dosen'])) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </section>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-primary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                        <?php if (($entry['status_raw'] ?? '') === 'menunggu'): ?>
                            <div class="bp-action-group">
                                <button type="button" class="bp-btn-revision" data-bs-toggle="modal" data-bs-target="#modalCatatanRevisi<?= (int) $entry['id'] ?>">Catatan Revisi</button>
                                <form method="post" action="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>/<?= $e($student['id']) ?>/accept">
                                    <input type="hidden" name="logbook_id" value="<?= (int) $entry['id'] ?>">
                                    <button type="submit" class="bp-btn-accept">Terima</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade bp-session-modal" id="modalCatatanRevisi<?= (int) $entry['id'] ?>" tabindex="-1" aria-labelledby="modalCatatanRevisiLabel<?= (int) $entry['id'] ?>" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="post" action="<?= $e(BASE_URL) ?>/dosen/<?= $e($routeSlug) ?>/<?= (int) $student['id'] ?>/revision">
                        <input type="hidden" name="logbook_id" value="<?= (int) $entry['id'] ?>">
                        <div class="modal-header">
                            <div>
                                <div class="bp-modal-title" id="modalCatatanRevisiLabel<?= (int) $entry['id'] ?>">Catatan Revisi</div>
                                <div class="bp-modal-subtitle">Bimbingan Ke-<?= $e($entry['no']) ?> · <?= $e($student['nama']) ?></div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label fw-semibold small text-primary" for="catatanRevisi<?= (int) $entry['id'] ?>">Catatan untuk mahasiswa <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="catatanRevisi<?= (int) $entry['id'] ?>" name="catatan" rows="5" required></textarea>
                            <div class="form-text">Mahasiswa dapat memperbaiki isi logbook yang sama dan mengajukannya kembali.</div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-warning btn-sm px-3">Kirim Catatan Revisi</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
            </main>
        </div>
    </div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
