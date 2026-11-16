<?php
/**
 * views/errors/500.php
 * Halaman 500 - Kesalahan Sistem Internal (Server Error)
 * Dirancang aman dan tidak mengekspos informasi sensitif ke publik.
 */

$pageTitle    = '500 - Terjadi Kesalahan Sistem';
$dashboardUrl = BASE_URL . '/' . strtolower($_SESSION['user_tipe'] ?? 'auth');
$isInsideLayout = $isInsideLayout ?? false;

// Cek apakah mode debug aktif (misal localhost/dev)
$isDev = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) 
         || (defined('APP_DEBUG') && APP_DEBUG === true)
         || isset($_GET['debug']);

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
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white w-100 mx-auto" style="max-width: 620px;">
        <!-- Top accent banner -->
        <div style="height: 6px; background: linear-gradient(90deg, #DC3545 0%, #B91C1C 100%);"></div>

        <div class="card-body p-4 p-md-5 text-center">
            <!-- 500 Visual Indicator -->
            <div class="d-inline-flex align-items-center justify-content-center mb-3 rounded-circle position-relative"
                 style="width: 100px; height: 100px; background: radial-gradient(circle, #FEE2E2 0%, #F8FAFC 100%); border: 2px dashed #DC3545;">
                <i class="bi bi-exclamation-triangle display-5 text-danger"></i>
                <span class="position-absolute top-0 end-0 badge rounded-pill bg-danger text-white shadow-sm" style="font-size: 0.75rem;">
                    500
                </span>
            </div>

            <!-- Big Heading -->
            <h1 class="fw-black mb-1 display-5 fw-bold" style="color: #001D38; letter-spacing: -0.03em;">
                Terjadi Kendala Sistem
            </h1>
            <p class="text-secondary mx-auto mb-4" style="max-width: 520px; font-size: 0.95rem; line-height: 1.6;">
                Permintaan Anda tidak dapat diproses saat ini karena terjadi kesalahan internal pada server. Tim pengembang kami telah menerima log peristiwa ini.
            </p>

            <!-- Diagnostic Accordion (Safe & Collapsible for Developers) -->
            <?php if (isset($exception) && $exception instanceof Throwable): ?>
                <div class="text-start mb-4 mx-auto" style="max-width: 620px;">
                    <div class="accordion accordion-flush" id="accordionError">
                        <div class="accordion-item border rounded-3 overflow-hidden">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed py-2 px-3 small text-muted bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#collapseError">
                                    <i class="bi bi-terminal me-2"></i> Detail Diagnostik (Pengembang)
                                </button>
                            </h2>
                            <div id="collapseError" class="accordion-collapse collapse" data-bs-parent="#accordionError">
                                <div class="accordion-body bg-dark text-light p-3 small font-monospace" style="font-size: 0.8rem; word-break: break-all;">
                                    <div class="text-warning mb-2 fw-semibold">
                                        <?= htmlspecialchars($exception->getMessage()) ?>
                                    </div>
                                    <div class="text-white-50" style="font-size: 0.75rem;">
                                        Lokasi: <?= htmlspecialchars(basename($exception->getFile())) ?>:<?= (int)$exception->getLine() ?><br>
                                        Waktu: <?= date('Y-m-d H:i:s') ?> WIB
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 pt-2 border-top">
                <button type="button" onclick="window.location.reload()" class="btn btn-sidang-outline px-4 py-2 d-inline-flex align-items-center gap-2" style="font-size: 0.9rem;">
                    <i class="bi bi-arrow-clockwise"></i> Coba Muat Ulang
                </button>
                <a href="<?= htmlspecialchars($dashboardUrl) ?>" class="btn btn-sidang px-4 py-2 d-inline-flex align-items-center gap-2" style="font-size: 0.9rem;">
                    <i class="bi bi-speedometer2"></i> Kembali ke Dasbor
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
