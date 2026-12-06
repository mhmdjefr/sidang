<?php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug      = $slug ?? 'komite/role';
$modalName = 'Role';
$up        = '../..';              // views/komite/role/ -> views/

$matrix                       = $matrix ?? ['roles' => [], 'modules' => [], 'permission_labels' => []];
$selectedRole                 = $selectedRole ?? null;
$roleMode                     = $roleMode ?? 'list';
$accounts                     = $accounts ?? [];
$selectedModule               = $selectedModule ?? null;
$currentAccountId             = (int) ($currentAccountId ?? 0);
$currentAccountRoleIds        = array_map('intval', $currentAccountRoleIds ?? []);
$currentAccountAuthorityLevel = (int) ($currentAccountAuthorityLevel ?? 0);
$manageableRoleIds            = array_map('intval', $manageableRoleIds ?? []);
$isSelfAssignedRole           = !empty($isSelfAssignedRole);
$permissions                  = $permissions ?? ['create' => false, 'update' => false, 'delete' => false];

$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

// ====================================================================
// KONFIGURASI HALAMAN
// ====================================================================
$columns = [
    'nama_tampilan'   => 'Role',
    'authority_level' => 'Otoritas',
    'deskripsi'       => 'Deskripsi',
    'user_count'      => 'Pengguna',
    'access_count'    => 'Izin',
    'status'          => 'Status',
];

$columnWidths = [
    'authority_level' => '100px',
    'user_count'      => '105px',
    'access_count'    => '80px',
    'status'          => '170px',
];

$filterGroups = [
    'Jenis Role' => [
        'bawaan' => 'Role Bawaan',
        'kustom' => 'Role Kustom',
    ],
    'Status' => [
        'aktif'    => 'Status Aktif',
        'nonaktif' => 'Status Nonaktif',
    ],
];

$filterOptions = ['' => 'Semua'];
foreach ($filterGroups as $groupItems) {
    foreach ($groupItems as $value => $label) {
        $filterOptions[$value] = $label;
    }
}

$searchPlaceholder = 'Cari nama atau deskripsi role...';
$itemLabel         = 'role';

// ====================================================================
// DATA DARI CONTROLLER
// ====================================================================
$rows        = $rows ?? [];
$search      = $search ?? '';
$filter      = $filter ?? '';
$total       = (int) ($total ?? count($rows));
$perPage     = (int) ($perPage ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages ?? 1);
$totalAktif  = (int) ($totalAktif ?? 0);
$flash       = $flash ?? null;

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search, 'filter' => $filter])
);

$firstKey           = array_key_first($columns);
$currentFilterLabel = $filterOptions[$filter] ?? 'Filter';

$isCreating = $roleMode === 'create';
$isEditing = $roleMode === 'edit' || $isCreating;
$isRolePage = $selectedRole !== null || $isCreating;
$isBuiltin = !empty($selectedRole['is_builtin']);
$roleName = $selectedRole['nama'] ?? '';
$roleLabel = $selectedRole['nama_tampilan'] ?? '';
$roleDescription = $selectedRole['deskripsi'] ?? '';
$roleStatus = $selectedRole['status'] ?? 'aktif';
$roleAuthorityLevel = (int) ($selectedRole['authority_level']
    ?? min(10, max(1, $currentAccountAuthorityLevel - 1)));
$canManageSelectedRole = $selectedRole !== null
    && in_array((int) $selectedRole['id'], $manageableRoleIds, true);
