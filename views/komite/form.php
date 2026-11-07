<?php
$values = $komite ?? [];
$isEdit = $isEdit ?? false;

require_once __DIR__ . '/../layout/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">Form Komite</h4>
            </div>

            <div class="card-body">
                <form action="<?= $isEdit ? BASE_URL . '/komite/' . $id . '/update' : BASE_URL . '/komite/store' ?>" method="POST">

                    <div class="mb-3">
                        <label class="form-label">Nama</label>
                        <input type="text" nama="nama" class="form-control"
                               value="<?= $values['nama'] ?? '' ?>">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update' : 'Save' ?></button>
                        <a href="<?= BASE_URL ?>/komite" class="btn btn-secondary">Cancel</a>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
