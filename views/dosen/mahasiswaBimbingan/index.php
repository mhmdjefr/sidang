<?php
$slug = $slug ?? 'dosen/mahasiswa-bimbingan';
$up = '../..';
$menuKey = $menuKey ?? 'dosen';
$breadcrumb = $breadcrumb ?? null;
$itemLabel = 'Mahasiswa';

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
    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div id="content" class="main-content">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div class="d-flex flex-column gap-1">
                <h3 class="mb-0 fw-bold">Daftar Mahasiswa Bimbingan</h3>
                <p class="small m-0" style="color:var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <form method="GET" action="<?= $e(BASE_URL . '/' . $slug) ?>"
                      class="d-flex flex-wrap align-items-stretch gap-3 gap-lg-5 pb-3 border-bottom" role="search">
                    <div class="flex-grow-1">
                        <input type="search" name="q" id="searchInput"
                               class="form-control input-sidang"
                               placeholder="Cari nama, NIM, atau judul skripsi..."
                               aria-label="Cari nama, NIM, atau judul skripsi"
                               value="<?= $e($search) ?>">
                    </div>

                    <select name="sort" class="form-select input-sidang w-auto"
                            aria-label="Urutkan daftar" onchange="this.form.submit()">
                        <option value="" disabled <?= $sort === '' ? 'selected' : '' ?>>Urutkan</option>
                        <option value="nama_asc" <?= $sort === 'nama_asc' ? 'selected' : '' ?>>Nama A - Z</option>
                        <option value="nama_desc" <?= $sort === 'nama_desc' ? 'selected' : '' ?>>Nama Z - A</option>
                        <option value="proposal_first" <?= $sort === 'proposal_first' ? 'selected' : '' ?>>Berdasarkan Proposal</option>
                        <option value="skripsi_first" <?= $sort === 'skripsi_first' ? 'selected' : '' ?>>Berdasarkan Skripsi</option>
                    </select>

                    <button type="submit" class="btn btn-sidang d-inline-flex align-items-center gap-2">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        Cari
                    </button>
                </form>

                <div class="border rounded overflow-hidden mt-3">
                    <div class="table-responsive">
                        <table class="table tbl-sidang table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nama Mahasiswa &amp; NIM</th>
                                    <th>Prodi &amp; Kelas</th>
                                    <th>Judul Skripsi</th>
                                    <th>Status</th>
                                    <th class="text-center">Detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($mahasiswaList)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-5">
                                            Tidak ada mahasiswa yang ditemukan.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($mahasiswaList as $mhs): ?>
                                        <?php
                                        $statusClass = $mhs['status_type'] === 'primary'
                                            ? 'text-bg-primary'
                                            : 'text-bg-warning';
                                        $judul = trim((string) $mhs['judul_skripsi']);
                                        $judulTampil = $judul !== '' ? $judul : 'Judul belum tersedia';
                                        $judulShort = mb_strlen($judulTampil) > 30
                                            ? mb_substr($judulTampil, 0, 30) . '...'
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
                                            <td class="py-2">
                                                <div class="fw-semibold"><?= $e($mhs['nama']) ?></div>
                                                <div class="small text-muted">NIM <?= $e($mhs['nim']) ?></div>
                                            </td>
                                            <td class="py-2"><?= $e($mhs['prodi_kelas']) ?></td>
                                            <td class="py-2">
                                                <div class="cell-ellipsis" title="<?= $e($judulTampil) ?>">
                                                    <?= $e($judulShort) ?>
                                                </div>
                                            </td>
                                            <td class="py-2">
                                                <span class="badge rounded-pill <?= $statusClass ?>">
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
                                                    <i class="bi bi-eye-fill me-1" aria-hidden="true"></i>
                                                    Lihat
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php
                    $window = 2;
                    $start = max(1, $currentPage - $window);
                    $end = min($totalPages, $currentPage + $window);
                    ?>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2 border-top bg-light">
                        <small class="text-secondary">
                            Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                            dari <strong class="text-dark"><?= $totalMahasiswa ?></strong> <?= $e($itemLabel) ?>
                        </small>

                        <nav aria-label="Navigasi halaman">
                            <ul class="pagination pagination-sm mb-0 gap-1">
                                <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link rounded"
                                       href="<?= $pageUrl(max(1, $currentPage - 1)) ?>">Sebelumnya</a>
                                </li>

                                <?php if ($start > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link rounded" href="<?= $pageUrl(1) ?>">1</a>
                                    </li>
                                    <?php if ($start > 2): ?>
                                        <li class="page-item disabled"><span class="page-link rounded">…</span></li>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php for ($page = $start; $page <= $end; $page++): ?>
                                    <li class="page-item <?= $page === $currentPage ? 'active' : '' ?>">
                                        <?php if ($page === $currentPage): ?>
                                            <span class="page-link rounded" aria-current="page"><?= $page ?></span>
                                        <?php else: ?>
                                            <a class="page-link rounded" href="<?= $pageUrl($page) ?>"><?= $page ?></a>
                                        <?php endif; ?>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($end < $totalPages): ?>
                                    <?php if ($end < $totalPages - 1): ?>
                                        <li class="page-item disabled"><span class="page-link rounded">…</span></li>
                                    <?php endif; ?>
                                    <li class="page-item">
                                        <a class="page-link rounded" href="<?= $pageUrl($totalPages) ?>"><?= $totalPages ?></a>
                                    </li>
                                <?php endif; ?>

                                <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link rounded"
                                       href="<?= $pageUrl(min($totalPages, $currentPage + 1)) ?>">Selanjutnya</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDetailMahasiswa" tabindex="-1"
     aria-labelledby="modalDetailMahasiswaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="modalDetailMahasiswaLabel">Data Mahasiswa Bimbingan</h5>
                    <p class="small text-secondary mb-0">Informasi skripsi mahasiswa</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <section class="border rounded p-3 mb-3">
                    <h6 class="fw-bold text-primary mb-3">Informasi Mahasiswa</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="modal_nama" class="form-label small text-secondary mb-1">Nama</label>
                            <input type="text" class="form-control input-sidang bg-light" id="modal_nama" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_nim" class="form-label small text-secondary mb-1">NIM</label>
                            <input type="text" class="form-control input-sidang bg-light" id="modal_nim" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_email" class="form-label small text-secondary mb-1">Email</label>
                            <input type="text" class="form-control input-sidang bg-light" id="modal_email" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_telepon" class="form-label small text-secondary mb-1">No. Telepon / WhatsApp</label>
                            <input type="text" class="form-control input-sidang bg-light" id="modal_telepon" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_prodi" class="form-label small text-secondary mb-1">Program Studi</label>
                            <input type="text" class="form-control input-sidang bg-light" id="modal_prodi" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="modal_kelas" class="form-label small text-secondary mb-1">Kelas</label>
                            <input type="text" class="form-control input-sidang bg-light" id="modal_kelas" readonly>
                        </div>
                    </div>
                </section>

                <section class="border rounded p-3 mb-3">
                    <h6 class="fw-bold text-primary mb-3">Anggota Kelompok</h6>
                    <div id="modal_anggota_list"></div>
                </section>

                <section class="border rounded p-3 mb-3">
                    <h6 class="fw-bold text-primary mb-3">Status Bimbingan</h6>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border rounded p-3 mb-2 bg-light">
                        <span class="fw-semibold" id="modal_tahap"></span>
                        <span class="text-primary" id="modal_pertemuan"></span>
                    </div>
                    <div id="modal_syarat_wrap"></div>
                </section>

                <section class="border rounded p-3">
                    <h6 class="fw-bold text-primary mb-3">Topik &amp; Judul Skripsi</h6>
                    <label class="form-label small text-secondary mb-1" for="modal_judul">Topik / Judul</label>
                    <div class="form-control bg-light text-break" id="modal_judul"></div>
                </section>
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

        var stateClasses = {
            valid: 'text-bg-success',
            invalid: 'text-bg-danger',
            unknown: 'text-bg-secondary',
        };
        var state = Object.prototype.hasOwnProperty.call(stateClasses, btn.dataset.syaratState)
            ? btn.dataset.syaratState
            : 'unknown';
        var syaratBadge = document.createElement('span');
        syaratBadge.className = 'badge rounded-pill ' + stateClasses[state];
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
                item.className = 'd-flex justify-content-between align-items-center flex-wrap gap-2 border rounded p-2 mb-2';

                var left = document.createElement('div');
                left.className = 'd-flex align-items-center gap-2';

                var number = document.createElement('span');
                number.className = 'badge rounded-pill text-bg-primary';
                number.textContent = member.nomor;

                var name = document.createElement('span');
                name.className = 'fw-semibold';
                name.textContent = member.nama || '';
                left.append(number, name);

                var nim = document.createElement('span');
                nim.className = 'small text-secondary';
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
        var detailButton = modalEl.querySelector('[data-bs-target="#modalDetailMahasiswa"]');
        if (detailButton) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show(detailButton);
        }
    }
});
</script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
