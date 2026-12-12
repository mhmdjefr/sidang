<?php
// ====================================================================
// MODAL DETAIL, TAMBAH LOGBOOK & KONFIRMASI AJUKAN SEMINAR PROPOSAL
// ====================================================================
$page     = $page ?? ['label' => 'Proposal', 'syarat_label' => 'Seminar Proposal', 'route' => 'bimbingan-proposal'];
$sessions = $sessions ?? [];
$e        = $e ?? static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<!-- ===================== MODAL DETAIL BIMBINGAN PROPOSAL ===================== -->
<?php foreach ($sessions as $session): ?>
    <?php $modalId = 'modalDetailBimbingan-' . $session['uid']; ?>
    <div class="modal fade" id="<?= $e($modalId) ?>" tabindex="-1" aria-labelledby="<?= $e($modalId) ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

                <div class="modal-header px-4 py-3 border-bottom align-items-center bg-white">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rubrik-form-accent"></div>
                        <div>
                            <h5 class="fw-bold mb-0 text-primary" id="<?= $e($modalId) ?>Label">
                                Bimbingan Ke-<?= (int) $session['no'] ?>
                            </h5>
                            <small class="text-secondary">
                                <?= $e($session['tanggal_kartu']) ?> &bull; <?= $e($session['tempat']) ?>
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body bg-light scroll-thin">
                    <div class="d-flex flex-column gap-3">
                        <div class="card border bg-white shadow-sm rounded-3 p-4">
                            <h6 class="fw-bold text-primary mb-3">Tempat dan Waktu</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="bg-light border rounded-3 p-3 h-100">
                                        <div class="fw-bold text-dark"><?= $e($session['tanggal_pendek']) ?></div>
                                        <div class="small text-secondary mt-1"><?= $e($session['waktu']) ?></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="bg-light border rounded-3 p-3 h-100 d-flex align-items-center">
                                        <div class="fw-bold text-dark"><?= $e($session['tempat']) ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card border bg-white shadow-sm rounded-3 p-4">
                            <h6 class="fw-bold text-primary mb-3">Hasil Bimbingan Proposal</h6>

                            <?php if (empty($session['has_logbook'])): ?>
                                <div class="alert alert-info mb-0">
                                    Logbook belum diajukan. Isi logbook setelah sesi bimbingan berlangsung.
                                </div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <div class="small text-secondary mb-1">Uraian Bimbingan &amp; Catatan Diskusi</div>
                                    <div class="bg-light border rounded-3 p-3 small text-dark text-break">
                                        <?= $session['diskusi'] !== '' ? nl2br($e($session['diskusi'])) : '<span class="text-muted">Belum ada uraian bimbingan yang dicatat.</span>' ?>
                                    </div>
                                </div>

                                <div>
                                    <div class="small text-secondary mb-1">Rencana pencapaian</div>
                                    <div class="bg-light border rounded-3 p-3 small text-dark text-break">
                                        <?= $session['rencana'] !== '' ? nl2br($e($session['rencana'])) : '<span class="text-muted">Belum ada rencana pencapaian yang dicatat.</span>' ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (($session['catatan_dosen'] ?? '') !== ''): ?>
                                <div class="mt-3">
                                    <div class="small text-secondary mb-1">Catatan Dosen Pembimbing</div>
                                    <div class="bg-light border rounded-3 p-3 small text-dark text-break">
                                        <?= nl2br($e($session['catatan_dosen'])) ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- ===================== MODAL TAMBAH LOGBOOK BIMBINGAN PROPOSAL ===================== -->
