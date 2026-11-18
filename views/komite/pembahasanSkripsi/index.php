<?php
// views/komite/pembahasanSkripsi/index.php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug      = 'komite/pembahasan-skripsi';   // URL halaman (kebab-case)
$modalName = 'PembahasanSkripsi';
$up        = '../..';                       // views/komite/pembahasanSkripsi/ -> views/

// data dari controller
$rows           = $rows ?? [];
$topikDosenList = $topikDosenList ?? [];

// ====================================================================
// KONFIGURASI HALAMAN
// ====================================================================

// Kolom tabel
$columns = [
    'mahasiswa' => 'Mahasiswa',
    'tanggal'   => 'Tanggal',
    'judul'     => 'Topik/Judul',
];

$widths = [
    'mahasiswa' => 24,
    'tanggal'   => 14,
    'judul'     => 24,
];

// Filter Tipe Skripsi (Individu vs Berkelompok)
$filterOptions = [
    ''          => 'Semua Tipe',
    'individu'  => 'Skripsi Individu',
    'kelompok'  => 'Skripsi Berkelompok',
];

$searchPlaceholder = 'Cari mahasiswa, NIM, kelompok, topik, atau judul...';
$itemLabel         = 'pembahasan skripsi';

$modalFormId = 'modalForm' . $modalName;

// ====================================================================
// DATA DARI CONTROLLER
// ====================================================================
$search      = $search ?? '';
$filter      = $filter ?? '';
$total       = (int) ($total       ?? count($rows));
$perPage     = (int) ($perPage     ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages  ?? 1);
$flash       = $flash ?? null;

$from = (int) ($from ?? 0);
$to   = (int) ($to ?? 0);
$paginationStart = (int) ($paginationStart ?? max(1, $currentPage - 2));
$paginationEnd   = (int) ($paginationEnd ?? min($totalPages, $currentPage + 2));

// URL pagination
$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'filter' => $filter])
);

$firstKey           = array_key_first($columns);
$currentFilterLabel = $filterOptions[$filter] ?? 'Filter Tipe';

require_once __DIR__ . '/' . $up . '/layout/header.php';

