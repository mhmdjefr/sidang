<?php
// views/komite/pembahasanSkripsi/form.php
// Modal Detail (hanya baca) dan Edit, TANPA JavaScript untuk mengisi data:
// PHP membuat dua modal untuk setiap baris data.
// Tombol di index.php membuka modal baris itu lewat
//   data-bs-target="#<awalan>-Detail-<id>"  dan  "#<awalan>-Edit-<id>".
// Style memakai class Bootstrap; warna tema lewat variabel CSS (--primary, --color-secondary).

$modalId        = $modalFormId ?? ($modalId ?? 'modalFormPembahasanSkripsi');   // awalan id modal
$slug           = $slug ?? 'komite/pembahasan-skripsi';
$rows           = $rows ?? [];
$topikDosenList = $topikDosenList ?? [];
$formatTanggal  = $formatTanggal ?? fn($d) => $d ?: '-';

// tampilkan nilai (aman dari HTML); kosong -> "-"
$show = fn($v) => ($v === null || $v === '') ? '-' : htmlspecialchars((string) $v);
$e    = fn($v) => htmlspecialchars((string) $v);

// jenis referensi: kunci 'tipe' di data => judul kelompok
$jenisReferensi = ['nasional' => 'Jurnal Nasional', 'internasional' => 'Jurnal Internasional'];

// ====================================================================
// BAGIAN YANG DIPAKAI BERSAMA OLEH MODAL DETAIL DAN EDIT
// ====================================================================

// Card 1-3: Informasi Mahasiswa/Kelompok, Anggota Kelompok, Dosen Pembimbing (hanya baca)
$renderInfo = function ($item) use ($show, $formatTanggal) {
    $isKelompok = ($item['tipe'] ?? 'individu') === 'kelompok';
    ?>
    <!-- ---------- Informasi Mahasiswa / Kelompok ---------- -->
    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);"><?= $isKelompok ? 'Informasi Kelompok' : 'Informasi Mahasiswa' ?></h6>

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
                <div class="d-flex justify-content-between align-items-center rounded-2 border bg-light px-3 py-2">
                    <span><?= htmlspecialchars($formatTanggal($item['tanggal'] ?? null)) ?></span>
                    <i class="bi bi-calendar3 text-muted"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- ---------- Anggota Kelompok (hanya jika kelompok) ---------- -->
    <?php if ($isKelompok): ?>
        <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
            <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Anggota Kelompok</h6>

            <div class="d-flex flex-column gap-2">
                <?php foreach (($item['anggota'] ?? []) as $i => $a): ?>
                    <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0"
                              style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);"><?= $i + 1 ?></span>
                        <span class="flex-grow-1">
                            <span class="d-block fw-semibold"><?= $show($a['nama'] ?? '') ?></span>
                            <small class="d-block text-muted">NIM: <?= $show($a['nim'] ?? '') ?></small>
                            <small class="d-block text-muted">Sub Judul: <?= $show($a['sub_judul'] ?? '') ?></small>
                        </span>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($item['anggota'])): ?>
                    <div class="text-muted small">-</div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ---------- Dosen Pembimbing ---------- -->
    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Dosen Pembimbing</h6>

        <?php
        $dosenList = !empty($item['dosen']) && is_array($item['dosen'])
            ? (isset($item['dosen']['nama']) ? [$item['dosen']] : $item['dosen'])
            : [];
        ?>
        <div class="d-flex flex-column gap-2">
            <?php if (!empty($dosenList)): ?>
                <?php foreach ($dosenList as $i => $d): ?>
                    <div class="d-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2">
                        <?php if (count($dosenList) > 1): ?>
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0"
                                  style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);"><?= $i + 1 ?></span>
                        <?php endif; ?>
                        <span class="flex-grow-1"><?= $show(is_array($d) ? ($d['nama'] ?? '') : $d) ?></span>
                        <?php if (is_array($d) && !empty($d['nip'])): ?>
                            <small class="text-nowrap">NIP: <?= $show($d['nip']) ?></small>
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

// Referensi Pustaka (selalu hanya baca)
$renderReferensi = function ($refs, $catatan = '') use ($jenisReferensi) {
    ?>
    <div class="border-top pt-3 mt-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <span class="small fw-semibold" style="color: var(--primary);">Referensi Pustaka</span>
                <?php if ($catatan !== ''): ?>
                    <span class="text-muted small ms-1"><?= htmlspecialchars($catatan) ?></span>
                <?php endif; ?>
            </div>
            <span class="badge rounded-1 fw-semibold" style="background: var(--color-secondary); color: var(--primary);"><?= count($refs) ?> Referensi Terlampir</span>
        </div>

        <?php foreach ($jenisReferensi as $tipe => $judulKelompok): ?>
            <?php $list = array_values(array_filter($refs, fn($r) => ($r['tipe'] ?? $r['jenis'] ?? '') === $tipe)); ?>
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
                                    <span><?= htmlspecialchars($r['referensi'] ?? '') ?></span>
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
    <?php
};
?>

