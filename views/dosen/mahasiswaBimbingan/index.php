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
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div id="content" class="main-content">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <!-- ===================== SEARCH ===================== -->
                <form method="GET" action="<?= $e(BASE_URL . '/' . $slug) ?>"
                      class="mb-search-toolbar" role="search">
                    <div class="mb-search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" name="q" id="searchInput"
                               value="<?= $e($search) ?>"
                               placeholder="Cari nama, NIM, atau judul skripsi..."
                               aria-label="Cari nama, NIM, atau judul skripsi">
                    </div>
                    <button type="submit" class="btn btn-sidang mb-search-submit">
                        <i class="bi bi-search me-1" aria-hidden="true"></i>Cari
                    </button>
                </form>

                <?php if (empty($mahasiswaList)): ?>
                    <!-- ===================== DATA KOSONG ===================== -->
                    <div class="text-center p-5 border rounded mx-3 mt-3 mb-3">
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
                    <div class="border rounded overflow-hidden mx-3 mb-3">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="py-2">Nama Mahasiswa &amp; NIM</th>
                                        <th class="py-2">Prodi &amp; Kelas</th>
                                        <th class="py-2">Judul Skripsi</th>
                                        <th class="py-2 text-center">Status</th>
                                        <th class="py-2 text-center">Detail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($mahasiswaList as $mhs): ?>
                                        <?php
                                        $judul = trim((string) $mhs['judul_skripsi']);
                                        $judulTampil = $judul !== '' ? $judul : 'Judul belum tersedia';
                                        $judulShort = mb_strlen($judulTampil) > 36
                                            ? mb_substr($judulTampil, 0, 36) . '...'
                                            : $judulTampil;
                                        $statusBimbingan = strtolower(trim((string) ($mhs['status_bimbingan'] ?? '')));
                                        $judulDetail = trim(($mhs['topik'] !== '' ? $mhs['topik'] . ' - ' : '') . $judulTampil);
                                        $anggotaJson = $e(json_encode(
                                            $mhs['anggota'] ?? [],
                                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
                                        ));
                                        $referensiJson = $e(json_encode(
                                            $mhs['referensi'] ?? [],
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
                                            <td class="py-2 text-center">
                                                <?php if ($statusBimbingan === 'diajukan'): ?>
                                                    <form method="post"
                                                          action="<?= $e(BASE_URL . '/' . $slug . '/' . (int) $mhs['mahasiswa_id'] . '/accept') ?>"
                                                          class="m-0">
                                                        <button type="submit" class="btn btn-success btn-sm">
                                                            <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Terima
                                                        </button>
                                                    </form>
                                                <?php elseif ($statusBimbingan !== '' && $statusBimbingan !== 'selesai'): ?>
                                                    <span class="badge rounded-pill badge-aktif fw-semibold">Diterima</span>
                                                <?php else: ?>
                                                    <span class="text-muted small">Belum ada status</span>
                                                <?php endif; ?>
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
                                                        data-sub-judul="<?= $e($mhs['sub_judul'] ?? '') ?>"
                                                        data-abstrak="<?= $e($mhs['abstrak'] ?? '') ?>"
                                                        data-studi-kasus="<?= $e($mhs['studi_kasus'] ?? '') ?>"
                                                        data-anggota="<?= $anggotaJson ?>"
                                                        data-referensi="<?= $referensiJson ?>">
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

<style>
    .mb-search-toolbar { display:flex;align-items:center;gap:12px;padding:17px 18px 13px; }
    .mb-search { position:relative;flex:1;min-width:170px; }
    .mb-search i { position:absolute;top:50%;left:12px;color:var(--color-text-desc);transform:translateY(-50%);pointer-events:none; }
    .mb-search input { width:100%;height:38px;border:1px solid var(--color-border);border-radius:8px;padding:7px 12px 7px 35px;font-size:14px;color:var(--color-text); }
    .mb-search-submit { height:38px;min-width:64px;border-radius:8px; }
    @media(max-width:767.98px) {
        .mb-search-toolbar { align-items:stretch;flex-direction:column; }
        .mb-search-submit { align-self:flex-end; }
    }
    #modalDetailMahasiswa .modal-dialog { max-width:520px; }
    #modalDetailMahasiswa .modal-content { border-radius:8px; }
    #modalDetailMahasiswa .modal-header { align-items:flex-start; }
    #modalDetailMahasiswa .modal-title { border-left:3px solid var(--primary); padding-left:10px; }
    #modalDetailMahasiswa .modal-body { gap:12px !important; }
    #modalDetailMahasiswa .mb-detail-section { border-color:#E4EAF1 !important; }
    #modalDetailMahasiswa .mb-detail-section h6 { border-bottom:1px solid #DCE5EF; padding-bottom:8px; }
    #modalDetailMahasiswa .mb-detail-label { color:#718096; font-size:11px; margin-bottom:4px; }
    #modalDetailMahasiswa .mb-detail-value {
        background:#F5F8FC;border:1px solid #E5ECF4;border-radius:5px;color:#182230;
        font-size:11px;line-height:1.45;min-height:30px;overflow-wrap:anywhere;padding:7px;
    }
    #modalDetailMahasiswa .mb-reference { background:#F5F8FC;border:1px solid #E5ECF4;border-radius:5px; }
    @media(max-width:575.98px) {
        #modalDetailMahasiswa .modal-dialog { margin:8px; }
        #modalDetailMahasiswa .modal-body { padding:14px !important; }
    }
</style>

<div class="modal fade" id="modalDetailMahasiswa" tabindex="-1"
     aria-labelledby="modalDetailMahasiswaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow overflow-hidden">
            <div class="modal-header px-3 pt-3 pb-2 border-0">
                <div>
                    <h5 class="modal-title fw-bold mb-1" id="modalDetailMahasiswaLabel" style="font-size:15px;color:var(--primary);">Data Mahasiswa Bimbingan</h5>
                    <p class="small mb-0" style="font-size:10px;color:var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Informasi Skripsi Mahasiswa</p>
                </div>
                <button type="button" class="btn btn-link text-danger p-0 border-0" data-bs-dismiss="modal" aria-label="Tutup">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <div class="modal-body px-3 pt-2 pb-3 d-flex flex-column">
                <section class="mb-detail-section border rounded-3 p-3">
                    <h6 class="fw-bold mb-2" style="font-size:11px;color:var(--primary);">
                        Informasi Mahasiswa
                    </h6>
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="mb-detail-label">Nama</div>
                            <div class="mb-detail-value" id="modal_nama"></div>
                        </div>
                        <div class="col-6">
                            <div class="mb-detail-label">NIM</div>
                            <div class="mb-detail-value" id="modal_nim"></div>
                        </div>
                        <div class="col-6">
                            <div class="mb-detail-label">Email</div>
                            <div class="mb-detail-value" id="modal_email"></div>
                        </div>
                        <div class="col-6">
                            <div class="mb-detail-label">No. Telepon / WhatsApp</div>
                            <div class="mb-detail-value" id="modal_telepon"></div>
                        </div>
                        <div class="col-6">
                            <div class="mb-detail-label">Program Studi</div>
                            <div class="mb-detail-value" id="modal_prodi"></div>
                        </div>
                        <div class="col-6">
                            <div class="mb-detail-label">Kelas</div>
                            <div class="mb-detail-value" id="modal_kelas"></div>
                        </div>
                    </div>
                </section>

                <section class="mb-detail-section border rounded-3 p-3">
                    <h6 class="fw-bold mb-2" style="font-size:11px;color:var(--primary);">
                        Anggota Kelompok
                    </h6>
                    <div id="modal_anggota_list"></div>
                </section>

                <section class="mb-detail-section border rounded-3 p-3">
                    <h6 class="fw-bold mb-2" style="font-size:11px;color:var(--primary);">
                        Topik &amp; Judul Skripsi
                    </h6>
                    <div class="mb-2">
                        <div class="mb-detail-label">Topik / Judul</div>
                        <div class="mb-detail-value" id="modal_judul"></div>
                    </div>
                    <div class="mb-2">
                        <div class="mb-detail-label">Sub Judul</div>
                        <div class="mb-detail-value" id="modal_sub_judul"></div>
                    </div>
                    <div class="mb-2">
                        <div class="mb-detail-label">Abstrak Ringkas</div>
                        <div class="mb-detail-value" id="modal_abstrak"></div>
                    </div>
                    <div>
                        <div class="mb-detail-label">Studi Kasus</div>
                        <div class="mb-detail-value" id="modal_studi_kasus"></div>
                    </div>
                </section>

                <section class="mb-detail-section border rounded-3 p-3">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <h6 class="fw-bold mb-0" style="font-size:11px;color:var(--primary);">Referensi Pustaka</h6>
                        <span class="badge rounded-1 fw-semibold" id="modal_referensi_count"
                              style="background:var(--color-secondary);color:var(--primary);font-size:9px;"></span>
                    </div>
                    <div id="modal_referensi"></div>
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

        document.getElementById('modal_nama').textContent = btn.dataset.nama || 'Belum tersedia';
        document.getElementById('modal_nim').textContent = btn.dataset.nim || 'Belum tersedia';
        document.getElementById('modal_email').textContent = btn.dataset.email || 'Belum tersedia';
        document.getElementById('modal_telepon').textContent = btn.dataset.telepon || 'Belum tersedia';
        document.getElementById('modal_prodi').textContent = btn.dataset.prodi || 'Belum tersedia';
        document.getElementById('modal_kelas').textContent = btn.dataset.kelas || 'Belum tersedia';
        document.getElementById('modal_judul').textContent = btn.dataset.judul || 'Belum tersedia';
        document.getElementById('modal_sub_judul').textContent = btn.dataset.subJudul || 'Belum tersedia';
        document.getElementById('modal_abstrak').textContent = btn.dataset.abstrak || 'Belum tersedia';
        document.getElementById('modal_studi_kasus').textContent = btn.dataset.studiKasus || 'Belum tersedia';

        var anggotaList = document.getElementById('modal_anggota_list');
        anggotaList.textContent = '';
        try {
            var anggota = JSON.parse(btn.dataset.anggota || '[]');
            if (!Array.isArray(anggota)) {
                throw new TypeError('Format data anggota tidak valid.');
            }
            anggota.forEach(function (member) {
                var item = document.createElement('div');
                item.className = 'd-flex justify-content-between align-items-center flex-wrap gap-2 border rounded-2 px-2 py-1 mb-1';
                item.style.cssText = 'background:#F5F8FC;border-color:#E5ECF4!important;font-size:11px;';

                var left = document.createElement('div');
                left.className = 'd-flex align-items-center gap-2';

                var number = document.createElement('span');
                number.className = 'badge rounded-circle';
                number.style.cssText = 'background:#E4EFFA;color:var(--primary);';
                number.textContent = member.nomor;

                var name = document.createElement('span');
                name.className = 'fw-semibold';
                name.style.color = '#182230';
                name.textContent = member.nama || '';
                left.append(number, name);

                var nim = document.createElement('span');
                nim.className = 'small text-nowrap';
                nim.style.cssText = 'color:#718096;font-size:9px;';
                nim.textContent = 'NIM: ' + (member.nim || '');
                item.append(left, nim);
                anggotaList.appendChild(item);
            });
        } catch (error) {
            console.error('Gagal menampilkan data anggota kelompok.', error);
            anggotaList.textContent = 'Data anggota kelompok tidak dapat ditampilkan.';
        }

        var referenceList = document.getElementById('modal_referensi');
        var references = { nasional: [], internasional: [] };
        var referencesFailed = false;
        try {
            var parsedReferences = JSON.parse(btn.dataset.referensi || '{}');
            if (parsedReferences && typeof parsedReferences === 'object') {
                references.nasional = Array.isArray(parsedReferences.nasional) ? parsedReferences.nasional : [];
                references.internasional = Array.isArray(parsedReferences.internasional) ? parsedReferences.internasional : [];
            }
        } catch (error) {
            console.error('Gagal menampilkan referensi pustaka.', error);
            referencesFailed = true;
            referenceList.textContent = 'Data referensi tidak dapat ditampilkan.';
        }

        var referenceCount = references.nasional.length + references.internasional.length;
        document.getElementById('modal_referensi_count').textContent = referencesFailed
            ? 'Gagal dimuat'
            : referenceCount + ' Referensi Terlampir';
        if (!referencesFailed) {
            referenceList.textContent = '';
            if (referenceCount === 0) {
                referenceList.textContent = 'Belum ada referensi pustaka.';
            } else {
                [
                    ['nasional', 'JURNAL NASIONAL'],
                    ['internasional', 'JURNAL INTERNASIONAL'],
                ].forEach(function (category) {
                    var entries = references[category[0]];
                    if (entries.length === 0) return;

                    var heading = document.createElement('span');
                    heading.className = 'badge rounded-1 mb-2';
                    heading.style.cssText = 'background:#F0F3F7;color:#263445;font-size:9px;';
                    heading.textContent = category[1];
                    referenceList.appendChild(heading);

                    entries.forEach(function (reference, index) {
                        var item = document.createElement('div');
                        item.className = 'mb-reference d-flex gap-2 p-2 mb-1';

                        var number = document.createElement('span');
                        number.className = 'fw-bold';
                        number.style.cssText = 'color:var(--primary);font-size:10px;';
                        number.textContent = (index + 1) + '.';

                        var content = document.createElement('div');
                        content.style.cssText = 'min-width:0;font-size:10px;line-height:1.45;';
                        var citation = document.createElement('div');
                        citation.textContent = reference.judul || 'Referensi tanpa keterangan';
                        content.appendChild(citation);

                        var rawUrl = typeof reference.url === 'string' ? reference.url.trim() : '';
                        if (/^https?:\/\//i.test(rawUrl)) {
                            try {
                                var parsedUrl = new URL(rawUrl);
                                if (parsedUrl.protocol === 'http:' || parsedUrl.protocol === 'https:') {
                                    var link = document.createElement('a');
                                    link.href = parsedUrl.href;
                                    link.target = '_blank';
                                    link.rel = 'noopener noreferrer';
                                    link.className = 'd-block text-break';
                                    link.style.cssText = 'font-size:9px;color:var(--primary);';
                                    link.textContent = rawUrl;
                                    content.appendChild(link);
                                }
                            } catch (error) {
                                console.warn('URL referensi tidak valid.');
                            }
                        }

                        item.append(number, content);
                        referenceList.appendChild(item);
                    });
                });
            }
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
