<?php
// ====================================================================
// PENGATURAN HALAMAN INI -- ubah 3 baris pertama sesuai halamanmu
// ====================================================================
$slug        = $slug ?? 'dosen/mahasiswa-bimbingan';
$modalName   = 'Mahasiswa';
$up          = '../..';              // views/dosen/mahasiswaBimbingan/ -> views/

// Pengaturan layout opsional
$menuKey     = $menuKey ?? 'dosen';    // memastikan menu dosen aktif pada sidebar
$breadcrumb  = $breadcrumb ?? null;    // level tambahan jika ada

// ====================================================================
// KONFIGURASI HALAMAN -- ubah untuk tiap halaman
// ====================================================================
$itemLabel = 'Mahasiswa';

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$flash = $flash ?? null;

$mahasiswaList  = $mahasiswaList  ?? [];
$search         = $search         ?? '';
$sort           = $sort           ?? '';
$totalMahasiswa = (int) ($totalMahasiswa ?? count($mahasiswaList));
$total          = (int) ($total ?? $totalMahasiswa);
$perPage        = (int) ($perPage ?? 10);
$currentPage    = (int) ($currentPage ?? 1);
$totalPages     = (int) ($totalPages ?? max(1, (int) ceil($total / $perPage)));
$from           = $from ?? ($total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0);
$to             = $to   ?? ($total > 0 ? min($total, $from + count($mahasiswaList) - 1) : 0);

$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(array_filter(['page' => $p, 'q' => $search, 'sort' => $sort]))
);

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

<style>
/* -- Page Header ------------------------------------- */
.page-header h2 {
    font-size: 1.6rem;
    font-weight: 700;
    color: #0d1b2a;
    margin-bottom: 2px;
}
.page-header .sub-text {
    font-size: .82rem;
    color: #6c757d;
}

/* -- Card -------------------------------------------- */
.mb-card {
    background: #fff;
    border-radius: 10px;
    border: 1px solid #e9ecef;
    box-shadow: 0 1px 6px rgba(0,0,0,.06);
    overflow: hidden;
}

