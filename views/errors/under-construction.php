<?php
/**
 * views/errors/under-construction.php
 *
 * Halaman "Sedang Dikembangkan" — ditampilkan saat halaman belum tersedia.
 * Variabel opsional yang bisa diisi sebelum include:
 *   $slug    — path URL halaman (untuk breadcrumb & menu aktif)
 *   $menuKey — paksa menu tertentu
 */
if (!defined('BASE_URL')) {
    // Fallback standalone (dipanggil langsung tanpa framework)
    define('BASE_URL', '');
}

// Pastikan $slug tersedia untuk header.php
$slug    = $slug    ?? trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
$menuKey = $menuKey ?? '';

require __DIR__ . '/../layout/header.php';
?>

<div class="d-flex align-items-center justify-content-center"
     style="min-height: calc(100vh - 56px); margin: -1.5rem;">
    <div class="text-center px-3" style="max-width: 480px;">

        <!-- Icon -->
        <div class="mb-4">
            <span style="font-size: 5rem; line-height: 1; color: #CBD5E1;">
                <i class="fa-regular fa-clock"></i>
            </span>
        </div>

        <!-- Judul -->
        <h4 class="fw-bold mb-2" style="color: #1E293B;">Halaman Sedang Dikembangkan</h4>
        <p class="text-muted mb-4" style="font-size: .95rem; line-height: 1.6;">
            Fitur ini belum tersedia saat ini.<br>
            Tim kami sedang mengerjakan halaman ini untuk Anda.
        </p>

        <!-- Badge info -->
        <div class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 mb-5"
             style="background: #EFF6FF; border: 1px solid #BFDBFE;">
            <i class="fa-solid fa-code-branch" style="color: #3B82F6; font-size: .85rem;"></i>
            <span class="small fw-medium" style="color: #1D4ED8;">Under Construction</span>
        </div>

        <!-- Tombol kembali -->
        <div>
            <a href="javascript:history.back()"
               class="btn btn-outline-secondary btn-sm me-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali
            </a>
            <a href="<?= BASE_URL ?>/"
               class="btn btn-sm text-white"
               style="background: #004684;">
                <i class="fa-solid fa-house me-1"></i> Beranda
            </a>
        </div>

    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
