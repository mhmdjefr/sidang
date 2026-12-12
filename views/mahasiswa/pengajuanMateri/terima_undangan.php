<?php
$slug       = $slug ?? 'mahasiswa/pengajuan-materi';
$invitation = $invitation ?? [];
$dosenList  = $dosenList ?? [];
$sig        = $sig ?? '';
$flash      = $flash ?? null;

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Undangan Kelompok</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 620px;">
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-1" style="color: #004684;">Terima Undangan Kelompok Pendaftaran</h5>
            <p class="text-muted small mb-3">
                Untuk bergabung dalam kelompok ini, silakan isi <strong>sub judul</strong> serta <strong>3 pilihan dosen pembimbing</strong> Anda sendiri.
            </p>

            <?php if (!empty($flash['message'])): ?>
                <div class="alert alert-<?= $e($flash['type'] ?? 'danger') ?> small">
                    <?= $e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <div class="p-3 rounded-3 mb-3" style="background-color: #eef5fc; border-left: 4px solid #004684;">
                <div class="small text-muted">Topik / Judul Usulan Kelompok:</div>
                <div class="fw-bold text-dark">
                    <?= $e($invitation['judul_usulan'] ?: ($invitation['topik_nama'] ?: ($invitation['nama_kelompok'] ?? '-'))) ?>
                </div>
                <div class="small text-muted mt-1">
                    Diundang oleh: <strong><?= $e($invitation['ketua_nama'] ?? '-') ?></strong> (<?= $e($invitation['ketua_nim'] ?? '-') ?>)
                </div>
            </div>

            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/respon-undangan') ?>" id="formTerimaEmail">
                <input type="hidden" name="anggota_kelompok_id" value="<?= (int) ($invitation['id'] ?? 0) ?>">
                <input type="hidden" name="aksi" value="terima">
                <input type="hidden" name="sig" value="<?= $e($sig) ?>">

                <div class="mb-3">
                    <label class="form-label fw-semibold small" for="field-sub_judul">
                        Sub Judul Anda <span class="text-danger">*</span>
                    </label>
                    <input type="text" id="field-sub_judul" name="sub_judul" class="form-control"
                           maxlength="255" placeholder="Masukkan sub judul penelitian Anda..." required>
                </div>

                <?php for ($i = 1; $i <= 3; $i++): ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="field-dosen_<?= $i ?>">
                            Pilihan Dosen Pembimbing <?= $i ?> <span class="text-danger">*</span>
                        </label>
                        <select id="field-dosen_<?= $i ?>" name="dosen_<?= $i ?>" class="form-select js-dosen-pick" required>
                            <option value="">Pilih dosen pembimbing <?= $i ?>...</option>
                            <?php foreach ($dosenList as $d): ?>
                                <option value="<?= (int) $d['id'] ?>"><?= $e($d['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endfor; ?>

                <div class="text-danger small mb-3 d-none" id="dosenErrMsg">
                    Ketiga pilihan dosen pembimbing harus berbeda.
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= $e(BASE_URL . '/auth') ?>" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-success fw-semibold px-4">Konfirmasi &amp; Gabung</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    (function () {
        var selects = Array.from(document.querySelectorAll('.js-dosen-pick'));
        function syncDosenPick() {
            var chosen = selects.map(function (s) { return s.value; }).filter(Boolean);
            selects.forEach(function (select) {
                var current = select.value;
                Array.prototype.forEach.call(select.options, function (opt) {
                    if (!opt.value) return;
                    var used = opt.value !== current && chosen.indexOf(opt.value) !== -1;
                    opt.hidden = used;
                    opt.disabled = used;
                });
            });
        }
        selects.forEach(function (s) { s.addEventListener('change', syncDosenPick); });
        syncDosenPick();

        document.getElementById('formTerimaEmail').addEventListener('submit', function (e) {
            var vals = selects.map(function (s) { return s.value; }).filter(Boolean);
            var err = document.getElementById('dosenErrMsg');
            if (vals.length === 3 && new Set(vals).size < 3) {
                e.preventDefault();
                err.classList.remove('d-none');
            } else {
                err.classList.add('d-none');
            }
        });
    })();
</script>
</body>
</html>
