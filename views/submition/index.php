<?php require_once __DIR__ . '/../layout/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Submition</h4>
    <a href="<?= BASE_URL ?>/submition/create" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Add Submition
    </a>
</div>

<?php if (empty($submition)): ?>
    <div class="card text-center p-5">
        <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
        <p class="mt-3 mb-3 text-muted">No submition found yet.</p>
        <a href="<?= BASE_URL ?>/submition/create" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Add Submition
        </a>
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>mahasiswa</th>
                        <th>Title</th>
                        <th>Background of Title</th>
                        <th>Lecturer</th>
                        <th>Note</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submition as $row): ?>
                    <tr>
                        <td><span class="badge bg-light text-dark font-monospace fw-normal"><?= substr($row['id'], 0, 8) ?></span></td>
                        <td class="fw-semibold"><?= htmlspecialchars($row['mahasiswa']) ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($row['title']) ?></td>
                        <td class="text-muted"><?= htmlspecialchars($row['background_of_title']) ?></td>
                        <td class="text-muted"><?= htmlspecialchars($row['lecturer']) ?></td>
                        <td class="text-muted"><?= htmlspecialchars($row['note']) ?></td>
                        <td class="text-end">
                            <a href="<?= BASE_URL ?>/submition/<?= $row['id'] ?>/edit" class="btn btn-outline-warning btn-sm">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="<?= BASE_URL ?>/submition/<?= $row['id'] ?>/delete" method="POST" class="d-inline"
                                  onsubmit="return confirm('Are you sure?')">
                                <button type="submit" class="btn btn-outline-danger btn-sm">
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
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
