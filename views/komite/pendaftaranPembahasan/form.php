<?php
// views/komite/pendaftaranPembahasan/form.php
// Modal Detail (hanya baca), TANPA JavaScript: PHP membuat satu modal untuk setiap baris data.
// Tombol "Lihat" di index.php membuka modal baris itu lewat data-bs-target="#<awalan>-<id>".
// Style memakai class Bootstrap; warna tema lewat variabel CSS (--primary, --color-secondary).

$modalId       = $modalFormId ?? ($modalId ?? 'modalForm');      // awalan id modal
$rows          = $rows ?? [];
$formatTanggal = $formatTanggal ?? fn($d) => $d ?: '-';

// tampilkan nilai (aman dari HTML); kosong -> "-"
$show = fn($v) => ($v === null || $v === '') ? '-' : htmlspecialchars((string) $v);

// jenis referensi: kunci 'tipe' di data => judul kelompok
$jenisReferensi = ['nasional' => 'Jurnal Nasional', 'internasional' => 'Jurnal Internasional'];
?>

<?php foreach ($rows as $item): ?>
    <?php
    $mid  = $modalId . '-' . $item['id'];            // id unik modal untuk baris ini
    $refs = $item['referensi'] ?? [];
    $isKelompok = ($item['tipe'] ?? 'individu') === 'kelompok';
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
                            <h5 class="fw-bold mb-0" id="<?= htmlspecialchars($mid) ?>Label" style="color: var(--primary);">Pengajuan Topik Mahasiswa</h5>
                            <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Informasi Pengajuan Tugas Akhir</small>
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
                                <div class="form-label fw-semibold small"><?= $isKelompok ? 'Ketua Kelompok' : 'Nama Mahasiswa &amp; NIM' ?></div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['mahasiswa'] ?? '') ?><?= !empty($item['nim']) ? ' (' . htmlspecialchars($item['nim']) . ')' : '' ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label fw-semibold small">Tanggal Pengajuan</div>
                                <div class="d-flex justify-content-between align-items-center rounded-2 border bg-light px-3 py-2">
                                    <span><?= htmlspecialchars($formatTanggal($item['tanggal'] ?? null)) ?></span>
                                    <i class="bi bi-calendar3 text-muted"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ---------- Anggota Kelompok (hanya tampil jika kelompok) ---------- -->
                    <?php if ($isKelompok): ?>
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Anggota Kelompok</h6>

                        <div class="d-flex flex-column gap-2">
                            <?php foreach (($item['anggota'] ?? []) as $i => $a): ?>
                                <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0"
                                          style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);"><?= $i + 1 ?></span>
                                    <span class="flex-grow-1"><?= $show($a['nama'] ?? '') ?></span>
                                    <small class="text-nowrap">NIM: <?= $show($a['nim'] ?? '') ?></small>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($item['anggota'])): ?>
                                <div class="text-muted small">-</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- ---------- Dosen Pembimbing Pilihan ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Dosen Pembimbing Pilihan</h6>

                        <div class="d-flex flex-column gap-2">
                            <?php foreach (($item['dosen'] ?? []) as $i => $d): ?>
                                <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0"
                                          style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);"><?= $i + 1 ?></span>
                                    <span class="flex-grow-1"><?= $show($d['nama'] ?? '') ?></span>
                                    <small class="text-nowrap">NIP: <?= $show($d['nip'] ?? '') ?></small>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($item['dosen'])): ?>
                                <div class="text-muted small">-</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ---------- Rincian Topik & Judul Penelitian ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Rincian Topik &amp; Judul Penelitian</h6>

                        <div class="d-flex flex-column gap-3">
                            <div>
                                <div class="form-label fw-semibold small">Topik dari Dosen</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show(!empty($item['topik_sendiri']) ? '' : ($item['topik_dosen'] ?? '')) ?></div>
                            </div>
                            <div>
                                <div class="form-label fw-semibold small">Topik / Judul Usulan</div>
                                <div class="rounded-2 border bg-light px-3 py-2 fw-semibold"><?= $show($item['judul'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label fw-semibold small">Sub Judul</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['sub_judul'] ?? '') ?></div>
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

                        <!-- Referensi Pustaka -->
                        <div class="border-top pt-3 mt-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <span class="small fw-semibold" style="color: var(--primary);">Referensi Pustaka</span>
                                <span class="badge rounded-1 fw-semibold" style="background: var(--color-secondary); color: var(--primary);"><?= count($refs) ?> Referensi Terlampir</span>
                            </div>

                            <?php foreach ($jenisReferensi as $tipe => $judulKelompok): ?>
                                <?php $list = array_values(array_filter($refs, fn($r) => ($r['tipe'] ?? '') === $tipe)); ?>
                                <?php if ($list): ?>
                                    <div class="mb-3">
                                        <span 
                                            class="badge rounded-1 text-uppercase fw-semibold mb-2"
                                            style="background: var(--color-secondary); color: var(--primary);">
                                            <?= htmlspecialchars($judulKelompok) ?>
                                        </span>

                                        <div class="d-flex flex-column gap-2">
                                            <?php foreach ($list as $n => $r): ?>
                                                <div class="rounded-2 border bg-light px-3 py-2 small">
                                                    <div>
                                                        <strong><?= $n + 1 ?>.</strong>
                                                        <?= htmlspecialchars($r['penulis'] ?? '') ?>, "<em><?= htmlspecialchars($r['judul'] ?? '') ?></em>", <?= htmlspecialchars($r['sumber'] ?? '') ?>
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

                            <?php if (empty($refs)): ?>
                                <div class="text-muted small">-</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <!-- FOOTER MODAL -->
                <div class="modal-footer px-4 py-2 bg-white border-top d-flex align-items-center">                
                    <div class="d-flex gap-4 justify-content-end w-25">
                        <button type="button" class="btn w-50" 
                        style="font-size: 14px;color: #fff !important; background-color: var(--danger) !important; border-color: var(--danger) !important;" data-bs-target="#">
                            Tolak
                        </button>                            
                        <button type="button" class="btn w-50" 
                        style="font-size: 14px;color: #fff !important; background-color: var(--success) !important; border-color: var(--success) !important;" data-bs-target="#">
                            Terima
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>