<?php
$slug = 'komite/rubrik-proposal';
$up = '../..';
$row = $row ?? [];
$mode = $mode ?? 'rubrik';
$kriteria = $kriteria ?? [];
$isKriteria = $mode === 'kriteria';
$bolehHapus = $isKriteria
    ? (int) ($row['boleh_ubah'] ?? 0) === 1
    : (int) ($row['boleh_hapus'] ?? 0) === 1;
$backUrl = $isKriteria
    ? BASE_URL . '/' . $slug . '/' . (int) ($row['id'] ?? 0)
    : BASE_URL . '/' . $slug;
$breadcrumb = 'Konfirmasi Hapus';
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="rubrik-confirm-overlay">
    <section class="rubrik-confirm-card" role="dialog" aria-modal="true" aria-labelledby="rubrikConfirmTitle">
        <div class="rubrik-confirm-header">
            <h2 class="h6 mb-0 text-white" id="rubrikConfirmTitle">Konfirmasi</h2>
            <a class="rubrik-confirm-close" href="<?= $e($backUrl) ?>" aria-label="Tutup">&times;</a>
        </div>
        <div class="rubrik-confirm-body">
            <div class="rubrik-confirm-icon" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></div>
            <div>
                <?php if ($bolehHapus): ?>
                    <p class="mb-1">
                        Apakah Anda yakin ingin menghapus
                        <?= $isKriteria ? 'kriteria ' . $e($kriteria['nama'] ?? '') : 'Rubrik Penilaian ini' ?>?
                    </p>
                    <p class="small text-secondary mb-0">
                        <?= $isKriteria
                            ? 'Kriteria dan indikator penilaian ini akan dihapus dari sistem SIDANG.'
                            : 'Seluruh data kriteria yang berkaitan akan dihapus dari sistem SIDANG.' ?>
                    </p>
                <?php else: ?>
                    <p class="mb-1">Rubrik ini sudah terkunci atau melewati tenggat perubahan.</p>
                    <p class="small text-secondary mb-0">Data tidak dapat diubah atau dihapus.</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="rubrik-confirm-footer">
            <?php if ($bolehHapus): ?>
                <form action="<?= $e(BASE_URL . '/' . $slug . '/' . (int) ($row['id'] ?? 0) . '/delete') ?>" method="POST">
                    <?php if ($isKriteria): ?>
                        <input type="hidden" name="hapus_kriteria_id" value="<?= (int) ($kriteria['id'] ?? 0) ?>">
                    <?php endif; ?>
                    <button class="btn btn-danger" type="submit">YA</button>
                </form>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?= $e($backUrl) ?>">TIDAK</a>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>