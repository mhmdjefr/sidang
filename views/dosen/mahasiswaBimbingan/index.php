<?php
$slug = $slug ?? 'dosen/mahasiswa-bimbingan';
$up = '../..';
$menuKey = $menuKey ?? 'dosen';
$breadcrumb = $breadcrumb ?? null;
$itemLabel = 'mahasiswa';

$flash = $flash ?? null;
$openDetail = !empty($openDetail);
$mahasiswaList = $mahasiswaList ?? [];
$search = $search ?? '';
$sort = $sort ?? '';
$totalMahasiswa = (int) ($totalMahasiswa ?? count($mahasiswaList));
$total = (int) ($total ?? $totalMahasiswa);
$perPage = (int) ($perPage ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages = (int) ($totalPages ?? max(1, (int) ceil($total / $perPage)));
$from = $from ?? ($total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0);
$to = $to ?? ($total > 0 ? min($total, $from + count($mahasiswaList) - 1) : 0);

$pageUrl = fn($page) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(array_filter([
        'page' => $page,
        'q' => $search,
        'sort' => $sort,
    ]))
);
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Daftar Mahasiswa Bimbingan</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body py-2 px-3">
                <span class="fw-bold text-uppercase small" style="color: var(--primary); letter-spacing: .03em;">
                    Total Mahasiswa Bimbingan : <?= $totalMahasiswa ?> Mahasiswa
                </span>
            </div>
        </div>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div id="content" class="main-content">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <!-- ===================== SEARCH & SORT ===================== -->
                <form method="GET" action="<?= $e(BASE_URL . '/' . $slug) ?>"
                      class="d-flex flex-wrap align-items-stretch gap-3 gap-lg-5 pb-3 border-bottom" role="search">
                    <div class="flex-grow-1" style="min-width: 240px;">
                        <div class="d-flex gap-2">
                            <input type="search" name="q" id="searchInput"
                                   class="form-control px-2 py-2 input-sidang ps-3"
                                   style="border-radius: 8px; font-size: 14px;"
                                   placeholder="Cari nama, NIM, atau judul skripsi..."
                                   aria-label="Cari nama, NIM, atau judul skripsi"
                                   value="<?= $e($search) ?>">

                            <button type="submit"
                                    class="btn btn-primary px-3 d-flex align-items-center gap-2 text-nowrap"
                                    style="background-color: var(--primary); border-color: var(--primary); border-radius: 8px; font-size: 14px;">
                                <i class="bi bi-search" aria-hidden="true"></i> Cari
                            </button>
                        </div>
                    </div>

                    <div style="width: 240px; max-width: 100%;">
                        <select name="sort" class="form-select input-sidang w-100"
                                style="border-color: var(--primary); border-radius: 8px; font-size: 14px;"
                                aria-label="Urutkan daftar" onchange="this.form.submit()">
                            <option value="" disabled <?= $sort === '' ? 'selected' : '' ?>>Urutkan</option>
                            <option value="nama_asc" <?= $sort === 'nama_asc' ? 'selected' : '' ?>>Nama (A-Z)</option>
                            <option value="nama_desc" <?= $sort === 'nama_desc' ? 'selected' : '' ?>>Nama (Z-A)</option>
                            <option value="proposal_first" <?= $sort === 'proposal_first' ? 'selected' : '' ?>>Berdasarkan Proposal</option>
                            <option value="skripsi_first" <?= $sort === 'skripsi_first' ? 'selected' : '' ?>>Berdasarkan Skripsi</option>
                        </select>
                    </div>
                </form>

                <?php if (empty($mahasiswaList)): ?>
                    <!-- ===================== DATA KOSONG ===================== -->
                    <div class="text-center p-5 border rounded mt-3">
                        <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                        <?php if ($search !== ''): ?>
                            <p class="mt-3 mb-3" style="color: var(--color-text-desc);">
                                Tidak ada <?= $e($itemLabel) ?> yang cocok dengan kriteria pencarian.
                            </p>
                            <a href="<?= $e(BASE_URL . '/' . $slug) ?>" class="btn btn-outline-secondary btn-sm">Reset pencarian</a>
                        <?php else: ?>
                            <p class="mt-3 mb-0" style="color: var(--color-text-desc);">Belum ada mahasiswa bimbingan aktif.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- ===================== TABEL ===================== -->
                    <div class="border rounded overflow-hidden mt-3">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="py-2">Nama Mahasiswa &amp; NIM</th>
                                        <th class="py-2">Prodi &amp; Kelas</th>
                                        <th class="py-2">Judul Skripsi</th>
                                        <th class="py-2">Status</th>
                                        <th class="py-2 text-center">Detail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($mahasiswaList as $mhs): ?>
                                        <?php
                                        $isProposalStage = $mhs['status_type'] === 'primary';
                                        $badgeStyle = $isProposalStage
                                            ? 'background-color: var(--color-secondary); color: var(--primary);'
                                            : 'background-color: #E8F8F7; color: #087F8C;';
                                        $judul = trim((string) $mhs['judul_skripsi']);
                                        $judulTampil = $judul !== '' ? $judul : 'Judul belum tersedia';
                                        $judulShort = mb_strlen($judulTampil) > 36
                                            ? mb_substr($judulTampil, 0, 36) . '...'
                                            : $judulTampil;
                                        $judulDetail = trim(
                                            ($mhs['topik'] !== '' ? $mhs['topik'] . ' - ' : '') . $judulTampil
                                        );
                                        $anggotaJson = $e(json_encode(
                                            $mhs['anggota'],
                                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
                                        ));
                                        ?>
                                        <tr>
                                            <td class="py-2 fw-semibold">
                                                <div class="cell-ellipsis" title="<?= $e($mhs['nama']) ?>"><?= $e($mhs['nama']) ?></div>
                                                <div class="cell-sub cell-ellipsis">NIM: <?= $e($mhs['nim']) ?></div>
                                            </td>
                                            <td class="py-2"><?= $e($mhs['prodi_kelas']) ?></td>
                                            <td class="py-2">
                                                <div class="cell-ellipsis" title="<?= $e($judulTampil) ?>">
                                                    <?= $e($judulShort) ?>
                                                </div>
                                            </td>
                                            <td class="py-2">
                                                <span class="badge rounded-pill fw-semibold px-3 py-2" style="<?= $badgeStyle ?>">
                                                    <?= $e($mhs['status_label']) ?>
                                                </span>
                                            </td>
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm px-3"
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
                                                    <i class="bi bi-eye-fill me-1" aria-hidden="true"></i> Lihat
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- ===================== PAGINATION ===================== -->
                        <?php
                        $window = 2;
                        $start = max(1, $currentPage - $window);
                        $end = min($totalPages, $currentPage + $window);
                        ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2" style="background: var(--bg-input);">
                            <small style="color: var(--color-text-desc);">
                                Menampilkan <strong style="color: var(--color-text);"><?= $from ?> - <?= $to ?></strong>
                                dari <strong style="color: var(--color-text);"><?= $totalMahasiswa ?></strong> <?= $e($itemLabel) ?>
                            </small>

                            <nav aria-label="Pagination">
                                <ul class="pagination pagination-sm mb-0 gap-1">
                                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" style="color: var(--color-text);"
                                           href="<?= $pageUrl(max(1, $currentPage - 1)) ?>">Sebelumnya</a>
                                    </li>

                                    <?php if ($start > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl(1) ?>">1</a>
                                        </li>
                                        <?php if ($start > 2): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php for ($page = $start; $page <= $end; $page++): ?>
                                        <li class="page-item">
                                            <?php if ($page === $currentPage): ?>
                                                <span class="page-link rounded text-white" aria-current="page"
                                                      style="background: var(--primary); border-color: var(--primary);"><?= $page ?></span>
                                            <?php else: ?>
                                                <a class="page-link rounded" style="color: var(--color-text);"
                                                   href="<?= $pageUrl($page) ?>"><?= $page ?></a>
                                            <?php endif; ?>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($end < $totalPages): ?>
                                        <?php if ($end < $totalPages - 1): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                        <li class="page-item">
                                            <a class="page-link rounded" style="color: var(--color-text);"
                                               href="<?= $pageUrl($totalPages) ?>"><?= $totalPages ?></a>
                                        </li>
                                    <?php endif; ?>

                                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" style="color: var(--color-text);"
                                           href="<?= $pageUrl(min($totalPages, $currentPage + 1)) ?>">Selanjutnya</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDetailMahasiswa" tabindex="-1"
     aria-labelledby="modalDetailMahasiswaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow overflow-hidden">
            <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                <div class="text-white">
                    <h5 class="modal-title fw-bold mb-0" id="modalDetailMahasiswaLabel">Data Mahasiswa Bimbingan</h5>
                    <p class="small mb-0 opacity-75">Informasi skripsi dan progres bimbingan mahasiswa</p>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 d-flex flex-column gap-3">
                <section class="border rounded-3 p-3" style="border-color: var(--color-border) !important;">
                    <h6 class="fw-bold text-uppercase mb-3" style="font-size: 0.75rem; color: var(--primary); letter-spacing: 0.04em;">
                        Informasi Mahasiswa
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="modal_nama" class="form-label small mb-1" style="color: var(--color-text-desc);">Nama</label>
                            <input type="text" class="form-control input-sidang" id="modal_nama"
                                   style="background-color: var(--bg-input); color: var(--color-text);" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_nim" class="form-label small mb-1" style="color: var(--color-text-desc);">NIM</label>
                            <input type="text" class="form-control input-sidang" id="modal_nim"
                                   style="background-color: var(--bg-input); color: var(--color-text);" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_email" class="form-label small mb-1" style="color: var(--color-text-desc);">Email</label>
                            <input type="text" class="form-control input-sidang" id="modal_email"
                                   style="background-color: var(--bg-input); color: var(--color-text);" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_telepon" class="form-label small mb-1" style="color: var(--color-text-desc);">No. Telepon / WhatsApp</label>
                            <input type="text" class="form-control input-sidang" id="modal_telepon"
                                   style="background-color: var(--bg-input); color: var(--color-text);" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_prodi" class="form-label small mb-1" style="color: var(--color-text-desc);">Program Studi</label>
                            <input type="text" class="form-control input-sidang" id="modal_prodi"
                                   style="background-color: var(--bg-input); color: var(--color-text);" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_kelas" class="form-label small mb-1" style="color: var(--color-text-desc);">Kelas</label>
                            <input type="text" class="form-control input-sidang" id="modal_kelas"
                                   style="background-color: var(--bg-input); color: var(--color-text);" readonly>
                        </div>
                    </div>
                </section>

                <section class="border rounded-3 p-3" style="border-color: var(--color-border) !important;">
                    <h6 class="fw-bold text-uppercase mb-3" style="font-size: 0.75rem; color: var(--primary); letter-spacing: 0.04em;">
                        Anggota Kelompok
                    </h6>
                    <div id="modal_anggota_list"></div>
                </section>

                <section class="border rounded-3 p-3" style="border-color: var(--color-border) !important;">
                    <h6 class="fw-bold text-uppercase mb-3" style="font-size: 0.75rem; color: var(--primary); letter-spacing: 0.04em;">
                        Status Bimbingan
                    </h6>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border rounded-3 p-3 mb-2"
                         style="background-color: var(--bg-input); border-color: var(--color-border) !important;">
                        <span class="fw-semibold" style="color: var(--color-text);" id="modal_tahap"></span>
                        <span class="fw-semibold" style="color: var(--primary);" id="modal_pertemuan"></span>
                    </div>
                    <div id="modal_syarat_wrap"></div>
                </section>

                <section class="border rounded-3 p-3" style="border-color: var(--color-border) !important;">
                    <h6 class="fw-bold text-uppercase mb-3" style="font-size: 0.75rem; color: var(--primary); letter-spacing: 0.04em;">
                        Topik &amp; Judul Skripsi
                    </h6>
                    <label class="form-label small mb-1" style="color: var(--color-text-desc);" for="modal_judul">Topik / Judul</label>
                    <div class="form-control text-break" id="modal_judul"
                         style="background-color: var(--bg-input); border-color: var(--color-border); color: var(--color-text);"></div>
                </section>
            </div>

            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('modalDetailMahasiswa');
    if (!modalEl) return;

    modalEl.addEventListener('show.bs.modal', function (event) {
        var btn = event.relatedTarget;
        if (!btn) return;

        document.getElementById('modal_nama').value = btn.dataset.nama || '';
        document.getElementById('modal_nim').value = btn.dataset.nim || '';
        document.getElementById('modal_email').value = btn.dataset.email || '';
        document.getElementById('modal_telepon').value = btn.dataset.telepon || '';
        document.getElementById('modal_prodi').value = btn.dataset.prodi || '';
        document.getElementById('modal_kelas').value = btn.dataset.kelas || '';
        document.getElementById('modal_tahap').textContent = btn.dataset.tahap || '';
        document.getElementById('modal_pertemuan').textContent = btn.dataset.pertemuan || '';
        document.getElementById('modal_judul').textContent = btn.dataset.judul || '';

        var stateStyles = {
            valid: { background: '#E8F8F7', color: '#059669' },
            invalid: { background: '#FEF2F2', color: '#DC3545' },
            unknown: { background: 'var(--bg-input)', color: 'var(--color-text-desc)' },
        };
        var state = Object.prototype.hasOwnProperty.call(stateStyles, btn.dataset.syaratState)
            ? btn.dataset.syaratState
            : 'unknown';
        var syaratBadge = document.createElement('span');
        syaratBadge.className = 'badge rounded-pill px-3 py-2 fw-semibold';
        syaratBadge.style.backgroundColor = stateStyles[state].background;
        syaratBadge.style.color = stateStyles[state].color;
        syaratBadge.textContent = btn.dataset.syarat || 'Status syarat belum tersedia';
        document.getElementById('modal_syarat_wrap').replaceChildren(syaratBadge);

        var anggotaList = document.getElementById('modal_anggota_list');
        anggotaList.textContent = '';
        try {
            var anggota = JSON.parse(btn.dataset.anggota || '[]');
            if (!Array.isArray(anggota)) {
                throw new TypeError('Format data anggota tidak valid.');
            }
            anggota.forEach(function (member) {
                var item = document.createElement('div');
                item.className = 'd-flex justify-content-between align-items-center flex-wrap gap-2 border rounded-3 p-2 mb-2';
                item.style.borderColor = 'var(--color-border)';

                var left = document.createElement('div');
                left.className = 'd-flex align-items-center gap-2';

                var number = document.createElement('span');
                number.className = 'badge rounded-pill text-white';
                number.style.backgroundColor = 'var(--primary)';
                number.textContent = member.nomor;

                var name = document.createElement('span');
                name.className = 'fw-semibold';
                name.style.color = 'var(--color-text)';
                name.textContent = member.nama || '';
                left.append(number, name);

                var nim = document.createElement('span');
                nim.className = 'small';
                nim.style.color = 'var(--color-text-desc)';
                nim.textContent = 'NIM: ' + (member.nim || '');
                item.append(left, nim);
                anggotaList.appendChild(item);
            });
        } catch (error) {
            console.error('Gagal menampilkan data anggota kelompok.', error);
            anggotaList.textContent = 'Data anggota kelompok tidak dapat ditampilkan.';
        }
    });

    if (<?= $openDetail ? 'true' : 'false' ?>) {
        var detailButton = document.querySelector('[data-bs-target="#modalDetailMahasiswa"]');
        if (detailButton) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show(detailButton);
        }
    }
});
</script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
