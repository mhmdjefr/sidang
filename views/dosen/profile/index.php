<?php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug       = $slug ?? 'dosen/profile';
$up         = '../..';
$menuKey    = $menuKey ?? 'dosen';
$breadcrumb = $breadcrumb ?? 'Profil';

$profile = $profile ?? [];

$e = static fn($value) => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$labels = [
    'nama'       => 'Nama Lengkap',
    'identifier' => 'NIP',
    'email'      => 'Email',
    'status'     => 'Status Akun',
    'peran'      => 'Peran',
];

// Hitung inisial nama dosen (maksimal 2 huruf)
$displayName = trim((string) ($profile['nama'] ?? ''));
$initials = '';
foreach (array_slice(preg_split('/\s+/', $displayName, -1, PREG_SPLIT_NO_EMPTY), 0, 2) as $word) {
    $initials .= mb_strtoupper(mb_substr($word, 0, 1));
}
if ($initials === '') {
    $initials = 'DS';
}

// Helper kelas badge status
$statusBadgeClass = static function ($rawStatus): string {
    $normalized = strtolower(trim((string) $rawStatus));
    if ($normalized === 'aktif') {
        return 'badge-aktif';
    }
    if ($normalized === 'nonaktif' || $normalized === 'tidak aktif') {
        return 'badge-nonaktif';
    }
    return 'badge-berjalan';
};

// Daftar peran dosen untuk badge
$dosenRoles = [];
$rawPeran = trim((string) ($profile['peran'] ?? ''));
if ($rawPeran !== '' && $rawPeran !== '-') {
    foreach (explode(',', $rawPeran) as $roleItem) {
        $roleName = trim($roleItem);
        if ($roleName !== '' && $roleName !== '-') {
            $dosenRoles[] = $roleName;
        }
    }
}

// Konfigurasi bagian profil bergaya SIAKAD
$sections = [
    [
        'title'  => 'Identitas & Informasi Akun',
        'desc'   => 'Informasi identitas pegawai dan akun dosen yang terdaftar.',
        'icon'   => 'bi-person-badge',
        'fields' => [
            ['key' => 'nama',       'col' => 'col-12',   'type' => 'text'],
            ['key' => 'identifier', 'col' => 'col-md-6', 'type' => 'text'],
            ['key' => 'email',      'col' => 'col-md-6', 'type' => 'text'],
        ],
    ],
    [
        'title'  => 'Status & Peran Akademik',
        'desc'   => 'Status keaktifan akun serta peran dosen dalam sistem SIDANG.',
        'icon'   => 'bi-shield-check',
        'fields' => [
            ['key' => 'status', 'col' => 'col-md-6', 'type' => 'status'],
            ['key' => 'peran',  'col' => 'col-md-6', 'type' => 'roles'],
        ],
    ],
];

require_once __DIR__ . '/' . $up . '/layout/header.php';

$instansiLabel = trim((string) ($layoutConfig['instansi'] ?? 'Politeknik Negeri Jakarta'));
$statusAkunRaw = trim((string) ($profile['status'] ?? ''));

$summaryItems = [
    ['icon' => 'bi-person-vcard', 'label' => 'NIP',          'value' => trim((string) ($profile['identifier'] ?? ''))],
    ['icon' => 'bi-envelope',     'label' => 'Email',        'value' => trim((string) ($profile['email'] ?? ''))],
    ['icon' => 'bi-shield-check', 'label' => 'Peran Sistem', 'value' => $dosenRoles !== [] ? implode(', ', $dosenRoles) : ''],
    ['icon' => 'bi-building',     'label' => 'Institusi',    'value' => $instansiLabel],
];
?>

