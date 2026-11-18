<?php
// views/komite/pembahasanSkripsi/form.php
// Modal Detail dan Edit untuk Pembahasan Skripsi Mahasiswa.
// Referensi mode: views/komite/mahasiswa/form.php & views/komite/mahasiswa/index.php.

$modalId        = $modalFormId ?? ($modalId ?? 'modalFormPembahasanSkripsi');
$slug           = $slug ?? 'komite/pembahasan-skripsi';
$topikDosenList = $topikDosenList ?? [];
?>

<!-- Modal Bootstrap: satu modal untuk Detail dan Edit -->
<div class="modal fade" id="<?= htmlspecialchars($modalId) ?>" tabindex="-1" aria-labelledby="<?= htmlspecialchars($modalId) ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            <!-- HEADER MODAL -->
            <div class="modal-header px-4 py-3 border-bottom align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <!-- Aksen garis biru vertikal di sebelah kiri judul -->
                    <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                    <div>
                        <h5 class="fw-bold mb-0 js-form-title" id="<?= htmlspecialchars($modalId) ?>Label" style="color: var(--primary);"
                            data-title-edit="Edit Pembahasan Skripsi"
                            data-title-detail="Detail Pembahasan Skripsi">
                            Detail Pembahasan Skripsi
                        </h5>
                        <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Data Pembahasan Skripsi Mahasiswa</small>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- FORM & BODY MODAL -->
            <form class="js-form d-flex flex-column overflow-hidden" action="" method="POST">
                <input type="hidden" name="id" id="field-id">

                <div class="modal-body bg-light scroll-thin px-4 py-3">

                    <!-- ---------- 1. Informasi Mahasiswa / Kelompok (Read-only) ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);" id="heading-info-mahasiswa">
                            Informasi Mahasiswa
                        </h6>

                        <div class="d-flex flex-column gap-3">
                            <!-- Field Nama Kelompok (Hanya jika kelompok) -->
                            <div id="wrapper-kelompok" class="d-none">
                                <div class="form-label fw-semibold small">Nama Kelompok</div>
                                <div class="rounded-2 border bg-light px-3 py-2" id="val-nama-kelompok">-</div>
                            </div>

                            <!-- Mahasiswa / Ketua Kelompok -->
                            <div>
                                <div class="form-label fw-semibold small" id="label-mahasiswa">Nama Mahasiswa &amp; NIM</div>
                                <div class="rounded-2 border bg-light px-3 py-2 d-flex justify-content-between align-items-center">
                                    <span id="val-mahasiswa">-</span>
                                    <span id="val-nim">NIM: -</span>
                                </div>
                            </div>

                            <!-- Program Studi & Kelas (Hanya jika individu) -->
                            <div class="row g-3" id="wrapper-prodi-kelas">
                                <div class="col-6">
                                    <div class="form-label fw-semibold small">Program Studi</div>
                                    <div class="rounded-2 border bg-light px-3 py-2" id="val-prodi">-</div>
                                </div>
                                <div class="col-6">
                                    <div class="form-label fw-semibold small">Kelas</div>
                                    <div class="rounded-2 border bg-light px-3 py-2" id="val-kelas">-</div>
                                </div>
                            </div>

                            <!-- Tanggal Pengajuan -->
                            <div>                                
                                <div class="form-label fw-semibold small">Tanggal Pengajuan</div>
                                <div class="d-flex justify-content-between align-items-center rounded-2 border bg-light px-3 py-2">
                                    <span id="val-tanggal">-</span>
                                    <i class="bi bi-calendar3 text-muted"></i>
                                </div>                                
                            </div>
                        </div>
                    </div>

                    <!-- ---------- 2. Anggota Kelompok (Read-only, tampil jika tipe kelompok) ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3 d-none" id="wrapper-anggota">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Anggota Kelompok</h6>
                        <div class="d-flex flex-column gap-2" id="list-anggota">
                            <!-- Diisi via JavaScript -->
                        </div>
                    </div>

                    <!-- ---------- 3. Dosen Pembimbing Pilihan (Read-only) ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Dosen Pembimbing</h6>
                        <div class="d-flex flex-column gap-2" id="list-dosen">
                            <!-- Diisi via JavaScript -->
                        </div>
                    </div>

                    <!-- ---------- 4. Rincian Topik & Judul Penelitian (Bisa Diedit di Mode Edit) ---------- -->
                    <div class="card border bg-white shadow-sm rounded-3 p-4">
                        <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                            <h6 class="fw-bold mb-0" style="color: var(--primary);">Rincian Topik &amp; Judul Penelitian</h6>
                            <span class="badge rounded-pill badge-aktif js-edit-only d-none" style="font-size: 0.75rem;">
                                <i class="bi bi-pencil-square"></i> Bagian ini dapat diedit
                            </span>
                        </div>

                        <div class="d-flex flex-column gap-3">

                            <!-- Topik dari Dosen (Combobox di mode edit) -->
                            <div>
                                <label class="form-label fw-semibold small" for="field-topik-dosen">
                                    Topik dari Dosen <span class="text-muted fw-normal js-edit-only d-none">(Pilih jika menggunakan topik dosen)</span>
                                </label>
                                
                                <!-- Tampilan Detail (Read-only) -->
                                <div class="rounded-2 border bg-light px-3 py-2 js-detail-only" id="val-topik-dosen">-</div>

                                <!-- Tampilan Edit (Combobox) -->
                                <div class="js-edit-only d-none">
                                    <select class="form-select form-control-custom bg-white" id="field-topik-dosen" name="topik_id">
                                        <option value="">-- Tidak Memilih Topik Dosen / Usulan Sendiri --</option>
                                        <?php foreach ($topikDosenList as $td): ?>
                                            <option value="<?= htmlspecialchars($td['id']) ?>">
                                                <?= htmlspecialchars($td['nama']) ?> <?= !empty($td['dosen_nama']) ? '— Dosen: ' . htmlspecialchars($td['dosen_nama']) : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted mt-1 d-block" style="font-size: 0.75rem;">
                                        Pilih dari daftar topik yang disediakan oleh dosen pembimbing, atau pilih opsi usulan sendiri di bawah.
                                    </small>
                                </div>
                            </div>

                            <!-- Topik / Judul Usulan -->
                            <div>
                                <label class="form-label fw-semibold small" for="field-topik-usulan">
                                    Topik / Judul Usulan <span class="text-danger js-edit-only d-none">*</span>
                                </label>
                                
                                <!-- Tampilan Detail (Read-only) -->
                                <div class="rounded-2 border bg-light px-3 py-2 fw-semibold js-detail-only" id="val-topik-usulan">-</div>

                                <!-- Tampilan Edit (Input text) -->
                                <div class="js-edit-only d-none">
                                    <input type="text" class="form-control form-control-custom" id="field-topik-usulan" name="judul"
                                           placeholder="Masukkan topik atau judul usulan skripsi..." required>
                                </div>
                            </div>

                            <!-- Sub Judul -->
                            <div>
                                <label class="form-label fw-semibold small" for="field-sub-judul">Sub Judul</label>
                                
                                <!-- Tampilan Detail (Read-only) -->
                                <div class="rounded-2 border bg-light px-3 py-2 js-detail-only" id="val-sub-judul">-</div>

                                <!-- Tampilan Edit (Input text) -->
                                <div class="js-edit-only d-none">
                                    <input type="text" class="form-control form-control-custom" id="field-sub-judul" name="sub_judul"
                                           placeholder="Masukkan sub judul skripsi (opsional)...">
                                </div>
                            </div>

                            <!-- Abstrak Ringkas -->
                            <div>
                                <label class="form-label fw-semibold small" for="field-abstrak">Abstrak Ringkas</label>
                                
                                <!-- Tampilan Detail (Read-only) -->
                                <div class="rounded-2 border bg-light px-3 py-2 small js-detail-only" id="val-abstrak" style="line-height: 1.7;">-</div>

                                <!-- Tampilan Edit (Textarea) -->
                                <div class="js-edit-only d-none">
                                    <textarea class="form-control form-control-custom" id="field-abstrak" name="abstrak" rows="4" style="resize: none;"
                                              placeholder="Masukkan abstrak ringkas penelitian..."></textarea>
                                </div>
                            </div>

                            <!-- Studi Kasus -->
                            <div>
                                <label class="form-label fw-semibold small" for="field-studi-kasus">Studi Kasus</label>
                                
                                <!-- Tampilan Detail (Read-only) -->
                                <div class="rounded-2 border bg-light px-3 py-2 js-detail-only" id="val-studi-kasus">-</div>

                                <!-- Tampilan Edit (Textarea) -->
                                <div class="js-edit-only d-none">
                                    <textarea class="form-control form-control-custom" id="field-studi-kasus" name="studi_kasus" rows="2"
                                              placeholder="Contoh: PT. Industri Digital Indonesia, Rumah Sakit X, dll." style="resize: none;"></textarea>
                                </div>
                            </div>

                        </div>

                        <!-- Referensi Pustaka (TIDAK BISA DIEDIT sesuai ketentuan) -->
                        <div class="border-top pt-3 mt-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <div>
                                    <span class="small fw-semibold" style="color: var(--primary);">Referensi Pustaka</span>
                                    <span class="text-muted small ms-1">(Referensi bersifat tetap dan tidak dapat diedit)</span>
                                </div>
                                <span class="badge rounded-1 fw-semibold" style="background: var(--color-secondary); color: var(--primary);" id="badge-total-ref">
                                    0 Referensi Terlampir
                                </span>
                            </div>

                            <div id="list-referensi">
                                <!-- Diisi via JavaScript -->
                            </div>
                        </div>

                    </div>

                </div>

                <!-- FOOTER MODAL -->
                <div class="modal-footer px-4 py-3 bg-white border-top d-flex justify-content-end gap-2">
                    <!-- Tombol Tutup di mode Detail -->
                    <button type="button" class="btn btn-sidang-outline js-detail-only" data-bs-dismiss="modal">
                        Tutup
                    </button>

                    <!-- Tombol Batal & Simpan di mode Edit -->
                    <button type="button" class="btn btn-sidang-outline js-edit-only d-none" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-sidang px-4 js-edit-only d-none" style="background-color: var(--primary); border-color: var(--primary); color: #fff;">
                        <i class="bi bi-check-lg"></i> Simpan Perubahan
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