<div class="modal fade" id="modalTambahLogbook" tabindex="-1" aria-labelledby="modalTambahLogbookLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            <div class="modal-header px-4 py-3 border-bottom align-items-center bg-white">
                <div class="d-flex align-items-center gap-3">
                    <div class="rubrik-form-accent"></div>
                    <div>
                        <h5 class="fw-bold mb-0 text-primary" id="modalTambahLogbookLabel">Formulir Tambah Logbook Bimbingan</h5>
                        <small class="text-secondary">Sistem SIDANG TIK PNJ &bull; Catat riwayat konsultasi dan progres bimbingan tugas akhir</small>
                    </div>
                </div>
                <span class="badge bg-primary-subtle text-primary fw-semibold px-3 py-2 rounded-pill">
                    Logbook Proposal
                </span>
            </div>

            <form action="<?= $e(BASE_URL . '/mahasiswa/' . $page['route'] . '/store') ?>" method="POST" class="d-flex flex-column overflow-hidden">
                <input type="hidden" name="action_type" value="logbook">
                <input type="hidden" name="bimbingan_id" id="field-bimbingan-id" value="">

                <div class="modal-body bg-white scroll-thin">
                    <div id="logbook-session-context" class="alert alert-info d-none">
                        Logbook untuk Bimbingan Ke-<strong id="logbook-session-number"></strong> pada <strong id="logbook-session-date"></strong>.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-primary" for="field-tanggal-bimbingan">
                            Tanggal Bimbingan <span class="text-danger">*</span>
                        </label>
                        <div class="row">
                            <div class="col-md-6">
                                <input type="date"
                                       id="field-tanggal-bimbingan"
                                       name="tanggal_bimbingan"
                                       class="form-control form-control-custom"
                                       value="<?= $e(date('Y-m-d')) ?>"
                                       required>
                            </div>
                        </div>
                        <div class="form-text small text-secondary">
                            Format tanggal pelaksanaan bimbingan bersama dosen pembimbing.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-primary" for="field-materi-pembahasan">
                            Uraian Bimbingan &amp; Catatan Diskusi <span class="text-danger">*</span>
                        </label>
                        <textarea id="field-materi-pembahasan"
                                  name="materi_pembahasan"
                                  rows="4"
                                  class="form-control form-control-custom"
                                  placeholder="Tuliskan hasil diskusi, bimbingan, atau catatan revisi dari dosen..."
                                  required></textarea>
                        <div class="form-text small text-secondary">
                            Deskripsikan poin-poin revisi bab, materi metodologi, atau arahan teknis yang didiskusikan.
                        </div>
                    </div>

                    <div>
                        <label class="form-label fw-semibold small text-primary" for="field-capaian">
                            Rencana Pencapaian Berikutnya <span class="text-danger">*</span>
                        </label>
                        <textarea id="field-capaian"
                                  name="capaian"
                                  rows="3"
                                  class="form-control form-control-custom"
                                  placeholder="Tuliskan target atau rencana pencapaian untuk bimbingan selanjutnya..."
                                  required></textarea>
                        <div class="form-text small text-secondary">
                            Tentukan target keluaran (milestone) yang akan diserahkan pada pertemuan mendatang.
                        </div>
                    </div>
                </div>

                <div class="modal-footer px-4 py-3 bg-white border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <small class="text-secondary">
                        <i class="bi bi-clock me-1"></i> Bidang bertanda bintang (<span class="text-danger">*</span>) wajib diisi
                    </small>

                    <div class="d-flex gap-2 ms-auto">
                        <button type="button" class="btn btn-outline-danger px-3" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg me-1"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-sidang px-4">
                            <i class="bi bi-box-arrow-down me-1"></i> Simpan Logbook
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>
</div>

