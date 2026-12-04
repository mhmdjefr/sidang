<?php
/**
 * views/komite/pembagianBimbingan/form.php
 *
 * Modal-modal untuk halaman Pembagian Bimbingan:
 *   1. Modal Tambah   (#modalFormPembagianBimbingan-tambah)
 *   2. Modal Detail   (#modalFormPembagianBimbingan-detail-{dosenId})  — per dosen
 *   3. Modal Edit     (#modalFormPembagianBimbingan-ubah-{dosenId})    — per dosen
 *
 * Variabel yang diharapkan dari index.php (sudah bernilai default):
 *   $modalFormId, $slug, $rows, $dosenList, $pilihanKelompok, $e
 */

$modalId        = $modalFormId ?? 'modalFormPembagianBimbingan';
$slug           = $slug ?? 'komite/pembagian-bimbingan';
$rows           = $rows ?? [];
$dosenList      = $dosenList ?? [];
$pilihanKelompok = $pilihanKelompok ?? [];
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

/* ── helper: inisial dari nama dosen ── */
$inisialDosen = function ($nama) {
    $inisial = '';
    foreach (array_slice(preg_split('/\s+/', trim((string) $nama)), 0, 2) as $bagian) {
        $inisial .= mb_strtoupper(mb_substr($bagian, 0, 1));
    }
    return $inisial !== '' ? $inisial : 'D';
};

/* ── helper: label dropdown pilihan kelompok/individu ── */
$labelPilihan = function ($pilihan) {
    if (($pilihan['tipe'] ?? 'individu') === 'kelompok') {
        $namaKelompok = trim((string) ($pilihan['nama_kelompok'] ?? ''));
        $namaKelompok = $namaKelompok !== '' ? $namaKelompok : 'Kelompok ' . (int) ($pilihan['kelompok_id'] ?? 0);
        $jumlahAnggota = count($pilihan['anggota'] ?? []);

        return $namaKelompok . ' (' . $jumlahAnggota . ' mahasiswa)';
    }
    $anggota = $pilihan['anggota'][0] ?? [];
    return ($anggota['nama'] ?? '') . ' (NIM: ' . ($anggota['nim'] ?? '') . ')';
};

/* ── helper: deskripsi singkat semua anggota ── */
$deskripsiAnggota = function ($pilihan) {
    $anggota = [];
    foreach ($pilihan['anggota'] ?? [] as $mahasiswa) {
        $anggota[] = $mahasiswa['nama'] . ' (' . $mahasiswa['nim'] . ')';
    }
    return implode(', ', $anggota);
};

/* ── render: satu tombol pilihan di dropdown mahasiswa ── */
$renderPilihan = function ($pilihan) use ($e, $labelPilihan, $deskripsiAnggota) {
    $label      = $labelPilihan($pilihan);
    $anggota    = $deskripsiAnggota($pilihan);
    $pencarian  = $label . ' ' . $anggota;
    $anggotaJson = json_encode(
        $pilihan['anggota'],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
    );
    ?>
    <button type="button"
            class="list-group-item list-group-item-action text-start js-group-choice"
            role="option" aria-selected="false"
            data-group-id="<?= (int) $pilihan['kelompok_id'] ?>"
            data-label="<?= $e($label) ?>"
            data-search="<?= $e($pencarian) ?>"
            data-roster="<?= $e($anggotaJson) ?>">
        <span class="d-block fw-medium"><?= $e($label) ?></span>
        <?php if (($pilihan['tipe'] ?? 'individu') === 'kelompok'): ?>
            <small class="d-block text-secondary">
                <i class="bi bi-people-fill me-1"></i>Anggota: <?= $e($anggota) ?>
            </small>
        <?php else: ?>
            <?php $mhs = $pilihan['anggota'][0] ?? []; ?>
            <small class="d-block text-secondary">
                <?= $e(trim(($mhs['program_studi'] ?? '') . ' • ' . ($mhs['kelas'] ?? ''), ' •')) ?>
            </small>
        <?php endif; ?>
    </button>
    <?php
};

