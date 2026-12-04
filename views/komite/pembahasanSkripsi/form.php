<?php
$modalId = $modalFormId ?? 'modalFormPembahasanSkripsi';
$rows = $rows ?? [];
$formatTanggal = $formatTanggal ?? static fn($date) => $date ?: '-';
$show = static fn($value) => ($value === null || $value === '')
    ? '-'
    : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$jenisReferensi = [
    'nasional' => 'Jurnal Nasional',
    'internasional' => 'Jurnal Internasional',
];

$renderInfo = static function ($item) use ($show, $formatTanggal) {
    $isKelompok = ($item['tipe'] ?? 'individu') === 'kelompok';
    ?>
    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">
            <?= $isKelompok ? 'Informasi Kelompok' : 'Informasi Mahasiswa' ?>
        </h6>
        <div class="d-flex flex-column gap-3">
            <?php if ($isKelompok): ?>
                <div>
                    <div class="form-label fw-semibold small">Nama Kelompok</div>
                    <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['nama_kelompok'] ?? '') ?></div>
                </div>
            <?php else: ?>
                <div>
                    <div class="form-label fw-semibold small">Nama Mahasiswa &amp; NIM</div>
                    <div class="rounded-2 border bg-light px-3 py-2 d-flex justify-content-between align-items-center">
                        <span><?= $show($item['mahasiswa'] ?? '') ?></span>
                        <span>NIM: <?= $show($item['nim'] ?? '') ?></span>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <div class="form-label fw-semibold small">Program Studi</div>
                        <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['program_studi'] ?? '') ?></div>
                    </div>
                    <div class="col-6">
                        <div class="form-label fw-semibold small">Kelas</div>
                        <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['kelas'] ?? '') ?></div>
                    </div>
                </div>
            <?php endif; ?>
            <div>
                <div class="form-label fw-semibold small">Tanggal Pengajuan</div>
                <div class="rounded-2 border bg-light px-3 py-2">
                    <?= htmlspecialchars($formatTanggal($item['tanggal'] ?? null), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($isKelompok): ?>
        <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Anggota Kelompok</h6>
            <div class="d-flex flex-column gap-2">
                <?php foreach (($item['anggota'] ?? []) as $index => $member): ?>
                    <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0"
                              style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);">
                            <?= $index + 1 ?>
                        </span>
                        <span class="flex-grow-1">
                            <span class="d-block fw-semibold"><?= $show($member['nama'] ?? '') ?></span>
                            <small class="d-block text-muted">NIM: <?= $show($member['nim'] ?? '') ?></small>
                            <small class="d-block text-muted">Sub Judul: <?= $show($member['sub_judul'] ?? '') ?></small>
                        </span>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($item['anggota'])): ?>
                    <div class="text-muted small">-</div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Dosen Pembimbing</h6>
        <?php
        $dosenList = !empty($item['dosen']) && is_array($item['dosen'])
            ? (isset($item['dosen']['nama']) ? [$item['dosen']] : $item['dosen'])
            : [];
        ?>
        <div class="d-flex flex-column gap-2">
            <?php if ($dosenList !== []): ?>
                <?php foreach ($dosenList as $index => $dosen): ?>
                    <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                        <?php if (count($dosenList) > 1): ?>
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0"
                                  style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);">
                                <?= $index + 1 ?>
                            </span>
                        <?php endif; ?>
                        <span class="flex-grow-1"><?= $show(is_array($dosen) ? ($dosen['nama'] ?? '') : $dosen) ?></span>
                        <?php if (is_array($dosen) && !empty($dosen['nip'])): ?>
                            <small class="text-nowrap">NIP: <?= $show($dosen['nip']) ?></small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="rounded-2 border bg-light px-3 py-2 text-muted">-</div>
            <?php endif; ?>
        </div>
    </div>
    <?php
};

$renderReferensi = static function ($refs) use ($jenisReferensi) {
    ?>
    <div class="border-top pt-3 mt-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <span class="small fw-semibold" style="color: var(--primary);">Referensi Pustaka</span>
            <span class="badge rounded-1 fw-semibold" style="background: var(--color-secondary); color: var(--primary);">
                <?= count($refs) ?> Referensi Terlampir
            </span>
        </div>
        <?php foreach ($jenisReferensi as $type => $label): ?>
            <?php $list = array_values(array_filter($refs, static fn($ref) => ($ref['tipe'] ?? $ref['jenis'] ?? '') === $type)); ?>
            <?php if ($list !== []): ?>
                <div class="mb-3">
                    <span class="badge rounded-1 text-uppercase fw-semibold mb-2"
                          style="background: var(--color-secondary); color: var(--primary);">
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($list as $index => $ref): ?>
                            <div class="rounded-2 border bg-light px-3 py-2 small">
                                <div>
                                    <strong><?= $index + 1 ?>.</strong>
                                    <span><?= htmlspecialchars((string) ($ref['referensi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <?php if (!empty($ref['url']) && preg_match('#^https?://#i', $ref['url'])): ?>
                                    <a href="<?= htmlspecialchars($ref['url'], ENT_QUOTES, 'UTF-8') ?>"
                                       target="_blank" rel="noopener noreferrer"
                                       class="d-inline-flex align-items-center gap-1 text-decoration-none mt-1"
                                       style="color: var(--primary);">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                        <?= htmlspecialchars($ref['url'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($refs === []): ?>
            <div class="text-muted small">-</div>
        <?php endif; ?>
    </div>
    <?php
};
?>

<?php foreach ($rows as $item): ?>
    <?php
    $id = htmlspecialchars((string) $item['id'], ENT_QUOTES, 'UTF-8');
    $detailId = $modalId . '-Detail-' . $id;
    $refs = $item['referensi'] ?? [];
    $judul = $item['topik_usulan'] ?? $item['judul'] ?? '';
    $isKelompok = ($item['tipe'] ?? 'individu') === 'kelompok';
    ?>
    <div class="modal fade" id="<?= $detailId ?>" tabindex="-1" aria-labelledby="<?= $detailId ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header px-4 py-3 border-bottom align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                        <div>
                            <h5 class="fw-bold mb-0" id="<?= $detailId ?>Label" style="color: var(--primary);">Detail Pembahasan Skripsi</h5>
                            <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Data Pembahasan Skripsi Mahasiswa</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-light scroll-thin px-4 py-3">
                    <?php $renderInfo($item); ?>
                    <div class="card border bg-white shadow-sm rounded-3 p-4">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Rincian Topik &amp; Judul Penelitian</h6>
                        <div class="d-flex flex-column gap-3">
                            <div>
                                <div class="form-label fw-semibold small">Topik dari Dosen</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['topik_dosen'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label fw-semibold small">Topik / Judul Usulan</div>
                                <div class="rounded-2 border bg-light px-3 py-2 fw-semibold"><?= $show($judul) ?></div>
                            </div>
                            <?php if (!$isKelompok): ?>
                                <div>
                                    <div class="form-label fw-semibold small">Sub Judul</div>
                                    <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['sub_judul'] ?? '') ?></div>
                                </div>
                            <?php endif; ?>
                            <div>
                                <div class="form-label fw-semibold small">Abstrak Ringkas</div>
                                <div class="rounded-2 border bg-light px-3 py-2 small" style="line-height: 1.7;"><?= $show($item['abstrak'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label fw-semibold small">Studi Kasus</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['studi_kasus'] ?? '') ?></div>
                            </div>
                        </div>
                        <?php $renderReferensi($refs); ?>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3 bg-white border-top d-flex justify-content-end">
                    <button type="button" class="btn btn-sidang-outline" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
