<?php
// views/dosen/pengajuanSidangSkripsi/form.php
// Modal Detail Pengajuan Sidang Skripsi (hanya baca) + Modal Konfirmasi Terima & Tolak.

$modalId = $modalFormId ?? 'modalFormPengajuanSidangSkripsi';
$slug    = $slug ?? 'dosen/pengajuan-sidang-skripsi';
$rows    = $rows ?? [];

$show = fn($v) => ($v === null || $v === '') ? '-' : htmlspecialchars((string) $v);
$formatDate = static fn($value) => $value
    ? date('d/m/Y', strtotime((string) $value))
    : 'menunggu finalisasi proposal';
?>

<?php foreach ($rows as $item): ?>
    <?php $mid = $modalId . '-' . $item['id']; ?>

    <!-- Modal Detail Data Mahasiswa Bimbingan -->
    <div class="modal fade" id="<?= htmlspecialchars($mid) ?>" tabindex="-1" aria-labelledby="<?= htmlspecialchars($mid) ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

                <!-- HEADER MODAL -->
                <div class="modal-header px-4 py-3 border-bottom align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                        <div>
                            <h5 class="fw-bold mb-0" id="<?= htmlspecialchars($mid) ?>Label" style="color: var(--primary);">Data Mahasiswa Bimbingan</h5>
                            <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Informasi Skripsi Mahasiswa</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- BODY MODAL -->
                <div class="modal-body bg-light scroll-thin p-4">

                    <!-- ---------- Informasi Mahasiswa ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Informasi Mahasiswa</h6>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-label fw-semibold small">Nama</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['nama'] ?? '') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label fw-semibold small">NIM</div>
                                <div class="rounded-2 border bg-light px-3 py-2 fw-semibold"><?= $show($item['nim'] ?? '') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label fw-semibold small">Program Studi</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['prodi'] ?? '') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label fw-semibold small">Kelas</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['kelas'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- ---------- Status Bimbingan ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Status Bimbingan</h6>

                        <div class="rounded-2 border bg-light px-3 py-2 d-flex justify-content-between align-items-center gap-2">
                            <span class="fw-semibold">Bimbingan Skripsi</span>
                            <span class="text-muted"><?= (int) ($item['total_bimbingan'] ?? 0) ?> Pertemuan Terlaksana</span>
                        </div>
                        <div class="rounded-2 border bg-light px-3 py-2 mt-2 d-flex justify-content-between align-items-center gap-2">
                            <span class="fw-semibold">Pengajuan sidang dibuka</span>
                            <span class="text-muted"><?= htmlspecialchars($formatDate($item['tanggal_layak_skripsi'] ?? null)) ?></span>
                        </div>

                        <?php if (!empty($item['catatan'])): ?>
                            <div class="mt-3">
                                <div class="form-label fw-semibold small">Catatan Penolakan</div>
                                <div class="rounded-2 border bg-light px-3 py-2 text-danger small"><?= $show($item['catatan']) ?></div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- ---------- Topik & Judul Skripsi ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Topik &amp; Judul Skripsi</h6>

                        <div class="d-flex flex-column gap-3">
                            <div>
                                <div class="form-label fw-semibold small">Topik / Judul</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['judul'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label fw-semibold small">Sub Judul</div>
                                <div class="rounded-2 border bg-light px-3 py-2 fw-semibold"><?= $show($item['sub_judul'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label fw-semibold small">Abstrak Ringkas</div>
                                <div class="rounded-2 border bg-light px-3 py-2 small" style="line-height: 1.7;"><?= $show($item['abstrak'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label fw-semibold small">Studi Kasus</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['studi_kasus'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- FOOTER MODAL -->
                <div class="modal-footer px-4 py-2 bg-white border-top d-flex justify-content-between align-items-center">
                    <button type="button" class="btn px-4" data-bs-dismiss="modal" style="background-color: var(--danger); color: white;">
                        Tutup
                    </button>

                    <?php if (($item['status'] ?? 'menunggu') === 'menunggu'): ?>
                        <div class="d-flex gap-2">
                            <?php if (empty($item['layak_diterima'])): ?>
                                <span class="text-warning-emphasis small align-self-center">
                                    Belum dapat diterima
                                </span>
                            <?php else: ?>
                                <button type="button" class="btn px-3 js-detail-action"
                                        style="color: #fff; background-color: var(--success); border-color: var(--success);"
                                        data-action="accept"
                                        data-detail-modal="#<?= htmlspecialchars($mid) ?>"
                                        data-id="<?= htmlspecialchars($item['id']) ?>"
                                        data-nama="<?= htmlspecialchars($item['nama'] ?? '') ?>"
                                        data-nim="<?= htmlspecialchars($item['nim'] ?? '') ?>">
                                    Terima
                                </button>
                            <?php endif; ?>
                            <button type="button" class="btn px-3 js-detail-action"
                                    style="color: #fff; background-color: var(--danger); border-color: var(--danger);"
                                    data-action="reject"
                                    data-detail-modal="#<?= htmlspecialchars($mid) ?>"
                                    data-id="<?= htmlspecialchars($item['id']) ?>"
                                    data-nama="<?= htmlspecialchars($item['nama'] ?? '') ?>"
                                    data-nim="<?= htmlspecialchars($item['nim'] ?? '') ?>">
                                Tolak
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Modal Konfirmasi Terima Pengajuan Sidang Skripsi -->
<div class="modal fade" id="modalTerimaPengajuan" tabindex="-1" aria-labelledby="modalTerimaPengajuanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
            <form id="formTerimaPengajuan" action="" method="POST">
                <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                    <h5 class="modal-title fw-semibold text-white mb-0" id="modalTerimaPengajuanLabel">Konfirmasi</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body bg-white p-4">
                    <div class="d-flex align-items-start gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                             style="width: 48px; height: 48px; background-color: var(--color-secondary); color: var(--primary);">
                            <i class="bi bi-exclamation-triangle fs-4"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <p class="fw-medium text-dark mb-1">
                                Apakah Anda yakin ingin menyetujui pengajuan sidang skripsi <span id="terimaNamaMahasiswa" class="fw-semibold">mahasiswa</span> (<span id="terimaNimMahasiswa">NIM: -</span>)?
                            </p>
                            <p class="text-muted small mb-0">Persetujuan ini akan dicatat sebagai keputusan dosen pembimbing.</p>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="submit" class="btn text-white px-4"
                                style="background-color: var(--primary); border-color: var(--primary); min-width: 92px;">YA</button>
                        <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal"
                                style="min-width: 92px;">TIDAK</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Alasan Penolakan Pengajuan Sidang Skripsi -->
<div class="modal fade" id="modalTolakPengajuan" tabindex="-1" aria-labelledby="modalTolakPengajuanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-scroll-body" style="max-width: 726px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <form id="formTolakPengajuan" method="POST" action="">
                <div class="modal-header px-4 py-3 border-bottom align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 8px; height: 32px; background-color: var(--danger); border-radius: 4px;"></div>
                        <div>
                            <h5 class="fw-bold mb-0" id="modalTolakPengajuanLabel" style="color: var(--danger);">Alasan Penolakan</h5>
                            <small id="tolakSubtitleMahasiswa" style="font-size: 0.7rem; color: var(--color-text-desc);">-</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body bg-light scroll-thin px-4 py-3">
                    <div class="mb-2">
                        <label for="alasanPenolakanSkripsi" class="form-label fw-semibold small">
                            Tuliskan alasan penolakan <span class="text-danger">*</span>
                        </label>
                        <textarea class="form-control" id="alasanPenolakanSkripsi"
                                  name="alasan_penolakan" rows="6" required style="resize: none;"
                                  placeholder="Contoh: Bab 1-5 belum lengkap, aplikasi belum siap diuji, jumlah bimbingan belum memenuhi syarat, dst."></textarea>
                    </div>
                </div>

                <div class="modal-footer px-4 py-3 border-top bg-white d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn px-4"
                            style="color: #fff; background-color: var(--danger); border-color: var(--danger);">
                        Tolak
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
