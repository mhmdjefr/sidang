<?php
$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$student = is_array($student ?? null) ? $student : [];
$detailModalId = $detailModalId ?? 'detailBimbinganSkripsi';
$studentName = $student['nama_mahasiswa'] ?? $student['mahasiswa'] ?? $student['nama'] ?? '-';
$studentNim = trim((string) ($student['nim'] ?? ''));
$programStudy = $student['program_studi'] ?? $student['prodi'] ?? $student['kode_prodi'] ?? '-';
$className = trim((string) ($student['kelas'] ?? ''));
$advisor = $student['nama_pembimbing'] ?? $student['pembimbing'] ?? $student['dosen'] ?? [];
if (is_array($advisor) && isset($advisor[0]) && is_array($advisor[0])) {
    $advisor = $advisor[0];
}
$advisorName = is_array($advisor) ? ($advisor['nama'] ?? '-') : ($advisor !== '' ? $advisor : '-');
$advisorNip = $student['nip_pembimbing'] ?? $student['pembimbing_nip'] ?? '';
if ($advisorNip === '' && is_array($advisor)) {
    $advisorNip = $advisor['nip'] ?? '';
}

$sessions = $student['logbook'] ?? $student['sesi_bimbingan'] ?? $student['sessions'] ?? [];
$sessions = is_array($sessions) ? $sessions : [];
$sessionTotal = $sessions
    ? count($sessions)
    : (int) ($student['total_logbook'] ?? $student['total_bimbingan'] ?? $student['jumlah_bimbingan'] ?? 0);
$minimumSessions = max(1, (int) ($minimalBimbingan ?? 10));
if (isset($statusForRow) && is_callable($statusForRow)) {
    [$statusLabel] = $statusForRow($student);
} else {
    $statusLabel = $sessionTotal >= $minimumSessions
        ? 'Tercapai'
        : (!empty($student['is_late']) ? 'Terlambat' : 'Berlangsung');
}
$statusBadgeClass = [
    'Tercapai' => 'badge-selesai',
    'Terlambat' => 'badge-nonaktif',
    'Berlangsung' => 'badge-terjadwal badge-keg',
][$statusLabel] ?? 'badge-berjalan';
?>

<div class="modal fade" id="<?= $escape($detailModalId) ?>" tabindex="-1"
     aria-labelledby="<?= $escape($detailModalId) ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header align-items-start border-bottom">
                <div class="border-start border-4 border-primary ps-2">
                    <h5 class="modal-title fw-bold text-primary" id="<?= $escape($detailModalId) ?>Label">
                        Detail Bimbingan Mahasiswa
                    </h5>
                    <p class="small text-secondary mb-0">Sistem SIDANG TIK PNJ &bull; Logbook &amp; Progress Bimbingan</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <section class="border rounded-3 p-3 mb-3" aria-label="Informasi mahasiswa">
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <small class="d-block text-primary mb-1">Nama Mahasiswa</small>
                            <div class="bg-light border rounded-3 px-2 py-2 small">
                                <?= $escape($studentName) ?><?= $studentNim !== '' ? ' (' . $escape($studentNim) . ')' : '' ?>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <small class="d-block text-primary mb-1">Program Studi &amp; Kelas</small>
                            <div class="bg-light border rounded-3 px-2 py-2 small">
                                <?= $escape($programStudy) ?><?= $className !== '' ? ' - ' . $escape($className) : '' ?>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <small class="d-block text-primary mb-1">Nama Pembimbing</small>
                            <div class="bg-light border rounded-3 px-2 py-2 small"><?= $escape($advisorName) ?></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <small class="d-block text-primary mb-1">NIP</small>
                            <div class="bg-light border rounded-3 px-2 py-2 small"><?= $escape($advisorNip !== '' ? $advisorNip : '-') ?></div>
                        </div>
                        <div class="col-12">
                            <small class="d-block text-primary mb-1">Status Bimbingan</small>
                            <span class="<?= $escape($statusBadgeClass) ?> rounded-pill">
                                <i class="bi bi-circle-fill" style="font-size: 0.45rem;" aria-hidden="true"></i>
                                <?= $escape($statusLabel) ?>
                            </span>
                        </div>
                    </div>
                </section>

                <section class="border rounded-3 p-3" aria-label="Riwayat sesi bimbingan">
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">
                        Riwayat Sesi Bimbingan (Total: <?= $sessionTotal ?> Sesi Tercatat)
                    </h6>

                    <?php if (!$sessions): ?>
                        <div class="text-secondary small py-3">Belum ada riwayat sesi bimbingan.</div>
                    <?php else: ?>
                        <?php foreach ($sessions as $sessionIndex => $session): ?>
                            <?php
                            $session = is_array($session) ? $session : [];
                            $sessionNumber = (int) ($session['no'] ?? $session['nomor'] ?? $sessionIndex + 1);
                            $sessionDate = $session['tanggal_pendek'] ?? $session['tanggal'] ?? $session['tanggal_jadwal'] ?? '-';
                            $sessionModalId = $session['modal_id'] ?? (
                                'detailLogbookSkripsi-'
                                . (int) ($student['mahasiswa_id'] ?? $student['id'] ?? 0)
                                . '-' . (int) ($session['logbook_id'] ?? $session['id'] ?? $sessionIndex)
                            );
                            if (!isset($session['tanggal_pendek']) && $sessionDate !== '-') {
                                $timestamp = strtotime((string) $sessionDate);
                                if ($timestamp !== false) {
                                    $months = [
                                        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                                        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
                                    ];
                                    $sessionDate = date('j', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);
                                }
                            }
                            $sessionNote = $session['ringkasan'] ?? $session['catatan'] ?? $session['materi_pembahasan'] ?? $session['diskusi'] ?? '';
                            ?>
                            <article class="border rounded-3 bg-light p-2 mb-2">
                                <div class="d-flex justify-content-between align-items-center gap-2 border-bottom pb-2 mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-primary rounded-circle"><?= $sessionNumber ?></span>
                                        <span class="small fw-semibold text-primary">Bimbingan Ke-<?= $sessionNumber ?></span>
                                    </div>
                                    <span class="border rounded-3 bg-white text-primary small px-2 py-1 text-nowrap">
                                        <i class="bi bi-calendar3 me-1" aria-hidden="true"></i><?= $escape($sessionDate) ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <p class="small mb-0">
                                        <span class="text-secondary">Catatan:</span>
                                        <?= $escape($sessionNote !== '' ? $sessionNote : 'Belum ada catatan sesi.') ?>
                                    </p>
                                    <button type="button" class="btn btn-sidang btn-sm text-nowrap js-logbook-modal"
                                            data-logbook-target="#<?= $escape($sessionModalId) ?>">
                                        Logbook <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </div>
</div>