<?php
// htmlspecialchars: supaya teks dari database tidak bisa disisipi kode HTML/JS
$e = function ($v) { return htmlspecialchars((string) $v); };

require_once __DIR__ . '/../../layout/header.php';
?>

<h4 class="mb-3"><?= $e($judul) ?></h4>

<?php if (empty($rows)): ?>
    <div class="card text-center p-5 text-muted">Belum ada data.</div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <?php /* STARTER: menampilkan SEMUA kolom apa adanya. Ganti dengan kolom pilihan kalian. */ ?>
                        <?php foreach (array_keys($rows[0]) as $col): ?>
                            <th><?= $e($col) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($row as $value): ?>
                            <td><?= $e($value) ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
