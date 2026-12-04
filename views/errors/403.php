<?php
$forbiddenMessage = $forbiddenMessage ?? 'Anda tidak memiliki izin untuk mengakses halaman ini.';
$forbiddenHomeUrl = $forbiddenHomeUrl ?? 'auth';
$slug = $slug ?? '';
$menuKey = $menuKey ?? '';
$breadcrumb = $breadcrumb ?? 'Akses Ditolak';
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

require __DIR__ . '/../layout/header.php';
?>

<div class="d-flex align-items-center justify-content-center py-5"
     style="min-height: calc(100vh - 56px);">
    <section class="card border-0 shadow-sm text-center p-4 p-md-5" style="max-width: 560px;">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mx-auto mb-4"
             style="width: 76px; height: 76px; background: var(--color-secondary); color: var(--primary);">
            <i class="bi bi-shield-lock-fill fs-1" aria-hidden="true"></i>
        </div>
        <span class="badge rounded-pill mx-auto mb-3 px-3 py-2"
              style="background: var(--color-secondary); color: var(--primary);">HTTP 403</span>
        <h1 class="h4 fw-bold text-primary mb-2">Akses Ditolak</h1>
        <p class="text-secondary mb-4"><?= $e($forbiddenMessage) ?></p>
        <div class="d-flex justify-content-center flex-wrap gap-2">
            <a class="btn btn-sidang d-inline-flex align-items-center gap-2"
               href="<?= $e(BASE_URL . '/' . trim($forbiddenHomeUrl, '/')) ?>">
                <i class="bi bi-house-door" aria-hidden="true"></i> Kembali ke Beranda
            </a>
            <button class="btn btn-outline-secondary d-inline-flex align-items-center gap-2"
                    type="button" onclick="window.history.back()">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
            </button>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