/* ── render: satu tombol pilihan di dropdown dosen ── */
$renderPilihanDosen = function ($dosen) use ($e) {
    $label     = $dosen['dosen'] . ' (NIP: ' . $dosen['nip'] . ')';
    $pencarian = $dosen['dosen'] . ' ' . $dosen['nip'];
    ?>
    <button type="button"
            class="list-group-item list-group-item-action text-start js-dosen-choice"
            role="option" aria-selected="false"
            data-dosen-id="<?= (int) $dosen['dosen_id'] ?>"
            data-label="<?= $e($label) ?>"
            data-dosen-nama="<?= $e($dosen['dosen']) ?>"
            data-dosen-nip="<?= $e($dosen['nip']) ?>"
            data-search="<?= $e($pencarian) ?>">
        <span class="d-block fw-medium"><?= $e($dosen['dosen']) ?></span>
        <small class="d-block text-secondary">NIP: <?= $e($dosen['nip']) ?></small>
    </button>
    <?php
};

/* ── render: satu baris mahasiswa di panel "Mahasiswa Terdaftar" ── */
$renderMahasiswa = function ($mahasiswa, $kelompokId, $bolehHapus = false) use ($e) {
    ?>
    <div class="d-flex align-items-center gap-3 border-bottom py-2 js-selected-student"
         data-selected-group="<?= (int) $kelompokId ?>">
        <div class="flex-grow-1 min-w-0">
            <div class="fw-semibold"><?= $e($mahasiswa['nama'] ?? '') ?></div>
            <div class="small text-secondary">
                NIM <?= $e($mahasiswa['nim'] ?? '') ?>
                <?php if (!empty($mahasiswa['program_studi'])): ?>
                    &bull; <?= $e($mahasiswa['program_studi']) ?>
                <?php endif; ?>
                <?php if (!empty($mahasiswa['kelas'])): ?>
                    &bull; <?= $e($mahasiswa['kelas']) ?>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($bolehHapus): ?>
            <button type="button"
                    class="btn btn-link text-danger p-1 js-remove-group flex-shrink-0"
                    data-group-id="<?= (int) $kelompokId ?>"
                    title="Hapus mahasiswa ini"
                    aria-label="Hapus mahasiswa ini">
                <i class="bi bi-x-lg"></i>
            </button>
        <?php endif; ?>
    </div>
    <?php
};
?>

<!-- ================================================================
     MODAL 1 — TAMBAH PEMBAGIAN BIMBINGAN
     ================================================================ -->
