<?php
$up        = '../..';
$slug      = $slug ?? 'mahasiswa/pengajuan-materi';
$menuKey   = $menuKey ?? 'mahasiswa';
$pageTitle = 'Pengajuan Topik & Usulan Judul Skripsi';

require_once __DIR__ . '/../../layout/header.php';

$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$step          = $step ?? 'form'; // 'form' | 'confirm' | 'status'
$mahasiswa     = $mahasiswa ?? ['id' => 0, 'nama' => '-', 'nim' => '-'];
$dosenList     = $dosenList ?? [];
$topikList     = $topikList ?? [];
$mahasiswaList = $mahasiswaList ?? [];
$dosenMap      = $dosenMap ?? [];
$topikMap      = $topikMap ?? [];
$mhsMap        = $mhsMap ?? [];
$draft              = $draft ?? [];
$existing           = $existing ?? [];
$accSteps           = $accSteps ?? [];
$pendingInvitations = $pendingInvitations ?? [];
$flash              = $flash ?? null;

$isReadOnly = ($step === 'confirm' || $step === 'status');
?>

<style>
    .pm-page {
        color: #0f172a;
        width: 100%;
    }
    .pm-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    }
    .pm-step-badge {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background-color: #004684;
        color: #ffffff;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .pm-section-title {
        color: #004684;
        font-size: 0.95rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }
    .pm-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: #004684;
        margin-bottom: 0.35rem;
    }
    .pm-readonly-box {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.55rem 0.75rem;
        font-size: 0.85rem;
        color: #0f172a;
        min-height: 38px;
    }
    .pm-sub-heading {
        font-size: 0.75rem;
        font-weight: 700;
        color: #004684;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        margin-bottom: 0.65rem;
    }
    /* Stepper Proses ACC */
    .pm-acc-stepper {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
        position: relative;
    }
    @media (max-width: 768px) {
        .pm-acc-stepper {
            grid-template-columns: 1fr;
        }
    }
    .pm-acc-node {
        position: relative;
        text-align: center;
        padding: 0.5rem;
    }
    .pm-acc-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.95rem;
        margin: 0 auto 0.5rem;
        border: 2px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        position: relative;
        z-index: 2;
    }
    .pm-acc-node.state-active .pm-acc-circle {
        border-color: #004684;
        background: #eef5fc;
        color: #004684;
    }
    .pm-acc-node.state-done .pm-acc-circle {
        border-color: #059669;
        background: #059669;
        color: #ffffff;
    }
    .pm-acc-node.state-rejected .pm-acc-circle {
        border-color: #dc2626;
        background: #dc2626;
        color: #ffffff;
    }
    .pm-acc-status {
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #94a3b8;
        margin-bottom: 0.15rem;
    }
    .pm-acc-node.state-active .pm-acc-status { color: #004684; }
    .pm-acc-node.state-done .pm-acc-status { color: #059669; }
    .pm-acc-node.state-rejected .pm-acc-status { color: #dc2626; }
    .pm-member-search-results {
        position: absolute;
        left: 0;
        right: 0;
        top: 100%;
        z-index: 20;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        max-height: 190px;
        overflow-y: auto;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.1);
        display: none;
    }
</style>

<div class="pm-page d-flex flex-column gap-3">

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($pendingInvitations)): ?>
        <!-- Undangan Bergabung Kelompok (untuk mahasiswa yang ditambahkan) -->
        <div class="pm-card p-3 p-md-4 border-primary" style="border-color: #bfdbfe !important; background-color: #f8fbff;">
            <div class="d-flex align-items-center gap-2 mb-2" style="color: #004684;">
                <i class="bi bi-envelope-exclamation-fill fs-5"></i>
                <h5 class="fw-bold mb-0" style="font-size: 1rem;">Undangan Bergabung Kelompok Pendaftaran</h5>
            </div>
            <p class="text-muted small mb-3">
                Kelompok ini hanya digunakan untuk pendaftaran awal. Setelah bergabung, Anda wajib mengisi sub judul serta 3 pilihan dosen pembimbing Anda sendiri, dan proses bimbingan/sidang berjalan mandiri.
            </p>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($pendingInvitations as $inv): ?>
                    <?php $invModalId = 'modalTerimaUndangan-' . (int) $inv['anggota_kelompok_id']; ?>
                    <div class="bg-white border rounded-3 p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 0.9rem;">
                                <?= $e($inv['judul_usulan'] ?: ($inv['topik_nama'] ?: $inv['nama_kelompok'])) ?>
                            </div>
                            <div class="text-muted small">
                                Diundang oleh: <strong><?= $e($inv['ketua_nama']) ?></strong> (<?= $e($inv['ketua_nim']) ?>)
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/respon-undangan') ?>" class="m-0">
                                <input type="hidden" name="anggota_kelompok_id" value="<?= (int) $inv['anggota_kelompok_id'] ?>">
                                <input type="hidden" name="aksi" value="tolak">
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-3 fw-semibold">
                                    Tolak
                                </button>
                            </form>
                            <button type="button" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold"
                                    data-bs-toggle="modal" data-bs-target="#<?= $e($invModalId) ?>">
                                Terima &amp; Gabung
                            </button>
                        </div>
                    </div>

                    <!-- Modal Terima Undangan: wajib isi Sub Judul & 3 Dosen Pembimbing -->
                    <div class="modal fade" id="<?= $e($invModalId) ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content border-0 shadow rounded-4">
                                <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/respon-undangan') ?>" class="js-invite-accept-form">
                                    <input type="hidden" name="anggota_kelompok_id" value="<?= (int) $inv['anggota_kelompok_id'] ?>">
                                    <input type="hidden" name="aksi" value="terima">

                                    <div class="modal-header border-bottom px-4 py-3">
                                        <div>
                                            <h6 class="modal-title fw-bold mb-0" style="color: #004684;">Terima Undangan Kelompok</h6>
                                            <small class="text-muted">Lengkapi sub judul &amp; 3 pilihan dosen pembimbing Anda</small>
                                        </div>
                                        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>

                                    <div class="modal-body px-4 py-3">
                                        <div class="p-2 px-3 rounded-3 mb-3" style="background-color: #eef5fc; border-left: 3px solid #004684;">
                                            <div class="small text-muted">Topik / Judul Kelompok:</div>
                                            <div class="fw-semibold small text-dark"><?= $e($inv['judul_usulan'] ?: ($inv['topik_nama'] ?: $inv['nama_kelompok'])) ?></div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="pm-label">Sub Judul Anda <span class="text-danger">*</span></label>
                                            <input type="text" name="sub_judul" class="form-control form-control-sm"
                                                   maxlength="255" placeholder="Masukkan sub judul penelitian Anda..." required>
                                        </div>

                                        <?php for ($idx = 1; $idx <= 3; $idx++): ?>
                                            <div class="mb-2">
                                                <label class="pm-label">Pilihan Dosen Pembimbing <?= $idx ?> <span class="text-danger">*</span></label>
                                                <select name="dosen_<?= $idx ?>" class="form-select form-select-sm js-inv-dosen" required>
                                                    <option value="">Pilih dosen pembimbing <?= $idx ?>...</option>
                                                    <?php foreach ($dosenList as $d): ?>
                                                        <option value="<?= (int) $d['id'] ?>"><?= $e($d['nama']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        <?php endfor; ?>

                                        <div class="text-danger small mt-2 d-none js-inv-dosen-err">
                                            Ketiga pilihan dosen pembimbing harus berbeda.
                                        </div>
                                    </div>

                                    <div class="modal-footer border-top px-4 py-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-sm btn-success fw-semibold px-3">Konfirmasi &amp; Gabung</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <script>
                document.querySelectorAll('.js-invite-accept-form').forEach(function (form) {
                    var selects = Array.from(form.querySelectorAll('.js-inv-dosen'));
                    function syncInviteDosen() {
                        var chosen = selects.map(function (s) { return s.value; }).filter(Boolean);
                        selects.forEach(function (select) {
                            var current = select.value;
                            Array.prototype.forEach.call(select.options, function (opt) {
                                if (!opt.value) return;
                                var used = opt.value !== current && chosen.indexOf(opt.value) !== -1;
                                opt.hidden = used;
                                opt.disabled = used;
                            });
                        });
                    }
                    selects.forEach(function (s) { s.addEventListener('change', syncInviteDosen); });
                    syncInviteDosen();

                    form.addEventListener('submit', function (e) {
                        var vals = selects.map(function (s) { return s.value; }).filter(Boolean);
                        var errEl = form.querySelector('.js-inv-dosen-err');
                        if (vals.length === 3 && new Set(vals).size < 3) {
                            e.preventDefault();
                            if (errEl) errEl.classList.remove('d-none');
                        } else if (errEl) {
                            errEl.classList.add('d-none');
                        }
                    });
                });
            </script>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div>
        <h3 class="fw-bold mb-1" style="font-size: 1.5rem; color: #0f172a; letter-spacing: -0.01em;">
            Pengajuan Topik &amp; Usulan Judul Skripsi
        </h3>
        <p class="text-muted mb-0" style="font-size: 0.875rem;">
            Pengajuan Judul Skripsi &amp; Bimbingan Dosen
        </p>
    </div>

    <?php if ($step === 'status'): ?>
        <!-- TAHAP 3: STEPPER PROSES ACC -->
        <div class="pm-card p-3 p-md-4">
            <div class="pm-acc-stepper">
                <?php foreach ($accSteps as $acc): ?>
                    <div class="pm-acc-node state-<?= $e($acc['state']) ?>">
                        <div class="pm-acc-circle">
                            <?php if ($acc['state'] === 'done'): ?>
                                <i class="bi bi-check-lg"></i>
                            <?php elseif ($acc['state'] === 'rejected'): ?>
                                <i class="bi bi-x-lg"></i>
                            <?php else: ?>
                                <?= (int) $acc['num'] ?>
                            <?php endif; ?>
                        </div>
                        <div class="pm-acc-status"><?= $e($acc['badge']) ?></div>
                        <div class="fw-bold text-dark" style="font-size: 0.875rem;">
                            <?= $e($acc['title']) ?>
                        </div>
                        <div class="text-muted" style="font-size: 0.75rem;">
                            <?= $e($acc['subtitle']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (($existing['status_pendaftaran'] ?? '') === 'menunggu_konfirmasi'): ?>
                <div class="alert alert-warning border-0 rounded-3 mt-3 mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-hourglass-split"></i>
                    <span class="small">
                        Pendaftaran sedang <strong>menunggu konfirmasi anggota</strong> melalui notifikasi email sebelum diteruskan ke Komite.
                    </span>
                </div>
            <?php endif; ?>

            <?php if (($existing['status_pendaftaran'] ?? '') === 'ditolak'): ?>
                <div class="alert alert-danger mt-3 mb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <strong>Pengajuan Ditolak:</strong>
                        <?= $e($existing['catatan_admin'] ?: 'Silakan perbaiki data usulan Anda.') ?>
                    </div>
                    <a href="<?= $e(BASE_URL . '/' . $slug . '?ulang=1') ?>" class="btn btn-sm btn-danger rounded-3 px-3 fw-semibold">
                        Ajukan Ulang
                    </a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($step === 'confirm'): ?>
        <div class="alert alert-info border-0 rounded-3 mb-0 d-flex align-items-center gap-2" style="background-color: #eaf3fd; color: #004684;">
            <i class="bi bi-info-circle-fill"></i>
            <span class="small fw-semibold">Periksa kembali seluruh data pengajuan Anda di bawah ini sebelum menekan tombol <strong>Konfirmasi</strong>.</span>
        </div>
    <?php endif; ?>

    <?php
    // Siapkan data tampilan untuk confirm / status / form
    if ($step === 'status') {
        $viewDosen = array_map(static fn($d) => $d['nama'] ?? '-', $existing['dosen_pilihan'] ?? []);
        $viewAnggota = $existing['anggota'] ?? [];
        $pmb = $existing['pembahasan'] ?? [];
        $viewTopikDosen = !empty($pmb['topik_dari_dosen']) ? ($pmb['topik_nama'] ?? '-') : '-';
        $viewTopikUsulan = empty($pmb['topik_dari_dosen']) ? ($pmb['topik_nama'] ?? '-') : '-';
        $viewJudul = $pmb['judul'] ?? '-';
        $viewSubJudul = $pmb['sub_judul'] ?? '-';
        $viewAbstrak = $pmb['abstrak'] ?? '-';
        $viewStudiKasus = $pmb['studi_kasus'] ?? '-';
        $viewRefNas = $existing['referensi_nasional'] ?? [];
        $viewRefInt = $existing['referensi_internasional'] ?? [];
    } elseif ($step === 'confirm') {
        $viewDosen = array_map(static fn($id) => $dosenMap[(int) $id] ?? '-', $draft['dosen_ids'] ?? []);
        $selectedIds = array_values(array_unique(array_merge([(int) $mahasiswa['id']], array_map('intval', $draft['anggota_ids'] ?? []))));
        $viewAnggota = array_map(static fn($id) => $mhsMap[(int) $id] ?? ['nama' => '-', 'nim' => '-'], $selectedIds);
        $viewTopikDosen = $topikMap[(int) ($draft['topik_dosen_id'] ?? $draft['topik_usulan_id'] ?? 0)] ?? '-';
        $viewTopikUsulan = trim((string) ($draft['topik_usulan'] ?? '')) ?: '-';
        $viewJudul = $draft['judul'] ?? '-';
        $viewSubJudul = $draft['sub_judul'] ?? '-';
        $viewAbstrak = $draft['abstrak'] ?? '-';
        $viewStudiKasus = $draft['studi_kasus'] ?? '-';
        $viewRefNas = $draft['referensi_nasional'] ?? [];
        $viewRefInt = $draft['referensi_internasional'] ?? [];
    }
    ?>

    <?php if ($step === 'form'): ?>
        <!-- TAHAP 1: MENGISI DATA -->
        <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/preview') ?>" class="d-flex flex-column gap-3 js-pengajuan-form">
            <div class="row g-3">
                <!-- Card 1: Dosen Pembimbing & Kelompok -->
                <div class="col-12 col-lg-6">
                    <div class="pm-card p-3 p-md-4 h-100">
                        <div class="pm-section-title">
                            <span class="pm-step-badge">1</span>
                            <span>Dosen Pembimbing &amp; Kelompok</span>
                        </div>

                        <?php
                            $selDosen = $draft['dosen_ids'] ?? [0, 0, 0];
                            for ($idx = 0; $idx < 3; $idx++):
                                $field = 'dosen_' . ($idx + 1);
                                $selectedVal = (int) ($selDosen[$idx] ?? 0);
                        ?>
                        <div class="mb-3">
                            <label class="pm-label" for="<?= $field ?>">Pilihan Dosen Pembimbing <?= $idx + 1 ?> <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm rounded-3 js-pengajuan-dosen" name="<?= $field ?>" id="<?= $field ?>" required>
                                <option value="">Pilih Dosen <?= $idx + 1 ?></option>
                                <?php foreach ($dosenList as $d): ?>
                                    <option value="<?= (int) $d['id'] ?>" <?= $selectedVal === (int) $d['id'] ? 'selected' : '' ?>>
                                        <?= $e($d['nama']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endfor; ?>
                        <div class="text-danger small mb-3 d-none js-dosen-error">
                            Ketiga pilihan dosen pembimbing harus berbeda.
                        </div>

                        <div>
                            <label class="pm-label">Anggota Kelompok (Opsional)</label>
                            <div class="position-relative mb-2">
                                <div class="input-group input-group-sm">
                                    <input type="text"
                                           id="memberSearchInput"
                                           class="form-control rounded-start-3"
                                           placeholder="Cari berdasarkan nama atau NIM"
                                           autocomplete="off">
                                    <span class="input-group-text bg-white rounded-end-3">
                                        <i class="bi bi-search text-muted"></i>
                                    </span>
                                </div>
                                <div id="memberSearchResults" class="pm-member-search-results"></div>
                            </div>

                            <div id="selectedMembersList" class="d-flex flex-column gap-2">
                                <!-- Anggota #1 = Mahasiswa pengaju -->
                                <div class="pm-readonly-box d-flex align-items-center justify-content-between py-2">
                                    <span><strong>#1</strong> <?= $e($mahasiswa['nama']) ?> (<?= $e($mahasiswa['nim']) ?>)</span>
                                    <span class="badge bg-light text-secondary border">Pengaju</span>
                                </div>
                                <?php
                                    $draftAnggotaIds = array_map('intval', $draft['anggota_ids'] ?? []);
                                    $no = 2;
                                    foreach ($draftAnggotaIds as $aid):
                                        if ($aid === (int) $mahasiswa['id'] || !isset($mhsMap[$aid])) continue;
                                        $am = $mhsMap[$aid];
                                ?>
                                    <div class="pm-readonly-box d-flex align-items-center justify-content-between py-2" data-member-id="<?= $aid ?>">
                                        <span><strong>#<?= $no++ ?></strong> <?= $e($am['nama']) ?> (<?= $e($am['nim']) ?>)</span>
                                        <input type="hidden" name="anggota_ids[]" value="<?= $aid ?>">
                                        <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none" onclick="removeMemberRow(this)">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="form-text">Opsional: tambahkan mahasiswa lain jika ingin membentuk kelompok.</div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Rincian Topik & Judul Penelitian -->
                <div class="col-12 col-lg-6">
                    <div class="pm-card p-3 p-md-4 h-100">
                        <div class="pm-section-title">
                            <span class="pm-step-badge">2</span>
                            <span>Rincian Topik &amp; Judul Penelitian</span>
                        </div>

                        <div class="mb-3">
                            <label class="pm-label" for="topik_dosen_id">Topik dari Dosen <span class="text-danger">*</span></label>
                            <?php $selTopik = (int) ($draft['topik_dosen_id'] ?? $draft['topik_usulan_id'] ?? 0); ?>
                            <select class="form-select form-select-sm rounded-3" name="topik_dosen_id" id="topik_dosen_id">
                                <option value="">Pilih topik dari dosen...</option>
                                <?php foreach ($topikList as $t): ?>
                                    <option value="<?= (int) $t['id'] ?>" <?= $selTopik === (int) $t['id'] ? 'selected' : '' ?>>
                                        <?= $e($t['nama_topik']) ?> - <?= $e($t['dosen_nama']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="pm-label" for="topik_usulan">Topik Usulan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm rounded-3" name="topik_usulan" id="topik_usulan"
                                   maxlength="120" placeholder="Tuliskan topik usulan Anda"
                                   value="<?= $e($draft['topik_usulan'] ?? '') ?>">
                            <div class="form-text">Wajib diisi salah satu: pilih topik dari dosen atau tuliskan topik usulan.</div>
                            <div class="text-danger small mt-1 d-none js-topik-error"></div>
                        </div>

                        <div class="mb-3">
                            <label class="pm-label" for="judul">Judul Penelitian <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm rounded-3" name="judul" id="judul"
                                   maxlength="255" placeholder="Tuliskan judul penelitian Anda"
                                   value="<?= $e($draft['judul'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="pm-label" for="sub_judul">Sub Judul (Opsional)</label>
                            <input type="text" class="form-control form-control-sm rounded-3" name="sub_judul" id="sub_judul"
                                   maxlength="255" placeholder="Masukkan subjudul (opsional)"
                                   value="<?= $e($draft['sub_judul'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="pm-label" for="abstrak">Abstrak Ringkas <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-sm rounded-3" name="abstrak" id="abstrak" rows="4"
                                      placeholder="Tuliskan latar belakang, tujuan, dan metode penelitian..." required><?= $e($draft['abstrak'] ?? '') ?></textarea>
                        </div>

                        <div>
                            <label class="pm-label" for="studi_kasus">Studi Kasus (Opsional)</label>
                            <input type="text" class="form-control form-control-sm rounded-3" name="studi_kasus" id="studi_kasus"
                                   placeholder="Lokasi / Objek penelitian (opsional, contoh: PT XYZ)"
                                   value="<?= $e($draft['studi_kasus'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 3: Sumber Referensi & Literatur -->
            <div class="pm-card p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div class="pm-section-title mb-0">
                        <span class="pm-step-badge">3</span>
                        <span>Sumber Referensi &amp; Literatur</span>
                    </div>
                    <span class="badge rounded-pill px-3 py-1 fw-semibold" style="background-color: #eaf3fd; color: #004684; font-size: 0.75rem;">
                        Min. 3 Nas. &amp; 2 Int.
                    </span>
                </div>

                <div class="pm-sub-heading">Jurnal Nasional (Min. 3 Input)</div>
                <div class="d-flex flex-column gap-2 mb-4">
                    <?php
                        $nasDraft = $draft['referensi_nasional'] ?? [];
                        $nasRows = max(3, count($nasDraft));
                        for ($i = 0; $i < $nasRows; $i++):
                            $rj = $nasDraft[$i]['judul'] ?? '';
                            $ru = $nasDraft[$i]['url'] ?? '';
                    ?>
                    <div class="row g-2">
                        <div class="col-12 col-md-5">
                            <input type="text" class="form-control form-control-sm rounded-3"
                                   name="ref_nas_judul[]" placeholder="Judul Jurnal Nasional <?= $i + 1 ?>"
                                   value="<?= $e($rj) ?>" <?= $i < 3 ? 'required' : '' ?>>
                        </div>
                        <div class="col-12 col-md-7">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white rounded-start-3"><i class="bi bi-link-45deg text-muted"></i></span>
                                <input type="url" class="form-control rounded-end-3"
                                       name="ref_nas_url[]" placeholder="https://..."
                                       value="<?= $e($ru) ?>" <?= $i < 3 ? 'required' : '' ?>>
                            </div>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>

                <div class="pm-sub-heading">Jurnal Internasional (Min. 2 Input)</div>
                <div class="d-flex flex-column gap-2">
                    <?php
                        $intDraft = $draft['referensi_internasional'] ?? [];
                        $intRows = max(2, count($intDraft));
                        for ($i = 0; $i < $intRows; $i++):
                            $rj = $intDraft[$i]['judul'] ?? '';
                            $ru = $intDraft[$i]['url'] ?? '';
                    ?>
                    <div class="row g-2">
                        <div class="col-12 col-md-5">
                            <input type="text" class="form-control form-control-sm rounded-3"
                                   name="ref_int_judul[]" placeholder="Judul Jurnal Internasional <?= $i + 1 ?>"
                                   value="<?= $e($rj) ?>" <?= $i < 2 ? 'required' : '' ?>>
                        </div>
                        <div class="col-12 col-md-7">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white rounded-start-3"><i class="bi bi-link-45deg text-muted"></i></span>
                                <input type="url" class="form-control rounded-end-3"
                                       name="ref_int_url[]" placeholder="https://..."
                                       value="<?= $e($ru) ?>" <?= $i < 2 ? 'required' : '' ?>>
                            </div>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <button type="submit" class="btn text-white fw-semibold px-4 py-2 rounded-3" style="background-color: #003b73;">
                    Ajukan
                </button>
            </div>
        </form>

    <?php else: ?>
        <!-- TAHAP 2 (CONFIRM) & TAHAP 3 (STATUS/ACC): TAMPILAN READ-ONLY -->
        <div class="row g-3">
            <!-- Card 1: Dosen Pembimbing & Kelompok -->
            <div class="col-12 col-lg-6">
                <div class="pm-card p-3 p-md-4 h-100">
                    <div class="pm-section-title">
                        <span class="pm-step-badge">1</span>
                        <span>Dosen Pembimbing &amp; Kelompok</span>
                    </div>

                    <?php foreach ($viewDosen as $dNama): ?>
                        <div class="mb-3">
                            <div class="pm-label">Pilihan Dosen Pembimbing</div>
                            <div class="pm-readonly-box d-flex justify-content-between align-items-center">
                                <span><?= $e($dNama) ?></span>
                                <i class="bi bi-chevron-down text-muted small"></i>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div>
                        <div class="pm-label">Nama Anggota</div>
                        <div class="d-flex flex-column gap-2">
                            <?php $no = 1; foreach ($viewAnggota as $ang): ?>
                                <?php
                                    $stKonf = $ang['status_konfirmasi'] ?? null;
                                    $badgeHtml = '';
                                    if ($step === 'status' && $stKonf !== null) {
                                        if ($stKonf === 'disetujui') {
                                            $badgeHtml = '<span class="badge rounded-pill" style="background-color:#d1fae5;color:#059669;">Bergabung</span>';
                                        } elseif ($stKonf === 'ditolak') {
                                            $badgeHtml = '<span class="badge rounded-pill" style="background-color:#fee2e2;color:#dc2626;">Menolak</span>';
                                        } else {
                                            $badgeHtml = '<span class="badge rounded-pill" style="background-color:#fef3c7;color:#d97706;">Menunggu Email</span>';
                                        }
                                    }
                                ?>
                                <div class="pm-readonly-box py-2 d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div>
                                            <strong>#<?= $no++ ?></strong>
                                            <?= $e($ang['nama'] ?? '-') ?> (<?= $e($ang['nim'] ?? '-') ?>)
                                        </div>
                                        <?php if (!empty($ang['sub_judul'])): ?>
                                            <div class="text-muted" style="font-size: 0.75rem;">
                                                Sub Judul: <?= $e($ang['sub_judul']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <?= $badgeHtml ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Rincian Topik & Judul Penelitian -->
            <div class="col-12 col-lg-6">
                <div class="pm-card p-3 p-md-4 h-100">
                    <div class="pm-section-title">
                        <span class="pm-step-badge">2</span>
                        <span>Rincian Topik &amp; Judul Penelitian</span>
                    </div>

                    <div class="mb-3">
                        <div class="pm-label">Topik dari Dosen</div>
                        <div class="pm-readonly-box d-flex justify-content-between align-items-center">
                            <span><?= $e($viewTopikDosen) ?></span>
                            <i class="bi bi-chevron-down text-muted small"></i>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="pm-label">Topik Usulan</div>
                        <div class="pm-readonly-box"><?= $e($viewTopikUsulan) ?></div>
                    </div>

                    <div class="mb-3">
                        <div class="pm-label">Judul Penelitian</div>
                        <div class="pm-readonly-box"><?= $e($viewJudul) ?></div>
                    </div>

                    <div class="mb-3">
                        <div class="pm-label">Sub Judul</div>
                        <div class="pm-readonly-box"><?= $e($viewSubJudul !== '' ? $viewSubJudul : '-') ?></div>
                    </div>

                    <div class="mb-3">
                        <div class="pm-label">Abstrak Ringkas</div>
                        <div class="pm-readonly-box" style="white-space: pre-line; min-height: 96px;"><?= $e($viewAbstrak) ?></div>
                    </div>

                    <div>
                        <div class="pm-label">Studi Kasus</div>
                        <div class="pm-readonly-box"><?= $e($viewStudiKasus !== '' ? $viewStudiKasus : '-') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Sumber Referensi & Literatur -->
        <div class="pm-card p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div class="pm-section-title mb-0">
                    <span class="pm-step-badge">3</span>
                    <span>Sumber Referensi &amp; Literatur</span>
                </div>
                <span class="badge rounded-pill px-3 py-1 fw-semibold" style="background-color: #eaf3fd; color: #004684; font-size: 0.75rem;">
                    Min. 3 Nas. &amp; 2 Int.
                </span>
            </div>

            <div class="pm-sub-heading">Jurnal Nasional (Min. 3 Input)</div>
            <div class="d-flex flex-column gap-2 mb-4">
                <?php foreach ($viewRefNas as $ref): ?>
                <div class="row g-2">
                    <div class="col-12 col-md-5">
                        <div class="pm-readonly-box"><?= $e($ref['judul'] ?? '-') ?></div>
                    </div>
                    <div class="col-12 col-md-7">
                        <div class="pm-readonly-box d-flex align-items-center gap-2 text-truncate">
                            <i class="bi bi-link-45deg text-muted"></i>
                            <a href="<?= $e($ref['url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-dark text-truncate">
                                <?= $e($ref['url'] ?? '-') ?>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="pm-sub-heading">Jurnal Internasional (Min. 2 Input)</div>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($viewRefInt as $ref): ?>
                <div class="row g-2">
                    <div class="col-12 col-md-5">
                        <div class="pm-readonly-box"><?= $e($ref['judul'] ?? '-') ?></div>
                    </div>
                    <div class="col-12 col-md-7">
                        <div class="pm-readonly-box d-flex align-items-center gap-2 text-truncate">
                            <i class="bi bi-link-45deg text-muted"></i>
                            <a href="<?= $e($ref['url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-dark text-truncate">
                                <?= $e($ref['url'] ?? '-') ?>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($step === 'confirm'): ?>
            <div class="d-flex justify-content-end gap-2">
                <a href="<?= $e(BASE_URL . '/' . $slug) ?>" class="btn btn-outline-secondary fw-semibold px-4 py-2 rounded-3">
                    Ubah Data
                </a>
                <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/submit') ?>" class="m-0">
                    <button type="submit" class="btn text-white fw-semibold px-4 py-2 rounded-3" style="background-color: #003b73;">
                        Konfirmasi
                    </button>
                </form>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<?php if ($step === 'form'): ?>
<script>
(function () {
    const candidates = <?= json_encode(array_map(static fn($m) => [
        'id'   => (int) $m['id'],
        'nama' => (string) $m['nama'],
        'nim'  => (string) $m['nim'],
    ], $mahasiswaList), JSON_UNESCAPED_UNICODE) ?>;

    const searchInput = document.getElementById('memberSearchInput');
    const resultsBox  = document.getElementById('memberSearchResults');
    const listEl      = document.getElementById('selectedMembersList');
    const form        = document.querySelector('.js-pengajuan-form');
    const topikDosen  = document.getElementById('topik_dosen_id');
    const topikUsulan = document.getElementById('topik_usulan');
    const topikError  = document.querySelector('.js-topik-error');
    const memberError = document.querySelector('.js-member-error');
    const dosenError  = document.querySelector('.js-dosen-error');

    if (!searchInput || !resultsBox || !listEl || !form || !topikDosen || !topikUsulan) return;

    const dosenSelects = Array.from(form.querySelectorAll('.js-pengajuan-dosen'));
    function syncDosenOptions() {
        const chosen = dosenSelects.map(function (s) { return s.value; }).filter(Boolean);
        dosenSelects.forEach(function (select) {
            const current = select.value;
            Array.prototype.forEach.call(select.options, function (option) {
                if (!option.value) return;
                const usedElsewhere = option.value !== current && chosen.indexOf(option.value) !== -1;
                option.hidden = usedElsewhere;
                option.disabled = usedElsewhere;
            });
        });
        if (dosenError) dosenError.classList.add('d-none');
    }
    dosenSelects.forEach(function (select) {
        select.addEventListener('change', syncDosenOptions);
    });
    syncDosenOptions();

    topikDosen.addEventListener('change', function () {
        if (this.value) topikUsulan.value = '';
        if (topikError) topikError.classList.add('d-none');
    });
    topikUsulan.addEventListener('input', function () {
        if (this.value.trim()) topikDosen.value = '';
        if (topikError) topikError.classList.add('d-none');
    });

    form.addEventListener('submit', function (event) {
        const hasTopikDosen = topikDosen.value !== '';
        const hasTopikUsulan = topikUsulan.value.trim() !== '';
        const dosenIds = dosenSelects
            .map(function (select) { return select.value; })
            .filter(Boolean);
        const hasDosenBerbeda = dosenIds.length === 3 && new Set(dosenIds).size === 3;
        let invalid = false;

        if (hasTopikDosen === hasTopikUsulan) {
            event.preventDefault();
            invalid = true;
            if (topikError) {
                topikError.textContent = hasTopikDosen
                    ? 'Pilih salah satu saja: topik dari dosen atau topik usulan.'
                    : 'Topik dari dosen atau topik usulan wajib diisi salah satunya.';
                topikError.classList.remove('d-none');
            }
            topikDosen.focus();
        }
        if (!hasDosenBerbeda) {
            event.preventDefault();
            invalid = true;
            if (dosenError) dosenError.classList.remove('d-none');
        } else if (dosenError) {
            dosenError.classList.add('d-none');
        }

        if (invalid) event.stopPropagation();
    });

    function getSelectedIds() {
        return Array.from(listEl.querySelectorAll('input[name="anggota_ids[]"]'))
            .map(el => Number(el.value));
    }

    function renumberMembers() {
        const rows = listEl.querySelectorAll('[data-member-id] strong');
        rows.forEach((el, i) => {
            el.textContent = '#' + (i + 2);
        });
    }

    window.removeMemberRow = function (btn) {
        const row = btn.closest('[data-member-id]');
        if (row) {
            row.remove();
            renumberMembers();
        }
    };

    function addMember(m) {
        if (getSelectedIds().includes(m.id)) return;

        const row = document.createElement('div');
        row.className = 'pm-readonly-box d-flex align-items-center justify-content-between py-2';
        row.setAttribute('data-member-id', String(m.id));

        const span = document.createElement('span');
        const strong = document.createElement('strong');
        strong.textContent = '#' + (listEl.querySelectorAll('[data-member-id]').length + 2);
        span.appendChild(strong);
        span.appendChild(document.createTextNode(' ' + m.nama + ' (' + m.nim + ')'));

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'anggota_ids[]';
        hidden.value = String(m.id);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-sm btn-link text-danger p-0 text-decoration-none';
        btn.innerHTML = '<i class="bi bi-x-circle"></i>';
        btn.onclick = function () { window.removeMemberRow(btn); };

        row.appendChild(span);
        row.appendChild(hidden);
        row.appendChild(btn);
        listEl.appendChild(row);

        searchInput.value = '';
        resultsBox.style.display = 'none';
        if (memberError) memberError.classList.add('d-none');
    }

    function renderResults(q) {
        const query = q.trim().toLowerCase();
        if (!query) {
            resultsBox.style.display = 'none';
            return;
        }
        const selected = getSelectedIds();
        const matches = candidates.filter(m =>
            !selected.includes(m.id) &&
            (m.nama.toLowerCase().includes(query) || m.nim.toLowerCase().includes(query))
        ).slice(0, 8);

        resultsBox.innerHTML = '';
        if (!matches.length) {
            const empty = document.createElement('div');
            empty.className = 'px-3 py-2 text-muted small';
            empty.textContent = 'Mahasiswa tidak ditemukan';
            resultsBox.appendChild(empty);
        } else {
            matches.forEach(m => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'w-100 text-start btn btn-sm btn-light border-0 rounded-0 px-3 py-2';
                item.textContent = m.nama + ' (' + m.nim + ')';
                item.onclick = function () { addMember(m); };
                resultsBox.appendChild(item);
            });
        }
        resultsBox.style.display = 'block';
    }

    searchInput.addEventListener('input', function () {
        renderResults(this.value);
    });

    document.addEventListener('click', function (ev) {
        if (!resultsBox.contains(ev.target) && ev.target !== searchInput) {
            resultsBox.style.display = 'none';
        }
    });
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
