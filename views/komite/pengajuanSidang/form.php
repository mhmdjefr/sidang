<?php
// views/komite/pengajuan-sidang/form.php
// Modal Detail (hanya baca), TANPA JavaScript: PHP membuat satu modal untuk setiap baris data.
// Tombol "Lihat" di index.php membuka modal baris itu lewat data-bs-target="#<awalan>-<id>".
// Style memakai class Bootstrap + class global style.css; warna tema lewat variabel CSS.
//
// Kunci data per baris ($rows dari controller):
//   id, mahasiswa, nim, tanggal, prodi, kelas,
//   anggota   : [['nama'=>, 'nim'=>], ...]
//   dosen     : [['nama'=>, 'nip'=>], ...]
//   topik_dosen, topik_sendiri, judul, sub_judul, abstrak, studi_kasus,
//   referensi : [['tipe'=>'nasional|internasional', 'penulis'=>, 'judul'=>, 'sumber'=>, 'url'=>], ...]

$modalId       = $modalFormId ?? ($modalId ?? 'modalForm');      // awalan id modal
$scheduleModalId = $scheduleModalId ?? 'modalFormJadwalSidang';
$rows          = $rows ?? [];
$slug          = $slug ?? '';
$formatTanggal = $formatTanggal ?? fn($d) => $d ?: '-';

// tampilkan nilai (aman dari HTML); kosong -> "-"
$show = fn($v) => ($v === null || $v === '') ? '-' : htmlspecialchars((string) $v);

// jenis referensi: kunci 'tipe' di data => judul kelompok
$jenisReferensi = ['nasional' => 'Jurnal Nasional', 'internasional' => 'Jurnal Internasional'];
// referensi tanpa 'tipe' (teks biasa dari kolom referensi) masuk kelompok "Daftar Referensi"
$semuaJenis = $jenisReferensi + ['lainnya' => 'Daftar Referensi'];
?>