<div class="modal fade" id="<?= $e($modalId . '-tambah') ?>"
     tabindex="-1"
     aria-labelledby="<?= $e($modalId . '-tambah-label') ?>"
     aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <form method="POST"
                  action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>"
                  class="js-pembagian-form d-flex flex-column flex-grow-1">

                <!-- Header -->
                <div class="modal-header px-4 py-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rounded-pill"
                              style="width:6px;height:32px;background:var(--primary);"></span>
                        <div>
                            <h5 class="fw-bold mb-0"
                                id="<?= $e($modalId . '-tambah-label') ?>"
                                style="color:var(--primary);">
                                Formulir Pembagian Bimbingan
                            </h5>
                            <small class="text-secondary">
                                Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Penjadwalan Sidang Tugas Akhir
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <!-- Body -->
                <div class="modal-body bg-light scroll-thin">

                    <!-- Dosen Pembimbing -->
                    <section class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <label for="<?= $e($modalId . '-dosen') ?>"
                               class="form-label fw-bold small text-uppercase"
                               style="color:var(--primary);">
                            Dosen Pembimbing <span class="text-danger">*</span>
                        </label>
                        <div class="position-relative js-dosen-wrapper">
                            <input type="hidden"
                                   name="dosen_id"
                                   class="js-dosen-id"
                                   id="<?= $e($modalId . '-dosen-id') ?>"
                                   value="" required>
                            <input type="text"
                                   class="form-control js-dosen-search pe-5"
                                   id="<?= $e($modalId . '-dosen') ?>"
                                   placeholder="Pilih dosen pembimbing..."
                                   autocomplete="off" role="combobox"
                                   aria-expanded="false" required>
                            <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                <i class="bi bi-chevron-down js-combobox-arrow"></i>
                            </span>
                            <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-dosen-options"
                                 role="listbox"
                                 style="z-index:1060;max-height:16rem;overflow-y:auto;">
                                <?php foreach ($dosenList as $dosen): ?>
                                    <?php $renderPilihanDosen($dosen); ?>
                                <?php endforeach; ?>
                                <div class="list-group-item small text-secondary d-none js-dosen-empty">
                                    Tidak ada dosen yang cocok.
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Pilih Mahasiswa -->
                    <section class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <label for="<?= $e($modalId . '-cari-tambah') ?>"
                               class="form-label fw-bold small text-uppercase"
                               style="color:var(--primary);">
                            Mahasiswa <span class="text-danger">*</span>
                        </label>
                        <div class="position-relative js-group-wrapper">
                            <input type="text"
                                   class="form-control js-group-search pe-5"
                                   id="<?= $e($modalId . '-cari-tambah') ?>"
                                   placeholder="Cari nama mahasiswa, NIM, atau nama kelompok..."
                                   autocomplete="off" role="combobox" aria-expanded="false">
                            <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                <i class="bi bi-chevron-down js-combobox-arrow"></i>
                            </span>
                            <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-group-options"
                                 role="listbox"
                                 style="z-index:1060;max-height:16rem;overflow-y:auto;">
                                <?php foreach ($pilihanKelompok as $pilihan): ?>
                                    <?php if ($pilihan['dosen_id'] === null): ?>
                                        <?php $renderPilihan($pilihan); ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <div class="list-group-item small text-secondary d-none js-group-empty">
                                    Tidak ada pilihan yang cocok.
                                </div>
                            </div>
                        </div>
                        <small class="form-text text-secondary mt-1">
                            <i class="bi bi-info-circle me-1"></i>
                            Hanya pendaftaran yang telah diterima dan anggota yang disetujui yang tersedia.
                        </small>
                    </section>

                    <!-- Mahasiswa Terdaftar -->
                    <section class="card border bg-white shadow-sm rounded-3 p-4 js-selected-panel">
                        <h6 class="form-label fw-bold small text-uppercase" style="color:var(--primary);">
                            Mahasiswa Terdaftar
                        </h6>
                        <p class="small text-secondary mb-2">
                            Untuk kelompok, menghapus satu mahasiswa akan melepas seluruh kelompok dari dosen ini.
                        </p>
                        <div class="js-selected-groups">
                            <div class="small text-secondary py-2 js-no-students">
                                Belum ada mahasiswa dipilih.
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Footer -->
                <div class="modal-footer px-4 py-3 bg-white border-top d-flex flex-column flex-sm-row
                            align-items-stretch align-items-sm-center justify-content-between gap-2">
                    <small class="text-secondary">
                        <i class="bi bi-info-circle me-1"></i>Pastikan data bimbingan mahasiswa telah sesuai
                    </small>
                    <div class="d-flex flex-wrap justify-content-end gap-2">
                        <button type="button"
                                class="btn btn-outline-danger text-nowrap"
                                data-bs-dismiss="modal">
                            Batal
                        </button>
                        <button type="submit" class="btn btn-sidang text-nowrap">
                            <i class="bi bi-check-lg me-1"></i>Simpan Pembagian Bimbingan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- ================================================================
     MODAL 2 & 3 — DETAIL + EDIT — per baris dosen
     ================================================================ -->
