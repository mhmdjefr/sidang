<?php
$rows          = $rows ?? [];
$modalFormId   = $modalFormId ?? 'modalFormPengajuanSeminar';
$formatTanggal = $formatTanggal ?? fn($date) => $date ?: '-';
$show          = fn($value) => ($value === null || $value === '') ? '-' : htmlspecialchars((string) $value);
?>

<?php foreach ($rows as $item): ?>
    <?php
    $modalId = $modalFormId . '-' . ($item['id'] ?? '');
    $dosen = $item['dosen'] ?? [];
    if (!is_array($dosen)) {
        $dosen = [['nama' => $dosen, 'nip' => $item['nip'] ?? '']];
    } elseif (isset($dosen['nama'])) {
        $dosen = [$dosen];
    }

    $namaMahasiswa = $item['mahasiswa'] ?? $item['nama'] ?? '';
    $judul = $item['judul'] ?? $item['judul_skripsi'] ?? '';
    $topikDosen = $item['topik_dosen'] ?? $item['bidang'] ?? '';
    $anggota = $item['anggota'] ?? [];
    ?>

    <div class="modal fade" id="<?= htmlspecialchars($modalId) ?>" tabindex="-1"
         aria-labelledby="<?= htmlspecialchars($modalId) ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header px-4 py-3 border-bottom align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 4px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                        <div>
                            <h5 class="fw-bold mb-0" id="<?= htmlspecialchars($modalId) ?>Label" style="color: var(--primary);">
                                Detail Pengajuan Seminar Proposal
                            </h5>
                            <small style="font-size: .7rem; color: var(--color-text-desc);">
                                Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Penjadwalan Sidang Tugas Akhir
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body bg-light scroll-thin">
                    <div class="card border bg-white shadow-sm rounded-3 p-3 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Informasi Mahasiswa</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Nama Mahasiswa &amp; NIM</div>
                                <div class="rounded-2 border bg-light px-3 py-2">
                                    <?= $show($namaMahasiswa) ?> (<?= $show($item['nim'] ?? '') ?>)
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Tanggal Pengajuan</div>
                                <div class="d-flex justify-content-between align-items-center rounded-2 border bg-light px-3 py-2">
                                    <span><?= htmlspecialchars($formatTanggal($item['tanggal_pengajuan'] ?? $item['tanggal'] ?? null)) ?></span>
                                    <i class="bi bi-calendar3 text-muted"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($anggota)): ?>
                        <div class="card border bg-white shadow-sm rounded-3 p-3 mb-3">
                            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Anggota Kelompok</h6>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($anggota as $index => $member): ?>
                                    <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0"
                                              style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);">
                                            <?= (int) $index + 1 ?>
                                        </span>
                                        <span class="flex-grow-1"><?= $show($member['nama'] ?? '') ?></span>
                                        <small class="text-nowrap">NIM: <?= $show($member['nim'] ?? '') ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="card border bg-white shadow-sm rounded-3 p-3 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Dosen Pembimbing</h6>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($dosen as $lecturer): ?>
                                <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                                    <span class="flex-grow-1"><?= $show($lecturer['nama'] ?? '') ?></span>
                                    <small class="text-nowrap">NIP: <?= $show($lecturer['nip'] ?? '') ?></small>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($dosen)): ?>
                                <div class="rounded-2 border bg-light px-3 py-2 text-muted">-</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card border bg-white shadow-sm rounded-3 p-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Rincian Topik &amp; Judul Penelitian</h6>
                        <div class="d-flex flex-column gap-3">
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Topik dari Dosen</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($topikDosen) ?></div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Topik / Judul Usulan</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($judul) ?></div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Sub Judul</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['sub_judul'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Abstrak Ringkas</div>
                                <div class="rounded-2 border bg-light px-3 py-2 small" style="line-height: 1.7;">
                                    <?= $show($item['abstrak'] ?? '') ?>
                                </div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Studi Kasus</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['studi_kasus'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>