<!-- ===================== MODAL PERBAIKI LOGBOOK REVISI ===================== -->
<div class="modal fade" id="modalPerbaikiLogbook" tabindex="-1" aria-labelledby="modalPerbaikiLogbookLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header px-4 py-3 border-bottom align-items-center bg-white">
                <div class="d-flex align-items-center gap-3">
                    <div class="rubrik-form-accent"></div>
                    <div>
                        <h5 class="fw-bold mb-0 text-primary" id="modalPerbaikiLogbookLabel">Perbaiki Logbook Bimbingan</h5>
                        <small class="text-secondary">Bimbingan Ke-<span id="nomorSesiPerbaikan">-</span> &bull; <?= $e($page['label'] ?? 'Proposal') ?></small>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="<?= $e(BASE_URL . '/mahasiswa/' . $page['route'] . '/store') ?>" method="POST">
                <input type="hidden" name="action_type" value="resubmit">
                <input type="hidden" name="logbook_id" id="logbookIdPerbaikan">
                <div class="modal-body bg-white scroll-thin">
                    <div class="alert alert-warning small mb-3">
                        <div class="fw-semibold mb-1">Catatan Revisi Dosen</div>
                        <div id="catatanDosenPerbaikan"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-primary" for="materiPerbaikan">Uraian Bimbingan &amp; Catatan Diskusi <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-custom" id="materiPerbaikan" name="materi_pembahasan" rows="5" required></textarea>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small text-primary" for="capaianPerbaikan">Rencana Pencapaian Berikutnya <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-custom" id="capaianPerbaikan" name="capaian" rows="4" required></textarea>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3 bg-white border-top">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sidang px-4"><i class="bi bi-arrow-repeat me-1"></i> Ajukan Ulang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('modalTambahLogbook')?.addEventListener('show.bs.modal', function (event) {
    const trigger = event.relatedTarget;
    const bimbinganId = trigger?.dataset.bimbinganId || '';
    const dateField = document.getElementById('field-tanggal-bimbingan');
    const sessionField = document.getElementById('field-bimbingan-id');
    const sessionContext = document.getElementById('logbook-session-context');

    sessionField.value = bimbinganId;
    if (bimbinganId) {
        dateField.value = trigger.dataset.tanggal || dateField.defaultValue;
        dateField.readOnly = true;
        document.getElementById('logbook-session-number').textContent = trigger.dataset.sessionNo || '';
        document.getElementById('logbook-session-date').textContent = dateField.value;
        sessionContext.classList.remove('d-none');
    } else {
        dateField.value = dateField.defaultValue;
        dateField.readOnly = false;
        sessionContext.classList.add('d-none');
    }
});

document.getElementById('modalPerbaikiLogbook')?.addEventListener('show.bs.modal', function (event) {
    const trigger = event.relatedTarget;
    if (!trigger) return;
    document.getElementById('logbookIdPerbaikan').value = trigger.dataset.logbookId || '';
    document.getElementById('nomorSesiPerbaikan').textContent = trigger.dataset.sessionNo || '-';
    document.getElementById('materiPerbaikan').value = trigger.dataset.materi || '';
    document.getElementById('capaianPerbaikan').value = trigger.dataset.capaian || '';
    document.getElementById('catatanDosenPerbaikan').textContent = trigger.dataset.catatan || 'Tidak ada catatan yang tersedia.';
});
</script>

<!-- ===================== MODAL KONFIRMASI AJUKAN SEMINAR PROPOSAL ===================== -->
<div class="modal fade" id="modalKonfirmasiAjukan" tabindex="-1" aria-labelledby="modalKonfirmasiAjukanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
            <form action="<?= $e(BASE_URL . '/mahasiswa/' . $page['route'] . '/store') ?>" method="POST">
                <input type="hidden" name="action_type" value="ajukan">

                <div class="modal-header px-4 py-3 border-0 bg-primary">
                    <h5 class="modal-title fw-semibold text-white mb-0" id="modalKonfirmasiAjukanLabel">Konfirmasi</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body bg-white p-4">
                    <div class="d-flex align-items-start gap-3">
                        <div class="mhs-stat-icon mhs-icon-blue rounded-circle flex-shrink-0">
                            <i class="bi bi-exclamation-triangle fs-5"></i>
                        </div>
                        <div class="flex-grow-1">
                            <p class="fw-medium text-dark mb-1">
                                Apakah Anda yakin ingin mengajukan <strong>Seminar Proposal</strong> kepada dosen pembimbing?
                            </p>
                            <p class="text-muted small mb-0">
                                Pengajuan akan dikirim untuk ditinjau dan disetujui oleh dosen pembimbing Anda.
                            </p>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="submit" class="btn btn-sidang px-4">YA</button>
                        <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">TIDAK</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
