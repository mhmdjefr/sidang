<?php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug       = $slug ?? 'mahasiswa/profile';
$up         = '../..';
$menuKey    = $menuKey ?? 'mahasiswa';
$breadcrumb = $breadcrumb ?? 'Profil';

$profile = $profile ?? [];

$e = static fn($value) => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$labels = [
    'nama'             => 'Nama Lengkap',
    'identifier'       => 'NIM',
    'email'            => 'Email',
    'status'           => 'Status Akun',
    'status_mahasiswa' => 'Status Mahasiswa',
    'program_studi'    => 'Program Studi',
    'jenjang'          => 'Jenjang',
    'jurusan'          => 'Jurusan',
    'kelas'            => 'Kelas',
    'angkatan'         => 'Angkatan',
    'semester'         => 'Semester',
    'tahun_akademik'   => 'Tahun Akademik',
    'nomor_telepon'    => 'Nomor Telepon',
    'tanggal_lahir'    => 'Tanggal Lahir',
    'alamat'           => 'Alamat',
];

// Hitung inisial nama mahasiswa (maksimal 2 huruf)
$displayName = trim((string) ($profile['nama'] ?? ''));
$initials = '';
foreach (array_slice(preg_split('/\s+/', $displayName, -1, PREG_SPLIT_NO_EMPTY), 0, 2) as $word) {
    $initials .= mb_strtoupper(mb_substr($word, 0, 1));
}
if ($initials === '') {
    $initials = 'MH';
}

// Helper kelas badge status & format tanggal Indonesia
$statusBadgeClass = static function ($rawStatus): string {
    $normalized = strtolower(trim((string) $rawStatus));
    if ($normalized === 'aktif') {
        return 'badge-aktif';
    }
    if ($normalized === 'nonaktif' || $normalized === 'tidak aktif') {
        return 'badge-nonaktif';
    }
    if ($normalized === 'lulus') {
        return 'badge-selesai';
    }
    if ($normalized === 'cuti') {
        return 'badge-draft';
    }
    return 'badge-berjalan';
};

