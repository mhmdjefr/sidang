<?php
/**
 * views/errors/coming-soon.php
 * Halaman simpel untuk page yang masih dalam tahap pengembangan (Center layout)
 */

$featureTitle = $featureTitle ?? 'Halaman Belum Tersedia';
$dashboardUrl = BASE_URL . '/' . strtolower($_SESSION['user_tipe'] ?? 'auth');
$isInsideLayout = $isInsideLayout ?? false;

if (!$isInsideLayout): ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($featureTitle) ?> - SIDANG PNJ</title>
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
    <div class="card border-0 shadow-sm rounded-4 text-center p-4 p-md-5 bg-white w-100 mx-auto" style="max-width: 480px;">
        <!-- Clean Modern Icon -->
        <div class="d-inline-flex align-items-center justify-content-center mb-3 mx-auto rounded-circle"
             style="width: 80px; height: 80px; background-color: #E8F1FA; color: #004684;">
            <i class="fa-solid fa-screwdriver-wrench fa-2x"></i>
        </div>

        <!-- Judul Fitur -->
        <h4 class="fw-bold mb-2" style="color: #001D38; font-size: 1.35rem;">
            <?= htmlspecialchars($featureTitle) ?>
        </h4>

        <!-- Teks Simpel Sesuai Permintaan -->
        <p class="text-secondary mb-4" style="font-size: 0.95rem;">
            Page ini masih dalam tahap pengembangan.
        </p>

        <!-- Tombol Aksi Bersih & Center -->
        <div class="d-flex align-items-center justify-content-center gap-2">
            <button type="button" onclick="history.back()" class="btn btn-sidang-outline px-3 py-2 d-inline-flex align-items-center gap-2" style="font-size: 0.875rem;">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </button>
            <a href="<?= htmlspecialchars($dashboardUrl) ?>" class="btn btn-sidang px-3 py-2 d-inline-flex align-items-center gap-2" style="font-size: 0.875rem;">
                <i class="fa-solid fa-house"></i> Dasbor
            </a>
        </div>
    </div>
</div>

<?php if (!$isInsideLayout): ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php endif; ?>
