<?php
// ====================================================================
// PENGATURAN HALAMAN INI -- ubah 3 baris pertama sesuai halamanmu
// ====================================================================
$slug      = 'komite/dasbor';
$modalName = 'Dosen';
$up        = '../..';              // views/komite/dosen/ -> views/

// data dari controller (kunci 'rows')
$rows = $rows ?? [];

// data tambahan khusus halaman Dosen
$totalAktif = $totalAktif ?? 0;

// ====================================================================
// KONFIGURASI HALAMAN -- ubah untuk tiap halaman
// ====================================================================

// Kolom tabel:  'kunci_kolom_db' => 'Judul Kolom'
$columns = [
        'nama'   => 'Nama',        
        'email'  => 'Email',
        'role'   => 'Role',
        'status' => 'Status',
];
$subText = [
    'nama' => ['key' => 'nip', 'prefix' => 'NIP: '],
];

// Kunci data yang dikirim ke modal form saat klik Edit / Lihat.
// Atribut name pada input di form.php harus sama dengan kunci ini.
$formFields = array_merge(array_keys($columns), ['nip']);

// Pilihan urutan:  'kunci' => 'Label'
// Kunci harus sama dengan $sorts di model.
$sortOptions = [
        'nama_asc'  => 'Nama (A-Z)',
        'nama_desc' => 'Nama (Z-A)',
        'nip_asc'   => 'NIP (Terkecil)',
        'nip_desc'  => 'NIP (Terbesar)',
];

$searchPlaceholder = 'Cari nama, email, atau nip dosen...';
$itemLabel         = 'dosen';   // dipakai di teks "Menampilkan 1 - 10 dari 25 dosen"

$modalFormId = 'modalForm' . $modalName;

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$search      = $search ?? '';
$sort        = $sort   ?? '';
$total       = (int) ($total       ?? count($rows));
$perPage     = (int) ($perPage     ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages  ?? 1);
$flash       = $flash ?? null;   // ['type' => 'success|danger|warning', 'message' => '...']

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

// URL halaman pagination, sudah di-escape untuk dipakai di atribut href
$pageUrl = fn($p) => htmlspecialchars(
        BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'sort' => $sort])
);

$firstKey     = array_key_first($columns);
$currentLabel = $sortOptions[$sort] ?? 'Urutkan';

require_once __DIR__ . '/' . $up . '/layout/header.php';

// form.php (modal) dimuat hanya kalau filenya ada, supaya halaman tidak error saat form belum dibuat
$formFile = __DIR__ . '/form.php';
if (is_file($formFile)) {
    require $formFile;
}
?>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div class="d-flex flex-column gap-1">
                <?php /* UBAH MANUAL: judul dan subjudul halaman */ ?>
                <h3 class="mb-0 fw-bold">Dasbor Utama</h3>
                <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body py-2 px-3">
                <span class="fw-bold text-uppercase small" style="color: var(--primary); letter-spacing: .03em;">
                    Jumlah Dosen Aktif : <?= (int) $totalAktif ?> Akun
                </span>
                </div>
            </div>
        </div>

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">

        </div>
    </div>

    <script>         
             
    </script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>