$formatTanggal = static function ($rawDate): string {
    $value = trim((string) $rawDate);
    if ($value === '') {
        return '';
    }
    $date = DateTime::createFromFormat('Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        return $value;
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $monthIndex = (int) $date->format('n');
    return (int) $date->format('j') . ' ' . ($bulan[$monthIndex] ?? $date->format('F')) . ' ' . $date->format('Y');
};

$formatDisplayValue = static function (string $field, $rawValue) use ($formatTanggal): string {
    $value = trim((string) ($rawValue ?? ''));
    if ($value === '') {
        return '';
    }
    if ($field === 'tanggal_lahir') {
        return $formatTanggal($value);
    }
    if ($field === 'semester' && ctype_digit($value)) {
        return 'Semester ' . $value;
    }
    return $value;
};

// Konfigurasi bagian profil bergaya SIAKAD
$sections = [
    [
        'title'  => 'Identitas & Status Akun',
        'desc'   => 'Informasi identitas pokok dan status akun pada sistem akademik.',
        'icon'   => 'bi-person-badge',
        'fields' => [
            ['key' => 'nama',             'col' => 'col-12',   'type' => 'text'],
            ['key' => 'identifier',       'col' => 'col-md-6', 'type' => 'text'],
            ['key' => 'email',            'col' => 'col-md-6', 'type' => 'text'],
            ['key' => 'status',           'col' => 'col-md-6', 'type' => 'status'],
            ['key' => 'status_mahasiswa', 'col' => 'col-md-6', 'type' => 'status'],
        ],
    ],
    [
        'title'  => 'Informasi Akademik',
        'desc'   => 'Rincian jurusan, program studi, kelas, dan masa studi berjalan.',
        'icon'   => 'bi-mortarboard',
        'fields' => [
            ['key' => 'jurusan',        'col' => 'col-md-6', 'type' => 'text'],
            ['key' => 'program_studi',  'col' => 'col-md-6', 'type' => 'text'],
            ['key' => 'jenjang',        'col' => 'col-md-4', 'type' => 'text'],
            ['key' => 'kelas',          'col' => 'col-md-4', 'type' => 'text'],
            ['key' => 'angkatan',       'col' => 'col-md-4', 'type' => 'text'],
            ['key' => 'semester',       'col' => 'col-md-6', 'type' => 'text'],
            ['key' => 'tahun_akademik', 'col' => 'col-md-6', 'type' => 'text'],
        ],
    ],
    [
        'title'  => 'Data Pribadi & Kontak',
        'desc'   => 'Informasi pribadi dan kontak yang terdaftar pada sistem.',
        'icon'   => 'bi-person-lines-fill',
        'fields' => [
            ['key' => 'nomor_telepon', 'col' => 'col-md-6', 'type' => 'text'],
            ['key' => 'tanggal_lahir', 'col' => 'col-md-6', 'type' => 'text'],
            ['key' => 'alamat',        'col' => 'col-12',   'type' => 'text'],
        ],
    ],
];

require_once __DIR__ . '/' . $up . '/layout/header.php';

$instansiLabel = trim((string) ($layoutConfig['instansi'] ?? 'Politeknik Negeri Jakarta'));
$tahunAkademik = trim((string) ($profile['tahun_akademik'] ?? ''));
$headerBadgeText = $tahunAkademik !== ''
    ? 'Tahun Akademik ' . $tahunAkademik
    : $instansiLabel;

$prodiRingkas = trim(implode(' · ', array_filter([
    trim((string) ($profile['jenjang'] ?? '')),
    trim((string) ($profile['program_studi'] ?? '')),
], 'strlen')));

$kelasAngkatan = trim(implode(' · ', array_filter([
    trim((string) ($profile['kelas'] ?? '')),
    trim((string) ($profile['angkatan'] ?? '')) !== '' ? 'Angkatan ' . trim((string) $profile['angkatan']) : '',
], 'strlen')));

$summaryItems = [
    ['icon' => 'bi-mortarboard', 'label' => 'Program Studi',    'value' => $prodiRingkas],
    ['icon' => 'bi-building',    'label' => 'Jurusan',          'value' => trim((string) ($profile['jurusan'] ?? ''))],
    ['icon' => 'bi-people',      'label' => 'Kelas & Angkatan', 'value' => $kelasAngkatan],
    ['icon' => 'bi-calendar3',   'label' => 'Semester',         'value' => $formatDisplayValue('semester', $profile['semester'] ?? '')],
    ['icon' => 'bi-envelope',    'label' => 'Email',            'value' => trim((string) ($profile['email'] ?? ''))],
];

$statusAkunRaw = trim((string) ($profile['status'] ?? ''));
$statusMhsRaw  = trim((string) ($profile['status_mahasiswa'] ?? ''));
?>

<div class="d-flex flex-column gap-4">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Profil Mahasiswa</h3>
            <p class="small m-0 profile-subtitle">
                Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ
            </p>
        </div>
        <span class="badge px-3 py-2 fw-medium rounded-pill profile-period-badge">
            <i class="bi bi-mortarboard me-1" aria-hidden="true"></i>
            <?= $e($headerBadgeText) ?>
        </span>
    </div>

    <div id="content" class="main-content">
        <div class="row g-4 align-items-start">

            <!-- Kolom Kiri: Kartu Identitas SIAKAD -->
            <div class="col-12 col-xl-4">
                <section class="card border-0 shadow-sm overflow-hidden bg-white" aria-label="Ringkasan Profil Mahasiswa">
                    <div class="profile-card-banner d-flex justify-content-between align-items-start">
                        <span class="profile-card-banner-tag">Kartu Mahasiswa</span>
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

                                <?php if ($statusMhsRaw !== ''): ?>
                                    <span class="<?= $e($statusBadgeClass($statusMhsRaw)) ?>">
                                        <i class="bi bi-mortarboard-fill" aria-hidden="true"></i>
                                        <?= $e(ucfirst($statusMhsRaw)) ?>
                                    </span>
                                <?php endif; ?>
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
                                        $formatted = $formatDisplayValue($fieldKey, $profile[$fieldKey] ?? '');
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