// Muat modal form (Detail & Edit)
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Data Pembahasan Skripsi Mahasiswa</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">

            <div class="card border-0 shadow-sm">
                <div class="card-body p-3">

                    <!-- ===================== SEARCH & FILTER ===================== -->
                    <form action="<?= BASE_URL ?>/<?= $slug ?>" method="GET"
                          class="d-flex flex-wrap align-items-stretch gap-3 gap-lg-5 pb-3 border-bottom" role="search">

                        <div class="flex-grow-1" style="min-width: 240px;">
                            <div class="d-flex gap-2">
                                <input type="text" name="q" class="form-control px-2 py-2 input-sidang ps-3"
                                       style="border-radius: 8px; font-size: 14px;"
                                       placeholder="<?= htmlspecialchars($searchPlaceholder) ?>"
                                       value="<?= htmlspecialchars($search) ?>">

                                <button type="submit"
                                        class="btn btn-primary px-3 d-flex align-items-center gap-2 text-nowrap"
                                        style="background-color: #0b4f8a; border-color: #0b4f8a; border-radius: 8px; font-size: 14px;">
                                    <i class="bi bi-search"></i> Cari
                                </button>
                            </div>
                        </div>

                        <!-- Dropdown Filter: Individu dan Berkelompok -->
                        <div class="dropdown filter-dropdown d-flex" style="width: 220px; max-width: 100%;">
                            <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">

                            <button type="button" class="form-select w-100 text-start d-flex align-items-center gap-2"
                                    style="border-color: var(--primary); border-radius: 8px; font-size: 14px;"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-funnel text-muted"></i>
                                <span class="text-truncate"><?= htmlspecialchars($currentFilterLabel) ?></span>
                            </button>

                            <ul class="dropdown-menu w-100">
                                <li><h6 class="dropdown-header">Filter Berdasarkan Tipe</h6></li>
                                <?php foreach ($filterOptions as $value => $label): ?>
                                    <li>
                                        <button type="button"
                                                class="dropdown-item filter-item <?= $filter === $value ? 'is-selected' : '' ?>"
                                                data-value="<?= htmlspecialchars($value) ?>">
                                            <?= htmlspecialchars($label) ?>                                            
                                        </button>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </form>

                    <?php if (empty($rows)): ?>

                        <!-- ===================== DATA KOSONG ===================== -->
                        <div class="text-center p-5 border rounded">
                            <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                            <?php if ($search !== '' || $filter !== ''): ?>
                                <p class="mt-3 mb-3 text-muted">Tidak ada <?= htmlspecialchars($itemLabel) ?> yang cocok dengan kriteria pencarian/filter.</p>
                                <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Reset filter</a>
                            <?php else: ?>
                                <p class="mt-3 mb-0 text-muted">Belum ada <?= htmlspecialchars($itemLabel) ?> yang diterima.</p>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>

                        <!-- ===================== TABEL ===================== -->
                        <div class="border rounded overflow-hidden">
                            <div class="table-responsive">
                                <table class="table tbl-sidang table-hover align-middle mb-0">                                   
                                    <thead>
                                    <tr>
                                        <?php foreach ($columns as $key => $label): ?>
                                            <th class="py-2" style="width: <?= $widths[$key] ?? 0 ?>%;">
                                                <?= htmlspecialchars($label) ?>
                                            </th>
                                        <?php endforeach; ?>
                                        <th class="py-2 text-center" style="width: 10%;">Detail</th>
                                        <th class="py-2 text-center" style="width: 14%;">Status</th>
                                        <th class="py-2 text-center" style="width: 14%;">Aksi</th>
                                    </tr>
                                    </thead>

                                    <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <tr data-row="<?= htmlspecialchars(json_encode($row['row_payload'], JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
                                            <?php foreach ($columns as $key => $label): ?>
                                                <?php $cell = (string) ($row[$key] ?? ''); ?>
                                                <td class="py-2 <?= $key === $firstKey ? 'fw-semibold' : '' ?>">
                                                    <?php if ($key === 'tanggal'): ?>
                                                        <div class="text-nowrap"><?= htmlspecialchars($row['tanggal_fmt']) ?></div>
                                                    <?php elseif ($key === 'mahasiswa'): ?>
                                                        <div class="cell-ellipsis" title="<?= htmlspecialchars($row['mahasiswa_display']) ?>"><?= htmlspecialchars($row['mahasiswa_display']) ?></div>
                                                        <div class="cell-sub cell-ellipsis"><?= htmlspecialchars($row['mahasiswa_subtext']) ?></div>
                                                    <?php else: ?>
                                                        <div class="cell-ellipsis" title="<?= htmlspecialchars($cell) ?>"><?= htmlspecialchars($cell) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>

                                            <!-- Kolom Detail (Lihat) -->
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm px-3"
                                                        data-mode="detail" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                    <i class="bi bi-eye-fill"></i> Lihat
                                                </button>
                                            </td>

                                            <!-- Kolom Status: Berjalan / Selesai / Terlambat -->
                                            <td class="py-2 text-center">
                                                <span class="badge rounded-pill <?= htmlspecialchars($row['status_badge'] ?? 'badge-berlangsung') ?> fw-semibold">
                                                    <i class="bi bi-circle-fill" style="font-size: .5rem;"></i> <?= htmlspecialchars($row['status_label'] ?? 'Berjalan') ?>
                                                </span>
                                            </td>

                                            <!-- Kolom Aksi (Edit) -->
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-sidang btn-sm px-3"
                                                        data-mode="edit" data-bs-toggle="modal" data-bs-target="#<?= $modalFormId ?>">
                                                    Edit
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- ===================== PAGINATION ===================== -->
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

                                        <?php if ($paginationStart > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl(1) ?>">1</a>
                                            </li>
                                            <?php if ($paginationStart > 2): ?>
                                                <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php for ($i = $paginationStart; $i <= $paginationEnd; $i++): ?>
                                            <li class="page-item">
                                                <a class="page-link rounded <?= $i === $currentPage ? 'text-white' : '' ?>"
                                                   style="<?= $i === $currentPage ? 'background: var(--primary); border-color: var(--primary);' : 'color: var(--color-text);' ?>"
                                                   href="<?= $pageUrl($i) ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>

                                        <?php if ($paginationEnd < $totalPages): ?>
                                            <?php if ($paginationEnd < $totalPages - 1): ?>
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

    <!-- ===================== JAVASCRIPT ===================== -->
    <script>
        (function () {
            var baseUrl = <?= json_encode(BASE_URL) ?>;
            var modalId = <?= json_encode($modalFormId) ?>;
            var modalEl = document.getElementById(modalId);

            // ---------- 1. Dropdown filter tipe skripsi ----------
            document.querySelectorAll('.filter-dropdown').forEach(function (dropdown) {
                var input = dropdown.querySelector('input[name="filter"]');
                var label = dropdown.querySelector('button.form-select span');

                dropdown.querySelectorAll('.filter-item').forEach(function (item) {
                    item.addEventListener('click', function () {
                        input.value = item.dataset.value;
                        label.textContent = item.textContent.trim();

                        dropdown.querySelectorAll('.filter-item').forEach(function (i) {
                            i.classList.remove('is-selected');
                        });
                        item.classList.add('is-selected');

                        dropdown.closest('form').submit();
                    });
                });
            });

            // ---------- 2. Modal Handler (Detail & Edit) ----------
            if (modalEl) {
                modalEl.addEventListener('show.bs.modal', function (event) {
                    var btn      = event.relatedTarget;
                    var mode     = (btn && btn.dataset.mode) || 'detail'; // detail | edit
                    var isEdit   = (mode === 'edit');
                    var isDetail = (mode === 'detail');
                    var form     = modalEl.querySelector('form.js-form');
                    var row      = null;

                    if (!btn || !btn.closest('tr')) return;

                    try {
                        row = JSON.parse(btn.closest('tr').dataset.row);
                    } catch (e) {
                        console.error('Gagal membaca data baris:', e);
                        return;
                    }

                    form.reset();

                    // Atur form action
                    if (isEdit) {
                        form.action = baseUrl + '/<?= $slug ?>/' + encodeURIComponent(row.id) + '/update';
                    } else {
                        form.action = '';
                    }

                    // Judul Modal sesuai mode
                    var title = modalEl.querySelector('.js-form-title');
                    if (title) {
                        title.textContent = isEdit ? (title.dataset.titleEdit || 'Edit Pembahasan Skripsi')
                                                   : (title.dataset.titleDetail || 'Detail Pembahasan Skripsi');
                    }

                    // Tampilkan / sembunyikan elemen berdasarkan mode (js-edit-only vs js-detail-only)
                    modalEl.querySelectorAll('.js-edit-only').forEach(function (el) {
                        el.classList.toggle('d-none', !isEdit);
                    });
                    modalEl.querySelectorAll('.js-detail-only').forEach(function (el) {
                        el.classList.toggle('d-none', isEdit);
                    });

                    // 1. Informasi Mahasiswa / Kelompok
                    var isKelompok = (row.tipe === 'kelompok');
                    var wrapperKelompok = document.getElementById('wrapper-kelompok');
                    var wrapperProdiKelas = document.getElementById('wrapper-prodi-kelas');
                    var headingInfo = document.getElementById('heading-info-mahasiswa');
                    var labelMhs = document.getElementById('label-mahasiswa');

                    if (wrapperKelompok) wrapperKelompok.classList.toggle('d-none', !isKelompok);
                    if (wrapperProdiKelas) wrapperProdiKelas.classList.toggle('d-none', isKelompok);

                    if (headingInfo) headingInfo.textContent = isKelompok ? 'Informasi Kelompok' : 'Informasi Mahasiswa';
                    if (labelMhs) labelMhs.textContent = isKelompok ? 'Ketua Kelompok' : 'Nama Mahasiswa & NIM';

                    var elNamaKel = document.getElementById('val-nama-kelompok');
                    if (elNamaKel) elNamaKel.textContent = row.nama_kelompok || '-';

                    var elMhs = document.getElementById('val-mahasiswa');
                    if (elMhs) elMhs.textContent = row.mahasiswa || '-';

                    var elNim = document.getElementById('val-nim');
                    if (elNim) elNim.textContent = 'NIM: ' + (row.nim || '-');

                    var elProdi = document.getElementById('val-prodi');
                    if (elProdi) elProdi.textContent = row.program_studi || '-';

                    var elKelas = document.getElementById('val-kelas');
                    if (elKelas) elKelas.textContent = row.kelas || '-';

                    var elTgl = document.getElementById('val-tanggal');
                    if (elTgl) elTgl.textContent = row.tanggal_fmt || row.tanggal || '-';

                    // 2. Anggota Kelompok
                    var wrapperAnggota = document.getElementById('wrapper-anggota');
                    var listAnggota = document.getElementById('list-anggota');
                    if (wrapperAnggota && listAnggota) {
                        wrapperAnggota.classList.toggle('d-none', !isKelompok);
                        listAnggota.innerHTML = '';
                        var anggotaList = row.anggota || [];
                        if (anggotaList.length > 0) {
                            anggotaList.forEach(function (a, idx) {
                                var div = document.createElement('div');
                                div.className = 'd-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2';
                                div.innerHTML = '<span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0" ' +
                                                'style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);">' + (idx + 1) + '</span>' +
                                                '<span class="flex-grow-1">' + (a.nama || '-') + '</span>' +
                                                '<small class="text-nowrap">NIM: ' + (a.nim || '-') + '</small>';
                                listAnggota.appendChild(div);
                            });
                        } else {
                            listAnggota.innerHTML = '<div class="text-muted small">-</div>';
                        }
                    }

                    // 3. Dosen Pembimbing
                    var listDosen = document.getElementById('list-dosen');
                    if (listDosen) {
                        listDosen.innerHTML = '';
                        var dosenList = row.dosen || [];
                        if (dosenList.length > 0) {
                            dosenList.forEach(function (d, idx) {
                                var div = document.createElement('div');
                                div.className = 'd-flex align-items-center gap-3 rounded-2 border bg-light px-3 py-2';
                                div.innerHTML = '<span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold small flex-shrink-0" ' +
                                                'style="width: 28px; height: 28px; background: var(--color-secondary); color: var(--primary);">' + (idx + 1) + '</span>' +
                                                '<span class="flex-grow-1">' + (d.nama || '-') + '</span>' +
                                                '<small class="text-nowrap">NIP: ' + (d.nip || '-') + '</small>';
                                listDosen.appendChild(div);
                            });
                        } else {
                            listDosen.innerHTML = '<div class="text-muted small">-</div>';
                        }
                    }

                    // 4. Rincian Topik & Judul Penelitian
                    var elValTopikDosen = document.getElementById('val-topik-dosen');
                    if (elValTopikDosen) elValTopikDosen.textContent = row.topik_dosen || '-';

                    var elSelectTopikDosen = document.getElementById('field-topik-dosen');
                    if (elSelectTopikDosen) {
                        var found = false;
                        if (row.topik_id) {
                            for (var i = 0; i < elSelectTopikDosen.options.length; i++) {
                                if (elSelectTopikDosen.options[i].value == String(row.topik_id)) {
                                    elSelectTopikDosen.selectedIndex = i;
                                    found = true;
                                    break;
                                }
                            }
                        }
                        if (!found) {
                            elSelectTopikDosen.value = '';
                        }
                    }

                    var elValTopikUsulan = document.getElementById('val-topik-usulan');
                    if (elValTopikUsulan) elValTopikUsulan.textContent = row.topik_usulan || row.judul || '-';

                    var elInputTopikUsulan = document.getElementById('field-topik-usulan');
                    if (elInputTopikUsulan) elInputTopikUsulan.value = row.topik_usulan || row.judul || '';

                    var elValSubJudul = document.getElementById('val-sub-judul');
                    if (elValSubJudul) elValSubJudul.textContent = row.sub_judul || '-';

                    var elInputSubJudul = document.getElementById('field-sub-judul');
                    if (elInputSubJudul) elInputSubJudul.value = row.sub_judul || '';

                    var elValAbstrak = document.getElementById('val-abstrak');
                    if (elValAbstrak) elValAbstrak.textContent = row.abstrak || '-';

                    var elInputAbstrak = document.getElementById('field-abstrak');
                    if (elInputAbstrak) elInputAbstrak.value = row.abstrak || '';

                    var elValStudiKasus = document.getElementById('val-studi-kasus');
                    if (elValStudiKasus) elValStudiKasus.textContent = row.studi_kasus || '-';

                    var elInputStudiKasus = document.getElementById('field-studi-kasus');
                    if (elInputStudiKasus) elInputStudiKasus.value = row.studi_kasus || '';

                    // Referensi Pustaka (Read-only)
                    var listReferensi = document.getElementById('list-referensi');
                    var badgeTotalRef = document.getElementById('badge-total-ref');
                    if (listReferensi) {
                        listReferensi.innerHTML = '';
                        var refList = row.referensi || [];
                        if (badgeTotalRef) badgeTotalRef.textContent = refList.length + ' Referensi Terlampir';

                        if (refList.length > 0) {
                            var jenisList = [
                                { key: 'nasional', label: 'Jurnal Nasional' },
                                { key: 'internasional', label: 'Jurnal Internasional' }
                            ];

                            jenisList.forEach(function (j) {
                                var filtered = refList.filter(function (r) {
                                    return (r.tipe || r.jenis) === j.key;
                                });
                                if (filtered.length > 0) {
                                    var groupDiv = document.createElement('div');
                                    groupDiv.className = 'mb-3';
                                    groupDiv.innerHTML = '<span class="badge rounded-1 text-uppercase fw-semibold mb-2" ' +
                                                         'style="background: var(--color-secondary); color: var(--primary);">' + j.label + '</span>';

                                    var innerList = document.createElement('div');
                                    innerList.className = 'd-flex flex-column gap-2';

                                    filtered.forEach(function (rf, n) {
                                        var rCard = document.createElement('div');
                                        rCard.className = 'rounded-2 border bg-light px-3 py-2 small';
                                        var content = '<div><strong>' + (n + 1) + '.</strong> <span>' + (rf.referensi || '-') + '</span></div>';
                                        if (rf.url && /^https?:\/\//i.test(rf.url)) {
                                            content += '<a href="' + rf.url + '" target="_blank" rel="noopener noreferrer" ' +
                                                       'class="d-inline-flex align-items-center gap-1 text-decoration-none mt-1" style="color: var(--primary);">' +
                                                       '<i class="bi bi-box-arrow-up-right"></i> ' + rf.url + '</a>';
                                        }
                                        rCard.innerHTML = content;
                                        innerList.appendChild(rCard);
                                    });

                                    groupDiv.appendChild(innerList);
                                    listReferensi.appendChild(groupDiv);
                                }
                            });
                        } else {
                            listReferensi.innerHTML = '<div class="text-muted small">-</div>';
                        }
                    }
                });
            }

            // Listener ketika topik dosen diubah di combobox
            var elSelectTopik = document.getElementById('field-topik-dosen');
            var elInputUsulan = document.getElementById('field-topik-usulan');
            if (elSelectTopik && elInputUsulan) {
                elSelectTopik.addEventListener('change', function () {
                    if (this.value) {
                        var optText = this.options[this.selectedIndex].text;
                        var cleanTitle = optText.split('—')[0].trim();
                        elInputUsulan.value = cleanTitle;
                    }
                });
            }
        })();
    </script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
