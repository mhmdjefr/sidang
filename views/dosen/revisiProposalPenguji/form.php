<?php
// views/dosen/revisiProposalPenguji/form.php
// Modal Detail Revisi Proposal (Penguji) + Modal Konfirmasi Terima Revisi.

$modalId = $modalFormId ?? 'modalFormRevisiProposalPenguji';
$slug    = $slug ?? 'dosen/revisi-proposal-penguji';
$rows    = $rows ?? [];

$show = fn($v) => ($v === null || $v === '') ? '-' : htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$e    = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<?php foreach ($rows as $item): ?>
    <?php
    $mid           = $modalId . '-' . $item['id'];
    $revisiAlat    = $item['revisi_alat'] ?? [];
    $revisiLaporan = $item['revisi_laporan'] ?? [];
    $isSelesai     = ($item['status_revisi'] ?? 'menunggu') === 'selesai';
    ?>

    <!-- Modal Detail Revisi Proposal Mahasiswa -->
    <div class="modal fade" id="<?= $e($mid) ?>" tabindex="-1" aria-labelledby="<?= $e($mid) ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

                <!-- HEADER MODAL -->
                <div class="modal-header px-4 py-3 border-bottom align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                        <div>
                            <h5 class="fw-bold mb-0" id="<?= $e($mid) ?>Label" style="color: var(--primary);">Data Mahasiswa Bimbingan</h5>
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
                                <div class="form-label fw-semibold small">Email</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['email'] ?? '') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label fw-semibold small">No. Telepon / Whatsapp</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['telepon'] ?? '') ?></div>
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

                    <!-- ---------- Topik & Judul Skripsi ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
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

                    <!-- ---------- Lembar Revisi ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Lembar Revisi</h6>

                        <!-- Revisi Alat/Program Aplikasi Skripsi -->
                        <div>
                            <div class="small text-secondary fw-medium mb-2">Revisi Alat/Program Aplikasi Skripsi</div>
                            <div class="bg-light border rounded-3 p-3 small text-dark">
                                <?php if (empty($revisiAlat)): ?>
                                    <p class="text-muted mb-0">Belum ada catatan revisi alat/program aplikasi skripsi.</p>
                                <?php else: ?>
                                    <?php $totalAlat = count($revisiAlat); ?>
                                    <?php foreach ($revisiAlat as $idx => $rev): ?>
                                        <div class="<?= ($idx + 1) < $totalAlat ? 'mb-3' : 'mb-0' ?>">
                                            <div class="fw-semibold mb-1">
                                                <?= ($idx + 1) ?>. <?= $e($rev['judul'] ?? '-') ?>
                                            </div>
                                            <div class="ps-3 d-flex flex-column gap-1">
                                                <?php if (trim((string) ($rev['deskripsi'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Deskripsi Revisi</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($rev['deskripsi'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (trim((string) ($rev['hasil_perbaikan'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Hasil Perbaikan</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($rev['hasil_perbaikan'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Revisi Laporan Skripsi -->
                        <div class="mt-4">
                            <div class="small text-secondary fw-medium mb-2">Revisi Laporan Skripsi</div>
                            <div class="bg-light border rounded-3 p-3 small text-dark">
                                <?php if (empty($revisiLaporan)): ?>
                                    <p class="text-muted mb-0">Belum ada catatan revisi laporan skripsi.</p>
                                <?php else: ?>
                                    <?php $totalLaporan = count($revisiLaporan); ?>
                                    <?php foreach ($revisiLaporan as $idx => $rev): ?>
                                        <div class="<?= ($idx + 1) < $totalLaporan ? 'mb-3' : 'mb-0' ?>">
                                            <div class="fw-semibold mb-1">
                                                <?= ($idx + 1) ?>. <?= $e($rev['judul'] ?? '-') ?>
                                            </div>
                                            <div class="ps-3 d-flex flex-column gap-1">
                                                <?php if (trim((string) ($rev['deskripsi'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Deskripsi Revisi</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($rev['deskripsi'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (trim((string) ($rev['hasil_perbaikan'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Hasil Perbaikan</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($rev['hasil_perbaikan'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- FOOTER MODAL -->
                <div class="modal-footer px-4 py-3 bg-white border-top d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-outline-danger px-4" data-bs-dismiss="modal">
                        Tutup
                    </button>

                    <?php if (!$isSelesai): ?>
                        <button type="button" class="btn px-4 js-detail-accept"
                                style="color: #fff; background-color: var(--success); border-color: var(--success);"
                                data-detail-modal="#<?= $e($mid) ?>"
                                data-id="<?= $e($item['id']) ?>"
                                data-nama="<?= $e($item['nama'] ?? '') ?>"
                                data-nim="<?= $e($item['nim'] ?? '') ?>">
                            Terima
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Modal Konfirmasi Terima Revisi Proposal -->
<div class="modal fade" id="modalTerimaRevisiProposal" tabindex="-1" aria-labelledby="modalTerimaRevisiProposalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
            <form id="formTerimaRevisiProposal" action="" method="POST">
                <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                    <h5 class="modal-title fw-semibold text-white mb-0" id="modalTerimaRevisiProposalLabel">Konfirmasi</h5>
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
                                Apakah Anda yakin ingin menerima revisi proposal <span id="terimaNamaMahasiswa" class="fw-semibold">mahasiswa</span> (<span id="terimaNimMahasiswa">NIM: -</span>)?
                            </p>
                            <p class="text-muted small mb-0">Setelah diterima, status revisi seminar proposal mahasiswa akan berubah menjadi Selesai.</p>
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
