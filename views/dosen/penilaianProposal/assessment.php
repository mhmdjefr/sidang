<?php
$slug = $slug ?? 'dosen/penilaian-proposal';
$up = '../..';
$menuKey = $menuKey ?? 'dosen';
$title = $title ?? 'Penilaian Seminar Proposal';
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
            <p class="mt-3 mb-0 text-secondary">Data sidang tidak ditemukan atau Anda bukan ketua penguji sidang ini.</p>
        </div>
    <?php else: ?>
        <?php
        $sidang = $assessment['sidang'];
        $peserta = $assessment['peserta'];
        $kriteria = $assessment['kriteria'];
        $pesertaTerpilih = $assessment['peserta_terpilih'];
        $sudahFinal = !empty($sidang['waktu_finalisasi']);
        ?>

        <?php if (!$peserta): ?>
            <div class="text-center p-5 border rounded bg-white">
                <i class="bi bi-people text-muted fs-1" aria-hidden="true"></i>
                <p class="mt-3 mb-0 text-secondary">Belum ada peserta pada sidang ini.</p>
            </div>
        <?php else: ?>
            <nav class="assessment-tabs" aria-label="Pilih peserta sidang">
                <?php foreach ($peserta as $item): ?>
                    <?php
                    $isSelected = (int) $item['peserta_sidang_id']
                        === (int) $pesertaTerpilih['peserta_sidang_id'];
                    $tabClass = $isSelected
                        ? 'is-active'
                        : (!empty($item['penilaian_lengkap']) ? 'is-complete' : 'is-incomplete');
                    $tabUrl = BASE_URL . '/' . $slug . '/' . (int) $sidang['id']
                        . '?peserta_sidang_id=' . (int) $item['peserta_sidang_id'];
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
                                <span class="student-info-value"><?= $e($pesertaTerpilih['kelas'] !== '' ? $pesertaTerpilih['kelas'] : '-') ?></span>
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

                    <?php $statusKehadiran = $pesertaTerpilih['status_kehadiran'] ?? 'belum_dikonfirmasi'; ?>
                    <?php if ($statusKehadiran !== 'hadir'): ?>
                        <div class="alert <?= $statusKehadiran === 'tidak_hadir' ? 'alert-danger' : 'alert-warning' ?> d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0" role="alert">
                            <div>
                                Skor hanya dapat disimpan setelah kehadiran peserta dikonfirmasi hadir.
                                Status saat ini: <strong><?= $e(str_replace('_', ' ', $statusKehadiran)) ?></strong>.
                            </div>
                            <?php if (!$sudahFinal): ?>
                                <form action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>" method="POST" class="d-flex align-items-center gap-2 mb-0">
                                    <input type="hidden" name="aksi" value="kehadiran">
                                    <input type="hidden" name="sidang_id" value="<?= (int) $sidang['id'] ?>">
                                    <input type="hidden" name="peserta_sidang_id" value="<?= (int) $pesertaTerpilih['peserta_sidang_id'] ?>">
                                    <button type="submit" name="status_kehadiran" value="hadir" class="btn btn-success btn-sm">
                                        <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Konfirmasi Hadir
                                    </button>
                                    <?php if ($statusKehadiran !== 'tidak_hadir'): ?>
                                        <button type="submit" name="status_kehadiran" value="tidak_hadir" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Tidak Hadir
                                        </button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0" role="alert">
                            <div>
                                <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>
                                Kehadiran peserta: <strong>Hadir</strong>.
                            </div>
                            <?php if (!$sudahFinal && empty($pesertaTerpilih['nilai_kriteria'])): ?>
                                <form action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>" method="POST" class="mb-0">
                                    <input type="hidden" name="aksi" value="kehadiran">
                                    <input type="hidden" name="sidang_id" value="<?= (int) $sidang['id'] ?>">
                                    <input type="hidden" name="peserta_sidang_id" value="<?= (int) $pesertaTerpilih['peserta_sidang_id'] ?>">
                                    <button type="submit" name="status_kehadiran" value="tidak_hadir" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Ubah ke Tidak Hadir
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($sudahFinal): ?>
                        <div class="alert alert-secondary mb-0" role="alert">
                            Sidang sudah difinalisasi. Penilaian tidak dapat diubah.
                        </div>
                    <?php endif; ?>

                    <form class="js-assessment-form" action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>" method="POST">
                        <input type="hidden" name="sidang_id" value="<?= (int) $sidang['id'] ?>">
                        <input type="hidden" name="peserta_sidang_id"
                               value="<?= (int) $pesertaTerpilih['peserta_sidang_id'] ?>">

                        <section class="assessment-sheet">
                            <div class="assessment-sheet-heading">
                                <h6 class="assessment-section-title mb-0">
                                    <i class="bi bi-clipboard2-check me-2" aria-hidden="true"></i>Lembar Penilaian Proposal
                                </h6>
                                <span class="assessment-format-note">Format Nilai: Bilangan desimal dengan tanda koma (,)</span>
                            </div>

                            <?php if (!$kriteria): ?>
                                <div class="alert alert-warning mb-0" role="alert">
                                    Rubrik penilaian untuk sidang ini belum memiliki kriteria.
                                </div>
                            <?php else: ?>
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
                                                $skor = $pesertaTerpilih['nilai_kriteria'][$idKriteria] ?? '';
                                                $nilaiKriteria = $skor === '' ? null : (float) $skor * (float) $item['bobot'];
                                                $batasBawah = max(1, (int) $item['batas_bawah']);
                                                $batasAtas = min(5, (int) $item['batas_atas']);
                                                ?>
                                                <tr>
                                                    <td class="text-center"><?= $index + 1 ?></td>
                                                    <td class="assessment-criterion"><?= $e($item['nama']) ?></td>
                                                    <td class="assessment-indicators">
                                                        <?= !empty($item['deskripsi']) ? nl2br($e($item['deskripsi'])) : '—' ?>
                                                    </td>
                                                    <td class="text-center"><?= $e($formatNumber($item['bobot'])) ?></td>
                                                    <td>
                                                        <div class="assessment-score-options" role="group"
                                                             aria-label="Skor untuk <?= $e($item['nama']) ?>">
                                                            <?php foreach ([1, 2, 4, 5] as $nilaiSkor): ?>
                                                                <?php
                                                                $inputId = 'nilai-' . $idKriteria . '-' . $nilaiSkor;
                                                                $diluarRentang = $nilaiSkor < $batasBawah || $nilaiSkor > $batasAtas;
                                                                ?>
                                                                <input class="btn-check js-assessment-score"
                                                                       type="radio"
                                                                       name="nilai[<?= $idKriteria ?>]"
                                                                       id="<?= $e($inputId) ?>"
                                                                       value="<?= $nilaiSkor ?>"
                                                                       data-bobot="<?= $e($item['bobot']) ?>"
                                                                       <?= (string) $skor === (string) $nilaiSkor ? 'checked' : '' ?>
                                                                       <?= $sudahFinal || $pesertaTerpilih['status_kehadiran'] !== 'hadir' || $diluarRentang ? 'disabled' : '' ?>>
                                                                <label class="btn btn-outline-primary btn-sm"
                                                                       for="<?= $e($inputId) ?>"><?= $nilaiSkor ?></label>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </td>
                                                    <td class="text-center fw-semibold">
                                                        <span class="js-weighted-score">
                                                            <?= $nilaiKriteria === null ? '—' : $e($formatNumber($nilaiKriteria)) ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="assessment-total-row">
                                                <th colspan="5" scope="row">Nilai Total</th>
                                                <td class="text-center js-assessment-total">
                                                    <?= $pesertaTerpilih['nilai_akhir'] === null ? '—' : $e($formatNumber($pesertaTerpilih['nilai_akhir'])) ?>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                                <p class="assessment-rubric-note mb-0">
                                    Nilai akhir dihitung dari jumlah (bobot × skor) setelah seluruh kriteria diisi.
                                </p>
                            <?php endif; ?>
                        </section>

                        <section class="assessment-revisions">
                            <h6 class="assessment-section-title">
                                <i class="bi bi-clipboard2-check me-2" aria-hidden="true"></i>Lembar Revisi
                            </h6>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($assessment['revisi_types'] as $kunci => $tipe): ?>
                                    <div>
                                        <label class="assessment-revision-label" for="catatan-revisi-<?= $e($kunci) ?>">
                                            <?= $e($tipe) ?>
                                        </label>
                                        <textarea class="form-control input-sidang assessment-revision-input"
                                                  id="catatan-revisi-<?= $e($kunci) ?>"
                                                  name="catatan_revisi[<?= $e($kunci) ?>]"
                                                  rows="5"
                                                  <?= $sudahFinal ? 'disabled' : '' ?>><?= $e($pesertaTerpilih['catatan_revisi'][$kunci]) ?></textarea>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <div class="assessment-actions">
                            <a class="btn btn-sidang-outline" href="<?= $e(BASE_URL . '/' . $slug) ?>">
                                <i class="bi bi-chevron-left me-1" aria-hidden="true"></i>Kembali
                            </a>
                            <?php if (!$sudahFinal): ?>
                                <button type="submit" class="btn btn-sidang"
                                        <?= ($pesertaTerpilih['status_kehadiran'] ?? '') !== 'hadir' ? 'disabled' : '' ?>>
                                    <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Simpan Penilaian
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>
            <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
