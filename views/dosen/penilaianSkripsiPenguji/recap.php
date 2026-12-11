<?php
$slug = $slug ?? 'dosen/penilaian-skripsi-penguji';
$up = '../..';
$menuKey = $menuKey ?? 'dosen';
$title = $title ?? 'Rekap Penilaian Sidang Skripsi';
$assessment = $assessment ?? null;
$flash = $flash ?? null;
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$formatNumber = static function ($value, $decimals = 2) {
    if ($value === null || $value === '') {
        return '—';
    }

    return number_format((float) $value, $decimals, '.', '');
};

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-3 assessment-page">
    <?php if ($flash && isset($flash['type'], $flash['message'])): ?>
        <?php $flashType = in_array($flash['type'], ['success', 'danger', 'warning'], true) ? $flash['type'] : 'warning'; ?>
        <div class="alert alert-<?= $e($flashType) ?> alert-dismissible fade show flash-notification js-flash-notification mb-0"
             role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if (!$assessment): ?>
        <div class="text-center p-5 border rounded bg-white">
            <i class="bi bi-shield-lock text-muted fs-1" aria-hidden="true"></i>
            <p class="mt-3 mb-0 text-secondary">
                Data rekap tidak ditemukan atau Anda bukan ketua penguji sidang ini.
            </p>
        </div>
    <?php elseif (!$assessment['peserta']): ?>
        <div class="text-center p-5 border rounded bg-white">
            <i class="bi bi-people text-muted fs-1" aria-hidden="true"></i>
            <p class="mt-3 mb-0 text-secondary">Belum ada peserta pada sidang ini.</p>
        </div>
    <?php else: ?>
        <?php
        $sidang = $assessment['sidang'];
        $peserta = $assessment['peserta'];
        $pesertaTerpilih = $assessment['peserta_terpilih'];
        $pesertaId = (int) $pesertaTerpilih['peserta_sidang_id'];
        $sidangId = (int) $sidang['id'];
        $sudahFinal = (bool) $pesertaTerpilih['sudah_final'];
        $sidangSudahFinal = !empty($sidang['waktu_finalisasi']);
        $canFinalizeParticipant = !empty($pesertaTerpilih['bisa_finalisasi']);
        $assessmentUrl = BASE_URL . '/' . $slug . '/' . $sidangId
            . '?peserta_sidang_id=' . $pesertaId;
        ?>

        <nav class="assessment-tabs" aria-label="Pilih peserta sidang">
            <?php foreach ($peserta as $item): ?>
                <?php
                $isSelected = (int) $item['peserta_sidang_id'] === $pesertaId;
                $tabClass = $isSelected
                    ? 'is-active'
                    : (!empty($item['sudah_final']) || !empty($item['penilaian_lengkap'])
                        ? 'is-complete'
                        : 'is-incomplete');
                $tabUrl = BASE_URL . '/' . $slug . '/' . $sidangId
                    . '/recap?peserta_sidang_id=' . (int) $item['peserta_sidang_id'];
                $kelasTab = trim(($item['kode_prodi'] ?? '') . ' - ' . ($item['kelas'] ?? ''), ' -');
                ?>
                <a class="assessment-tab <?= $e($tabClass) ?>"
                   href="<?= $e($tabUrl) ?>"
                   <?= $isSelected ? 'aria-current="page"' : '' ?>>
                    <span class="fw-semibold"><?= $e($item['nama']) ?></span>
                    <?php if ($kelasTab !== ''): ?>
                        <span class="assessment-tab-program"> (<?= $e($kelasTab) ?>)</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <section class="assessment-panel">
            <div class="student-summary">
                <h6 class="assessment-section-title">
                    <i class="bi bi-person me-2" aria-hidden="true"></i>Data Mahasiswa
                </h6>
                <div class="student-info-grid">
                    <div class="student-info-item">
                        <span class="student-info-label">Nama Mahasiswa</span>
                        <span class="student-info-value"><?= $e($pesertaTerpilih['nama']) ?></span>
                    </div>
                    <div class="student-info-item">
                        <span class="student-info-label">NIM</span>
                        <span class="student-info-value"><?= $e($pesertaTerpilih['nim']) ?></span>
                    </div>
                    <div class="student-info-item">
                        <span class="student-info-label">Program Studi</span>
                        <span class="student-info-value"><?= $e($pesertaTerpilih['program_studi']) ?></span>
                    </div>
                    <div class="student-info-item">
                        <span class="student-info-label">Kelas</span>
                        <span class="student-info-value"><?= $e($pesertaTerpilih['kelas'] ?: '-') ?></span>
                    </div>
                    <div class="student-info-item student-info-wide">
                        <span class="student-info-label">Dosen Pembimbing</span>
                        <span class="student-info-value"><?= $e($pesertaTerpilih['dosen_pembimbing'] ?: '-') ?></span>
                    </div>
                    <div class="student-info-item student-info-project">
                        <span class="student-info-label">Topik</span>
                        <span class="student-info-value">
                            <?= $e($pesertaTerpilih['judul'] ?: ($pesertaTerpilih['topik'] ?: '-')) ?>
                        </span>
                    </div>
                    <div class="student-info-item student-info-project">
                        <span class="student-info-label">Sub Judul</span>
                        <span class="student-info-value"><?= $e($pesertaTerpilih['sub_judul'] ?: '-') ?></span>
                    </div>
                </div>
            </div>

            <?php if ($sidangSudahFinal): ?>
                <div class="alert alert-secondary mb-0" role="alert">
                    Sidang telah difinalisasi. Nilai tidak dapat diubah.
                </div>
            <?php endif; ?>

            <section class="assessment-sheet">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h6 class="assessment-section-title mb-0">
                        <i class="bi bi-bookmark-check me-2" aria-hidden="true"></i>Status Skripsi
                    </h6>
                    <?php if (
                        !$sudahFinal
                        && !$sidangSudahFinal
                        && $pesertaTerpilih['status_kehadiran'] === 'hadir'
                    ): ?>
                        <button type="button" class="btn btn-sidang-outline btn-sm"
                                data-bs-toggle="modal" data-bs-target="#statusSkripsiModal">
                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                            <?= $pesertaTerpilih['status_pilihan'] !== null ? 'Ubah Status' : 'Pilih Status' ?>
                        </button>
                    <?php endif; ?>
                </div>
                <?php if ($pesertaTerpilih['status_pilihan'] !== null): ?>
                    <div class="assessment-status-banner <?= $e($pesertaTerpilih['status_skripsi']['class']) ?>">
                        <?= $e($pesertaTerpilih['status_skripsi']['label']) ?>
                    </div>
                <?php elseif (!$sudahFinal && !$sidangSudahFinal && $pesertaTerpilih['status_kehadiran'] === 'hadir'): ?>
                    <button type="button" class="assessment-status-banner is-incomplete w-100 border-0"
                            data-bs-toggle="modal" data-bs-target="#statusSkripsiModal">
                        Pilih Status
                    </button>
                <?php elseif (!$sudahFinal && !$sidangSudahFinal): ?>
                    <div class="assessment-status-banner is-incomplete">Status kelulusan tersedia setelah peserta hadir.</div>
                <?php else: ?>
                    <div class="assessment-status-banner is-incomplete">Status belum dipilih</div>
                <?php endif; ?>
            </section>

            <section class="assessment-sheet">
                <h6 class="assessment-section-title">
                    <i class="bi bi-clipboard2-check me-2" aria-hidden="true"></i>
                    Lembar Rekapitulasi Nilai Akhir Skripsi
                </h6>
                <div class="table-responsive assessment-table-wrap">
                    <table class="table assessment-rubric align-middle mb-0">
                        <thead>
                            <tr>
                                <th colspan="4" class="text-center">NILAI PENGUJI</th>
                                <th colspan="2" class="text-center">NILAI PEMBIMBING</th>
                            </tr>
                            <tr>
                                <th class="text-center">Penguji 1</th>
                                <th class="text-center">Penguji 2</th>
                                <th class="text-center">Penguji 3</th>
                                <th class="text-center">Nilai Rata-rata (NRP)</th>
                                <th class="text-center">Pembimbing</th>
                                <th class="text-center">NB (Nilai Pembimbing)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-center fw-semibold">
                                    <?= $e($formatNumber($pesertaTerpilih['nilai_peran']['ketua_penguji'], 1)) ?>
                                </td>
                                <td class="text-center fw-semibold">
                                    <?= $e($formatNumber($pesertaTerpilih['nilai_peran']['anggota_1'], 1)) ?>
                                </td>
                                <td class="text-center fw-semibold">
                                    <?= $e($formatNumber($pesertaTerpilih['nilai_peran']['anggota_2'], 1)) ?>
                                </td>
                                <td class="text-center fw-bold text-primary">
                                    <?= $e($formatNumber($pesertaTerpilih['nrp'], 1)) ?>
                                </td>
                                <td class="text-center fw-semibold">
                                    <?= $e($formatNumber($pesertaTerpilih['nilai_peran']['pembimbing'], 1)) ?>
                                </td>
                                <td class="text-center fw-bold text-primary">
                                    <?= $e($formatNumber($pesertaTerpilih['nb'], 1)) ?>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="small text-secondary">
                                    NB: Nilai Pembimbing
                                    <span class="mx-2">NRP: Nilai Rata-rata Penguji (Komponen Ujian Sidang)</span>
                                </td>
                                <td colspan="3" class="small text-end text-primary">Skala Penilaian: 0.0 - 100.0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section>
                <h6 class="assessment-section-title">
                    <i class="bi bi-calculator me-2" aria-hidden="true"></i>
                    Perhitungan Nilai Akhir Skripsi (NS)
                </h6>
                <div class="assessment-sheet d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <strong class="text-primary">
                        NILAI SKRIPSI = (<?= $e($formatNumber($pesertaTerpilih['nb'], 1)) ?>
                        + 2 × <?= $e($formatNumber($pesertaTerpilih['nrp'], 1)) ?>) / 3
                        = <?= $e($formatNumber($pesertaTerpilih['nilai_skripsi'], 2)) ?>
                    </strong>
                    <span class="small text-secondary">Rumus NS = (NB + 2 × NRP) / 3</span>
                </div>
                <div class="row g-3 mt-1">
                    <div class="col-md-4">
                        <div class="assessment-sheet text-center h-100">
                            <span class="small text-secondary d-block">NILAI AKHIR SKRIPSI (NS)</span>
                            <strong class="fs-3"><?= $e($formatNumber($pesertaTerpilih['nilai_skripsi'], 2)) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="assessment-sheet text-center h-100">
                            <span class="small text-secondary d-block">ANGKA MUTU</span>
                            <strong class="fs-3"><?= $e($pesertaTerpilih['mutu']['angka_mutu']) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="assessment-sheet text-center h-100">
                            <span class="small text-secondary d-block">HURUF MUTU</span>
                            <strong class="fs-3 text-success"><?= $e($pesertaTerpilih['mutu']['huruf_mutu']) ?></strong>
                        </div>
                    </div>
                </div>
            </section>

            <section class="assessment-panel-card">
                <div class="assessment-panel-heading">
                    <h6 class="mb-0 fw-bold">Dewan Penguji &amp; Pembimbing</h6>
                    <span class="small text-secondary"><?= $e($sidang['tanggal_label']) ?></span>
                </div>
                <div class="assessment-panel-people">
                    <?php foreach ($assessment['dewan_penguji'] as $penguji): ?>
                        <div class="assessment-panel-person">
                            <span><?= $e($penguji['peran']) ?></span>
                            <strong><?= $e($penguji['nama']) ?></strong>
                            <?php if ($penguji['nip'] !== ''): ?>
                                <small class="text-secondary"><?= $e($penguji['nip']) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="assessment-revisions">
                <h6 class="assessment-section-title">
                    <i class="bi bi-clipboard2-check me-2" aria-hidden="true"></i>Lembar Revisi
                </h6>
                <?php foreach ([
                    'ketua_penguji' => 'Penguji-1 (Ketua Penguji)',
                    'anggota_1' => 'Penguji-2',
                    'anggota_2' => 'Penguji-3',
                ] as $peran => $labelPeran): ?>
                    <div class="assessment-panel-card mb-3">
                        <div class="assessment-panel-heading">
                            <h6 class="mb-0 fw-bold"><?= $e($labelPeran) ?></h6>
                        </div>
                        <?php foreach ($assessment['revisi_types'] as $key => $labelRevisi): ?>
                            <?php $catatan = $pesertaTerpilih['revisi'][$peran][$key] ?? '-'; ?>
                            <div class="mb-3">
                                <span class="assessment-revision-label"><?= $e($labelRevisi) ?></span>
                                <div class="assessment-revision-readonly">
                                    <?= $catatan === '-'
                                        ? '-'
                                        : nl2br($e($catatan)) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </section>

            <div class="assessment-actions">
                <?php if (!$sudahFinal && !$sidangSudahFinal): ?>
                    <a class="btn btn-sidang-outline" href="<?= $e($assessmentUrl) ?>">
                        <i class="bi bi-chevron-left me-1" aria-hidden="true"></i>Kembali ke Penilaian
                    </a>
                <?php else: ?>
                    <a class="btn btn-sidang-outline" href="<?= $e(BASE_URL . '/' . $slug) ?>">
                        <i class="bi bi-chevron-left me-1" aria-hidden="true"></i>Kembali
                    </a>
                <?php endif; ?>

                <?php if ($sudahFinal): ?>
                    <span class="small fw-semibold text-success">
                        <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Nilai sudah difinalisasi
                    </span>
                <?php elseif ($canFinalizeParticipant): ?>
                    <button type="button" class="btn btn-sidang"
                            data-bs-toggle="modal" data-bs-target="#confirmSkripsiFinalize">
                        <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Finalisasi Nilai
                    </button>
                <?php elseif ($pesertaTerpilih['status_kehadiran'] !== 'hadir'): ?>
                    <span class="small text-secondary">Peserta tidak hadir dan dikecualikan dari finalisasi.</span>
                <?php else: ?>
                    <button type="button" class="btn btn-sidang" disabled aria-disabled="true">
                        <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Finalisasi Nilai
                    </button>
                    <span class="small text-warning-emphasis">
                        <?php if (empty($pesertaTerpilih['penilaian_lengkap'])): ?>
                            Tombol aktif setelah ketua penguji, anggota penguji, dan pembimbing mengirim nilai.
                        <?php else: ?>
                            Pilih status skripsi sebelum melakukan finalisasi.
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </div>
        </section>

        <?php if (
            !$sudahFinal
            && !$sidangSudahFinal
            && $pesertaTerpilih['status_kehadiran'] === 'hadir'
        ): ?>
            <div class="modal fade" id="statusSkripsiModal" tabindex="-1"
                 aria-labelledby="statusSkripsiModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content assessment-confirm-modal">
                        <div class="modal-header assessment-confirm-header">
                            <h5 class="modal-title" id="statusSkripsiModalLabel">Status Kelulusan Skripsi</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                                    aria-label="Tutup"></button>
                        </div>
                        <form action="<?= $e(BASE_URL . '/' . $slug . '/' . $sidangId . '/status') ?>"
                              method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="peserta_sidang_id" value="<?= $pesertaId ?>">
                                <label class="form-label fw-semibold" for="statusSkripsi">Pilih status</label>
                                <select class="form-select input-sidang" id="statusSkripsi" name="hasil" required>
                                    <option value="">Pilih Status</option>
                                    <option value="lulus" <?= $pesertaTerpilih['status_pilihan'] === 'lulus' ? 'selected' : '' ?>>
                                        Lulus
                                    </option>
                                    <option value="lulus_revisi" <?= $pesertaTerpilih['status_pilihan'] === 'lulus_revisi' ? 'selected' : '' ?>>
                                        Lulus dengan Revisi
                                    </option>
                                    <option value="tidak_lulus" <?= $pesertaTerpilih['status_pilihan'] === 'tidak_lulus' ? 'selected' : '' ?>>
                                        Tidak Lulus
                                    </option>
                                </select>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" class="btn btn-sidang px-4">Simpan Status</button>
                                <button type="button" class="btn btn-sidang-outline px-4" data-bs-dismiss="modal">
                                    Batal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php
        $confirmContext = 'recap';
        require __DIR__ . '/confirm.php';
        ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>