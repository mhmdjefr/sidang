<?php
$slug = $slug ?? 'dosen/penilaian-skripsi-penguji';
$up = '../..';
$menuKey = $menuKey ?? 'dosen';
$title = $title ?? 'Penilaian Sidang Skripsi';
$assessment = $assessment ?? null;
$flash = $flash ?? null;
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$formatNumber = static function ($value) {
    return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
};
$formatComma = static function ($value, $minDecimals = 0) {
    $formatted = number_format((float) $value, 2, ',', '.');
    if ($minDecimals > 0) {
        $parts = explode(',', $formatted);
        $dec = rtrim($parts[1], '0');
        $dec = str_pad($dec, $minDecimals, '0');
        return $parts[0] . ',' . $dec;
    }
    return rtrim(rtrim($formatted, '0'), ',');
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
                Data sidang tidak ditemukan atau Anda tidak terdaftar sebagai penguji sidang ini.
            </p>
        </div>
    <?php else: ?>
        <?php
        $sidang = $assessment['sidang'];
        $peserta = $assessment['peserta'];
        $kriteria = $assessment['kriteria'];
        $pesertaTerpilih = $assessment['peserta_terpilih'];
        $peranPenguji = $sidang['peran_penguji'] ?? '';
        $isKetua = $peranPenguji === 'ketua_penguji';
        $canConfirmAttendance = in_array($peranPenguji, ['ketua_penguji', 'anggota_1', 'anggota_2'], true);
        $sidangSudahFinal = !empty($sidang['waktu_finalisasi'])
            || ($pesertaTerpilih && $pesertaTerpilih['nilai_akhir'] !== null);
        $penilaianTerkunci = !empty($pesertaTerpilih['penilaian_terkunci']);
        $sudahFinal = $sidangSudahFinal || $penilaianTerkunci;
        $statusKehadiran = $pesertaTerpilih['status_kehadiran'] ?? 'belum_dikonfirmasi';
        $belumHadir = $statusKehadiran !== 'hadir';
        $nilaiPeran = is_array($pesertaTerpilih['nilai_peran'] ?? null)
            ? $pesertaTerpilih['nilai_peran']
            : [];
        $adaNilai = (bool) array_filter($nilaiPeran, static fn($nilai) => $nilai !== null);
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

                <?php if ($belumHadir): ?>
                    <div class="alert <?= $statusKehadiran === 'tidak_hadir' ? 'alert-danger' : 'alert-warning' ?> d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0" role="alert">
                        <div>
                            Skor hanya dapat disimpan setelah kehadiran peserta dikonfirmasi hadir.
                            Status saat ini: <strong><?= $e(str_replace('_', ' ', $statusKehadiran)) ?></strong>.
                        </div>
                        <?php if (!$sudahFinal && $canConfirmAttendance): ?>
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
                        <?php if (!$sudahFinal && !$adaNilai && $canConfirmAttendance): ?>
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

                <?php if ($sidangSudahFinal): ?>
                    <div class="alert alert-secondary mb-0" role="alert">
                        Sidang sudah difinalisasi. Penilaian tidak dapat diubah.
                    </div>
                <?php elseif ($penilaianTerkunci): ?>
                    <div class="alert alert-secondary mb-0" role="alert">
                        Penilaian Anda sudah dikirim dan terkunci. Nilai dan catatan revisi tidak dapat diubah.
                    </div>
                <?php endif; ?>

                <form id="assessmentSkripsiForm" class="js-assessment-skripsi-form"
                      action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>" method="POST">
                    <input type="hidden" name="sidang_id" value="<?= (int) $sidang['id'] ?>">
                    <input type="hidden" name="peserta_sidang_id"
                           value="<?= (int) $pesertaTerpilih['peserta_sidang_id'] ?>">

                    <section class="assessment-sheet">
                        <div class="assessment-sheet-heading">
                            <h6 class="assessment-section-title mb-0">
                                <i class="bi bi-clipboard2-check me-2" aria-hidden="true"></i>Lembar Penilaian Penguji
                            </h6>
                            <span class="assessment-format-note">
                                Format Nilai: Bilangan desimal dengan tanda koma (,)
                            </span>
                        </div>

                        <?php if (!$kriteria): ?>
                            <div class="alert alert-warning mb-0" role="alert">
                                Rubrik penilaian skripsi belum memiliki kriteria selain Etika Kerja.
                            </div>
                        <?php else: ?>
                            <?php
                            $kriteriaPerJenis = [];
                            $maksTotal = 0.0;
                            foreach ($kriteria as $item) {
                                $kriteriaPerJenis[$item['kode_jenis']][] = $item;
                                $maksTotal += (float) $item['batas_atas'];
                            }
                            $daftarLabelNilai = [];
                            $totalNilai = 0.0;
                            foreach ($assessment['jenis_nilai'] as $kodeJenis => $namaJenis) {
                                $daftarLabelNilai[] = 'N' . $kodeJenis;
                                $totalNilai += (float) ($pesertaTerpilih['nilai_jenis'][$kodeJenis] ?? 0);
                            }
                            ?>
                            <div class="table-responsive assessment-table-wrap">
                                <table class="table assessment-rubric assessment-skripsi-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="col">Parameter Uji</th>
                                            <th scope="col" class="text-center">Rentang Nilai</th>
                                            <th scope="col" class="text-center">Perolehan Nilai</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($assessment['jenis_nilai'] as $kodeJenis => $namaJenis): ?>
                                            <?php
                                            $itemsJenis = $kriteriaPerJenis[$kodeJenis] ?? [];
                                            $labelNilai = 'N' . $kodeJenis;
                                            $kodeButir = [];
                                            ?>
                                            <tr class="assessment-skripsi-group-row">
                                                <td colspan="3"><?= $e($kodeJenis . '. ' . mb_strtoupper($namaJenis)) ?></td>
                                            </tr>
                                            <?php foreach ($itemsJenis as $idx => $item): ?>
                                                <?php
                                                $idKriteria = (int) $item['id'];
                                                $nilai = $pesertaTerpilih['nilai_kriteria'][$idKriteria] ?? '';
                                                $kodeButir[] = $kodeJenis . ($idx + 1);
                                                ?>
                                                <tr>
                                                    <td class="ps-4"><?= $e($item['nama']) ?></td>
                                                    <td class="text-center text-secondary">
                                                        <?= $e($formatComma($item['batas_bawah'])) ?>
                                                        - <?= $e($formatComma($item['batas_atas'])) ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <input class="form-control input-sidang text-center assessment-skripsi-input js-assessment-skripsi-score"
                                                               type="number"
                                                               name="nilai[<?= $idKriteria ?>]"
                                                               value="<?= $nilai === '' ? '' : $e($formatNumber($nilai)) ?>"
                                                               min="<?= $e($item['batas_bawah']) ?>"
                                                               max="<?= $e($item['batas_atas']) ?>"
                                                               step="0.01"
                                                               data-jenis="<?= $e($kodeJenis) ?>"
                                                               aria-label="Nilai <?= $e($item['nama']) ?>"
                                                               <?= $sudahFinal || ($pesertaTerpilih['status_kehadiran'] ?? '') !== 'hadir' ? 'disabled' : '' ?>>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <tr class="assessment-skripsi-subtotal-row">
                                                <td class="ps-4">
                                                    Nilai <?= $e($namaJenis) ?>, <?= $e($labelNilai) ?> = (<?= $e(implode('+', $kodeButir)) ?>)
                                                </td>
                                                <td class="text-center text-secondary">-</td>
                                                <td class="text-center fw-bold js-assessment-skripsi-subtotal"
                                                    data-jenis="<?= $e($kodeJenis) ?>">
                                                    <?= $e($formatComma($pesertaTerpilih['nilai_jenis'][$kodeJenis] ?? 0, 1)) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="assessment-skripsi-total-row">
                                            <th scope="row">
                                                NILAI TOTAL (<?= $e(implode('+', $daftarLabelNilai)) ?>)
                                            </th>
                                            <td class="text-center">Maks. <?= $e($formatComma($maksTotal)) ?></td>
                                            <td class="text-center js-assessment-skripsi-total">
                                                <?= $e($formatComma($totalNilai, 1)) ?>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="assessment-revisions">
                        <h6 class="assessment-section-title">
                            <i class="bi bi-clipboard2-check me-2" aria-hidden="true"></i>Lembar Revisi
                        </h6>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($assessment['revisi_types'] as $kunci => $tipe): ?>
                                <div>
                                    <label class="assessment-revision-label"
                                           for="catatan-revisi-<?= $e($kunci) ?>">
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
                            <?php if ($isKetua): ?>
                                <button type="submit" class="btn btn-sidang">
                                    <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Kirim &amp; Kunci Nilai
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-sidang"
                                        data-bs-toggle="modal" data-bs-target="#confirmSkripsiFinalize">
                                    <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Kirim &amp; Kunci Nilai
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </form>
            </section>
            <?php
            $confirmContext = 'assessment';
            $canConfirmAssessment = !$isKetua && !$sudahFinal;
            require __DIR__ . '/confirm.php';
            ?>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>