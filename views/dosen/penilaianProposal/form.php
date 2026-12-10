<?php
$slug = $slug ?? 'dosen/penilaian-proposal';
$rows = $rows ?? [];
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>

<?php foreach ($rows as $row): ?>
    <?php $modalId = 'modalDetailProposal-' . (int) $row['id']; ?>
    <div class="modal fade" id="<?= $e($modalId) ?>" tabindex="-1"
         aria-labelledby="<?= $e($modalId . '-label') ?>" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header px-4 py-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rounded-pill" style="width: 6px; height: 32px; background: var(--primary);"></span>
                        <div>
                            <h5 class="modal-title fw-bold text-primary mb-0" id="<?= $e($modalId . '-label') ?>">
                                Data Seminar Proposal
                            </h5>
                            <p class="small text-secondary mb-0">Sistem SIDANG TIK PNJ</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body bg-light scroll-thin">
                    <section class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">Peserta Seminar</h6>
                        <?php if (empty($row['peserta'])): ?>
                            <div class="text-secondary">Data peserta belum tersedia.</div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($row['peserta'] as $index => $peserta): ?>
                                    <div class="border rounded-3 p-3">
                                        <div class="d-flex align-items-center gap-2 mb-3">
                                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-white fw-semibold flex-shrink-0"
                                                  style="width: 2rem; height: 2rem;">
                                                <?= (int) $index + 1 ?>
                                            </span>
                                            <div class="min-w-0">
                                                <div class="fw-semibold"><?= $e($peserta['nama'] ?? '-') ?></div>
                                                <div class="small text-secondary">NIM: <?= $e($peserta['nim'] ?? '-') ?></div>
                                            </div>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <div class="detail-label small fw-semibold mb-1">Program Studi</div>
                                                <div class="detail-value form-detail"><?= $e($peserta['program_studi'] ?? '-') ?></div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="detail-label small fw-semibold mb-1">Kelas</div>
                                                <div class="detail-value form-detail"><?= $e($peserta['kelas'] ?? '-') ?></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">Informasi Pelaksanaan Sempro</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="detail-label small fw-semibold mb-1">Tempat (Tautan Pertemuan)</div>
                                <?php if (!empty($row['lokasi_tautan'])): ?>
                                    <a class="detail-value form-detail d-flex align-items-center justify-content-between gap-2 text-decoration-none"
                                       href="<?= $e($row['lokasi_tautan']) ?>" target="_blank" rel="noopener noreferrer">
                                        <span class="cell-ellipsis"><?= $e($row['lokasi'] ?? '-') ?></span>
                                        <i class="bi bi-box-arrow-up-right text-primary" aria-hidden="true"></i>
                                    </a>
                                <?php else: ?>
                                    <div class="detail-value form-detail"><?= $e($row['lokasi'] ?? 'Tautan belum tersedia') ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-3">
                                <div class="detail-label small fw-semibold mb-1">Tanggal Sidang</div>
                                <div class="detail-value form-detail"><?= $e($row['hari_tanggal'] ?? '-') ?></div>
                            </div>
                            <div class="col-md-3">
                                <div class="detail-label small fw-semibold mb-1">Waktu Sidang</div>
                                <div class="detail-value form-detail"><?= $e($row['waktu'] ?? '-') ?></div>
                            </div>
                        </div>
                    </section>

                    <section class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">Dewan Penguji</h6>
                        <?php if (empty($row['penguji'])): ?>
                            <div class="text-secondary">Data dewan penguji belum tersedia.</div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($row['penguji'] as $penguji): ?>
                                    <div>
                                        <div class="detail-label small fw-semibold mb-1"><?= $e($penguji['label_peran'] ?? 'Penguji') ?></div>
                                        <div class="detail-value form-detail">
                                            <?= $e($penguji['nama'] ?? '-') ?>
                                            <?php if (!empty($penguji['nip'])): ?>
                                                <span class="text-secondary">(NIP: <?= $e($penguji['nip']) ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>

                <div class="modal-footer px-4 py-2 bg-white border-top">
                    <button type="button" class="btn btn-sidang-outline" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>