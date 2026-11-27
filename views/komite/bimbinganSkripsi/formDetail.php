<?php
$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$session = is_array($session ?? null) ? $session : [];
$sessionModalId = $sessionModalId ?? ($session['modal_id'] ?? 'detailLogbookSkripsi');
$sessionNumber = (int) ($session['no'] ?? $session['nomor'] ?? 1);
$sessionDate = $session['hari_tanggal'] ?? $session['tanggal_pendek'] ?? $session['tanggal'] ?? '-';
$sessionPlace = trim((string) ($session['tempat'] ?? ''));
$sessionPlace = $sessionPlace !== '' ? $sessionPlace : 'Tempat belum ditentukan';
$sessionStart = trim((string) ($session['jam_mulai'] ?? ''));
$sessionEnd = trim((string) ($session['jam_selesai'] ?? ''));
$sessionTime = $sessionStart !== ''
    ? $sessionStart . ($sessionEnd !== '' ? ' - ' . $sessionEnd : '') . ' WIB'
    : 'Waktu belum ditentukan';
$discussion = trim((string) ($session['ringkasan'] ?? ''));
$achievement = trim((string) ($session['capaian'] ?? ''));
?>

<div class="modal fade" id="<?= $escape($sessionModalId) ?>" tabindex="-1"
     aria-labelledby="<?= $escape($sessionModalId) ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header align-items-start border-bottom">
                <div class="border-start border-4 border-primary ps-2">
                    <h5 class="modal-title fw-bold text-primary" id="<?= $escape($sessionModalId) ?>Label">
                        Bimbingan Ke-<?= $sessionNumber ?>
                    </h5>
                    <p class="small text-secondary mb-0">
                        <?= $escape($sessionDate) ?> &bull; <?= $escape($sessionPlace) ?>
                    </p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body bg-light">
                <section class="bg-white border rounded-3 p-3 mb-3" aria-label="Tempat dan waktu bimbingan">
                    <h6 class="fw-bold text-primary mb-2">Tempat dan Waktu</h6>
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <div class="border rounded-3 bg-light p-2 h-100">
                                <p class="small fw-semibold mb-1"><?= $escape($sessionDate) ?></p>
                                <p class="small text-secondary mb-0"><?= $escape($sessionTime) ?></p>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="border rounded-3 bg-light p-2 h-100 d-flex align-items-center">
                                <p class="small fw-semibold mb-0"><?= $escape($sessionPlace) ?></p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="bg-white border rounded-3 p-3" aria-label="Hasil bimbingan skripsi">
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-2">Hasil Bimbingan Skripsi</h6>

                    <div class="mb-3">
                        <small class="d-block text-secondary mb-1">Uraian Bimbingan &amp; Catatan Diskusi</small>
                        <div class="bg-light border rounded-3 p-2 small">
                            <?= nl2br($escape($discussion !== '' ? $discussion : 'Belum ada uraian bimbingan atau catatan diskusi.')) ?>
                        </div>
                    </div>

                    <div>
                        <small class="d-block text-secondary mb-1">Rencana pencapaian</small>
                        <div class="bg-light border rounded-3 p-2 small">
                            <?= nl2br($escape($achievement !== '' ? $achievement : 'Belum ada rencana pencapaian.')) ?>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>