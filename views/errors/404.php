<?php
/**
 * views/errors/404.php
 * Halaman 404 - Halaman Tidak Ditemukan
 */

$pageTitle    = '404 - Halaman Tidak Ditemukan';
$dashboardUrl = BASE_URL . '/' . strtolower($_SESSION['user_tipe'] ?? 'auth');
$isInsideLayout = $isInsideLayout ?? false;

if (!$isInsideLayout): ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - SIDANG PNJ</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
<?php endif; ?>

<!-- Wrapper Centered Vertically & Horizontally -->
<div class="d-flex align-items-center justify-content-center w-100 <?= $isInsideLayout ? 'my-auto' : '' ?>" 
     style="<?= $isInsideLayout ? 'min-height: calc(100vh - 150px);' : '' ?>">
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white w-100 mx-auto" style="max-width: 540px;">
        <!-- Top accent banner -->
        <div style="height: 6px; background: linear-gradient(90deg, #DC3545 0%, #FFC107 50%, #004684 100%);"></div>

        <div class="card-body p-4 p-md-5 text-center">
            <!-- 404 Visual Indicator -->
            <div class="d-inline-flex align-items-center justify-content-center mb-3 rounded-circle position-relative"
                 style="width: 100px; height: 100px; background: radial-gradient(circle, #FEE2E2 0%, #F8FAFC 100%); border: 2px dashed #EF4444;">
                <i class="bi bi-compass display-5 text-danger"></i>
                <span class="position-absolute top-0 end-0 badge rounded-pill bg-danger text-white shadow-sm" style="font-size: 0.75rem;">
                    404
                </span>
            </div>

            <!-- Big 404 Heading -->
            <h1 class="fw-black mb-1 display-4 fw-bold" style="color: #001D38; letter-spacing: -0.03em;">
                404
            </h1>
            <h4 class="fw-semibold mb-2" style="color: #334155;">
                Halaman Tidak Ditemukan
            </h4>
            <p class="text-secondary mx-auto mb-4" style="max-width: 480px; font-size: 0.95rem; line-height: 1.6;">
                Tautan yang Anda tuju mungkin sudah dipindahkan, dihapus, atau alamat URL yang Anda masukkan salah.
            </p>

            <!-- Action Buttons -->
            <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 pt-2 border-top">
                <button type="button" onclick="history.back()" class="btn btn-sidang-outline px-4 py-2 d-inline-flex align-items-center gap-2" style="font-size: 0.9rem;">
                    <i class="bi bi-arrow-left"></i> Kembali
                </button>
                <a href="<?= htmlspecialchars($dashboardUrl) ?>" class="btn btn-sidang px-4 py-2 d-inline-flex align-items-center gap-2" style="font-size: 0.9rem;">
                    <i class="bi bi-house-door"></i> Menuju ke Beranda
                </a>
            </div>
        </div>

        <div class="card-footer bg-light py-2 text-center border-top">
            <small class="text-muted" style="font-size: 0.75rem;">
                Sistem Penilaian Sempro & Skripsi (SIDANG) &bull; Jurusan TIK PNJ
            </small>
        </div>
    </div>
</div>

<?php if (!$isInsideLayout): ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php endif; ?>
