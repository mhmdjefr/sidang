<?php
// views/komite/topikDosen/form.php
// Modal Detail (hanya baca): PHP membuat satu modal untuk setiap baris usulan topik.
// Tombol "Lihat" di index.php membuka modal baris itu lewat data-bs-target="#<awalan>-<id>".

$modalId       = $modalFormId ?? ($modalId ?? 'modalFormTopikDosen');
$slug          = $slug ?? 'komite/topik-dosen';
$proposals     = $proposals ?? ($rows ?? []);
$formatTanggal = $formatTanggal ?? fn($d) => $d ?: '-';

$show = fn($v) => ($v === null || $v === '') ? '-' : htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<?php foreach ($proposals as $item): ?>
    <?php
    $mid         = $modalId . '-' . $item['id'];
    $topicStatus = $item['topik_status'] ?? 'diajukan';
    $titles      = $item['titles'] ?? [];
    ?>

    <!-- Modal Bootstrap: Detail Usulan Topik Dosen -->
    <div class="modal fade" id="<?= htmlspecialchars($mid) ?>" tabindex="-1" aria-labelledby="<?= htmlspecialchars($mid) ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

                <!-- HEADER MODAL -->
                <div class="modal-header px-4 py-3 border-bottom align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                        <div>
                            <h5 class="fw-bold mb-0" id="<?= htmlspecialchars($mid) ?>Label" style="color: var(--primary);">Detail Usulan Topik Dosen</h5>
                            <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Informasi Usulan Topik &amp; Judul</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- BODY MODAL -->
                <div class="modal-body bg-light scroll-thin">

                    <!-- ---------- Informasi Usulan Topik ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Informasi Usulan Topik</h6>

                        <div class="d-flex flex-column gap-3">
                            <div>
                                <div class="form-label fw-semibold small">Nama Dosen</div>
                                <div class="rounded-2 border bg-light px-3 py-2 fw-semibold">
                                    <?= $show($item['dosen_nama'] ?? '') ?>
                                </div>
                            </div>

                            <div>
                                <div class="form-label fw-semibold small">Nama Topik</div>
                                <div class="rounded-2 border bg-light px-3 py-2 fw-semibold">
                                    <?= $show($item['nama_topik'] ?? '') ?>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-label fw-semibold small">Status Topik</div>
                                    <div class="rounded-2 border bg-light px-3 py-2">
                                        <?php if ($topicStatus === 'disetujui'): ?>
                                            <span class="badge rounded-pill badge-aktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Disetujui</span>
                                        <?php elseif ($topicStatus === 'ditolak'): ?>
                                            <span class="badge rounded-pill badge-nonaktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Ditolak</span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill fw-semibold d-inline-flex align-items-center gap-1"
                                                  style="background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; font-size: 0.75rem; padding: 0.35em 0.85em;">
                                                <i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Diajukan
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-label fw-semibold small">Tanggal Pengajuan</div>
                                    <div class="d-flex justify-content-between align-items-center rounded-2 border bg-light px-3 py-2">
                                        <span><?= htmlspecialchars($formatTanggal($item['created_at'] ?? null)) ?></span>
                                        <i class="bi bi-calendar3 text-muted"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ---------- Daftar Pengajuan Judul ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4">
                        <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                            <h6 class="fw-bold mb-0" style="color: var(--primary);">Daftar Pengajuan Judul</h6>
                            <span class="badge rounded-1 fw-semibold" style="background: var(--color-secondary); color: var(--primary);">
                                <?= count($titles) ?> Judul
                            </span>
                        </div>

                        <?php if (empty($titles)): ?>
                            <div class="text-muted small">Tidak ada pengajuan judul.</div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($titles as $i => $t): ?>
                                    <?php
                                    $tStatus = $t['status'] ?? 'diajukan';
                                    $tLabel  = $topicStatus === 'ditolak' ? 'Topik ditolak' : ucfirst($tStatus);
                                    ?>
                                    <div class="d-flex align-items-center justify-content-between gap-3 rounded-2 border bg-light px-3 py-2">
                                        <div class="d-flex align-items-center gap-3 min-w-0">
                                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0"
                                                  style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);"><?= $i + 1 ?></span>
                                            <span class="fw-semibold"><?= $show($t['judul'] ?? '') ?></span>
                                        </div>
                                        <?php if ($topicStatus !== 'ditolak' && $tStatus === 'disetujui'): ?>
                                            <span class="badge rounded-pill badge-aktif fw-semibold flex-shrink-0"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Disetujui</span>
                                        <?php elseif ($topicStatus === 'ditolak' || $tStatus === 'ditolak' || $tStatus === 'dihilangkan'): ?>
                                            <span class="badge rounded-pill badge-nonaktif fw-semibold flex-shrink-0"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> <?= htmlspecialchars($tLabel) ?></span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill fw-semibold d-inline-flex align-items-center gap-1 flex-shrink-0"
                                                  style="background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; font-size: 0.75rem; padding: 0.35em 0.85em;">
                                                <i class="bi bi-circle-fill" style="font-size: .5rem;"></i> <?= htmlspecialchars($tLabel) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

                <!-- FOOTER MODAL -->
                <div class="modal-footer px-4 py-2 bg-white border-top">
                    <button type="button" class="btn btn-sidang-outline btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
