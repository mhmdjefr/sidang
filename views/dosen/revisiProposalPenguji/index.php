<?php
// ====================================================================
// PENGATURAN HALAMAN REVISI PROPOSAL (PENGUJI)
// ====================================================================
$slug      = $slug ?? 'dosen/revisi-proposal-penguji';
$modalName = 'RevisiProposalPenguji';
$up        = '../..';              // views/dosen/revisiProposalPenguji/ -> views/
$menuKey   = $menuKey ?? 'dosen';

// data dari controller (kunci 'rows')
$rows        = $rows ?? [];
$sortOptions = $sortOptions ?? [];

$searchPlaceholder = 'Cari nama mahasiswa, NIM, prodi, atau judul...';
$itemLabel         = 'Mahasiswa';
$modalFormId       = 'modalForm' . $modalName;

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$search      = $search ?? '';
$sort        = $sort ?? '';
$total       = (int) ($total       ?? count($rows));
$perPage     = (int) ($perPage     ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages  ?? 1);
$flash       = $flash ?? null;

$currentLabel = $sortOptions[$sort] ?? 'Urutkan';

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(array_filter([
        'page' => $p,
        'q'    => $search,
        'sort' => $sort,
    ], static fn($v) => $v !== '' && $v !== null))
);

require_once __DIR__ . '/' . $up . '/layout/header.php';