<div class="d-flex flex-column gap-4">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Profil Dosen</h3>
            <p class="small m-0 profile-subtitle">
                Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ
            </p>
        </div>
        <span class="badge px-3 py-2 fw-medium rounded-pill profile-period-badge">
            <i class="bi bi-building me-1" aria-hidden="true"></i>
            <?= $e($instansiLabel) ?>
        </span>
    </div>

    <div id="content" class="main-content">
        <div class="row g-4 align-items-start">

            <!-- Kolom Kiri: Kartu Identitas SIAKAD -->
            <div class="col-12 col-xl-4">
                <section class="card border-0 shadow-sm overflow-hidden bg-white" aria-label="Ringkasan Profil Dosen">
                    <div class="profile-card-banner d-flex justify-content-between align-items-start">
                        <span class="profile-card-banner-tag">Kartu Dosen</span>
                        <span class="profile-card-banner-tag">SIAKAD TIK</span>
                    </div>

                    <div class="card-body px-4 pt-0 pb-4">
                        <div class="d-flex flex-column align-items-center text-center">
                            <div class="profile-avatar rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mb-3">
                                <?= $e($initials) ?>
                            </div>

                            <h4 class="h5 fw-bold mb-1 text-dark">
                                <?= $displayName !== '' ? $e($displayName) : '<span class="text-secondary">Belum diisi</span>' ?>
                            </h4>

                            <div class="profile-identifier d-inline-flex align-items-center gap-1 mb-3">
                                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                                <span><?= $e($labels['identifier']) ?>: <?= $e($profile['identifier'] ?? '') ?: 'Belum diisi' ?></span>
                            </div>

                            <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
                                <?php if ($statusAkunRaw !== ''): ?>
                                    <span class="<?= $e($statusBadgeClass($statusAkunRaw)) ?>">
                                        <i class="bi bi-circle-fill profile-status-dot" aria-hidden="true"></i>
                                        Akun <?= $e(ucfirst($statusAkunRaw)) ?>
                                    </span>
                                <?php endif; ?>

                                <?php foreach ($dosenRoles as $roleName): ?>
                                    <span class="badge-berjalan">
                                        <i class="bi bi-person-check" aria-hidden="true"></i>
                                        <?= $e($roleName) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="profile-summary-list pt-3">
                            <?php foreach ($summaryItems as $item): ?>
                                <div class="profile-summary-item">
                                    <span class="profile-summary-icon" aria-hidden="true">
                                        <i class="bi <?= $e($item['icon']) ?>"></i>
                                    </span>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="profile-summary-label mb-1"><?= $e($item['label']) ?></div>
                                        <div class="profile-summary-value">
                                            <?= $item['value'] !== '' ? $e($item['value']) : '<span class="text-secondary fw-normal">Belum diisi</span>' ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="profile-card-footer px-4 py-3 d-flex align-items-start gap-2">
                        <i class="bi bi-info-circle flex-shrink-0 mt-1" aria-hidden="true"></i>
                        <span>Data profil akademik dikelola oleh Komite. Hubungi admin apabila terdapat ketidaksesuaian data.</span>
                    </div>
                </section>
            </div>

            <!-- Kolom Kanan: Rincian Data Profil -->
            <div class="col-12 col-xl-8">
                <div class="d-flex flex-column gap-4">
                    <?php foreach ($sections as $section): ?>
                        <section class="card border-0 shadow-sm bg-white" aria-label="<?= $e($section['title']) ?>">
                            <div class="profile-section-header d-flex justify-content-between align-items-center gap-3">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <span class="rubrik-form-accent flex-shrink-0" aria-hidden="true"></span>
                                    <div class="min-w-0">
                                        <h5 class="profile-section-title mb-0"><?= $e($section['title']) ?></h5>
                                        <p class="profile-section-desc mb-0"><?= $e($section['desc']) ?></p>
                                    </div>
                                </div>
                                <span class="profile-section-icon d-none d-sm-inline-flex" aria-hidden="true">
                                    <i class="bi <?= $e($section['icon']) ?>"></i>
                                </span>
                            </div>

                            <div class="card-body p-3 p-md-4">
                                <div class="row g-3">
                                    <?php foreach ($section['fields'] as $fieldConfig): ?>
                                        <?php
                                        $fieldKey  = $fieldConfig['key'];
                                        $fieldCol  = $fieldConfig['col'];
                                        $fieldType = $fieldConfig['type'];
                                        $formatted = trim((string) ($profile[$fieldKey] ?? ''));
                                        ?>
                                        <div class="<?= $e($fieldCol) ?>">
                                            <div class="detail-label small fw-semibold mb-1">
                                                <?= $e($labels[$fieldKey]) ?>
                                            </div>
                                            <div class="detail-value form-detail profile-field-value">
                                                <?php if ($fieldType === 'status'): ?>
                                                    <?php if ($formatted !== ''): ?>
                                                        <span class="<?= $e($statusBadgeClass($formatted)) ?>">
                                                            <i class="bi bi-circle-fill profile-status-dot" aria-hidden="true"></i>
                                                            <?= $e(ucfirst($formatted)) ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-secondary">Belum diisi</span>
                                                    <?php endif; ?>
                                                <?php elseif ($fieldType === 'roles'): ?>
                                                    <?php if ($dosenRoles !== []): ?>
                                                        <?php foreach ($dosenRoles as $roleName): ?>
                                                            <span class="badge-berjalan">
                                                                <i class="bi bi-person-check" aria-hidden="true"></i>
                                                                <?= $e($roleName) ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <span class="text-secondary">Belum diisi</span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <?php if ($formatted !== ''): ?>
                                                        <span><?= $e($formatted) ?></span>
                                                    <?php else: ?>
                                                        <span class="text-secondary">Belum diisi</span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>

</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
