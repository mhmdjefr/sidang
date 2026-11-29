<?php
$slug = 'komite/rubrik-proposal';
$up = '../..';
$rubrik = $rubrik ?? [];
$kriteria = $kriteria ?? [];
$totalBobot = (float) ($totalBobot ?? 0);
$flash = $flash ?? null;
$rubrikId = (int) ($rubrik['id'] ?? 0);
$bolehUbah = (int) ($rubrik['boleh_ubah'] ?? 0) === 1;
$columns = ['nama' => 'Kriteria', 'deskripsi' => 'Indikator Penilaian', 'bobot' => 'Bobot'];
$widths = ['nama' => 28, 'deskripsi' => 47, 'bobot' => 12];
$breadcrumb = $rubrik['nama'] ?? 'Detail Rubrik';
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$formatTanggal = function ($tanggal) use ($bulan) {
    $time = $tanggal ? strtotime($tanggal) : false;
    return $time ? date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time) : '-';
};
$formatBobot = function ($bobot) {
    return rtrim(rtrim(number_format((float) $bobot, 2, '.', ''), '0'), '.');
};

require_once __DIR__ . '/' . $up . '/layout/header.php';

$renderIndikator = function ($deskripsi) use ($e) {
    $baris = array_values(array_filter(
        array_map('trim', preg_split('/\r\n|\r|\n/', trim((string) $deskripsi))),
        static function ($teks) {
            return $teks !== '';
        }
    ));

    if (!$baris) {
        echo '-';
    } elseif (count($baris) === 1) {
        echo $e($baris[0]);
    } else {
        echo '<ol type="a" class="mb-0 ps-3">';
        foreach ($baris as $teks) {
            echo '<li>' . $e($teks) . '</li>';
        }
        echo '</ol>';
    }
};

require __DIR__ . '/formDetail.php';
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Manajemen Kriteria Penilaian Proposal</h3>
            <p class="small m-0 text-secondary">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div class="main-content">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3">
                    <div>
                        <h5 class="mb-1 fw-bold"><?= $e($rubrik['nama'] ?? '') ?></h5>
                        <span class="small text-secondary">
                            <?= $e($rubrik['periode'] ?? '-') ?> &bull; Tenggat perubahan:
                            <?= $e($formatTanggal($rubrik['dikunci_pada'] ?? null)) ?>
                        </span>
                    </div>
                    <?php if ($bolehUbah): ?>
                        <button type="button" class="btn btn-sidang d-inline-flex align-items-center gap-2"
                                data-bs-toggle="modal" data-bs-target="#modalFormRubrikKriteria-tambah">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Kriteria
                        </button>
                    <?php endif; ?>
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
                                        <?php foreach ($columns as $key => $label): ?>
                                            <th class="py-2" style="width: <?= (int) ($widths[$key] ?? 0) ?>%;"><?= $e($label) ?></th>
                                        <?php endforeach; ?>
                                        <th class="py-2 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($kriteria as $item): ?>
                                        <tr>
                                            <td class="py-2 fw-semibold"><?= $e($item['nama'] ?? '') ?></td>
                                            <td class="py-2"><?php $renderIndikator($item['deskripsi'] ?? '') ?></td>
                                            <td class="py-2 text-start fw-bold"><?= $e($formatBobot($item['bobot'] ?? 0)) ?></td>
                                            <td class="py-2 text-center">
                                                <?php if ($bolehUbah): ?>
                                                    <div class="d-flex justify-content-center gap-1">
                                                        <button type="button" class="btn btn-sidang btn-sm"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#modalFormRubrikKriteria-ubah-<?= (int) $item['id'] ?>">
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
        </div>

        <section class="card border-0 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <h5 class="fw-bold text-primary mb-3">
                    <i class="bi bi-clipboard-check me-2" aria-hidden="true"></i>
                    Form Penilaian Proposal Skripsi
                </h5>

                <div class="row g-2 align-items-center px-3 py-2 mb-2 rounded border"
                     style="background: var(--color-secondary); color: var(--primary);">
                    <div class="col-md-4 small fw-bold text-uppercase">Kriteria</div>
                    <div class="col-md-5 small fw-bold text-uppercase">Indikator Penilaian</div>
                    <div class="col-md-3 small fw-bold text-uppercase text-md-center">Bobot</div>
                </div>

                <?php foreach ($kriteria as $item): ?>
                    <div class="row g-2 align-items-start p-3 mb-2 border rounded">
                        <div class="col-md-4 fw-semibold"><?= $e($item['nama'] ?? '') ?></div>
                        <div class="col-md-5"><?php $renderIndikator($item['deskripsi'] ?? '') ?></div>
                        <div class="col-md-3 fw-bold text-md-center"><?= $e($formatBobot($item['bobot'] ?? 0)) ?></div>
                    </div>
                <?php endforeach; ?>

                <div class="d-flex justify-content-end align-items-center gap-4 px-3 py-3 rounded border"
                     style="background: var(--bg-input); color: var(--primary);">
                    <span class="small fw-bold text-uppercase">Total Bobot Penilaian</span>
                    <div class="text-end">
                        <strong class="<?= $totalBobot > 100 ? 'text-danger' : '' ?>"><?= $e($formatBobot($totalBobot)) ?>%</strong>
                        <small class="d-block text-secondary">Maksimal 100%</small>
                    </div>
                </div>
                <?php if ($totalBobot > 100): ?>
                    <div class="alert alert-danger mt-3 mb-0" role="alert">
                        Total bobot saat ini melebihi batas 100%. Kurangi bobot kriteria sebelum menambah atau menaikkan bobot.
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>