$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Revisi Proposal Mahasiswa</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">

            <div class="card border-0 shadow-sm">
                <div class="card-body p-3">

                    <!-- ===================== SEARCH & SORT ===================== -->
                    <form action="<?= BASE_URL ?>/<?= $slug ?>" method="GET"
                          class="d-flex flex-wrap align-items-stretch gap-3 pb-3 border-bottom" role="search">
                        <div class="flex-grow-1" style="min-width: 240px;">
                            <div class="d-flex gap-2">
                                <input type="text" name="q" class="form-control px-2 py-2 input-sidang ps-3"
                                       style="border-radius: 8px; font-size: 14px;"
                                       placeholder="<?= htmlspecialchars($searchPlaceholder) ?>"
                                       value="<?= htmlspecialchars($search) ?>">

                                <button type="submit"
                                        class="btn btn-sidang px-3 d-flex align-items-center gap-2 text-nowrap"
                                        style="border-radius: 8px; font-size: 14px;">
                                    <i class="bi bi-search"></i> Cari
                                </button>
                            </div>
                        </div>

                        <?php if (!empty($sortOptions)): ?>
                            <div class="dropdown sort-dropdown d-flex" style="width: 220px; max-width: 100%;">
                                <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">

                                <button type="button" class="form-select w-100 text-start d-flex align-items-center gap-2"
                                        style="border-color: var(--primary); border-radius: 8px; font-size: 14px;"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-sort-down text-muted"></i>
                                    <span class="text-truncate"><?= htmlspecialchars($currentLabel) ?></span>
                                </button>

                                <ul class="dropdown-menu w-100">
                                    <li><h6 class="dropdown-header">Urutkan berdasarkan</h6></li>
                                    <?php foreach ($sortOptions as $value => $label): ?>
                                        <li>
                                            <button type="button"
                                                    class="dropdown-item sort-item <?= $sort === $value ? 'is-selected' : '' ?>"
                                                    data-value="<?= htmlspecialchars($value) ?>">
                                                <?= htmlspecialchars($label) ?>
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </form>

                    <?php if (empty($rows)): ?>

                        <!-- ===================== DATA KOSONG ===================== -->
                        <div class="text-center p-5 border rounded mt-3">
                            <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                            <?php if ($search !== ''): ?>
                                <p class="mt-3 mb-3 text-muted">Tidak ada data revisi proposal yang cocok dengan "<?= htmlspecialchars($search) ?>".</p>
                                <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                            <?php else: ?>
                                <p class="mt-3 mb-0 text-muted">Belum ada data revisi proposal mahasiswa yang diuji.</p>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>

                        <!-- ===================== TABEL ===================== -->
                        <div class="border rounded overflow-hidden mt-3">
                            <div class="table-responsive">
                                <table class="table tbl-sidang table-hover align-middle mb-0">
                                    <thead>
                                    <tr>
                                        <th class="py-2" style="width: 28%;">Mahasiswa</th>
                                        <th class="py-2" style="width: 22%;">Prodi &amp; Kelas</th>
                                        <th class="py-2 text-center" style="width: 16%;">Status</th>
                                        <th class="py-2 text-center" style="width: 16%;">Detail Revisi</th>
                                        <th class="py-2 text-center" style="width: 18%;">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php $isSelesai = ($row['status_revisi'] ?? 'menunggu') === 'selesai'; ?>
                                        <tr>
                                            <td class="py-2 fw-semibold">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars($row['nama'] ?? '') ?>">
                                                    <?= htmlspecialchars($row['nama'] ?? '-') ?>
                                                </div>
                                                <div class="cell-sub cell-ellipsis">
                                                    NIM <?= htmlspecialchars($row['nim'] ?? '-') ?>
                                                </div>
                                            </td>
                                            <td class="py-2">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars($row['prodi_kelas'] ?? '') ?>">
                                                    <?= htmlspecialchars($row['prodi_kelas'] ?? '-') ?>
                                                </div>
                                            </td>
                                            <td class="py-2 text-center">
                                                <?php if ($isSelesai): ?>
                                                    <span class="badge bg-success-subtle text-success fw-semibold px-3 py-2 rounded-2">Selesai</span>
                                                <?php else: ?>
                                                    <span class="badge badge-terjadwal fw-semibold px-3 py-2 rounded-2">Menunggu</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm px-3"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#<?= htmlspecialchars($modalFormId . '-' . $row['id']) ?>">
                                                    <i class="bi bi-eye-fill"></i> Lihat
                                                </button>
                                            </td>
                                            <td class="py-2 text-center">
                                                <?php if (!$isSelesai): ?>
                                                    <button type="button" class="btn btn-sm px-3 js-accept-btn"
                                                            style="color: #fff; background-color: var(--success); border-color: var(--success);"
                                                            data-id="<?= htmlspecialchars($row['id']) ?>"
                                                            data-nama="<?= htmlspecialchars($row['nama'] ?? '') ?>"
                                                            data-nim="<?= htmlspecialchars($row['nim'] ?? '') ?>"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalTerimaRevisiProposal">
                                                        Terima
                                                    </button>
                                                <?php else: ?>
                                                    <span class="badge rounded-pill badge-aktif fw-semibold">
                                                        <i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Diterima
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- ===================== PAGINATION ===================== -->
                            <?php
                            $window = 2;
                            $start  = max(1, $currentPage - $window);
                            $end    = min($totalPages, $currentPage + $window);
                            ?>
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2" style="background: var(--bg-input);">
                                <small style="color: var(--color-text-desc);">
                                    Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                                    dari <strong class="text-dark"><?= $total ?></strong> <?= htmlspecialchars($itemLabel) ?>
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

                                        <?php for ($i = $start; $i <= $end; $i++): ?>
                                            <li class="page-item">
                                                <a class="page-link rounded <?= $i === $currentPage ? 'text-white' : '' ?>"
                                                   style="<?= $i === $currentPage ? 'background: var(--primary); border-color: var(--primary);' : 'color: var(--color-text);' ?>"
                                                   href="<?= $pageUrl($i) ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>

                                        <?php if ($end < $totalPages): ?>
                                            <?php if ($end < $totalPages - 1): ?>
                                                <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                            <?php endif; ?>
                                            <li class="page-item">
                                                <a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl($totalPages) ?>"><?= $totalPages ?></a>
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

    <script>
        (function () {
            var baseUrl = '<?= BASE_URL ?>';
            var slug    = '<?= $slug ?>';

            // ---------- Dropdown Urutan: kirim form otomatis ----------
            document.querySelectorAll('.sort-dropdown').forEach(function (dropdown) {
                var input = dropdown.querySelector('input[name="sort"]');
                var label = dropdown.querySelector('button.form-select span');

                dropdown.querySelectorAll('.sort-item').forEach(function (item) {
                    item.addEventListener('click', function () {
                        input.value = item.dataset.value;
                        label.textContent = item.textContent.trim();

                        dropdown.querySelectorAll('.sort-item').forEach(function (i) {
                            i.classList.remove('is-selected');
                        });
                        item.classList.add('is-selected');

                        dropdown.closest('form').submit();
                    });
                });
            });

            // ---------- Modal Konfirmasi Terima Revisi ----------
            var acceptModalEl = document.getElementById('modalTerimaRevisiProposal');
            var formAccept    = document.getElementById('formTerimaRevisiProposal');
            var namaAccept    = document.getElementById('terimaNamaMahasiswa');
            var nimAccept     = document.getElementById('terimaNimMahasiswa');

            function populateAcceptModal(id, nama, nim) {
                if (!acceptModalEl || !id) return;
                formAccept.action      = baseUrl + '/' + slug + '/' + encodeURIComponent(id) + '/accept';
                namaAccept.textContent = nama || 'mahasiswa';
                nimAccept.textContent  = 'NIM: ' + (nim || '-');
            }

            if (acceptModalEl) {
                acceptModalEl.addEventListener('show.bs.modal', function (e) {
                    var btn = e.relatedTarget;
                    if (!btn || !btn.dataset.id) return;
                    populateAcceptModal(btn.dataset.id, btn.dataset.nama, btn.dataset.nim);
                });
            }

            // ---------- Tombol Terima dari dalam Modal Detail ----------
            document.querySelectorAll('.js-detail-accept').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var detailSelector = btn.dataset.detailModal;
                    var detailModalEl  = detailSelector ? document.querySelector(detailSelector) : null;
                    if (!detailModalEl || !acceptModalEl || !window.bootstrap || !window.bootstrap.Modal) return;

                    var id   = btn.dataset.id;
                    var nama = btn.dataset.nama;
                    var nim  = btn.dataset.nim;

                    detailModalEl.addEventListener('hidden.bs.modal', function () {
                        populateAcceptModal(id, nama, nim);
                        window.bootstrap.Modal.getOrCreateInstance(acceptModalEl).show();
                    }, { once: true });

                    window.bootstrap.Modal.getOrCreateInstance(detailModalEl).hide();
                });
            });
        })();
    </script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