<?php foreach ($rows as $item): ?>
    <?php
    $mid     = $modalId . '-' . $item['id'];            // id unik modal untuk baris ini
    $refs    = $item['referensi'] ?? [];
    $anggota = $item['anggota'] ?? [];
    $dosen   = $item['dosen'] ?? [];
    ?>

    <!-- Modal Bootstrap: Detail untuk satu baris -->
    <div class="modal fade" id="<?= htmlspecialchars($mid) ?>" tabindex="-1" aria-labelledby="<?= htmlspecialchars($mid) ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

                <!-- HEADER MODAL -->
                <div class="modal-header px-4 py-3 border-bottom align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <!-- Aksen garis biru vertikal di sebelah kiri judul -->
                        <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                        <div>
                            <h5 class="fw-bold mb-0" id="<?= htmlspecialchars($mid) ?>Label" style="color: var(--primary);">Detail Pengajuan Sidang</h5>
                            <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Penjadwalan Sidang Tugas Akhir</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- BODY MODAL -->
                <div class="modal-body bg-light scroll-thin">

                    <!-- ---------- Informasi Mahasiswa ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Informasi Mahasiswa</h6>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Nama Mahasiswa &amp; NIM</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['mahasiswa'] ?? '') ?><?= !empty($item['nim']) ? ' (' . htmlspecialchars($item['nim']) . ')' : '' ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Tanggal Pengajuan</div>
                                <div class="d-flex justify-content-between align-items-center rounded-2 border bg-light px-3 py-2">
                                    <span><?= htmlspecialchars($formatTanggal($item['tanggal'] ?? null)) ?></span>
                                    <i class="bi bi-calendar3 text-muted"></i>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Program Studi</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['prodi'] ?? '') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Kelas</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['kelas'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- ---------- Anggota Kelompok (tampil jika ada anggota) ---------- -->
                    <?php if (!empty($anggota)): ?>
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Anggota Kelompok</h6>

                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($anggota as $i => $a): ?>
                                <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0"
                                          style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);"><?= $i + 1 ?></span>
                                    <span class="flex-grow-1">
                                        <span class="d-block"><?= $show($a['nama'] ?? '') ?></span>
                                        <small class="text-muted">
                                            NIM: <?= $show($a['nim'] ?? '') ?> |
                                            <?= $show($a['program_studi'] ?? '') ?> |
                                            <?= $show($a['kelas'] ?? '') ?>
                                        </small>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- ---------- Dosen Pembimbing ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Dosen Pembimbing</h6>

                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($dosen as $d): ?>
                                <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                                    <span class="flex-grow-1"><?= $show($d['nama'] ?? '') ?></span>
                                    <small class="text-nowrap">NIP: <?= $show($d['nip'] ?? '') ?></small>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($dosen)): ?>
                                <div class="text-muted small">-</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ---------- Rincian Topik & Judul Penelitian ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Rincian Topik &amp; Judul Penelitian</h6>

                        <div class="d-flex flex-column gap-3">
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Topik dari Dosen</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show(!empty($item['topik_sendiri']) ? '' : ($item['topik_dosen'] ?? '')) ?></div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Topik / Judul Usulan</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['judul'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Sub Judul</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['sub_judul'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Abstrak Ringkas</div>
                                <div class="rounded-2 border bg-light px-3 py-2 small" style="line-height: 1.7;"><?= $show($item['abstrak'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label small mb-1" style="color: var(--color-text-desc);">Studi Kasus</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['studi_kasus'] ?? '') ?></div>
                            </div>
                        </div>

                        <!-- Referensi Pustaka (hanya tampil jika ada referensi) -->
                        <?php if (!empty($refs)): ?>
                        <div class="border-top pt-3 mt-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <span class="small fw-semibold" style="color: var(--primary);">Referensi Pustaka</span>
                                <span class="badge rounded-1 fw-semibold" style="background: var(--color-secondary); color: var(--primary);"><?= count($refs) ?> Referensi Terlampir</span>
                            </div>

                            <?php foreach ($semuaJenis as $tipe => $judulKelompok): ?>
                                <?php $list = array_values(array_filter($refs, fn($r) => $tipe === 'lainnya'
                                    ? !isset($jenisReferensi[$r['tipe'] ?? ''])
                                    : ($r['tipe'] ?? '') === $tipe)); ?>
                                <?php if ($list): ?>
                                    <div class="mb-3">
                                        <span class="badge rounded-1 text-uppercase fw-semibold mb-2"
                                              style="background: var(--color-secondary); color: var(--primary);">
                                            <?= htmlspecialchars($judulKelompok) ?>
                                        </span>

                                        <div class="d-flex flex-column gap-2">
                                            <?php foreach ($list as $n => $r): ?>
                                                <div class="rounded-2 border bg-light px-3 py-2 small">
                                                    <div>
                                                        <strong><?= $n + 1 ?>.</strong>
                                                        <?php if (isset($r['referensi'])): ?>
                                                            <?= htmlspecialchars($r['referensi']) ?>
                                                        <?php else: ?>
                                                            <?= htmlspecialchars($r['penulis'] ?? '') ?>, "<em><?= htmlspecialchars($r['judul'] ?? '') ?></em>", <?= htmlspecialchars($r['sumber'] ?? '') ?>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if (!empty($r['url']) && preg_match('#^https?://#i', $r['url'])): ?>
                                                        <a href="<?= htmlspecialchars($r['url']) ?>" target="_blank" rel="noopener noreferrer"
                                                           class="d-inline-flex align-items-center gap-1 text-decoration-none mt-1" style="color: var(--primary);">
                                                            <i class="bi bi-box-arrow-up-right"></i> <?= htmlspecialchars($r['url']) ?>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- FOOTER MODAL -->
                <div class="modal-footer px-4 py-2 bg-white border-top">
                    <button type="button" class="btn btn-sidang-outline" style="font-size: 14px;" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-sidang" style="font-size: 14px;"
                            data-bs-dismiss="modal" data-bs-toggle="modal"
                            data-bs-target="#<?= htmlspecialchars($scheduleModalId, ENT_QUOTES, 'UTF-8') ?>"
                            data-application-id="<?= (int) $item['id'] ?>">
                        Jadwalkan
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>