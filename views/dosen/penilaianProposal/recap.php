<?php
$slug = $slug ?? 'dosen/penilaian-proposal';
$up = '../..';
$menuKey = $menuKey ?? 'dosen';
$title = $title ?? 'Rekap Penilaian Seminar Proposal';
$assessment = $assessment ?? null;
$flash = $flash ?? null;
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$formatNumber = static function ($value) {
    return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
};

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-3 assessment-page">
    <?php if (!$assessment): ?>
        <?php if ($flash && isset($flash['type'], $flash['message'])): ?>
            <?php $flashType = in_array($flash['type'], ['success', 'danger', 'warning'], true) ? $flash['type'] : 'warning'; ?>
            <div class="alert alert-<?= $e($flashType) ?> alert-dismissible fade show flash-notification js-flash-notification mb-0"
                 role="alert">
                <?= $e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <div class="text-center p-5 border rounded bg-white">
            <i class="bi bi-shield-lock text-muted fs-1" aria-hidden="true"></i>
            <p class="mt-3 mb-0 text-secondary">Data sidang tidak ditemukan atau Anda bukan ketua penguji sidang ini.</p>
        </div>
    <?php else: ?>
        <?php if (!$assessment['peserta']): ?>
            <div class="text-center p-5 border rounded bg-white">
                <i class="bi bi-people text-muted fs-1" aria-hidden="true"></i>
                <p class="mt-3 mb-0 text-secondary">Belum ada peserta pada sidang ini.</p>
            </div>
        <?php else: ?>
        <?php
        $sidang = $assessment['sidang'];
        $peserta = $assessment['peserta'];
        $kriteria = $assessment['kriteria'];
        $pesertaTerpilih = $assessment['peserta_terpilih'];
        $statusProposal = $pesertaTerpilih['status_proposal'];
        $sudahFinal = $pesertaTerpilih['hasil'] !== null;
        $sidangSudahFinal = !empty($sidang['waktu_finalisasi']);
        $pesertaId = (int) $pesertaTerpilih['peserta_sidang_id'];
        $judulHalaman = $title;
        ?>

        <?php if ($peserta): ?>
            <nav class="assessment-tabs" aria-label="Pilih peserta sidang">
                <?php foreach ($peserta as $item): ?>
                    <?php
                    $isSelected = (int) $item['peserta_sidang_id'] === $pesertaId;
                    $tabClass = $isSelected
                        ? 'is-active'
                        : (!empty($item['penilaian_lengkap']) ? 'is-complete' : 'is-incomplete');
                    $tabUrl = BASE_URL . '/' . $slug . '/' . (int) $sidang['id']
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
        <?php endif; ?>

        <?php if ($flash && isset($flash['type'], $flash['message'])): ?>
            <?php $flashType = in_array($flash['type'], ['success', 'danger', 'warning'], true) ? $flash['type'] : 'warning'; ?>
            <div class="alert alert-<?= $e($flashType) ?> alert-dismissible fade show flash-notification js-flash-notification mb-0"
                 role="alert">
                <?= $e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <header class="assessment-page-heading">
            <h3 class="mb-0 fw-bold"><?= $e($judulHalaman) ?></h3>
            <p class="small m-0 text-secondary">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </header>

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
                        <span class="student-info-value"><?= $e($pesertaTerpilih['judul'] ?: ($pesertaTerpilih['topik'] ?: '-')) ?></span>
                    </div>
                    <div class="student-info-item student-info-project">
                        <span class="student-info-label">Sub Judul</span>
                        <span class="student-info-value"><?= $e($pesertaTerpilih['sub_judul'] ?: '-') ?></span>
                    </div>
                </div>
            </div>

            <?php if ($sidangSudahFinal && !$sudahFinal): ?>
                <div class="alert alert-secondary mb-0" role="alert">
                    Sidang sudah difinalisasi. Penilaian tidak dapat diubah.
                </div>
            <?php endif; ?>

            <section class="assessment-sheet">
                <h6 class="assessment-section-title">
                    <i class="bi bi-bookmark-check me-2" aria-hidden="true"></i>Status Proposal
                </h6>
                <div class="assessment-status-banner <?= $e($statusProposal['class']) ?>">
                    <?= $e($statusProposal['label']) ?>
                </div>

                <h6 class="assessment-section-title assessment-recap-title">
                    <i class="bi bi-clipboard2-check me-2" aria-hidden="true"></i>Penilaian Proposal Skripsi
                </h6>
                <div class="table-responsive assessment-table-wrap">
                    <table class="table assessment-rubric align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">No</th>
                                <th scope="col">Kriteria</th>
                                <th scope="col">Indikator Penilaian</th>
                                <th scope="col" class="text-center">Bobot</th>
                                <th scope="col" class="text-center">Skor</th>
                                <th scope="col" class="text-center">Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kriteria as $index => $item): ?>
                                <?php
                                $idKriteria = (int) $item['id'];
                                $skor = $pesertaTerpilih['nilai_kriteria'][$idKriteria] ?? null;
                                $nilai = $skor === null ? null : (float) $skor * (float) $item['bobot'];
                                ?>
                                <tr>
                                    <td class="text-center"><?= $index + 1 ?></td>
                                    <td class="assessment-criterion"><?= $e($item['nama']) ?></td>
                                    <td class="assessment-indicators">
                                        <?= !empty($item['deskripsi']) ? nl2br($e($item['deskripsi'])) : '—' ?>
                                    </td>
                                    <td class="text-center"><?= $e($formatNumber($item['bobot'])) ?></td>
                                    <td class="text-center fw-semibold"><?= $skor === null ? '—' : $e($formatNumber($skor)) ?></td>
                                    <td class="text-center fw-semibold"><?= $nilai === null ? '—' : $e($formatNumber($nilai)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="assessment-total-row">
                                <th colspan="5" scope="row">Nilai Total</th>
                                <td class="text-center">
                                    <?= $pesertaTerpilih['nilai_akhir'] === null ? '—' : $e($formatNumber($pesertaTerpilih['nilai_akhir'])) ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="assessment-panel-card">
                    <div class="assessment-panel-heading">
                        <h6 class="mb-0 fw-bold">Dewan Penguji &amp; Pembimbing</h6>
                        <span class="small text-secondary"><?= $e($sidang['tanggal'] ?? '-') ?></span>
                    </div>
                    <div class="assessment-panel-people">
                        <?php foreach ($assessment['dewan_penguji'] as $penguji): ?>
                            <div class="assessment-panel-person">
                                <span><?= $e($penguji['label_peran']) ?></span>
                                <strong><?= $e($penguji['nama']) ?></strong>
                            </div>
                        <?php endforeach; ?>
                        <div class="assessment-panel-person">
                            <span>Pembimbing</span>
                            <strong><?= $e($pesertaTerpilih['dosen_pembimbing'] ?: '-') ?></strong>
                        </div>
                    </div>
                </div>
            </section>

            <section class="assessment-revisions">
                <h6 class="assessment-section-title">
                    <i class="bi bi-clipboard2-check me-2" aria-hidden="true"></i>Lembar Revisi
                </h6>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($assessment['revisi_types'] as $kunci => $tipe): ?>
                        <div>
                            <span class="assessment-revision-label"><?= $e($tipe) ?></span>
                            <div class="assessment-revision-readonly">
                                <?= $pesertaTerpilih['catatan_revisi'][$kunci] !== ''
                                    ? nl2br($e($pesertaTerpilih['catatan_revisi'][$kunci]))
                                    : 'Tidak ada catatan revisi.' ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <div class="assessment-actions">
                <?php if (!$sudahFinal && $pesertaTerpilih['status_kehadiran'] === 'hadir'): ?>
                    <a class="btn btn-sidang-outline"
                       href="<?= $e(BASE_URL . '/' . $slug . '/' . (int) $sidang['id']
                           . '?peserta_sidang_id=' . $pesertaId) ?>">
                        <i class="bi bi-chevron-left me-1" aria-hidden="true"></i>Kembali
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
                <?php elseif ($statusProposal['can_finalize'] && !$sidangSudahFinal): ?>
                    <button type="button" class="btn btn-sidang"
                            data-bs-toggle="modal" data-bs-target="#confirmProposalFinalize">
                        <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Finalisasi Nilai
                    </button>
                <?php elseif ($pesertaTerpilih['status_kehadiran'] !== 'hadir'): ?>
                    <span class="small text-secondary">Peserta tidak hadir dan dikecualikan dari finalisasi nilai.</span>
                <?php else: ?>
                    <span class="small text-warning-emphasis">
                        Nilai belum dapat difinalisasi. Periksa kelengkapan skor dan catatan revisi.
                    </span>
                <?php endif; ?>
            </div>
        </section>

        <?php require __DIR__ . '/confirm.php'; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
