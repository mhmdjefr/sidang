<?php
$slug = 'komite/rubrik-skripsi';
$up = '../..';
$rubrik = $rubrik ?? [];
$kriteria = $kriteria ?? [];
$jenisList = $jenisList ?? [];
$flash = $flash ?? null;
$rubrikId = (int) ($rubrik['id'] ?? 0);
$bolehUbah = (int) ($rubrik['boleh_ubah'] ?? 0) === 1;
$breadcrumb = 'Kriteria Penilaian Skripsi';
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$formatNilai = function ($nilai) {
    $formatted = number_format((float) $nilai, 2, ',', '.');
    return rtrim(rtrim($formatted, '0'), ',');
};

$kelompokKriteria = [];
foreach ($kriteria as $item) {
    $jenis = trim((string) ($item['jenis'] ?? ''));
    $kelompokKriteria[$jenis !== '' ? $jenis : 'Tanpa Jenis'][] = $item;
}

require_once __DIR__ . '/' . $up . '/layout/header.php';

if ($bolehUbah) {
    require __DIR__ . '/formDetail.php';
}
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex flex-column gap-1">
        <h3 class="mb-0 fw-bold">Manajemen Kriteria Penilaian Skripsi</h3>
        <p class="small m-0 text-secondary">
            Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ
            &bull; <?= $e($rubrik['nama'] ?? '') ?>
        </p>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div class="main-content">
        <section class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <div class="d-flex justify-content-end align-items-center flex-wrap gap-2 pb-3">
                    <?php if (!$bolehUbah): ?>
                        <small class="text-secondary">
                            Tenggat perubahan telah lewat atau rubrik terkunci. Kriteria tidak dapat diubah.
                        </small>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sidang d-inline-flex align-items-center gap-2"
                            <?php if ($bolehUbah): ?>
                                data-bs-toggle="modal" data-bs-target="#modalFormRubrikSkripsiKriteria-tambah"
                            <?php else: ?>
                                disabled title="<?= $e('Tenggat perubahan telah lewat atau rubrik terkunci.') ?>"
                            <?php endif; ?>>
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Kriteria
                    </button>
                </div>

                <?php if (!$kriteria): ?>
                    <div class="text-center p-5 border rounded">
                        <i class="bi bi-inbox text-muted fs-1" aria-hidden="true"></i>
                        <p class="mt-3 mb-0 text-secondary">Belum ada kriteria penilaian pada rubrik ini.</p>
                    </div>
                <?php else: ?>
                    <div class="border rounded overflow-hidden">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="py-2" style="width: 34%;">Kriteria</th>
                                        <th class="py-2" style="width: 25%;">Jenis</th>
                                        <th class="py-2 text-center" style="width: 12%;">Rentang Bawah</th>
                                        <th class="py-2 text-center" style="width: 12%;">Rentang Atas</th>
                                        <th class="py-2 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($kriteria as $item): ?>
                                        <tr>
                                            <td class="py-2 fw-semibold"><?= $e($item['nama'] ?? '') ?></td>
                                            <td class="py-2 text-secondary"><?= $e($item['jenis'] ?? '-') ?></td>
                                            <td class="py-2 text-center"><?= $e($formatNilai($item['batas_bawah'] ?? 0)) ?></td>
                                            <td class="py-2 text-center"><?= $e($formatNilai($item['batas_atas'] ?? 0)) ?></td>
                                            <td class="py-2 text-center">
                                                <?php if ($bolehUbah): ?>
                                                    <div class="d-flex justify-content-center gap-1">
                                                        <button type="button" class="btn btn-sidang btn-sm"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#modalFormRubrikSkripsiKriteria-ubah-<?= (int) $item['id'] ?>">
                                                            Edit
                                                        </button>
                                                        <a class="btn btn-hapus btn-sm"
                                                           href="<?= $e(BASE_URL . '/' . $slug . '/' . $rubrikId . '/confirm?' . http_build_query(['hapus_kriteria_id' => (int) $item['id']])) ?>">
                                                            Hapus
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-secondary">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card border-0 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <h5 class="fw-bold text-primary mb-3">
                    <i class="bi bi-clipboard-check me-2" aria-hidden="true"></i>
                    Form Penilaian Skripsi
                </h5>

                <div class="row g-2 align-items-center px-3 py-2 mb-2 rounded border"
                     style="background: var(--color-secondary); color: var(--primary);">
                    <div class="col-md-8 small fw-bold text-uppercase">Parameter Uji</div>
                    <div class="col-md-4 small fw-bold text-uppercase text-md-end">Rentang Nilai</div>
                </div>

                <?php if (!$kelompokKriteria): ?>
                    <div class="text-center p-4 border rounded text-secondary">
                        Belum ada parameter penilaian untuk ditampilkan.
                    </div>
                <?php else: ?>
                    <?php $nomorJenis = 0; ?>
                    <?php foreach ($kelompokKriteria as $jenis => $items): ?>
                        <div class="row g-2 align-items-center px-3 py-2 mb-2 rounded"
                             style="background: var(--color-secondary); color: var(--primary);">
                            <div class="col small fw-bold text-uppercase">
                                <?= chr(65 + $nomorJenis) ?>. <?= $e($jenis) ?>
                            </div>
                        </div>
                        <?php $nomorJenis++; ?>
                        <?php foreach ($items as $item): ?>
                            <div class="row g-2 align-items-center p-3 mb-2 border rounded">
                                <div class="col-md-8"><?= $e($item['nama'] ?? '') ?></div>
                                <div class="col-md-4 fw-semibold text-md-end">
                                    <?= $e($formatNilai($item['batas_bawah'] ?? 0)) ?>
                                    - <?= $e($formatNilai($item['batas_atas'] ?? 0)) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>