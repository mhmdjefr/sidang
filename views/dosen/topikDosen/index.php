<?php
$slug = $slug ?? 'dosen/topik-dosen';
$up = '../..';
$menuKey = 'dosen';
$proposals = $proposals ?? [];
$flash = $flash ?? null;
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div>
        <h3 class="mb-1 fw-bold">Usulan Topik Dosen</h3>
        <p class="small text-muted mb-0">Ajukan satu topik dengan satu atau beberapa alternatif judul untuk approval komite.</p>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="fw-semibold mb-3">Buat Usulan</h5>
            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>" id="form-usulan-topik" class="d-flex flex-column gap-3">
                <div>
                    <label class="form-label" for="nama_topik">Topik</label>
                    <input class="form-control" type="text" name="nama_topik" id="nama_topik" maxlength="120" required>
                </div>
                <div>
                    <label class="form-label">Alternatif Judul</label>
                    <div id="judul-list" class="d-flex flex-column gap-2">
                        <div class="input-group">
                            <input class="form-control" type="text" name="judul[]" maxlength="255" placeholder="Masukkan judul" required>
                            <button class="btn btn-outline-secondary" type="button" disabled aria-label="Judul wajib ada">-</button>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-outline-primary mt-2" type="button" id="tambah-judul">
                        <i class="bi bi-plus-lg"></i> Tambah judul
                    </button>
                </div>
                <div>
                    <button class="btn btn-primary" type="submit">Kirim untuk Approval</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="fw-semibold mb-3">Usulan Saya</h5>
            <?php if ($proposals === []): ?>
                <p class="text-muted mb-0">Belum ada usulan topik.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($proposals as $proposal): ?>
                        <?php
                        $topicStatus = $proposal['topik_status'];
                        $topicBadge = $topicStatus === 'disetujui' ? 'success' : ($topicStatus === 'ditolak' ? 'danger' : 'warning');
                        ?>
                        <section class="border rounded p-3">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <h6 class="fw-bold mb-0"><?= $e($proposal['nama_topik']) ?></h6>
                                <span class="badge text-bg-<?= $topicBadge ?>">Topik: <?= $e(ucfirst($topicStatus)) ?></span>
                            </div>
                            <ul class="mt-3 mb-0">
                                <?php foreach ($proposal['titles'] as $title): ?>
                                    <?php
                                    $titleStatus = $topicStatus === 'ditolak' ? 'Topik ditolak' : ucfirst($title['status']);
                                    $titleBadge = $topicStatus === 'ditolak'
                                        ? 'secondary'
                                        : ($title['status'] === 'disetujui'
                                        ? 'success'
                                        : ($title['status'] === 'ditolak' || $title['status'] === 'dihilangkan' ? 'secondary' : 'warning'));
                                    ?>
                                    <li class="mb-1">
                                        <?= $e($title['judul']) ?>
                                        <span class="badge text-bg-<?= $titleBadge ?>"><?= $e($titleStatus) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    (function () {
        var list = document.getElementById('judul-list');
        var addButton = document.getElementById('tambah-judul');
        addButton.addEventListener('click', function () {
            var group = document.createElement('div');
            group.className = 'input-group';
            group.innerHTML = '<input class="form-control" type="text" name="judul[]" maxlength="255" placeholder="Masukkan judul" required>' +
                '<button class="btn btn-outline-danger" type="button" aria-label="Hapus judul">-</button>';
            group.querySelector('button').addEventListener('click', function () {
                group.remove();
            });
            list.appendChild(group);
        });
    })();
</script>
<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
