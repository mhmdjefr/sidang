<?php
$mahasiswa    = $mahasiswa    ?? [];
$prodiList    = $prodiList    ?? [];
$kelasByProdi = $kelasByProdi ?? [];
$search       = $search       ?? '';
$sort         = $sort         ?? '';
$totalAktif   = $totalAktif   ?? 0;
$total        = $total        ?? 0;
$currentPage         = $currentPage         ?? 1;
$totalPages   = $totalPages   ?? 1;
$perPage      = $perPage      ?? 10;
$flash        = $flash        ?? null;

$from  = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to    = $total > 0 ? $from + count($mahasiswa) - 1 : 0;
$query = '&q=' . urlencode($search) . '&sort=' . urlencode($sort);

require_once __DIR__ . '/../../../layout/header.php';
?>

    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <h1 class="h1 mb-0 fw-bold">Manajemen Akun Mahasiswa</h1>
            <p class="mb-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body py-3 px-4">
            <span class="fw-bold text-uppercase" style="color: var(--primary); letter-spacing: .03em;">
                Jumlah Mahasiswa Aktif : <?= $totalAktif ?> Akun
            </span>
            </div>
        </div>
    </div>

<?php if (!empty($flash)): ?>
    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

    <div id="content">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3 p-md-4">

                <form action="<?= BASE_URL ?>/komite-mahasiswa" method="GET" class="row g-3 pb-3 border-bottom" role="search">
                    <div class="col-12 col-md">
                        <div class="input-group">
                        <span class="input-group-text input-sidang border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                            <input type="text" name="q" class="form-control input-sidang border-start-0"
                                   placeholder="Cari nama, email, atau nim mahasiswa..."
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-12 col-md-4 col-lg-3">
                        <select name="sort" class="form-select" style="border-color: var(--primary);" onchange="this.form.submit()">
                            <option value="">Urutkan</option>
                            <option value="nama_asc"  <?= $sort === 'nama_asc'  ? 'selected' : '' ?>>Nama (A-Z)</option>
                            <option value="nama_desc" <?= $sort === 'nama_desc' ? 'selected' : '' ?>>Nama (Z-A)</option>
                            <option value="nim_asc"   <?= $sort === 'nim_asc'   ? 'selected' : '' ?>>NIM (Terkecil)</option>
                            <option value="nim_desc"  <?= $sort === 'nim_desc'  ? 'selected' : '' ?>>NIM (Terbesar)</option>
                        </select>
                    </div>
                </form>

                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap py-3">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="checkAll">
                        <label class="form-check-label" for="checkAll">Pilih Semua</label>
                    </div>

                    <div class="d-flex gap-2">
                        <div class="dropdown">
                            <button class="btn btn-sidang-outline dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Ubah Status
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#">Jadikan Aktif</a></li>
                                <li><a class="dropdown-item" href="#">Jadikan Nonaktif</a></li>
                            </ul>
                        </div>

                        <button type="button" class="btn btn-sidang" data-bs-toggle="modal" data-bs-target="#modalForm">
                            <i class="bi bi-plus-lg"></i> Tambah Data
                        </button>
                    </div>
                </div>

                <?php if (empty($mahasiswa)): ?>
                    <div class="text-center p-5 border rounded">
                        <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                        <?php if (!empty($search)): ?>
                            <p class="mt-3 mb-3 text-muted">Tidak ada mahasiswa yang cocok dengan "<?= htmlspecialchars($search) ?>".</p>
                            <a href="<?= BASE_URL ?>/komite-mahasiswa" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                        <?php else: ?>
                            <p class="mt-3 mb-3 text-muted">Belum ada data mahasiswa.</p>
                            <button type="button" class="btn btn-sidang btn-sm" data-bs-toggle="modal" data-bs-target="#modalForm">
                                <i class="bi bi-plus-lg"></i> Tambah Data
                            </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="border rounded overflow-hidden">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                <tr>
                                    <th style="width: 40px;"></th>
                                    <th>Nama &amp; NIM</th>
                                    <th>Email</th>
                                    <th>No HP</th>
                                    <th>Prodi &amp; Kelas</th>
                                    <th>Status</th>
                                    <th class="text-center">Detail</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($mahasiswa as $row): ?>
                                    <tr data-id="<?= $row['id'] ?>"
                                        data-nama="<?= htmlspecialchars($row['nama']) ?>"
                                        data-nim="<?= htmlspecialchars($row['nim']) ?>"
                                        data-email="<?= htmlspecialchars($row['email']) ?>"
                                        data-no-hp="<?= htmlspecialchars($row['no_hp']) ?>"
                                        data-prodi="<?= htmlspecialchars($row['prodi']) ?>"
                                        data-kelas="<?= htmlspecialchars($row['kelas']) ?>"
                                        data-status="<?= htmlspecialchars($row['status']) ?>"
                                        data-ortu-nama="<?= htmlspecialchars($row['ortu_nama'] ?? '') ?>"
                                        data-ortu-no-hp="<?= htmlspecialchars($row['ortu_no_hp'] ?? '') ?>">
                                        <td><input class="form-check-input row-check" type="checkbox" name="ids[]" value="<?= $row['id'] ?>"></td>
                                        <td>
                                            <div class="fw-semibold cell-ellipsis" title="<?= htmlspecialchars($row['nama']) ?>"><?= htmlspecialchars($row['nama']) ?></div>
                                            <small style="color: var(--color-text-desc);">NIM: <?= htmlspecialchars($row['nim']) ?></small>
                                        </td>
                                        <td><div class="cell-ellipsis" title="<?= htmlspecialchars($row['email']) ?>"><?= htmlspecialchars($row['email']) ?></div></td>
                                        <td><?= htmlspecialchars($row['no_hp']) ?></td>
                                        <td class="text-nowrap"><?= htmlspecialchars($row['prodi']) ?> - <?= htmlspecialchars($row['kelas']) ?></td>
                                        <td>
                                            <?php if ($row['status'] === 'aktif'): ?>
                                                <span class="badge rounded-pill badge-aktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Aktif</span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill badge-nonaktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-lihat btn-sm" data-bs-toggle="modal" data-bs-target="#modalDetail">
                                                <i class="bi bi-eye"></i> Lihat
                                            </button>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sidang btn-sm" data-bs-toggle="modal" data-bs-target="#modalForm">
                                                Edit
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-3" style="background: var(--bg-input);">
                            <small style="color: var(--color-text-desc);">
                                Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                                dari <strong class="text-dark"><?= $total ?></strong> mahasiswa
                            </small>

                            <nav aria-label="Pagination">
                                <ul class="pagination pagination-sm mb-0 gap-1">
                                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" href="<?= BASE_URL ?>/komite-mahasiswa?page=<?= $currentPage - 1 . $query ?>">Sebelumnya</a>
                                    </li>
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded <?= $i === $currentPage ? 'text-white' : '' ?>"
                                               style="<?= $i === $currentPage ? 'background: var(--primary); border-color: var(--primary);' : 'color: var(--color-text);' ?>"
                                               href="<?= BASE_URL ?>/komite-mahasiswa?page=<?= $i . $query ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" style="color: var(--color-text);" href="<?= BASE_URL ?>/komite-mahasiswa?page=<?= $currentPage + 1 . $query ?>">Selanjutnya</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>


    <!-- ===== MODAL FORM (Tambah & Edit) ===== -->
    <div class="modal fade" id="modalForm" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form action="<?= BASE_URL ?>/komite-mahasiswa/store" method="POST" class="modal-content modal-sidang">

                <div class="modal-header border-0 pb-0 px-4 pt-4">
                    <div class="d-flex align-items-center gap-3">
                        <span class="modal-accent"></span>
                        <div>
                            <h5 class="modal-title-sidang mb-0" id="formTitle">Formulir Tambah Akun Mahasiswa</h5>
                            <small style="color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Akun Terdaftar</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close-sidang" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="modal-body px-4">

                    <!-- Langkah 1: Data Mahasiswa -->
                    <div class="card-section mb-3">
                        <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                            <h4 class="card-section-title">Data Mahasiswa</h4>
                            <span class="step-badge">Langkah 1 dari 2</span>
                        </div>

                        <div class="mb-3">
                            <label class="form-label label-sidang">Nama <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control input-sidang" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label label-sidang">NIM <span class="text-danger">*</span></label>
                            <input type="text" name="nim" class="form-control input-sidang" required>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label label-sidang">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control input-sidang" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label label-sidang">No HP <span class="text-danger">*</span></label>
                                <input type="text" name="no_hp" class="form-control input-sidang" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label label-sidang">Program Studi <span class="text-danger">*</span></label>
                                <div class="dropdown">
                                    <input type="hidden" name="prodi" id="prodiInput">
                                    <button type="button" class="prodi-toggle" id="prodiToggle" data-bs-toggle="dropdown" aria-expanded="false">
                                        <span id="prodiLabel"><span class="placeholder-text">Pilih program studi...</span></span>
                                        <i class="bi bi-chevron-down"></i>
                                    </button>
                                    <div class="dropdown-menu prodi-menu">
                                        <?php foreach ($prodiList as $code => $label): ?>
                                            <button type="button" class="dropdown-item prodi-item" data-code="<?= $code ?>">
                                                <span><?= $label ?></span>
                                                <small class="text-muted"><?= $code ?></small>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label label-sidang">Kelas <span class="text-danger">*</span></label>
                                <select name="kelas" id="kelasSelect" class="form-select input-sidang" required disabled>
                                    <option value="">Pilih kelas...</option>
                                </select>
                                <small class="d-block mt-2" style="color: #94A3B8;">Pilih kelas yang sesuai berdasarkan program studi yang aktif.</small>
                            </div>
                        </div>

                        <div>
                            <label class="form-label label-sidang">Status Akun <span class="text-danger">*</span></label>
                            <div class="row g-3">
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="status" id="statusAktif" value="aktif" checked>
                                    <label class="status-option" for="statusAktif">
                                        <span class="radio-dot"></span>
                                        <i class="bi bi-circle-fill text-success" style="font-size: .6rem;"></i> Aktif
                                    </label>
                                </div>
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="status" id="statusNonaktif" value="nonaktif">
                                    <label class="status-option" for="statusNonaktif">
                                        <span class="radio-dot"></span>
                                        <i class="bi bi-circle-fill text-danger" style="font-size: .6rem;"></i> Nonaktif
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Langkah 2: Data Orang Tua -->
                    <div class="card-section">
                        <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                            <h4 class="card-section-title">Data Orang Tua</h4>
                            <span class="step-badge">Langkah 2 dari 2</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label label-sidang">Nama <span class="text-danger">*</span></label>
                                <input type="text" name="ortu_nama" class="form-control input-sidang" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label label-sidang">No Ortu <span class="text-danger">*</span></label>
                                <input type="text" name="ortu_no_hp" class="form-control input-sidang" required>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="modal-footer border-0 px-4 pb-4 justify-content-between">
                    <small style="color: var(--color-text-desc);">
                        <i class="bi bi-info-circle"></i> Bidang bertanda bintang (<span class="text-danger fw-bold">*</span>) wajib diisi
                    </small>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sidang"><i class="bi bi-check-lg"></i> Simpan Data Mahasiswa</button>
                    </div>
                </div>

            </form>
        </div>
    </div>


    <!-- ===== MODAL DETAIL ===== -->
    <div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content modal-sidang">

                <div class="modal-header border-0 pb-0 px-4 pt-4">
                    <div class="d-flex align-items-center gap-3">
                        <span class="modal-accent"></span>
                        <div>
                            <h5 class="modal-title-sidang mb-0">Detail Akun Mahasiswa</h5>
                            <small style="color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Kelola Data &amp; Akun Terdaftar</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close-sidang" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="modal-body px-4 pb-4">

                    <div class="card-section mb-3">
                        <div class="pb-3 mb-3 border-bottom">
                            <h4 class="card-section-title">Data Mahasiswa</h4>
                        </div>

                        <div class="mb-3">
                            <div class="detail-label mb-1">Nama</div>
                            <div class="detail-value" data-detail="nama"></div>
                        </div>
                        <div class="mb-3">
                            <div class="detail-label mb-1">NIM</div>
                            <div class="detail-value" data-detail="nim"></div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="detail-label mb-1">Email</div>
                                <div class="detail-value" data-detail="email"></div>
                            </div>
                            <div class="col-md-6">
                                <div class="detail-label mb-1">No HP</div>
                                <div class="detail-value" data-detail="noHp"></div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="detail-label mb-1">Program Studi</div>
                                <div class="detail-value" data-detail="prodi"></div>
                            </div>
                            <div class="col-md-6">
                                <div class="detail-label mb-1">Kelas</div>
                                <div class="detail-value" data-detail="kelas"></div>
                            </div>
                        </div>

                        <div>
                            <div class="detail-label mb-1">Status Akun</div>
                            <div class="detail-value d-inline-flex align-items-center gap-2 fw-bold" style="color: var(--primary);">
                                <i class="bi bi-circle-fill" id="detailStatusDot" style="font-size: .6rem;"></i>
                                <span id="detailStatus"></span>
                            </div>
                        </div>
                    </div>

                    <div class="card-section">
                        <div class="pb-3 mb-3 border-bottom">
                            <h4 class="card-section-title">Data Orang Tua</h4>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="detail-label mb-1">Nama</div>
                                <div class="detail-value" data-detail="ortuNama"></div>
                            </div>
                            <div class="col-md-6">
                                <div class="detail-label mb-1">No Ortu</div>
                                <div class="detail-value" data-detail="ortuNoHp"></div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>


    <script>
        const BASE = '<?= BASE_URL ?>';
        const prodiList = <?= json_encode($prodiList) ?>;
        const kelasByProdi = <?= json_encode($kelasByProdi) ?>;

        // ---------- Pilih Semua ----------
        const checkAll = document.getElementById('checkAll');
        if (checkAll) {
            checkAll.addEventListener('change', () => {
                document.querySelectorAll('.row-check').forEach(c => c.checked = checkAll.checked);
            });
            document.addEventListener('change', (e) => {
                if (!e.target.classList.contains('row-check')) return;
                const all = [...document.querySelectorAll('.row-check')];
                checkAll.checked = all.every(c => c.checked);
            });
        }

        // ---------- Modal Form (Tambah / Edit) ----------
        const modalForm   = document.getElementById('modalForm');
        const form        = modalForm.querySelector('form');
        const prodiInput  = document.getElementById('prodiInput');
        const prodiLabel  = document.getElementById('prodiLabel');
        const kelasSelect = document.getElementById('kelasSelect');

        function setProdi(code, kelas = '') {
            prodiInput.value = code;
            document.querySelectorAll('.prodi-item').forEach(i => {
                const active = i.dataset.code === code;
                i.classList.toggle('active', active);
                i.querySelector('small').innerHTML = active ? '<i class="bi bi-check-lg"></i>' : i.dataset.code;
            });

            if (!code) {
                prodiLabel.innerHTML = '<span class="placeholder-text">Pilih program studi...</span>';
                kelasSelect.innerHTML = '<option value="">Pilih kelas...</option>';
                kelasSelect.disabled = true;
                return;
            }

            prodiLabel.innerHTML = '<span class="prodi-code">' + code + '</span>' + prodiList[code];
            kelasSelect.innerHTML = '<option value="">Pilih kelas...</option>' +
                (kelasByProdi[code] || []).map(k => '<option value="' + k + '">' + k + '</option>').join('');
            kelasSelect.value = kelas;
            kelasSelect.disabled = false;
        }

        document.querySelectorAll('.prodi-item').forEach(item => {
            item.addEventListener('click', () => setProdi(item.dataset.code));
        });

        modalForm.addEventListener('show.bs.modal', (event) => {
            const row = event.relatedTarget ? event.relatedTarget.closest('tr') : null;
            form.reset();

            if (row) {
                // mode Edit
                const d = row.dataset;
                document.getElementById('formTitle').textContent = 'Formulir Edit Akun Mahasiswa';
                form.action = BASE + '/komite-mahasiswa/' + d.id + '/update';
                form.nama.value       = d.nama;
                form.nim.value        = d.nim;
                form.email.value      = d.email;
                form.no_hp.value      = d.noHp;
                form.ortu_nama.value  = d.ortuNama;
                form.ortu_no_hp.value = d.ortuNoHp;
                document.getElementById(d.status === 'aktif' ? 'statusAktif' : 'statusNonaktif').checked = true;
                setProdi(d.prodi, d.kelas);
            } else {
                // mode Tambah
                document.getElementById('formTitle').textContent = 'Formulir Tambah Akun Mahasiswa';
                form.action = BASE + '/komite-mahasiswa/store';
                setProdi('');
            }
        });

        // ---------- Modal Detail ----------
        document.getElementById('modalDetail').addEventListener('show.bs.modal', (event) => {
            const d = event.relatedTarget.closest('tr').dataset;

            document.querySelectorAll('[data-detail]').forEach(el => {
                const key = el.dataset.detail;
                el.textContent = key === 'prodi' ? (prodiList[d.prodi] || d.prodi) : d[key];
            });

            const aktif = d.status === 'aktif';
            document.getElementById('detailStatus').textContent = aktif ? 'Aktif' : 'Nonaktif';
            document.getElementById('detailStatusDot').className = 'bi bi-circle-fill ' + (aktif ? 'text-success' : 'text-danger');
        });
    </script>

<?php require_once __DIR__ . '/../../../layout/footer.php'; ?>