<?php foreach ($rows as $row): ?>
    <?php
    $dosenId  = (int) $row['dosen_id'];
    $detailId = $modalId . '-detail-' . $dosenId;
    $editId   = $modalId . '-ubah-' . $dosenId;
    ?>

    <!-- ── MODAL DETAIL ── -->
    <div class="modal fade" id="<?= $e($detailId) ?>"
         tabindex="-1"
         aria-labelledby="<?= $e($detailId . '-label') ?>"
         aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

                <!-- Header -->
                <div class="modal-header px-4 py-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rounded-pill"
                              style="width:6px;height:32px;background:var(--primary);"></span>
                        <div>
                            <h5 class="fw-bold mb-0"
                                id="<?= $e($detailId . '-label') ?>"
                                style="color:var(--primary);">
                                Detail Bimbingan
                            </h5>
                            <small class="text-secondary">
                                Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Penjadwalan Sidang Tugas Akhir
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <!-- Body -->
                <div class="modal-body bg-light scroll-thin">

                    <!-- Info Dosen -->
                    <section class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold text-uppercase mb-3" style="color:var(--primary);">
                            Dosen Pembimbing
                        </h6>
                        <div class="d-flex align-items-center gap-3">
                            <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                  style="width:48px;height:48px;background:var(--color-secondary);color:var(--primary);font-size:.9rem;">
                                <?= $e($inisialDosen($row['dosen'])) ?>
                            </span>
                            <div>
                                <div class="fw-semibold fs-6"><?= $e($row['dosen']) ?></div>
                                <small class="text-secondary">NIP: <?= $e($row['nip']) ?></small>
                            </div>
                            <span class="ms-auto badge rounded-pill px-3 py-2"
                                  style="background:var(--color-secondary);color:var(--primary);font-size:.78rem;">
                                <?= (int) $row['total_mahasiswa'] ?> Mahasiswa
                            </span>
                        </div>
                    </section>

                    <!-- Daftar Mahasiswa -->
                    <section class="card border bg-white shadow-sm rounded-3 p-4">
                        <h6 class="fw-bold text-uppercase mb-3" style="color:var(--primary);">
                            Mahasiswa Terdaftar
                        </h6>
                        <?php foreach ($row['mahasiswa'] as $nomor => $mahasiswa): ?>
                            <div class="border rounded-3 p-3 mb-2">
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold small flex-shrink-0"
                                          style="width:32px;height:32px;background:var(--primary);">
                                        <?= $nomor + 1 ?>
                                    </span>
                                    <div>
                                        <div class="fw-semibold"><?= $e($mahasiswa['nama']) ?></div>
                                        <small class="text-secondary">NIM: <?= $e($mahasiswa['nim']) ?></small>
                                    </div>
                                    <?php if (($mahasiswa['tipe'] ?? '') === 'kelompok'): ?>
                                        <span class="ms-auto badge rounded-pill small px-2"
                                              style="background:#E8F4FD;color:#0369A1;font-size:.7rem;">
                                            Kelompok
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label small text-secondary mb-1">Program Studi</label>
                                        <div class="form-control bg-light">
                                            <?= $e($mahasiswa['program_studi'] ?: '-') ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small text-secondary mb-1">Kelas</label>
                                        <div class="form-control bg-light">
                                            <?= $e($mahasiswa['kelas'] ?: '-') ?>
                                        </div>
                                    </div>
                                </div>
                                <?php if (($mahasiswa['tipe'] ?? '') === 'kelompok'): ?>
                                    <small class="d-block mt-2 text-secondary">
                                        <i class="bi bi-people me-1"></i>Kelompok: <?= $e($mahasiswa['nama_kelompok']) ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$row['mahasiswa']): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-person-x fs-3 text-secondary"></i>
                                <p class="text-secondary mt-2 mb-0">Belum ada mahasiswa terdaftar.</p>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>

                <!-- Footer -->
                <div class="modal-footer px-4 py-3 bg-white border-top d-flex justify-content-between">
                    <small class="text-secondary">
                        <i class="bi bi-info-circle me-1"></i>Pastikan data bimbingan mahasiswa telah sesuai
                    </small>
                    <div class="d-flex gap-2">
                        <button type="button"
                                class="btn btn-sidang btn-sm text-nowrap"
                                data-bs-dismiss="modal"
                                data-bs-toggle="modal"
                                data-bs-target="#<?= $e($editId) ?>">
                            <i class="bi bi-pencil-fill me-1"></i>Edit Bimbingan
                        </button>
                        <button type="button"
                                class="btn btn-outline-secondary text-nowrap"
                                data-bs-dismiss="modal">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <!-- ── MODAL EDIT ── -->
    <div class="modal fade" id="<?= $e($editId) ?>"
         tabindex="-1"
         aria-labelledby="<?= $e($editId . '-label') ?>"
         aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <form method="POST"
                      action="<?= $e(BASE_URL . '/' . $slug . '/' . $dosenId . '/update') ?>"
                      class="js-pembagian-form d-flex flex-column flex-grow-1">

                    <!-- Header -->
                    <div class="modal-header px-4 py-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <span class="rounded-pill bg-primary" style="width: 6px; height: 32px;"></span>
                            <div>
                                <h5 class="fw-bold mb-0"
                                    id="<?= $e($editId . '-label') ?>"
                                    style="color:var(--primary);">
                                    Formulir Edit Bimbingan
                                </h5>
                                <small class="text-secondary">
                                    Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Penjadwalan Sidang Tugas Akhir
                                </small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <!-- Body -->
                    <div class="modal-body bg-light scroll-thin">

                        <!-- Info Dosen (readonly) -->
                        <section class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                            <h6 class="form-label fw-bold small text-uppercase" style="color:var(--primary);">
                                Dosen Pembimbing
                            </h6>
                            <div class="d-flex align-items-center gap-3">
                                <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                      style="width:48px;height:48px;background:var(--color-secondary);color:var(--primary);font-size:.9rem;">
                                    <?= $e($inisialDosen($row['dosen'])) ?>
                                </span>
                                <div>
                                    <div class="fw-semibold"><?= $e($row['dosen']) ?></div>
                                    <small class="text-secondary"><?= $e($row['nip']) ?></small>
                                </div>
                            </div>
                        </section>

                        <!-- Tambah Mahasiswa -->
                        <section class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                            <label for="<?= $e($editId . '-cari') ?>"
                                   class="form-label fw-bold small text-uppercase"
                                   style="color:var(--primary);">
                                Mahasiswa
                            </label>
                            <div class="position-relative js-group-wrapper">
                                <input type="text"
                                       class="form-control js-group-search pe-5"
                                       id="<?= $e($editId . '-cari') ?>"
                                       placeholder="Cari nama mahasiswa, NIM, atau nama kelompok..."
                                       autocomplete="off" role="combobox" aria-expanded="false">
                                <span class="position-absolute end-0 top-50 translate-middle-y me-3 pe-none text-secondary">
                                    <i class="bi bi-chevron-down js-combobox-arrow"></i>
                                </span>
                                <div class="list-group position-absolute top-100 start-0 w-100 shadow-sm d-none js-group-options"
                                     role="listbox"
                                     style="z-index:1060;max-height:16rem;overflow-y:auto;">
                                    <?php foreach ($pilihanKelompok as $pilihan): ?>
                                        <?php if ($pilihan['dosen_id'] === null || $pilihan['dosen_id'] === $dosenId): ?>
                                            <?php $renderPilihan($pilihan); ?>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                    <div class="list-group-item small text-secondary d-none js-group-empty">
                                        Tidak ada pilihan yang cocok.
                                    </div>
                                </div>
                            </div>
                            <small class="form-text text-secondary mt-1">
                                <i class="bi bi-info-circle me-1"></i>
                                Kelompok yang sudah terdaftar pada dosen lain tidak dapat dipilih.
                            </small>
                        </section>

                        <!-- Mahasiswa Terdaftar -->
                        <section class="card border bg-white shadow-sm rounded-3 p-4 js-selected-panel">
                            <h6 class="form-label fw-bold small text-uppercase" style="color:var(--primary);">
                                Mahasiswa Terdaftar
                            </h6>
                            <p class="small text-secondary mb-2">
                                Untuk kelompok, menghapus satu mahasiswa akan melepas seluruh kelompok dari dosen ini.
                            </p>
                            <div class="js-selected-groups">
                                <?php foreach ($row['kelompok'] as $kelompok): ?>
                                    <input type="hidden"
                                           name="kelompok_ids[]"
                                           value="<?= (int) $kelompok['kelompok_id'] ?>"
                                           data-selected-group-id="<?= (int) $kelompok['kelompok_id'] ?>">
                                <?php endforeach; ?>
                                <?php foreach ($row['mahasiswa'] as $mahasiswa): ?>
                                    <?php $renderMahasiswa($mahasiswa, $mahasiswa['kelompok_id'], true); ?>
                                <?php endforeach; ?>
                                <div class="small text-secondary py-2 js-no-students <?= $row['mahasiswa'] ? 'd-none' : '' ?>">
                                    Belum ada mahasiswa terdaftar.
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- Footer -->
                    <div class="modal-footer px-4 py-3 bg-white border-top d-flex flex-column flex-sm-row
                                align-items-stretch align-items-sm-center justify-content-between gap-2">
                        <small class="text-secondary">
                            <i class="bi bi-info-circle me-1"></i>Pastikan data bimbingan mahasiswa telah sesuai
                        </small>
                        <div class="d-flex flex-wrap justify-content-end gap-2">
                            <button type="button"
                                    class="btn btn-outline-danger text-nowrap"
                                    data-bs-dismiss="modal">
                                Batal
                            </button>
                            <button type="submit" class="btn btn-sidang text-nowrap">
                                <i class="bi bi-check-lg me-1"></i>Simpan Pembagian Bimbingan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>
