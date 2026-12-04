<?php
$slug = $slug ?? '';
$title = $title ?? 'Manajemen Akademik dan Lokasi';
$fields = $fields ?? [];
$records = $records ?? [];
$flash = $flash ?? null;
$icons = [
    'gedung' => 'bi-buildings',
    'ruangan' => 'bi-door-open',
    'program_studi' => 'bi-mortarboard',
    'kelas' => 'bi-people',
];
$pageIcon = $icons[$entity ?? ''] ?? 'bi-grid';
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

require_once __DIR__ . '/../../layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex align-items-start gap-3">
        <div class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
             style="width: 46px; height: 46px; background: var(--color-secondary); color: var(--primary);">
            <i class="bi <?= $e($pageIcon) ?> fs-5" aria-hidden="true"></i>
        </div>
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Manajemen <?= $e($title) ?></h3>
            <p class="small mb-0" style="color: var(--color-text-desc);">
                Kelola data akademik dan lokasi yang digunakan oleh Komite.
            </p>
        </div>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex align-items-center gap-2 py-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                  style="width: 30px; height: 30px; background: var(--color-secondary); color: var(--primary);">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
            </span>
            <h5 class="fw-bold mb-0 text-primary">Tambah <?= $e($title) ?></h5>
        </div>
        <div class="card-body p-3">
            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>">
                <div class="row g-3">
                    <?php foreach ($fields as $field): ?>
                        <?php $fieldId = 'new-' . $field['name']; ?>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-uppercase text-primary" for="<?= $e($fieldId) ?>">
                                <?= $e($field['label']) ?><?= !empty($field['required']) ? ' *' : '' ?>
                            </label>
                            <?php if ($field['type'] === 'select'): ?>
                                <select class="form-select form-control-custom bg-white" id="<?= $e($fieldId) ?>" name="<?= $e($field['name']) ?>"
                                        <?= !empty($field['required']) ? 'required' : '' ?>>
                                    <option value="">Pilih <?= $e(strtolower($field['label'])) ?>...</option>
                                    <?php foreach (($field['options'] ?? []) as $value => $label): ?>
                                        <option value="<?= $e($value) ?>"><?= $e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <input class="form-control form-control-custom bg-white" id="<?= $e($fieldId) ?>"
                                       type="<?= $e($field['type']) ?>" name="<?= $e($field['name']) ?>"
                                       maxlength="<?= (int) ($field['maxLength'] ?? 0) ?: '' ?>"
                                       min="<?= (int) ($field['min'] ?? 0) ?: '' ?>"
                                       max="<?= (int) ($field['max'] ?? 0) ?: '' ?>"
                                       placeholder="<?= $e($field['placeholder'] ?? '') ?>"
                                       <?= !empty($field['required']) ? 'required' : '' ?>>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button class="btn btn-sidang d-inline-flex align-items-center gap-2" type="submit">
                        <i class="bi bi-plus-lg"></i> Tambah Data
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="d-flex flex-column gap-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold text-primary mb-1">Daftar <?= $e($title) ?></h5>
                <p class="small text-secondary mb-0">Pilih ikon aksi untuk melihat atau mengubah data.</p>
            </div>
            <span class="badge rounded-pill fw-semibold px-3 py-2"
                  style="background: var(--color-secondary); color: var(--primary);">
                <?= count($records) ?> data
            </span>
        </div>
        <?php if ($records === []): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-inbox fs-1 text-secondary" aria-hidden="true"></i>
                    <p class="text-secondary mt-2 mb-0">Belum ada data <?= $e(strtolower($title)) ?>.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm overflow-hidden">
                <div class="table-responsive border rounded-3">
                    <table class="table tbl-sidang table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <?php foreach ($fields as $field): ?>
                                    <th><?= $e($field['label']) ?></th>
                                <?php endforeach; ?>
                                <th class="text-center" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($records as $record): ?>
                            <?php $recordId = (int) $record['id']; ?>
                            <tr>
                                <?php foreach ($fields as $field): ?>
                                    <?php
                                    $value = $record[$field['name']] ?? '';
                                    $displayValue = $field['type'] === 'select'
                                        ? (($field['options'][(string) $value] ?? null) ?: '-')
                                        : ($value === '' || $value === null ? '-' : $value);
                                    ?>
                                    <td>
                                        <div class="cell-ellipsis" title="<?= $e($displayValue) ?>">
                                            <?= $e($displayValue) ?>
                                        </div>
                                    </td>
                                <?php endforeach; ?>
                                <td class="text-center text-nowrap">
                                    <button class="btn btn-lihat btn-sm px-2" type="button"
                                            data-bs-toggle="modal" data-bs-target="#detail-record-<?= $recordId ?>"
                                            title="Lihat detail" aria-label="Lihat detail">
                                        <i class="bi bi-eye-fill"></i>
                                    </button>
                                    <button class="btn btn-sidang-outline btn-sm px-2" type="button"
                                            data-bs-toggle="modal" data-bs-target="#edit-record-<?= $recordId ?>"
                                            title="Edit" aria-label="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form class="d-inline" method="POST"
                                          action="<?= $e(BASE_URL . '/' . $slug . '/' . $recordId . '/delete') ?>"
                                          onsubmit="return confirm('Hapus data ini? Jika masih digunakan, data tidak dapat dihapus.');">
                                        <button class="btn btn-hapus btn-sm px-2" type="submit"
                                                title="Hapus" aria-label="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php foreach ($records as $record): ?>
                <?php $recordId = (int) $record['id']; ?>
                <div class="modal fade" id="detail-record-<?= $recordId ?>" tabindex="-1"
                     aria-labelledby="detail-record-<?= $recordId ?>-label" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content border-0 shadow-lg rounded-4">
                            <div class="modal-header align-items-start border-bottom bg-white">
                                <div class="border-start border-4 border-primary ps-3">
                                    <h5 class="modal-title fw-bold text-primary" id="detail-record-<?= $recordId ?>-label">
                                        Detail <?= $e($title) ?>
                                    </h5>
                                    <p class="small text-secondary mb-0">Informasi data yang tersimpan</p>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body bg-light">
                                <section class="card border bg-white shadow-sm rounded-3 p-3">
                                    <div class="row g-3">
                                        <?php foreach ($fields as $field): ?>
                                            <?php
                                            $value = $record[$field['name']] ?? '';
                                            $displayValue = $field['type'] === 'select'
                                                ? (($field['options'][(string) $value] ?? null) ?: '-')
                                                : ($value === '' || $value === null ? '-' : $value);
                                            ?>
                                            <div class="col-md-6">
                                                <div class="small text-secondary mb-1"><?= $e($field['label']) ?></div>
                                                <div class="rounded-2 border bg-light px-3 py-2 fw-semibold">
                                                    <?= $e($displayValue) ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </section>
                            </div>
                            <div class="modal-footer bg-white border-top">
                                <button type="button" class="btn btn-sidang-outline" data-bs-dismiss="modal">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal fade" id="edit-record-<?= $recordId ?>" tabindex="-1"
                     aria-labelledby="edit-record-<?= $recordId ?>-label" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content border-0 shadow-lg rounded-4">
                            <div class="modal-header align-items-start border-bottom bg-white">
                                <div class="border-start border-4 border-primary ps-3">
                                    <h5 class="modal-title fw-bold text-primary" id="edit-record-<?= $recordId ?>-label">
                                        Edit <?= $e($title) ?>
                                    </h5>
                                    <p class="small text-secondary mb-0">Perbarui informasi lalu simpan perubahan</p>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . $recordId . '/update') ?>">
                                <div class="modal-body bg-light">
                                    <section class="card border bg-white shadow-sm rounded-3 p-3">
                                        <div class="row g-3">
                                            <?php foreach ($fields as $field): ?>
                                                <?php
                                                $fieldId = 'edit-' . $recordId . '-' . $field['name'];
                                                $value = $record[$field['name']] ?? '';
                                                ?>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold small text-uppercase text-primary" for="<?= $e($fieldId) ?>">
                                                        <?= $e($field['label']) ?>
                                                    </label>
                                                    <?php if ($field['type'] === 'select'): ?>
                                                        <select class="form-select form-control-custom bg-white" id="<?= $e($fieldId) ?>"
                                                                name="<?= $e($field['name']) ?>"
                                                                <?= !empty($field['required']) ? 'required' : '' ?>>
                                                            <option value="">Pilih...</option>
                                                            <?php foreach (($field['options'] ?? []) as $optionValue => $optionLabel): ?>
                                                                <option value="<?= $e($optionValue) ?>"
                                                                    <?= (string) $value === (string) $optionValue ? 'selected' : '' ?>>
                                                                    <?= $e($optionLabel) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php else: ?>
                                                        <input class="form-control form-control-custom bg-white" id="<?= $e($fieldId) ?>"
                                                               type="<?= $e($field['type']) ?>"
                                                               name="<?= $e($field['name']) ?>"
                                                               value="<?= $e($value) ?>"
                                                               maxlength="<?= (int) ($field['maxLength'] ?? 0) ?: '' ?>"
                                                               min="<?= (int) ($field['min'] ?? 0) ?: '' ?>"
                                                               max="<?= (int) ($field['max'] ?? 0) ?: '' ?>"
                                                               placeholder="<?= $e($field['placeholder'] ?? '') ?>"
                                                               <?= !empty($field['required']) ? 'required' : '' ?>>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </section>
                                </div>
                                <div class="modal-footer bg-white border-top">
                                    <button type="button" class="btn btn-sidang-outline" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-sidang">
                                        <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
