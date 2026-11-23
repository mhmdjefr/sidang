<?php
$up = '../..';
$page = $page ?? [
    'title' => 'Bimbingan',
    'label' => 'Bimbingan',
    'route' => 'bimbingan-proposal',
    'tahap' => 'proposal',
];
$availableSlots = $availableSlots ?? [];
$bookings = $bookings ?? [];
$flash = $flash ?? null;
$pageTitle = $page['title'];
$menuKey = 'mahasiswa';
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$statusLabels = [
    'menunggu' => 'Menunggu',
    'dijadwalkan' => 'Dijadwalkan',
    'selesai' => 'Selesai',
    'ditolak' => 'Ditolak',
    'dibatalkan' => 'Dibatalkan',
];

require_once __DIR__ . '/../../layout/header.php';
?>

<style>
    .mb-page { max-width:1100px;margin:0 auto;padding:10px 4px 28px;color:#172033; }
    .mb-title { font-size:1.55rem;font-weight:700;margin:0 0 .35rem; }
    .mb-subtitle { color:#718096;font-size:.9rem;margin:0; }
    .mb-card { background:#fff;border:1px solid #e8edf4;border-radius:12px;box-shadow:0 4px 16px rgba(20,35,60,.04); }
    .mb-section { margin-top:1.5rem; }
    .mb-section-title { font-size:1.05rem;font-weight:700;margin:0 0 .8rem; }
    .mb-slots { display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:.9rem; }
    .mb-slot { padding:1rem; }
    .mb-slot h3 { font-size:.95rem;font-weight:700;margin:0 0 .45rem; }
    .mb-slot p { color:#64748b;font-size:.83rem;margin:.25rem 0; }
    .mb-empty { background:#f8fafc;border:1px dashed #d8e1ec;border-radius:10px;color:#64748b;padding:1rem;font-size:.88rem; }
    .mb-booking { align-items:center;display:flex;justify-content:space-between;gap:1rem;padding:.85rem 1rem;margin-bottom:.6rem; }
    .mb-booking strong { display:block;font-size:.88rem; }
    .mb-booking small { color:#718096; }
    .mb-status { background:#eff6ff;border-radius:20px;color:#1d4ed8;font-size:.72rem;font-weight:600;padding:.35rem .65rem;white-space:nowrap; }
    @media(max-width:600px) { .mb-booking { align-items:flex-start;flex-direction:column; } }
</style>

<div class="mb-page">
    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <header class="mb-4">
        <h1 class="mb-title"><?= $e($page['title']) ?></h1>
        <p class="mb-subtitle">Pilih slot dari dosen pembimbing aktif. Pemesanan akan tercatat untuk tahap <?= $e($page['label']) ?>.</p>
    </header>

    <section class="mb-section" aria-labelledby="slotTersediaTitle">
        <h2 class="mb-section-title" id="slotTersediaTitle">Slot Bimbingan Tersedia</h2>
        <?php if (!$availableSlots): ?>
            <div class="mb-empty">Belum ada slot mendatang dari dosen pembimbing aktif yang tersedia.</div>
        <?php else: ?>
            <div class="mb-slots">
                <?php foreach ($availableSlots as $slot): ?>
                    <?php $sisaKuota = max(0, (int) $slot['kuota'] - (int) $slot['jumlah_terisi']); ?>
                    <article class="mb-card mb-slot">
                        <h3><?= $e(date('d/m/Y', strtotime($slot['tanggal']))) ?> · <?= $e($slot['jam_mulai']) ?>–<?= $e($slot['jam_selesai']) ?></h3>
                        <p><i class="bi bi-person-badge me-1"></i><?= $e($slot['nama_dosen']) ?></p>
                        <p><i class="bi bi-geo-alt me-1"></i><?= $e($slot['tempat'] ?: 'Lokasi belum ditentukan') ?></p>
                        <p><i class="bi bi-people me-1"></i><?= $sisaKuota ?> dari <?= (int) $slot['kuota'] ?> kuota tersisa</p>
                        <form method="POST" action="<?= $e(BASE_URL . '/mahasiswa/' . $page['route'] . '/store') ?>" class="mt-3">
                            <input type="hidden" name="jadwal_id" value="<?= (int) $slot['id'] ?>">
                            <button type="submit" class="btn btn-primary w-100">Pesan Jadwal</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="mb-section" aria-labelledby="bookingSayaTitle">
        <h2 class="mb-section-title" id="bookingSayaTitle">Pemesanan Saya · <?= $e($page['label']) ?></h2>
        <?php if (!$bookings): ?>
            <div class="mb-empty">Belum ada pemesanan untuk tahap <?= $e(strtolower($page['label'])) ?>.</div>
        <?php else: ?>
            <?php foreach ($bookings as $booking): ?>
                <?php $status = strtolower((string) $booking['status']); ?>
                <article class="mb-card mb-booking">
                    <div>
                        <strong><?= $e(date('d/m/Y', strtotime($booking['tanggal']))) ?> · <?= $e($booking['jam_mulai']) ?>–<?= $e($booking['jam_selesai']) ?></strong>
                        <small><?= $e($booking['nama_dosen']) ?> · <?= $e($booking['tempat'] ?: 'Lokasi belum ditentukan') ?></small>
                    </div>
                    <span class="mb-status"><?= $e($statusLabels[$status] ?? ucfirst($status)) ?></span>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
