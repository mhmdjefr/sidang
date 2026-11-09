<?php
$values = $submition ?? [];

require_once __DIR__ . '/../layout/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">Form Submition</h4>
            </div>

            <div class="card-body">
                <form action="<?= $isEdit ? BASE_URL . '/submition/' . $id . '/update' : BASE_URL . '/submition/store' ?>" method="POST">

                    <div class="mb-3">
                        <label class="form-label">Nama Mahasiswa</label>
                        <input type="text" name="mahasiswa" class="form-control <?= isset($errors['mahasiswa']) ? 'is-invalid' : '' ?>"
                               value="<?= htmlspecialchars($values['mahasiswa'] ?? '') ?>">
                        <?php if (isset($errors['mahasiswa'])): ?>
                            <div class="invalid-feedback"><?= $errors['mahasiswa'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                               value="<?= htmlspecialchars($values['title'] ?? '') ?>">
                        <?php if (isset($errors['title'])): ?>
                            <div class="invalid-feedback"><?= $errors['title'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Background of Title</label>
                        <textarea name="background_of_title" class="form-control <?= isset($errors['background_of_title']) ? 'is-invalid' : '' ?>"><?= htmlspecialchars($values['background_of_title'] ?? '') ?></textarea>
                        <?php if (isset($errors['background_of_title'])): ?>
                            <div class="invalid-feedback"><?= $errors['background_of_title'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Lecturer</label>
                        <input type="text" name="lecturer" class="form-control <?= isset($errors['lecturer']) ? 'is-invalid' : '' ?>"
                               value="<?= htmlspecialchars($values['lecturer'] ?? '') ?>">
                        <?php if (isset($errors['lecturer'])): ?>
                            <div class="invalid-feedback"><?= $errors['lecturer'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Note</label>
                        <textarea name="note" class="form-control <?= isset($errors['note']) ? 'is-invalid' : '' ?>"><?= htmlspecialchars($values['note'] ?? '') ?></textarea>
                        <?php if (isset($errors['note'])): ?>
                            <div class="invalid-feedback"><?= $errors['note'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update' : 'Save' ?></button>
                        <a href="<?= BASE_URL ?>/submition" class="btn btn-secondary">Cancel</a>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