/* -- Toolbar (search + sort) ------------------------- */
.mb-toolbar {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 20px 16px;
}
.search-wrap {
    flex: 1;
    position: relative;
}
.search-wrap svg.icon-search {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #adb5bd;
}
.search-wrap input {
    width: 100%;
    padding: 9px 14px 9px 36px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    font-size: .88rem;
    color: #495057;
    outline: none;
    transition: border-color .2s;
}
.search-wrap input:focus { border-color: #004684; }
.search-wrap input::placeholder { color: #adb5bd; }

.sort-select {
    width: 230px;
    margin-right: 40px;
    padding: 9px 32px 9px 34px;
    border: 1.5px solid #004684;
    border-radius: 8px;
    background: #fff;
    color: #004684;
    font-size: .88rem;
    font-weight: 500;
    cursor: pointer;
    white-space: nowrap;
    appearance: none;
    -webkit-appearance: none;
    min-width: 140px;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23004684' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    padding-right: 32px;
    outline: none;
}
.sort-select:focus { border-color: #003570; }
.sort-select-wrapper {
    position: relative;
}
.sort-icon {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    pointer-events: none;
    color: #004684;
}

/* -- Table ------------------------------------------- */
.mb-table {
    width: 100%;
    border-collapse: collapse;
}
.mb-table thead th {
    padding: 11px 16px;
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .05em;
    color: #004684;
    background: #f4f8fd;
    border-bottom: 1px solid #dee2e6;
    white-space: nowrap;
}
.mb-table tbody tr {
    border-bottom: 1px solid #f1f3f5;
    transition: background .15s;
}
.mb-table tbody tr:last-child { border-bottom: none; }
.mb-table tbody tr:hover { background: #f8fafc; }
.mb-table td {
    padding: 14px 16px;
    vertical-align: middle;
    font-size: .88rem;
    color: #2c3e50;
}

/* Student name + NIM */
.student-name { font-weight: 600; color: #0d1b2a; }
.student-nim  { font-size: .78rem; color: #6c757d; margin-top: 1px; }

/* Status badges */
.badge-proposal {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 6px;
    font-size: .78rem;
    font-weight: 600;
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffc10740;
}
.badge-skripsi {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 6px;
    font-size: .78rem;
    font-weight: 600;
    background: #cfe2ff;
    color: #0a47a9;
    border: 1px solid #3b82f640;
}

/* Detail button */
.btn-lihat {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 14px;
    border-radius: 7px;
    border: 1.5px solid #dee2e6;
    background: #fff;
    color: #495057;
    font-size: .82rem;
    font-weight: 500;
    cursor: pointer;
    transition: all .2s;
    text-decoration: none;
}
.btn-lihat:hover {
    border-color: #004684;
    color: #004684;
    background: #f0f6ff;
}

/* -- Pagination -------------------------------------- */
.mb-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 20px;
    border-top: 1px solid #f1f3f5;
    flex-wrap: wrap;
    gap: 10px;
}
.mb-count {
    font-size: .82rem;
    color: #6c757d;
}
.mb-count strong { color: #0d1b2a; }
.pagination-wrap {
    display: flex;
    align-items: center;
    gap: 4px;
}
.page-btn {
    padding: 5px 11px;
    border-radius: 6px;
    border: 1px solid #dee2e6;
    background: #fff;
    color: #495057;
    font-size: .82rem;
    cursor: pointer;
    transition: all .15s;
    line-height: 1.4;
}
.page-btn:hover:not(:disabled):not(.active) {
    border-color: #004684;
    color: #004684;
}
.page-btn.active {
    background: #004684;
    border-color: #004684;
    color: #fff;
    font-weight: 600;
}
.page-btn:disabled, .page-btn.disabled {
    color: #adb5bd;
    cursor: default;
    pointer-events: none;
}

/* -- Modal ------------------------------------------- */
#modalDetailMahasiswa .modal-dialog {
    max-width: 760px;
}
#modalDetailMahasiswa .modal-content {
    border-radius: 12px;
    border: none;
    box-shadow: 0 10px 40px rgba(0,0,0,.15);
    overflow: hidden;
}
#modalDetailMahasiswa .modal-header {
    padding: 20px 24px 16px;
    border-bottom: 1px solid #e9ecef;
    background: #fff;
    position: relative;
}
#modalDetailMahasiswa .modal-header::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 5px;
    background: #004684;
    border-radius: 12px 0 0 0;
}
.modal-title-main {
    font-size: 1.15rem;
    font-weight: 700;
    color: #0d1b2a;
    margin: 0;
    line-height: 1.3;
}
.modal-title-sub {
    font-size: .78rem;
    color: #6c757d;
    margin-top: 2px;
}
#modalDetailMahasiswa .btn-close-modal {
    background: none;
    border: none;
    font-size: 1.1rem;
    color: #adb5bd;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 6px;
    line-height: 1;
    transition: color .2s;
}
#modalDetailMahasiswa .btn-close-modal:hover { color: #dc3545; }
#modalDetailMahasiswa .modal-body {
    padding: 24px;
    background: #f8f9fa;
    max-height: 80vh;
    overflow-y: auto;
}

/* Modal sections */
.modal-section {
    background: #fff;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 16px;
    border: 1px solid #e9ecef;
}
.modal-section:last-child { margin-bottom: 0; }
.section-title {
    font-size: .92rem;
    font-weight: 700;
    color: #004684;
    margin-bottom: 14px;
}

/* Info grid */
.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}
.info-field label {
    display: block;
    font-size: .74rem;
    color: #6c757d;
    margin-bottom: 4px;
}
.info-field input {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #dee2e6;
    border-radius: 7px;
    font-size: .86rem;
    color: #2c3e50;
    background: #f8f9fa;
    pointer-events: none;
    box-sizing: border-box;
}