$roleAccessIds = $selectedRole['access_ids'] ?? [];
$roleModules = $matrix['modules'];
$moduleEditing = in_array($roleMode, ['module-create', 'module-edit'], true);
$moduleKey = $selectedModule['key'] ?? '';
$moduleLabel = $selectedModule['label'] ?? '';
$moduleSection = $selectedModule['section'] ?? '';
$isRouteModule = ($selectedModule['source'] ?? '') === 'route';
$modulesBySection = [];
foreach ($roleModules as $module) {
    if (!$isEditing && $selectedRole !== null) {
        $hasGrantedPermission = false;
        foreach (array_keys($matrix['permission_labels']) as $permission) {
            $accessId = $module['permissions'][$permission] ?? null;
            if ($accessId !== null && isset($roleAccessIds[$accessId])) {
                $hasGrantedPermission = true;
                break;
            }
        }
        if (!$hasGrantedPermission) {
            continue;
        }
    }
    $modulesBySection[$module['section']][] = $module;
}
$sectionPermissionCounts = [];
foreach ($modulesBySection as $section => $sectionModules) {
    $sectionPermissionCounts[$section] = 0;
    foreach ($sectionModules as $module) {
        foreach (array_keys($matrix['permission_labels']) as $permission) {
            $accessId = $module['permissions'][$permission] ?? null;
            if ($accessId !== null && isset($roleAccessIds[$accessId])) {
                $sectionPermissionCounts[$section]++;
            }
        }
    }
}
$activePermissionCount = count($roleAccessIds);
$isModuleMode = in_array($roleMode, ['modules', 'module-create', 'module-edit'], true);

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Manajemen Role dan Akses</h3>
            <p class="small m-0" style="color: var(--color-text-desc);">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <?php if ($isRolePage): ?>
            <a class="btn btn-sidang-outline d-inline-flex align-items-center gap-2"
               href="<?= $e(BASE_URL . '/komite/role') ?>">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Daftar Role
            </a>
        <?php else: ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body py-2 px-3">
                    <span class="fw-bold text-uppercase small" style="color: var(--primary); letter-spacing: .03em;">
                        Jumlah Role Aktif : <?= (int) $totalAktif ?> Role
                    </span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($selectedRole !== null || $isCreating): ?>
        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-start gap-3 py-3">
                <div>
                    <h5 class="fw-bold text-primary mb-1">
                        <?= $isCreating ? 'Tambah Role' : ($isEditing ? 'Edit Role' : 'Detail Role') ?>
                        <?= !$isCreating ? ' ' . $e($roleLabel) : '' ?>
                    </h5>
                    <p class="small text-secondary mb-0">
                        <?= $isEditing
                            ? 'Atur informasi, izin modul, dan akun yang menggunakan role ini.'
                            : 'Informasi role dan izin yang diberikan.' ?>
                    </p>
                </div>
                <a class="btn btn-sidang-outline btn-sm" href="<?= $e(BASE_URL . '/komite/role') ?>">
                    <i class="bi bi-x-lg me-1" aria-hidden="true"></i> Tutup
                </a>
            </div>

            <?php if ($isEditing): ?>
                <?php
                $formAction = $isCreating
                    ? BASE_URL . '/komite/role/store'
                    : BASE_URL . '/komite/role/' . (int) $selectedRole['id'] . '/update';
                ?>
                <form method="POST" action="<?= $e($formAction) ?>">
                    <div class="card-body d-flex flex-column gap-4">
                        <section class="card border bg-light-subtle">
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold" for="roleName">Nama role</label>
                                        <input class="form-control" id="roleName" <?= $isBuiltin ? 'name="role_display_name"' : 'name="nama"' ?> maxlength="50"
                                               value="<?= $e($roleName) ?>" required <?= $isBuiltin ? 'readonly' : '' ?>>
                                        <?php if ($isBuiltin): ?>
                                            <div class="form-text">Nama role bawaan tidak dapat diubah.</div>
                                        <?php else: ?>
                                            <div class="form-text">Gunakan huruf kecil, angka, tanda hubung, atau garis bawah.</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold" for="roleStatus">Status</label>
                                        <select class="form-select" id="roleStatus" name="status" required>
                                            <option value="aktif" <?= $roleStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                            <option value="nonaktif" <?= $roleStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold" for="roleAuthorityLevel">Level otoritas</label>
                                        <input class="form-control" type="number" id="roleAuthorityLevel" name="authority_level"
                                               min="1" max="<?= max(0, $currentAccountAuthorityLevel - 1) ?>"
                                               value="<?= $roleAuthorityLevel ?>" required>
                                        <div class="form-text">
                                            Angka lebih besar berarti otoritas lebih tinggi. Maksimal <?= max(0, $currentAccountAuthorityLevel - 1) ?>, di bawah akun Anda.
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold" for="roleDescription">Deskripsi</label>
                                        <textarea class="form-control" id="roleDescription" name="deskripsi"
                                                  maxlength="255" rows="2"><?= $e($roleDescription) ?></textarea>
                                    </div>
                                </div>
                                <?php if ($isBuiltin): ?>
                                    <input type="hidden" name="nama" value="<?= $e($roleName) ?>">
                                <?php endif; ?>
                                <?php if ($roleStatus === 'aktif'): ?>
                                    <div class="alert alert-warning small mt-3 mb-0">
                                        Menonaktifkan role akan langsung mencabut izin role ini dari akun yang memakainya.
                                        Pengelolaan role Komite tetap tersedia untuk mengaktifkannya kembali.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </section>

                        <section class="card border-0 shadow-sm role-access-panel">
                            <div class="card-header bg-white d-flex align-items-center justify-content-between gap-3 flex-wrap py-3">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="role-access-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
                                    <div>
                                        <h6 class="fw-bold text-primary mb-1">Hak Akses Modul</h6>
                                        <p class="small text-secondary mb-0">
                                            Atur izin lintas area per modul. Buka section untuk memilih izin.
                                        </p>
                                    </div>
                                </div>
                                <span class="badge rounded-pill role-access-total">
                                    <?= $activePermissionCount ?> izin dipilih
                                </span>
                            </div>
                            <div class="card-body d-flex flex-column gap-3 role-access-body">
                                <?php if ($modulesBySection === []): ?>
                                    <div class="text-secondary small">Belum ada modul di katalog.</div>
                                <?php endif; ?>
                                <?php $firstSection = true; ?>
                                <?php foreach ($modulesBySection as $section => $sectionModules): ?>
                                    <details class="role-access-section" <?= $firstSection ? 'open' : '' ?>>
                                        <summary class="role-access-section__summary">
                                            <span class="fw-semibold"><?= $e($section) ?></span>
                                            <span class="d-flex align-items-center gap-2 ms-auto">
                                                <span class="badge rounded-pill role-access-count">
                                                    <?= count($sectionModules) ?> modul
                                                </span>
                                                <span class="badge rounded-pill role-access-count role-access-count--active">
                                                    <?= (int) $sectionPermissionCounts[$section] ?> izin
                                                </span>
                                            </span>
                                            <i class="bi bi-chevron-down role-access-chevron" aria-hidden="true"></i>
                                        </summary>
                                        <div class="role-access-section__content">
                                            <div class="role-module-grid">
                                                <?php foreach ($sectionModules as $module): ?>
                                                    <article class="role-module-card">
                                                        <div class="role-module-card__header">
                                                            <span class="role-module-card__icon">
                                                                <i class="bi bi-grid-1x2" aria-hidden="true"></i>
                                                            </span>
                                                            <div class="min-w-0">
                                                                <div class="fw-semibold text-truncate"><?= $e($module['label']) ?></div>
                                                                <div class="small text-secondary text-truncate"><?= $e($module['key']) ?></div>
                                                            </div>
                                                        </div>
                                                        <div class="role-module-card__body">
                                                            <div class="role-permission-grid">
                                                                <?php foreach (array_keys($matrix['permission_labels']) as $permission): ?>
                                                                    <?php
                                                                    $accessId = $module['permissions'][$permission] ?? null;
                                                                    $locked = $isBuiltin
                                                                        && $roleName === 'komite'
                                                                        && $module['key'] === 'komite/role'
                                                                        && in_array($permission, ['view', 'create', 'update'], true);
                                                                    $checked = $accessId !== null && isset($roleAccessIds[$accessId]);
                                                                    ?>
                                                                    <label class="role-permission-option <?= $checked || $locked ? 'is-selected' : '' ?> <?= $accessId === null || $locked ? 'is-disabled' : '' ?>">
                                                                        <?php if ($accessId === null): ?>
                                                                            <input type="checkbox" disabled>
                                                                            <span><?= $e($matrix['permission_labels'][$permission]) ?></span>
                                                                            <small>Belum tersedia</small>
                                                                        <?php elseif ($locked): ?>
                                                                            <input type="checkbox" checked disabled>
                                                                            <input type="hidden" name="akses_ids[]" value="<?= (int) $accessId ?>">
                                                                            <span><?= $e($matrix['permission_labels'][$permission]) ?></span>
                                                                            <i class="bi bi-lock-fill" aria-label="Wajib aktif"></i>
                                                                        <?php else: ?>
                                                                            <input type="checkbox" name="akses_ids[]"
                                                                                   value="<?= (int) $accessId ?>" <?= $checked ? 'checked' : '' ?>>
                                                                            <span><?= $e($matrix['permission_labels'][$permission]) ?></span>
                                                                        <?php endif; ?>
                                                                    </label>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </article>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </details>
                                    <?php $firstSection = false; ?>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <?php if (!$isBuiltin): ?>
                            <section class="card border">
                                <div class="card-header bg-white d-flex justify-content-between align-items-center gap-3 flex-wrap">
                                    <div>
                                        <h6 class="fw-bold mb-1">Akun yang Memakai Role</h6>
                                        <p class="small text-secondary mb-0">Pilih akun untuk memberikan izin role kustom ini.</p>
                                    </div>
                                    <span class="badge rounded-pill bg-light text-dark border"><?= count($accounts) ?> akun tersedia</span>
                                </div>
                                <?php if ($accounts === []): ?>
                                    <div class="p-3 text-secondary small">Belum ada akun yang tersedia.</div>
                                <?php else: ?>
                                    <div class="card-body border-bottom">
                                        <input type="search" class="form-control form-control-sm" id="roleAccountFilter"
                                               placeholder="Cari username, email, atau tipe akun" aria-label="Cari akun">
                                    </div>
                                    <div class="table-responsive" style="max-height: 45vh;">
                                        <table class="table tbl-sidang table-hover align-middle mb-0">
                                            <thead class="sticky-top">
                                                <tr>
                                                    <th class="text-center" style="width: 56px;">Pilih</th>
                                                    <th>Username</th>
                                                    <th>Email</th>
                                                    <th>Tipe</th>
                                                    <th>Status akun</th>
                                                </tr>
                                            </thead>
                                            <tbody id="roleAccountRows">
                                            <?php foreach ($accounts as $account): ?>
                                                <?php
                                                $accountId = (int) $account['id'];
                                                $isCurrentAccount = $accountId === $currentAccountId;
                                                $hasHigherOrEqualAuthority = (int) $account['authority_level']
                                                    >= $currentAccountAuthorityLevel;
                                                $isProtectedAccount = $isCurrentAccount || $hasHigherOrEqualAuthority;
                                                $searchText = strtolower(
                                                    $account['username'] . ' ' . $account['email'] . ' ' . $account['tipe_profil']
                                                );
                                                ?>
                                                <tr data-role-account data-search="<?= $e($searchText) ?>">
                                                    <td class="text-center">
                                                        <input class="form-check-input" type="checkbox" name="akun_ids[]"
                                                               value="<?= $accountId ?>"
                                                               <?= !empty($account['assigned']) ? 'checked' : '' ?>
                                                               <?= $isProtectedAccount ? 'disabled' : '' ?>
                                                               aria-label="Pilih akun <?= $e($account['username']) ?>">
                                                    </td>
                                                    <td class="fw-semibold">
                                                        <?= $e($account['username']) ?>
                                                        <?php if ($isProtectedAccount): ?>
                                                            <span class="badge rounded-pill bg-light text-secondary border ms-1">
                                                                <?= $isCurrentAccount ? 'Akun Anda' : 'Otoritas setara/lebih tinggi' ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= $e($account['email']) ?></td>
                                                    <td><?= $e(ucfirst($account['tipe_profil'])) ?></td>
                                                    <td>
                                                        <?php if ($account['status'] === 'aktif'): ?>
                                                            <span class="badge rounded-pill badge-aktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Aktif</span>
                                                        <?php else: ?>
                                                            <span class="badge rounded-pill badge-nonaktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Nonaktif</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white border-top d-flex justify-content-end gap-2 py-3">
                        <a class="btn btn-sidang-outline" href="<?= $e(BASE_URL . '/komite/role') ?>">Batal</a>
                        <button type="submit" class="btn btn-sidang d-inline-flex align-items-center gap-2">
                            <i class="bi bi-save" aria-hidden="true"></i> Simpan Role
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="card-body d-flex flex-column gap-4">
                    <section class="card border bg-light-subtle">
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="small text-secondary mb-1">Nama role</div>
                                    <div class="rounded-2 border bg-white px-3 py-2 fw-semibold"><?= $e($roleLabel) ?></div>
                                </div>
                                <div class="col-md-2">
                                    <div class="small text-secondary mb-1">Jenis</div>
                                    <div class="rounded-2 border bg-white px-3 py-2 fw-semibold">
                                        <?= $isBuiltin ? 'Role bawaan' : 'Role kustom' ?>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="small text-secondary mb-1">Level otoritas</div>
                                    <div class="rounded-2 border bg-white px-3 py-2 fw-semibold"><?= $roleAuthorityLevel ?></div>
                                </div>
                                <div class="col-md-3">
                                    <div class="small text-secondary mb-1">Status</div>
                                    <div class="rounded-2 border bg-white px-3 py-2">
                                        <?php if ($roleStatus === 'aktif'): ?>
                                            <span class="badge rounded-pill badge-aktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Aktif</span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill badge-nonaktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Nonaktif</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-9">
                                    <div class="small text-secondary mb-1">Deskripsi</div>
                                    <div class="rounded-2 border bg-white px-3 py-2"><?= $e($roleDescription !== '' ? $roleDescription : '-') ?></div>
                                </div>
                                <div class="col-md-3">
                                    <div class="small text-secondary mb-1">Akun memakai role</div>
                                    <div class="rounded-2 border bg-white px-3 py-2 fw-semibold"><?= (int) $selectedRole['user_count'] ?> akun</div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <?php if ($isSelfAssignedRole): ?>
                        <div class="alert alert-warning d-flex align-items-start gap-2 mb-0" role="status">
                            <i class="bi bi-lock-fill mt-1" aria-hidden="true"></i>
                            <div>
                                <div class="fw-semibold">Role ini digunakan akun Anda</div>
                                <div class="small">Untuk mencegah perubahan hak akses sendiri, pengeditan role ini diblokir pada akun Anda.</div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if (!$canManageSelectedRole && !$isSelfAssignedRole && !empty($permissions['update'])): ?>
                        <div class="alert alert-warning d-flex align-items-start gap-2 mb-0" role="status">
                            <i class="bi bi-lock-fill mt-1" aria-hidden="true"></i>
                            <div>
                                <div class="fw-semibold">Role ini tidak dapat dikelola dari akun Anda</div>
                                <div class="small">Hanya role dengan level otoritas lebih rendah dan tanpa pengguna setara atau lebih tinggi yang dapat dikelola.</div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!$isBuiltin): ?>
                        <section class="card border">
                            <div class="card-header bg-white">
                                <h6 class="fw-bold mb-0">Akun yang Memakai Role</h6>
                            </div>
                            <?php $assignedAccounts = array_values(array_filter($accounts, static function ($account) {
                                return !empty($account['assigned']);
                            })); ?>
                            <?php if ($assignedAccounts === []): ?>
                                <div class="card-body text-secondary small">Belum ada akun yang menggunakan role ini.</div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table tbl-sidang table-hover align-middle mb-0">
                                        <thead>
                                            <tr><th>Username</th><th>Email</th><th>Tipe akun</th><th>Otoritas</th><th>Status akun</th></tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($assignedAccounts as $account): ?>
                                            <tr>
                                                <td class="fw-semibold"><?= $e($account['username']) ?></td>
                                                <td><?= $e($account['email']) ?></td>
                                                <td><?= $e(ucfirst($account['tipe_profil'])) ?></td>
                                                <td><?= (int) $account['authority_level'] ?></td>
                                                <td><?= $e(ucfirst($account['status'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>

                    <section class="card border-0 shadow-sm role-access-panel">
                        <div class="card-header bg-white d-flex align-items-center justify-content-between gap-3 flex-wrap py-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="role-access-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
                                <div>
                                    <h6 class="fw-bold text-primary mb-1">Hak Akses Modul</h6>
                                    <p class="small text-secondary mb-0">Rincian izin yang aktif untuk role ini.</p>
                                </div>
                            </div>
                            <span class="badge rounded-pill role-access-total">
                                <?= $activePermissionCount ?> izin aktif
                            </span>
                        </div>
                        <div class="card-body d-flex flex-column gap-3 role-access-body">
                            <?php if ($modulesBySection === []): ?>
                                <div class="role-access-empty">
                                    <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
                                    <span>Role ini belum memiliki izin modul.</span>
                                </div>
                            <?php endif; ?>
                            <?php $firstSection = true; ?>
                            <?php foreach ($modulesBySection as $section => $sectionModules): ?>
                                <details class="role-access-section" <?= $firstSection ? 'open' : '' ?>>
                                    <summary class="role-access-section__summary">
                                        <span class="fw-semibold"><?= $e($section) ?></span>
                                        <span class="d-flex align-items-center gap-2 ms-auto">
                                            <span class="badge rounded-pill role-access-count">
                                                <?= count($sectionModules) ?> modul
                                            </span>
                                            <span class="badge rounded-pill role-access-count role-access-count--active">
                                                <?= (int) $sectionPermissionCounts[$section] ?> izin
                                            </span>
                                        </span>
                                        <i class="bi bi-chevron-down role-access-chevron" aria-hidden="true"></i>
                                    </summary>
                                    <div class="role-access-section__content">
                                        <div class="role-module-grid">
                                            <?php foreach ($sectionModules as $module): ?>
                                                <?php
                                                $grantedPermissions = [];
                                                foreach (array_keys($matrix['permission_labels']) as $permission) {
                                                    $accessId = $module['permissions'][$permission] ?? null;
                                                    if ($accessId !== null && isset($roleAccessIds[$accessId])) {
                                                        $grantedPermissions[] = $matrix['permission_labels'][$permission];
                                                    }
                                                }
                                                ?>
                                                <article class="role-module-card role-module-card--detail">
                                                    <div class="role-module-card__header">
                                                        <span class="role-module-card__icon">
                                                            <i class="bi bi-grid-1x2" aria-hidden="true"></i>
                                                        </span>
                                                        <div class="min-w-0">
                                                            <div class="fw-semibold"><?= $e($module['label']) ?></div>
                                                            <div class="small text-secondary text-truncate"><?= $e($module['key']) ?></div>
                                                        </div>
                                                        <span class="badge rounded-pill role-module-grant-count ms-auto">
                                                            <?= count($grantedPermissions) ?> izin
                                                        </span>
                                                    </div>
                                                    <div class="role-module-card__body role-module-card__body--detail">
                                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                                            <?php foreach ($grantedPermissions as $permissionLabel): ?>
                                                                <span class="role-permission-badge">
                                                                    <i class="bi bi-check2" aria-hidden="true"></i><?= $e($permissionLabel) ?>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </article>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </details>
                                <?php $firstSection = false; ?>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <?php if (!empty($permissions['update']) && !$isSelfAssignedRole): ?>
                        <div class="d-flex justify-content-end">
                            <a class="btn btn-sidang d-inline-flex align-items-center gap-2"
                               href="<?= $e(BASE_URL . '/komite/role/' . (int) $selectedRole['id'] . '/edit') ?>">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit Role
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($isModuleMode): ?>
        <section class="card border-0 shadow-sm overflow-hidden">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center gap-3 flex-wrap py-3">
                <div>
                    <h5 class="fw-bold text-primary mb-1">Katalog Modul Akses</h5>
                    <p class="small text-secondary mb-0">
                        Atur nama dan section modul route atau daftarkan modul akses untuk pengembangan berikutnya.
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a class="btn btn-sidang-outline btn-sm" href="<?= $e(BASE_URL . '/komite/role') ?>">Kembali ke Role</a>
                    <?php if (!empty($permissions['create'])): ?>
                        <a class="btn btn-sidang btn-sm d-inline-flex align-items-center gap-2"
                           href="<?= $e(BASE_URL . '/komite/role?mode=module-create') ?>">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Modul
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($moduleEditing): ?>
                <?php
                $moduleFormAction = $roleMode === 'module-create'
                    ? BASE_URL . '/komite/role/store'
                    : BASE_URL . '/komite/role/' . (int) $selectedModule['id'] . '/update';
                $sections = array_values(array_unique(array_column($matrix['modules'], 'section')));
                ?>
                <form method="POST" action="<?= $e($moduleFormAction) ?>">
                    <input type="hidden" name="entity" value="module">
                    <div class="card-body">
                        <section class="card border bg-light-subtle">
                            <div class="card-header bg-white">
                                <h6 class="fw-bold mb-1"><?= $roleMode === 'module-create' ? 'Tambah Modul' : 'Edit Modul' ?></h6>
                                <p class="small text-secondary mb-0">
                                    Katalog izin tidak membuat halaman aplikasi; pastikan controller untuk kode route tersedia.
                                </p>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold" for="moduleKey">Kode modul</label>
                                        <input class="form-control" id="moduleKey" name="module" maxlength="100"
                                               value="<?= $e($moduleKey) ?>" placeholder="dosen/laporan-bimbingan"
                                               pattern="(komite|dosen|mahasiswa)/[a-z][a-z0-9-]*" required
                                               <?= $isRouteModule ? 'readonly' : '' ?>>
                                        <?php if ($isRouteModule): ?>
                                            <input type="hidden" name="module" value="<?= $e($moduleKey) ?>">
                                            <div class="form-text">Kode controller route tetap agar izin yang sudah diberikan tidak terputus.</div>
                                        <?php else: ?>
                                            <div class="form-text">Format: komite/nama-modul, dosen/nama-modul, atau mahasiswa/nama-modul.</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold" for="moduleLabel">Nama modul</label>
                                        <input class="form-control" id="moduleLabel" name="label" maxlength="120"
                                               value="<?= $e($moduleLabel) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold" for="moduleSection">Section</label>
                                        <input class="form-control" id="moduleSection" name="section" maxlength="100"
                                               value="<?= $e($moduleSection) ?>" list="moduleSections"
                                               placeholder="Misalnya: Bimbingan & Revisi" required>
                                        <datalist id="moduleSections">
                                            <?php foreach ($sections as $section): ?>
                                                <option value="<?= $e($section) ?>">
                                            <?php endforeach; ?>
                                            <option value="Modul Superior">
                                            <option value="Manajemen">
                                            <option value="Jadwal">
                                            <option value="Pengajuan">
                                            <option value="Bimbingan & Revisi">
                                            <option value="Seminar Proposal">
                                            <option value="Sidang & Skripsi">
                                            <option value="Penilaian & Rubrik">
                                            <option value="Rekap Hasil">
                                        </datalist>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-white d-flex justify-content-end gap-2">
                                <a class="btn btn-sidang-outline" href="<?= $e(BASE_URL . '/komite/role?mode=modules') ?>">Batal</a>
                                <button class="btn btn-sidang" type="submit">
                                    <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan Modul
                                </button>
                            </div>
                        </section>
                    </div>
                </form>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table tbl-sidang table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Section</th>
                            <th>Modul</th>
                            <th>Kode Route</th>
                            <th class="text-center">Izin</th>
                            <th class="text-center">Sumber</th>
                            <th class="text-center" style="width: 90px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($matrix['modules'] as $module): ?>
                        <tr>
                            <td><span class="badge rounded-pill bg-light text-dark border"><?= $e($module['section']) ?></span></td>
                            <td class="fw-semibold"><?= $e($module['label']) ?></td>
                            <td><code><?= $e($module['key']) ?></code></td>
                            <td class="text-center"><?= count($module['permissions']) ?></td>
                            <td class="text-center">
                                <span class="badge text-bg-<?= $module['source'] === 'route' ? 'primary' : 'secondary' ?>">
                                    <?= $module['source'] === 'route' ? 'Controller' : 'Manual' ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if (!empty($permissions['update']) && $canManageSelectedRole): ?>
                                    <a class="btn btn-sidang-outline btn-sm px-2"
                                       href="<?= $e(BASE_URL . '/komite/role?mode=module-edit&module_id=' . (int) $module['id']) ?>"
                                       title="Edit modul" aria-label="Edit modul <?= $e($module['label']) ?>">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="text-secondary">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($roleMode === 'list' && !$isRolePage && !$isModuleMode): ?>
    <div id="content" class="main-content">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">

                <!-- ===================== SEARCH & FILTER ===================== -->
                <form action="<?= BASE_URL ?>/<?= $slug ?>" method="GET"
                      class="d-flex flex-wrap align-items-stretch gap-3 gap-lg-5 pb-3 border-bottom" role="search">

                    <div class="flex-grow-1" style="min-width: 240px;">
                        <div class="d-flex gap-2">
                            <input type="text" name="q" class="form-control px-2 py-2 input-sidang ps-3"
                                   style="border-radius: 8px; font-size: 14px;"
                                   placeholder="<?= htmlspecialchars($searchPlaceholder) ?>"
                                   value="<?= htmlspecialchars($search) ?>">

                            <button type="submit"
                                    class="btn btn-primary px-3 d-flex align-items-center gap-2 text-nowrap"
                                    style="background-color: #0b4f8a; border-color: #0b4f8a; border-radius: 8px; font-size: 14px;">
                                <i class="bi bi-search"></i> Cari
                            </button>
                        </div>
                    </div>

                    <?php if (!empty($filterOptions)): ?>
                        <div class="dropdown sort-dropdown filter-dropdown d-flex" style="width: 240px; max-width: 100%;">
                            <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">

                            <button type="button" class="form-select w-100 text-start d-flex align-items-center gap-2"
                                    style="border-color: var(--primary); border-radius: 8px; font-size: 14px;"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-funnel text-muted"></i>
                                <span class="text-truncate"><?= htmlspecialchars($currentFilterLabel) ?></span>
                            </button>

                            <ul class="dropdown-menu w-100" style="max-height: 320px; overflow-y: auto;">
                                <li>
                                    <button type="button"
                                            class="dropdown-item filter-item <?= $filter === '' ? 'is-selected' : '' ?>"
                                            data-value="">
                                        <span class="text-truncate">Semua</span>
                                        <i class="bi bi-check-lg flex-shrink-0 ms-2"></i>
                                    </button>
                                </li>
                                <?php foreach ($filterGroups as $groupLabel => $groupItems): ?>
                                    <?php if (empty($groupItems)) continue; ?>
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li><h6 class="dropdown-header"><?= htmlspecialchars($groupLabel) ?></h6></li>
                                    <?php foreach ($groupItems as $value => $label): ?>
                                        <li>
                                            <button type="button"
                                                    class="dropdown-item filter-item <?= $filter === $value ? 'is-selected' : '' ?>"
                                                    data-value="<?= htmlspecialchars($value) ?>">
                                                <span class="text-truncate"><?= htmlspecialchars($label) ?></span>
                                                <i class="bi bi-check-lg flex-shrink-0 ms-2"></i>
                                            </button>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </form>

                <!-- ===================== TOMBOL AKSI HALAMAN ===================== -->
                <?php if (!empty($permissions['create']) || !empty($permissions['update'])): ?>
                    <div class="d-flex justify-content-end align-items-center gap-2 flex-wrap pt-4 pb-3">
                        <a class="btn btn-sidang-outline d-inline-flex align-items-center gap-2" style="font-size: 14px;"
                           href="<?= $e(BASE_URL . '/komite/role?mode=modules') ?>">
                            <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i> Kelola Modul
                        </a>
                        <?php if (!empty($permissions['create']) && $currentAccountAuthorityLevel > 1): ?>
                            <a class="btn btn-sidang d-inline-flex align-items-center gap-2" style="font-size: 14px;"
                               href="<?= $e(BASE_URL . '/komite/role?mode=create') ?>">
                                <i class="bi bi-plus" aria-hidden="true"></i> Tambah Role
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($rows)): ?>

                    <!-- ===================== DATA KOSONG ===================== -->
                    <div class="text-center p-5 border rounded">
                        <i class="bi bi-shield-exclamation text-muted" style="font-size: 2.5rem;"></i>
                        <?php if ($search !== '' || $filter !== ''): ?>
                            <p class="mt-3 mb-3 text-muted">Tidak ada <?= htmlspecialchars($itemLabel) ?> yang cocok dengan kriteria pencarian/filter.</p>
                            <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Reset filter</a>
                        <?php else: ?>
                            <p class="mt-3 mb-3 text-muted">
                                <?= empty($matrix['roles'])
                                    ? 'Belum ada data role.'
                                    : 'Tidak ada role lain yang dapat ditampilkan dari akun ini.' ?>
                            </p>
                            <?php if (!empty($permissions['create']) && $currentAccountAuthorityLevel > 1): ?>
                                <a href="<?= $e(BASE_URL . '/komite/role?mode=create') ?>" class="btn btn-sidang btn-sm">
                                    <i class="bi bi-plus"></i> Tambah Role
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                <?php else: ?>

                    <!-- ===================== TABEL ===================== -->
                    <div class="account-table-frame border rounded-3 shadow-sm overflow-hidden">
                        <div class="table-responsive">
                            <table class="table tbl-sidang account-management-table table-hover align-middle mb-0" style="min-width: 1080px;">
                                <thead>
                                <tr>
                                    <?php foreach ($columns as $key => $label): ?>
                                        <?php
                                        $isCentered = in_array($key, ['authority_level', 'user_count', 'access_count', 'status'], true);
                                        ?>
                                        <th class="py-2<?= $isCentered ? ' text-center' : '' ?>" scope="col"<?= isset($columnWidths[$key]) ? ' style="width: ' . $columnWidths[$key] . ';"' : '' ?>>
                                            <?= htmlspecialchars($label) ?>
                                        </th>
                                    <?php endforeach; ?>
                                    <th class="py-2 text-center" scope="col" style="width: 110px;">Detail</th>
                                    <th class="py-2 text-center" scope="col" style="width: 150px;">Aksi</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($rows as $role): ?>
                                    <?php
                                    $roleId = (int) $role['id'];
                                    $isCurrentAccountRole = in_array($roleId, $currentAccountRoleIds, true);
                                    $canManageRole = in_array($roleId, $manageableRoleIds, true) && !$isCurrentAccountRole;
                                    ?>
                                    <tr>
                                        <td class="py-2 fw-semibold">
                                            <div class="cell-ellipsis" title="<?= $e($role['nama_tampilan']) ?>"><?= $e($role['nama_tampilan']) ?></div>
                                            <div class="cell-sub cell-ellipsis"><?= $role['is_builtin'] ? 'Role bawaan' : 'Role kustom' ?></div>
                                            <?php if ($isCurrentAccountRole): ?>
                                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis mt-1">Role akun Anda</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2 text-center"><?= (int) $role['authority_level'] ?></td>
                                        <td class="py-2">
                                            <?php $desc = $role['deskripsi'] !== '' ? $role['deskripsi'] : '-'; ?>
                                            <div class="cell-ellipsis" title="<?= $e($desc) ?>"><?= $e($desc) ?></div>
                                        </td>
                                        <td class="py-2 text-center"><?= (int) $role['user_count'] ?></td>
                                        <td class="py-2 text-center"><?= (int) $role['access_count'] ?></td>
                                        <td class="py-2 text-center">
                                            <div class="d-inline-flex align-items-center justify-content-center gap-2 text-nowrap">
                                                <?php if ($role['status'] === 'aktif'): ?>
                                                    <span class="badge rounded-pill badge-aktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Aktif</span>
                                                <?php else: ?>
                                                    <span class="badge rounded-pill badge-nonaktif fw-semibold"><i class="bi bi-circle-fill" style="font-size: .5rem;"></i> Nonaktif</span>
                                                <?php endif; ?>
                                                <?php if (!empty($permissions['update']) && $canManageRole): ?>
                                                    <form class="d-inline" method="POST"
                                                          action="<?= $e(BASE_URL . '/komite/role/' . $roleId . '/status') ?>"
                                                          onsubmit="return confirm('<?= $role['status'] === 'aktif'
                                                              ? 'Nonaktifkan role ini? Akun yang memakainya akan kehilangan izin role tersebut.'
                                                              : 'Aktifkan role ini kembali?' ?>');">
                                                        <input type="hidden" name="status" value="<?= $role['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                                                        <button class="btn btn-sidang-outline btn-sm px-2 py-1" type="submit"
                                                                title="<?= $role['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>"
                                                                aria-label="<?= $role['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?> <?= $e($role['nama_tampilan']) ?>">
                                                            <i class="bi <?= $role['status'] === 'aktif' ? 'bi-toggle-on text-success' : 'bi-toggle-off text-secondary' ?>"
                                                               aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="py-2 text-center">
                                            <a class="btn btn-lihat btn-sm px-3"
                                               href="<?= $e(BASE_URL . '/komite/role/' . $roleId . '/detail') ?>"
                                               title="Lihat detail role" aria-label="Lihat detail <?= $e($role['nama_tampilan']) ?>">
                                                <i class="bi bi-eye-fill" aria-hidden="true"></i>Lihat
                                            </a>
                                        </td>
                                        <td class="py-2 text-center">
                                            <div class="d-inline-flex justify-content-center gap-1 text-nowrap">
                                                <?php if (!empty($permissions['update']) && $canManageRole): ?>
                                                    <a class="btn btn-sidang btn-sm px-2"
                                                       href="<?= $e(BASE_URL . '/komite/role/' . $roleId . '/edit') ?>"
                                                       title="Edit role" aria-label="Edit <?= $e($role['nama_tampilan']) ?>">
                                                        Edit
                                                    </a>
                                                <?php elseif (!empty($permissions['update'])): ?>
                                                    <span class="badge rounded-pill bg-light text-secondary border"
                                                          title="Otoritas role ini setara/lebih tinggi, role digunakan akun berotoritas tinggi, atau role akun Anda sendiri.">
                                                        <i class="bi bi-lock-fill me-1" aria-hidden="true"></i> Dilindungi
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($permissions['delete']) && $canManageRole): ?>
                                                    <form class="d-inline" method="POST"
                                                          action="<?= $e(BASE_URL . '/komite/role/' . $roleId . '/delete') ?>"
                                                          onsubmit="return confirm('Hapus role <?= $e($role['nama_tampilan']) ?>? Tindakan ini tidak dapat dibatalkan.');">
                                                        <button class="btn btn-hapus btn-sm px-2" type="submit"
                                                                title="<?= $role['user_count'] > 0 ? 'Role masih dipakai akun' : 'Hapus role' ?>"
                                                                aria-label="Hapus <?= $e($role['nama_tampilan']) ?>"
                                                                <?= $role['user_count'] > 0 ? 'disabled' : '' ?>>
                                                            Hapus
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- ===================== PAGINATION ===================== -->
                        <?php
                        $window = 2;
                        $start  = max(1, $currentPage - $window);
                        $end    = min($totalPages, $currentPage + $window);
                        ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2 border-top" style="background: var(--bg-input);">
                            <small style="color: var(--color-text-desc);">
                                Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                                dari <strong class="text-dark"><?= $total ?></strong> <?= htmlspecialchars($itemLabel) ?>
                            </small>

                            <nav aria-label="Pagination">
                                <ul class="pagination pagination-sm mb-0 gap-1">
                                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" style="color: var(--color-text);"
                                           href="<?= $pageUrl(max(1, $currentPage - 1)) ?>">Sebelumnya</a>
                                    </li>

                                    <?php if ($start > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl(1) ?>">1</a>
                                        </li>
                                        <?php if ($start > 2): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php for ($i = $start; $i <= $end; $i++): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded <?= $i === $currentPage ? 'text-white' : '' ?>"
                                               style="<?= $i === $currentPage ? 'background: var(--primary); border-color: var(--primary);' : 'color: var(--color-text);' ?>"
                                               href="<?= $pageUrl($i) ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($end < $totalPages): ?>
                                        <?php if ($end < $totalPages - 1): ?>
                                            <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                        <?php endif; ?>
                                        <li class="page-item">
                                            <a class="page-link rounded" style="color: var(--color-text);" href="<?= $pageUrl($totalPages) ?>"><?= $totalPages ?></a>
                                        </li>
                                    <?php endif; ?>

                                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link rounded" style="color: var(--color-text);"
                                           href="<?= $pageUrl(min($totalPages, $currentPage + 1)) ?>">Selanjutnya</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
    (function () {
        document.querySelectorAll('.filter-dropdown').forEach(function (dropdown) {
            var input = dropdown.querySelector('input[name="filter"]');
            var label = dropdown.querySelector('button.form-select span');

            dropdown.querySelectorAll('.filter-item').forEach(function (item) {
                item.addEventListener('click', function () {
                    input.value = item.dataset.value;
                    label.textContent = item.textContent.trim();

                    dropdown.querySelectorAll('.filter-item').forEach(function (i) {
                        i.classList.remove('is-selected');
                    });
                    item.classList.add('is-selected');

                    dropdown.closest('form').submit();
                });
            });
        });
    })();
</script>

<?php if ($isEditing && !$isBuiltin && $accounts !== []): ?>
<script>
    const roleAccountFilter = document.getElementById('roleAccountFilter');
    roleAccountFilter?.addEventListener('input', () => {
        const query = roleAccountFilter.value.trim().toLowerCase();
        document.querySelectorAll('[data-role-account]').forEach((row) => {
            row.hidden = !row.dataset.search.includes(query);
        });
    });
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
