<?php
$slug = $slug ?? 'dosen/pengajuan-materi';
$menuKey = $menuKey ?? 'dosen';
$detail = $detail ?? [];
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$tanggal = !empty($detail['tanggal_pengajuan'])
    ? date('d M Y', strtotime((string) $detail['tanggal_pengajuan']))
    : '-';

require_once __DIR__ . '/../../layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div>
        <a href="<?= $escape(BASE_URL . '/' . $slug) ?>" class="small text-decoration-none">
            <i class="bi bi-arrow-left"></i> Kembali ke pengajuan
        </a>
        <h3 class="mt-2 mb-1 fw-bold">Detail Pengajuan Materi</h3>
        <p class="small mb-0" style="color: var(--color-text-desc);">
            Periksa materi mahasiswa sebelum menyetujui atau menolak permohonan bimbingan.
        </p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Informasi Mahasiswa</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="small text-muted">Nama</div>
                    <div class="fw-semibold"><?= $escape($detail['mahasiswa'] ?? '-') ?></div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">NIM</div>
                    <div class="fw-semibold"><?= $escape($detail['nim'] ?? '-') ?></div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Program Studi / Kelas</div>
                    <div><?= $escape($detail['program_studi'] ?? '-') ?> / <?= $escape($detail['kelas'] ?? '-') ?></div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Urutan Pilihan Dosen</div>
                    <div>Pilihan <?= (int) ($detail['urutan_pilihan'] ?? 0) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Tanggal Pengajuan</div>
                    <div><?= $escape($tanggal) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Detail Materi</div>
        <div class="card-body d-flex flex-column gap-3">
            <div>
                <div class="small text-muted">Topik</div>
                <div><?= $escape($detail['topik'] ?? '-') ?></div>
            </div>
            <div>
                <div class="small text-muted">Judul</div>
                <div class="fw-semibold"><?= $escape($detail['judul'] ?? '-') ?></div>
            </div>
            <div>
                <div class="small text-muted">Subjudul</div>
                <div><?= $escape($detail['sub_judul'] ?? '-') ?></div>
            </div>
            <div>
                <div class="small text-muted">Abstrak</div>
                <div class="text-break"><?= nl2br($escape($detail['abstrak'] ?? '-')) ?></div>
            </div>
            <div>
                <div class="small text-muted">Studi Kasus</div>
                <div class="text-break"><?= nl2br($escape($detail['studi_kasus'] ?? '-')) ?></div>
            </div>

            <?php if (!empty($detail['referensi'])): ?>
                <div>
                    <div class="small text-muted mb-2">Referensi</div>
                    <ul class="mb-0">
                        <?php foreach ($detail['referensi'] as $referensi): ?>
                            <?php
                            $referenceUrl = trim((string) ($referensi['link'] ?? ''));
                            $referenceScheme = strtolower((string) parse_url($referenceUrl, PHP_URL_SCHEME));
                            $safeReferenceUrl = in_array($referenceScheme, ['http', 'https'], true) ? $referenceUrl : '';
                            ?>
                            <li>
                                <?= $escape($referensi['referensi'] ?? '-') ?>
                                <?php if (!empty($referensi['jenis'])): ?>
                                    <span class="text-muted">(<?= $escape($referensi['jenis']) ?>)</span>
                                <?php endif; ?>
                                <?php if ($safeReferenceUrl !== ''): ?>
                                    <a href="<?= $escape($safeReferenceUrl) ?>" target="_blank" rel="noopener noreferrer">
                                        Buka tautan
                                    </a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body d-flex justify-content-end gap-2">
            <form
                method="POST"
                action="<?= $escape(BASE_URL . '/' . $slug . '/' . (int) $detail['pilihan_dosen_id'] . '/reject') ?>"
                onsubmit="return confirm('Tolak pengajuan materi dari mahasiswa ini?');"
            >
                <button type="submit" class="btn btn-outline-danger">Tolak</button>
            </form>
            <form
                method="POST"
                action="<?= $escape(BASE_URL . '/' . $slug . '/' . (int) $detail['pilihan_dosen_id'] . '/accept') ?>"
                onsubmit="return confirm('Setujui mahasiswa ini sebagai mahasiswa bimbingan Anda?');"
            >
                <button type="submit" class="btn btn-success">Setujui</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