/* Anggota kelompok */
.anggota-list { display: flex; flex-direction: column; gap: 8px; }
.anggota-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    border-radius: 8px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
}
.anggota-left { display: flex; align-items: center; gap: 10px; }
.anggota-num {
    width: 26px; height: 26px;
    border-radius: 50%;
    background: #004684;
    color: #fff;
    font-size: .75rem;
    font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.anggota-nama { font-size: .86rem; font-weight: 500; color: #0d1b2a; }
.anggota-nim  { font-size: .78rem; color: #6c757d; }

/* Status bimbingan */
.status-box {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 16px;
    border-radius: 8px;
    background: #f4f8fd;
    border: 1px solid #d0e4f8;
    margin-bottom: 10px;
}
.status-tahap { font-size: .88rem; font-weight: 600; color: #0d1b2a; }
.status-pertemuan { font-size: .82rem; color: #004684; font-weight: 500; }
.syarat-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: .82rem;
    font-weight: 500;
    padding: 5px 12px;
    border-radius: 20px;
}
.syarat-badge.valid {
    color: #198754;
    background: #d1e7dd;
}
.syarat-badge.invalid {
    color: #842029;
    background: #f8d7da;
}
.syarat-badge.unknown {
    color: #495057;
    background: #e9ecef;
}
.syarat-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; display: inline-block; }

/* Topik judul */
.topik-label { font-size: .78rem; color: #6c757d; margin-bottom: 6px; }
.topik-content {
    padding: 12px;
    border-radius: 7px;
    border: 1px solid #dee2e6;
    background: #f8f9fa;
    font-size: .86rem;
    color: #2c3e50;
    line-height: 1.6;
    min-height: 60px;
}
@media (max-width: 767.98px) {
    .mb-toolbar { align-items: stretch; flex-direction: column; }
    .sort-select-wrapper { width: 100%; }
    .sort-select { width: 100%; margin-right: 0; }
    .mb-footer { align-items: flex-start; }
    .pagination-wrap { flex-wrap: wrap; }
    .info-grid { grid-template-columns: 1fr; }
}
</style>

    <div class="d-flex flex-column gap-4">

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">

            <!-- Page Header -->
    <div class="page-header mb-3">
        <h2>Daftar Mahasiswa Bimbingan</h2>
        <p class="sub-text">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
    </div>

    <!-- Main Card -->
    <div class="mb-card">
        <!-- Toolbar -->
        <form method="GET" action="<?= $e(BASE_URL . '/' . $slug) ?>">
            <div class="mb-toolbar">
                <!-- Search -->
                <div class="search-wrap">
                    <svg class="icon-search" xmlns="http://www.w3.org/2000/svg" width="15" height="15"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search" name="q" id="searchInput"
                           placeholder="Cari nama, NIM, atau judul skripsi..."
                           value="<?= $e($search) ?>">
                </div>
                <!-- Sort -->
                <div class="sort-select-wrapper" style="position:relative;">
                    <svg class="sort-icon" xmlns="http://www.w3.org/2000/svg" width="13" height="13"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/>
                        <line x1="8" y1="18" x2="21" y2="18"/>
                        <line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/>
                        <line x1="3" y1="18" x2="3.01" y2="18"/>
                    </svg>
                    <select name="sort" class="sort-select" onchange="this.form.submit()">
                        <option value="" disabled <?= (!isset($sort) || $sort === '') ? 'selected' : '' ?>>Urutkan</option>
                        <option value="nama_asc"      <?= ($sort ?? '') === 'nama_asc'      ? 'selected' : '' ?>>Nama A - Z</option>
                        <option value="nama_desc"     <?= ($sort ?? '') === 'nama_desc'     ? 'selected' : '' ?>>Nama Z - A</option>
                        <option value="proposal_first"<?= ($sort ?? '') === 'proposal_first'? 'selected' : '' ?>>Berdasarkan Proposal</option>
                        <option value="skripsi_first" <?= ($sort ?? '') === 'skripsi_first' ? 'selected' : '' ?>>Berdasarkan Skripsi</option>
                    </select>
                </div>
            </div>
        </form>

        <!-- Table -->
        <div style="overflow-x:auto;">
            <table class="mb-table">
                <thead>
                    <tr>
                        <th>NAMA MAHASISWA &amp; NIM</th>
                        <th>PRODI &amp; KELAS</th>
                        <th>JUDUL SKRIPSI</th>
                        <th>STATUS</th>
                        <th style="text-align:center;">DETAIL</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($mahasiswaList)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center;padding:36px;color:#adb5bd;">
                            Tidak ada mahasiswa yang ditemukan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($mahasiswaList as $mhs): ?>
                    <?php
                        $badgeClass = ($mhs['status_type'] === 'primary') ? 'badge-skripsi' : 'badge-proposal';
                        $judul = trim((string) $mhs['judul_skripsi']);
                        $judulTampil = $judul !== '' ? $judul : 'Judul belum tersedia';
                        $judulShort = mb_strlen($judulTampil) > 30
                            ? mb_substr($judulTampil, 0, 30) . '...'
                            : $judulTampil;
                        $judulDetail = trim(
                            ($mhs['topik'] !== '' ? $mhs['topik'] . ' - ' : '') . $judulTampil
                        );
                        $anggotaJson = json_encode(
                            $mhs['anggota'],
                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
                        );
                        $anggotaJson = $e($anggotaJson);
                    ?>
                    <tr>
                        <td>
                            <div class="student-name"><?= $e($mhs['nama']) ?></div>
                            <div class="student-nim">NIM <?= $e($mhs['nim']) ?></div>
                        </td>
                        <td><?= $e($mhs['prodi_kelas']) ?></td>
                        <td><?= $e($judulShort) ?></td>
                        <td><span class="<?= $e($badgeClass) ?>"><?= $e($mhs['status_label']) ?></span></td>
                        <td style="text-align:center;">
                            <button class="btn-lihat"
                                data-bs-toggle="modal"
                                data-bs-target="#modalDetailMahasiswa"
                                data-nama="<?= $e($mhs['nama']) ?>"
                                data-nim="<?= $e($mhs['nim']) ?>"
                                data-email="<?= $e($mhs['email'] !== '' ? $mhs['email'] : 'Belum tersedia') ?>"
                                data-telepon="<?= $e($mhs['telepon'] !== '' ? $mhs['telepon'] : 'Belum tersedia') ?>"
                                data-prodi="<?= $e($mhs['prodi']) ?>"
                                data-kelas="<?= $e($mhs['kelas'] !== '' ? $mhs['kelas'] : 'Belum tersedia') ?>"
                                data-judul="<?= $e($judulDetail) ?>"
                                data-tahap="<?= $e($mhs['tahap']) ?>"
                                data-pertemuan="<?= $e($mhs['pertemuan']) ?>"
                                data-syarat="<?= $e($mhs['syarat_status']) ?>"
                                data-syarat-state="<?= $e($mhs['syarat_state']) ?>"
                                data-anggota="<?= $anggotaJson ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13"
                                     viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                Lihat
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="mb-footer">
            <div class="mb-count">
                Menampilkan <strong><?= $from ?> - <?= $to ?></strong>
                dari <strong><?= $totalMahasiswa ?> Mahasiswa</strong>
            </div>
            <div class="pagination-wrap">
                <?php if ($currentPage > 1): ?>
                    <a class="page-btn" href="<?= $pageUrl($currentPage - 1) ?>">Sebelumnya</a>
                <?php else: ?>
                    <span class="page-btn disabled">Sebelumnya</span>
                <?php endif; ?>

                <?php
                $firstPage = max(1, $currentPage - 2);
                $lastPage = min($totalPages, $currentPage + 2);
                if ($firstPage > 1):
                ?>
                    <a class="page-btn" href="<?= $pageUrl(1) ?>">1</a>
                    <?php if ($firstPage > 2): ?><span class="page-btn disabled">…</span><?php endif; ?>
                <?php endif; ?>

                <?php for ($page = $firstPage; $page <= $lastPage; $page++): ?>
                    <?php if ($page === $currentPage): ?>
                        <span class="page-btn active" aria-current="page"><?= $page ?></span>
                    <?php else: ?>
                        <a class="page-btn" href="<?= $pageUrl($page) ?>"><?= $page ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($lastPage < $totalPages): ?>
                    <?php if ($lastPage < $totalPages - 1): ?><span class="page-btn disabled">…</span><?php endif; ?>
                    <a class="page-btn" href="<?= $pageUrl($totalPages) ?>"><?= $totalPages ?></a>
                <?php endif; ?>

                <?php if ($currentPage < $totalPages): ?>
                    <a class="page-btn" href="<?= $pageUrl($currentPage + 1) ?>">Selanjutnya</a>
                <?php else: ?>
                    <span class="page-btn disabled">Selanjutnya</span>
                <?php endif; ?>
            </div>
        </div>
    </div><!-- /mb-card -->

        </div>
    </div>

<!-- -------------------------------------------------------
     Modal: Data Mahasiswa Bimbingan
------------------------------------------------------- -->
<div class="modal fade" id="modalDetailMahasiswa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <!-- Header -->
            <div class="modal-header">
                <div>
                    <h5 class="modal-title-main">Data Mahasiswa Bimbingan</h5>
                    <div class="modal-title-sub">Sistem SIDANG TIK PNJ &bull; Informasi Skripsi Mahasiswa</div>
                </div>
                <button class="btn-close-modal" data-bs-dismiss="modal" aria-label="Close">&#x2715;</button>
            </div>

            <!-- Body -->
            <div class="modal-body">

                <!-- Section: Informasi Mahasiswa -->
                <div class="modal-section">
                    <div class="section-title">Informasi Mahasiswa</div>
                    <div class="info-grid">
                        <div class="info-field">
                            <label>Nama</label>
                            <input type="text" id="modal_nama" readonly>
                        </div>
                        <div class="info-field">
                            <label>NIM</label>
                            <input type="text" id="modal_nim" readonly>
                        </div>
                        <div class="info-field">
                            <label>Email</label>
                            <input type="text" id="modal_email" readonly>
                        </div>
                        <div class="info-field">
                            <label>No. Telepon / Whatsapp</label>
                            <input type="text" id="modal_telepon" readonly>
                        </div>
                        <div class="info-field">
                            <label>Program Studi</label>
                            <input type="text" id="modal_prodi" readonly>
                        </div>
                        <div class="info-field">
                            <label>Kelas</label>
                            <input type="text" id="modal_kelas" readonly>
                        </div>
                    </div>
                </div>

                <!-- Section: Anggota Kelompok -->
                <div class="modal-section">
                    <div class="section-title">Anggota Kelompok</div>
                    <div class="anggota-list" id="modal_anggota_list">
                        <!-- filled by JS -->
                    </div>
                </div>

                <!-- Section: Status Bimbingan -->
                <div class="modal-section">
                    <div class="section-title">Status Bimbingan</div>
                    <div class="status-box">
                        <span class="status-tahap" id="modal_tahap"></span>
                        <span class="status-pertemuan" id="modal_pertemuan"></span>
                    </div>
                    <div id="modal_syarat_wrap">
                        <!-- filled by JS -->
                    </div>
                </div>

                <!-- Section: Topik & Judul Skripsi -->
                <div class="modal-section">
                    <div class="section-title">Topik &amp; Judul Skripsi</div>
                    <div class="topik-label">Topik / Judul</div>
                    <div class="topik-content" id="modal_judul"></div>
                </div>

            </div><!-- /modal-body -->
        </div><!-- /modal-content -->
    </div><!-- /modal-dialog -->
</div><!-- /modal -->

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('modalDetailMahasiswa');
    if (!modalEl) return;

    modalEl.addEventListener('show.bs.modal', function (event) {
        var btn = event.relatedTarget;
        if (!btn) return;

        // Populate text fields
        document.getElementById('modal_nama').value     = btn.dataset.nama     || '';
        document.getElementById('modal_nim').value      = btn.dataset.nim      || '';
        document.getElementById('modal_email').value    = btn.dataset.email    || '';
        document.getElementById('modal_telepon').value  = btn.dataset.telepon  || '';
        document.getElementById('modal_prodi').value    = btn.dataset.prodi    || '';
        document.getElementById('modal_kelas').value    = btn.dataset.kelas    || '';
        document.getElementById('modal_tahap').textContent    = btn.dataset.tahap    || '';
        document.getElementById('modal_pertemuan').textContent= btn.dataset.pertemuan|| '';
        document.getElementById('modal_judul').textContent    = btn.dataset.judul    || '';

        // Syarat badge
        var state = ['valid', 'invalid', 'unknown'].indexOf(btn.dataset.syaratState) !== -1
            ? btn.dataset.syaratState
            : 'unknown';
        var syaratWrap = document.getElementById('modal_syarat_wrap');
        var syaratBadge = document.createElement('span');
        syaratBadge.className = 'syarat-badge ' + state;
        var syaratDot = document.createElement('span');
        syaratDot.className = 'syarat-dot';
        syaratBadge.appendChild(syaratDot);
        syaratBadge.appendChild(document.createTextNode(btn.dataset.syarat || 'Status syarat belum tersedia'));
        syaratWrap.replaceChildren(syaratBadge);

        // Anggota kelompok
        var anggotaList = document.getElementById('modal_anggota_list');
        anggotaList.textContent = '';
        try {
            var anggota = JSON.parse(btn.dataset.anggota || '[]');
            if (!Array.isArray(anggota)) {
                throw new TypeError('Format data anggota tidak valid.');
            }
            anggota.forEach(function (a) {
                var item = document.createElement('div');
                item.className = 'anggota-item';
                var left = document.createElement('div');
                left.className = 'anggota-left';
                var number = document.createElement('span');
                number.className = 'anggota-num';
                number.textContent = a.nomor;
                var name = document.createElement('span');
                name.className = 'anggota-nama';
                name.textContent = a.nama || '';
                left.append(number, name);

                var nim = document.createElement('span');
                nim.className = 'anggota-nim';
                nim.textContent = 'NIM: ' + (a.nim || '');
                item.append(left, nim);
                anggotaList.appendChild(item);
            });
        } catch (error) {
            console.error('Gagal menampilkan data anggota kelompok.', error);
            anggotaList.textContent = 'Data anggota kelompok tidak dapat ditampilkan.';
        }
    });
});
</script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
