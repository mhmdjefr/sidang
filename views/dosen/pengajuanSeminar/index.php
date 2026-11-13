<?php
// ====================================================================
// PENGATURAN HALAMAN INI -- ubah 3 baris pertama sesuai halamanmu
// ====================================================================
$slug        = $slug ?? 'dosen/pengajuan-seminar-proposal';
$modalName   = 'PengajuanSeminar';
$up          = '../..';              // views/dosen/pengajuanSeminar/ -> views/

// Pengaturan layout opsional
$menuKey     = $menuKey ?? 'dosen';    // memastikan menu dosen aktif pada sidebar
$breadcrumb  = $breadcrumb ?? null;    // level tambahan jika ada

// ====================================================================
// KONFIGURASI HALAMAN -- ubah untuk tiap halaman
// ====================================================================
$itemLabel   = 'Mahasiswa';

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$flash       = $flash ?? null;
if (!empty($message) && empty($flash)) {
    $flash = ['type' => 'success', 'message' => $message];
}

$dataList       = $dataList       ?? [];
$search         = $search         ?? '';
$sort           = $sort           ?? '';
$totalMahasiswa = (int) ($totalMahasiswa ?? count($dataList));
$total          = (int) ($total ?? $totalMahasiswa);
$perPage        = (int) ($perPage ?? 10);
$currentPage    = (int) ($currentPage ?? 1);
$totalPages     = (int) ($totalPages ?? max(1, (int) ceil($total / $perPage)));
$from           = $from ?? ($total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0);
$to             = $to   ?? ($total > 0 ? min($total, $from + count($dataList) - 1) : 0);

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
.ps-page { max-width: 1440px; margin: 0 auto; padding: 10px 4px 24px; }
.ps-title { color: #101820; font-size: 1.45rem; font-weight: 700; margin: 0 0 2px; }
.ps-subtitle { color: #718096; font-size: .82rem; margin: 0 0 10px; }
.ps-card { background: #fff; border: 1px solid #e6edf5; border-radius: 9px; box-shadow: 0 1px 5px rgba(15, 23, 42, .04); }
.ps-toolbar { align-items: center; display: flex; gap: 12px; padding: 17px 18px 12px; }
.ps-search { flex: 1; position: relative; }
.ps-search i { color: #8292a7; left: 12px; position: absolute; top: 50%; transform: translateY(-50%); }
.ps-search input { border: 1px solid #dfe8f2; border-radius: 7px; font-size: .78rem; height: 38px; padding: 7px 12px 7px 35px; width: 100%; }
.ps-search input:focus { border-color: #0b5596; outline: 2px solid rgba(11, 85, 150, .1); }
.ps-sort { border: 1px solid #0b5596; border-radius: 7px; color: #334155; font-size: .78rem; height: 38px; padding: 6px 11px; width: 164px; }
.ps-table-wrap { overflow-x: auto; padding: 0 18px; }
.ps-table { border-collapse: collapse; min-width: 650px; width: 100%; }
.ps-table th { background: #eaf3fb; color: #07508f; font-size: .66rem; font-weight: 700; letter-spacing: .035em; padding: 11px 13px; text-align: left; }
.ps-table td { border-bottom: 1px solid #edf1f5; color: #18212b; font-size: .73rem; padding: 12px 13px; vertical-align: middle; }
.ps-table tbody tr:last-child td { border-bottom: 0; }
.ps-name { font-weight: 700; margin-bottom: 3px; }
.ps-nim { color: #7b8da4; font-size: .65rem; }
.ps-detail-button { background: #eaf3fb; border: 0; border-radius: 7px; color: #07508f; font-size: .67rem; font-weight: 600; padding: 6px 11px; white-space: nowrap; }
.ps-detail-button:hover { background: #d7e9f8; }
.ps-actions { display: flex; gap: 6px; justify-content: flex-end; }
.ps-actions form { margin: 0; }
.ps-accept, .ps-reject { border: 0; border-radius: 6px; color: #fff; font-size: .67rem; font-weight: 600; min-width: 48px; padding: 6px 10px; }
.ps-accept { background: #12a150; }
.ps-reject { background: #e4242b; }
.ps-accept:hover { background: #0b8540; }
.ps-reject:hover { background: #c91e24; }
.ps-reviewed { border-radius: 6px; display: inline-block; font-size: .65rem; font-weight: 600; padding: 5px 8px; white-space: nowrap; }
.ps-reviewed.accepted { background: #e8f8ef; color: #128344; }
.ps-reviewed.rejected { background: #fff0f0; color: #d32f2f; }
.ps-footer { align-items: center; border-top: 1px solid #edf1f5; color: #64748b; display: flex; font-size: .66rem; justify-content: space-between; padding: 10px 18px 13px; }
.ps-pagination { display: flex; gap: 4px; }
.ps-pagination span, .ps-pagination a { background: #fff; border: 1px solid #e2e8f0; border-radius: 5px; color: #334155; padding: 4px 8px; text-decoration: none; }
.ps-pagination .current { background: #07508f; border-color: #07508f; color: #fff; }
.ps-alert { border-radius: 7px; font-size: .75rem; }
.ps-modal .modal-content { border: 0; border-radius: 11px; }
.ps-modal .modal-header { border: 0; padding: 17px 20px 10px; }
.ps-modal .modal-body { background: #f8fafc; max-height: 78vh; overflow-y: auto; padding: 7px 20px 18px; }
.ps-modal .modal-title { border-left: 4px solid #07508f; color: #07508f; font-size: .96rem; font-weight: 700; line-height: 1.3; padding-left: 9px; }
.ps-modal-subtitle { color: #718096; font-size: .63rem; margin: 2px 0 0 13px; }
.ps-section { background: #fff; border: 1px solid #e7edf4; border-radius: 8px; margin-bottom: 10px; padding: 12px; }
.ps-section:last-child { margin-bottom: 0; }
.ps-section h3 { border-bottom: 1px solid #e7edf4; color: #07508f; font-size: .75rem; font-weight: 700; margin: 0 0 9px; padding-bottom: 7px; }
.ps-fields { display: grid; gap: 9px 10px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
.ps-field label { color: #718096; display: block; font-size: .6rem; margin-bottom: 3px; }
.ps-field div { background: #f8fafc; border: 1px solid #e5edf5; border-radius: 6px; color: #263445; font-size: .67rem; line-height: 1.5; min-height: 31px; overflow-wrap: anywhere; padding: 7px 9px; }
.ps-field.full { grid-column: 1 / -1; }
.ps-status { align-items: center; background: #f8fafc; border: 1px solid #e5edf5; border-radius: 7px; color: #263445; display: flex; font-size: .68rem; justify-content: space-between; padding: 9px; }
.ps-status span { color: #718096; }
.ps-modal-actions { display: flex; gap: 8px; }
.ps-modal-actions form { margin: 0; }
@media (max-width: 767.98px) {
    .ps-page { padding-left: 0; padding-right: 0; }
    .ps-toolbar { align-items: stretch; flex-direction: column; }
    .ps-sort { width: 100%; }
    .ps-footer { align-items: flex-start; flex-direction: column; gap: 8px; }
    .ps-fields { grid-template-columns: 1fr; }
    .ps-field.full { grid-column: auto; }
}
</style>

    <div class="d-flex flex-column gap-4">

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">
            <main class="ps-page">
    <h1 class="ps-title">Pengajuan Seminar Proposal</h1>
    <p class="ps-subtitle">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>

    <?php if ($message): ?>
        <div class="alert alert-success ps-alert py-2 px-3" role="status"><?= $e($message) ?></div>
    <?php endif; ?>

    <section class="ps-card" aria-label="Daftar pengajuan seminar proposal">
        <form class="ps-toolbar" method="get" action="<?= $e(BASE_URL) ?>/dosen/pengajuan-seminar">
            <div class="ps-search">
                <i class="bi bi-search"></i>
                <input type="search" name="q" value="<?= $e($search) ?>" placeholder="Cari nama kegiatan..." aria-label="Cari pengajuan">
            </div>
            <select class="ps-sort" name="sort" aria-label="Urutkan pengajuan" onchange="this.form.submit()">
                <option value="" <?= $sort === '' ? 'selected' : '' ?>>☰ &nbsp; Urutkan</option>
                <option value="nama" <?= $sort === 'nama' ? 'selected' : '' ?>>Nama mahasiswa</option>
                <option value="bimbingan" <?= $sort === 'bimbingan' ? 'selected' : '' ?>>Total bimbingan</option>
            </select>
        </form>

        <div class="ps-table-wrap">
            <table class="ps-table">
                <thead>
                    <tr>
                        <th>MAHASISWA</th>
                        <th>PRODI &amp; KELAS</th>
                        <th>TOTAL<br>BIMBINGAN</th>
                        <th>DETAIL</th>
                        <th class="text-end">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($dataList): ?>
                    <?php foreach ($dataList as $student): ?>
                        <tr>
                            <td>
                                <div class="ps-name"><?= $e($student['nama']) ?></div>
                                <div class="ps-nim">NIM <?= $e($student['nim']) ?></div>
                            </td>
                            <td><?= $e($student['prodi_kelas']) ?></td>
                            <td><?= $e($student['total_bimbingan']) ?> Terlaksana</td>
                            <td>
                                <button type="button" class="ps-detail-button" data-bs-toggle="modal" data-bs-target="#modalPengajuan<?= $e($student['id']) ?>">
                                    <i class="bi bi-eye me-1"></i> Lihat
                                </button>
                            </td>
                            <td>
                                <?php if ($student['review'] === null): ?>
                                    <div class="ps-actions">
                                        <form method="post" action="<?= $e(BASE_URL) ?>/dosen/pengajuan-seminar/<?= $e($student['id']) ?>/accept">
                                            <button type="submit" class="ps-accept">Terima</button>
                                        </form>
                                        <form method="post" action="<?= $e(BASE_URL) ?>/dosen/pengajuan-seminar/<?= $e($student['id']) ?>/reject">
                                            <button type="submit" class="ps-reject">Tolak</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="ps-reviewed <?= $student['review'] === 'Diterima' ? 'accepted' : 'rejected' ?>"><?= $e($student['review']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center text-secondary py-4">Pengajuan tidak ditemukan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="ps-footer">
            <span>Menampilkan <?= $e($from) ?> - <?= $e($to) ?> dari <?= $e($totalMahasiswa) ?> Mahasiswa</span>
            <nav class="ps-pagination" aria-label="Navigasi halaman">
                <span aria-disabled="true">Sebelumnya</span>
                <span class="current">1</span><a href="#" aria-label="Halaman 2">2</a><a href="#" aria-label="Halaman 3">3</a><a href="#">Selanjutnya</a>
            </nav>
        </div>
    </section>
            </main>
        </div>
    </div>

<?php foreach ($dataList as $student): ?>
<div class="modal fade ps-modal" id="modalPengajuan<?= $e($student['id']) ?>" tabindex="-1" aria-labelledby="modalPengajuanLabel<?= $e($student['id']) ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title" id="modalPengajuanLabel<?= $e($student['id']) ?>">Data Mahasiswa Bimbingan</h2>
                    <div class="ps-modal-subtitle">Sistem SIDANG TIK PNJ · Informasi Skripsi Mahasiswa</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <section class="ps-section">
                    <h3>Informasi Mahasiswa</h3>
                    <div class="ps-fields">
                        <div class="ps-field"><label>Nama</label><div><?= $e($student['nama_lengkap']) ?></div></div>
                        <div class="ps-field"><label>NIM</label><div><strong><?= $e($student['nim']) ?></strong></div></div>
                        <div class="ps-field"><label>Program Studi</label><div><?= $e($student['prodi']) ?></div></div>
                        <div class="ps-field"><label>Kelas</label><div><?= $e($student['kelas']) ?></div></div>
                    </div>
                </section>

                <section class="ps-section">
                    <h3>Status Bimbingan</h3>
                    <div class="ps-status">
                        <strong>Bimbingan Proposal</strong>
                        <span><?= $e($student['total_bimbingan']) ?> Pertemuan Terlaksana</span>
                    </div>
                </section>

                <section class="ps-section">
                    <h3>Topik &amp; Judul Skripsi</h3>
                    <div class="ps-fields">
                        <div class="ps-field full"><label>Topik / Judul</label><div><?= $e($student['judul']) ?></div></div>
                        <div class="ps-field full"><label>Sub Judul</label><div><strong><?= $e($student['subjudul']) ?></strong></div></div>
                        <div class="ps-field full"><label>Abstrak Ringkas</label><div><?= $e($student['abstrak']) ?></div></div>
                        <div class="ps-field full"><label>Studi Kasus</label><div><?= $e($student['studi_kasus']) ?></div></div>
                    </div>
                </section>
            </div>
            <div class="modal-footer border-0 pt-0 px-3 pb-3 justify-content-between">
                <button type="button" class="btn btn-outline-danger btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                <?php if ($student['review'] === null): ?>
                    <div class="ps-modal-actions">
                        <form method="post" action="<?= $e(BASE_URL) ?>/dosen/pengajuan-seminar/<?= $e($student['id']) ?>/reject">
                            <button type="submit" class="ps-reject">Tolak</button>
                        </form>
                        <form method="post" action="<?= $e(BASE_URL) ?>/dosen/pengajuan-seminar/<?= $e($student['id']) ?>/accept">
                            <button type="submit" class="ps-accept">Terima</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