<?php foreach ($rows as $item): ?>
    <?php
    $id       = $e($item['id']);
    $detailId = $modalId . '-Detail-' . $id;     // id unik modal Detail untuk baris ini
    $editId   = $modalId . '-Edit-' . $id;       // id unik modal Edit untuk baris ini
    $refs     = $item['referensi'] ?? [];
    $judul    = $item['topik_usulan'] ?? $item['judul'] ?? '';
    $isKelompok = ($item['tipe'] ?? 'individu') === 'kelompok';
    ?>

    <!-- ===================================================================
         MODAL DETAIL (hanya baca)
         =================================================================== -->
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

                    <!-- ---------- Rincian Topik & Judul Penelitian ---------- -->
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

    <!-- ===================================================================
         MODAL EDIT (rincian topik & judul bisa diubah)
         =================================================================== -->
    <div class="modal fade" id="<?= $editId ?>" tabindex="-1" aria-labelledby="<?= $editId ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

                <div class="modal-header px-4 py-3 border-bottom align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                        <div>
                            <h5 class="fw-bold mb-0" id="<?= $editId ?>Label" style="color: var(--primary);">Edit Pembahasan Skripsi</h5>
                            <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Data Pembahasan Skripsi Mahasiswa</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form class="d-flex flex-column overflow-hidden" method="POST"
                      action="<?= BASE_URL ?>/<?= $slug ?>/<?= $id ?>/update">

                    <div class="modal-body bg-light scroll-thin px-4 py-3">

                        <?php $renderInfo($item); ?>

                        <!-- ---------- Rincian Topik & Judul Penelitian (bisa diedit) ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4">
                            <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                                <h6 class="fw-bold mb-0" style="color: var(--primary);">Rincian Topik &amp; Judul Penelitian</h6>
                                <span class="badge rounded-pill badge-aktif" style="font-size: 0.75rem;">
                                    <i class="bi bi-pencil-square"></i> Bagian ini dapat diedit
                                </span>
                            </div>

                            <div class="d-flex flex-column gap-3">
                                <div>
                                    <label class="form-label fw-semibold small" for="topik-<?= $id ?>">
                                        Topik dari Dosen <span class="text-muted fw-normal">(Pilih jika menggunakan topik dosen)</span>
                                    </label>
                                    <select class="form-select form-control-custom bg-white js-topik-dosen"
                                            id="topik-<?= $id ?>" name="topik_id" data-target="judul-<?= $id ?>">
                                        <option value="">-- Tidak Memilih Topik Dosen / Usulan Sendiri --</option>
                                        <?php foreach ($topikDosenList as $td): ?>
                                            <option value="<?= $e($td['id']) ?>"
                                                    data-judul="<?= $e($td['nama'] ?? '') ?>"
                                                    <?= (string) ($item['topik_id'] ?? '') === (string) $td['id'] ? 'selected' : '' ?>>
                                                <?= $e($td['nama'] ?? '') ?><?= !empty($td['dosen_nama']) ? ' — Dosen: ' . $e($td['dosen_nama']) : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted mt-1 d-block" style="font-size: 0.75rem;">
                                        Pilih dari daftar topik yang disediakan dosen, atau kosongkan untuk usulan sendiri.
                                    </small>
                                </div>

                                <div>
                                    <label class="form-label fw-semibold small" for="judul-<?= $id ?>">
                                        Topik / Judul Usulan <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control form-control-custom" id="judul-<?= $id ?>" name="judul"
                                           value="<?= $e($judul) ?>" required
                                           placeholder="Masukkan topik atau judul usulan skripsi...">
                                </div>

                                <?php if (($item['tipe'] ?? 'individu') === 'kelompok'): ?>
                                    <div class="small text-muted">
                                        Sub judul tiap mahasiswa ditampilkan pada bagian Anggota Kelompok dan tidak diubah bersama rincian kelompok.
                                    </div>
                                <?php else: ?>
                                    <div>
                                        <label class="form-label fw-semibold small" for="sub-<?= $id ?>">Sub Judul</label>
                                        <input type="text" class="form-control form-control-custom" id="sub-<?= $id ?>" name="sub_judul"
                                               value="<?= $e($item['sub_judul'] ?? '') ?>"
                                               placeholder="Masukkan sub judul skripsi (opsional)...">
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <label class="form-label fw-semibold small" for="abstrak-<?= $id ?>">Abstrak Ringkas</label>
                                    <textarea class="form-control form-control-custom" id="abstrak-<?= $id ?>" name="abstrak"
                                              rows="4" style="resize: none;"
                                              placeholder="Masukkan abstrak ringkas penelitian..."><?= $e($item['abstrak'] ?? '') ?></textarea>
                                </div>

                                <div>
                                    <label class="form-label fw-semibold small" for="studi-<?= $id ?>">Studi Kasus</label>
                                    <textarea class="form-control form-control-custom" id="studi-<?= $id ?>" name="studi_kasus"
                                              rows="2" style="resize: none;"
                                              placeholder="Contoh: PT. Industri Digital Indonesia, Rumah Sakit X, dll."><?= $e($item['studi_kasus'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <?php $renderReferensi($refs, '(Referensi bersifat tetap dan tidak dapat diedit)'); ?>
                        </div>
                    </div>

                    <div class="modal-footer px-4 py-3 bg-white border-top d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-sidang-outline" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sidang px-4"
                                style="background-color: var(--primary); border-color: var(--primary); color: #fff;">
                            <i class="bi bi-check-lg"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>