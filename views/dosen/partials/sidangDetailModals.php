<?php
$sidangModalEvents = $sidangModalEvents ?? [];
$escapeSidang = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$sidangDateLabel = static function ($value) {
    $date = new DateTimeImmutable($value);
    $weekdays = [
        1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
        5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
    ];
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    return $weekdays[(int) $date->format('N')] . ', '
        . $date->format('j') . ' '
        . $months[(int) $date->format('n')] . ' '
        . $date->format('Y');
};
$sidangStatusBadgeClass = static function ($status) {
    switch (strtolower(trim((string) $status))) {
        case 'terjadwal':
            return 'badge-terjadwal';
        case 'berlangsung':
            return 'badge-berlangsung';
        case 'selesai':
            return 'badge-selesai';
        case 'diterima':
        case 'disetujui':
            return 'badge-aktif';
        case 'dijadwalkan':
            return 'badge-terjadwal';
        case 'dibatalkan':
            return 'badge-nonaktif';
        default:
            return 'badge-berjalan';
    }
};
?>

<style>
    .jp-modal { font-family:inherit; }
    .jp-modal .modal-dialog { max-width:min(828px,calc(100vw - 1rem)); }
    .jp-modal .modal-content { background:#fff;border:1px solid var(--color-border,#E2E8F0);border-radius:12px;box-shadow:0 18px 48px rgba(15,23,42,.2);overflow:hidden; }
    .jp-modal .modal-header { align-items:flex-start;background:#fff;border:0;border-bottom:1px solid var(--color-border,#E2E8F0);color:var(--color-text,#1E293B);padding:14px 18px; }
    .jp-modal .modal-footer { background:#fff;border:0;border-top:1px solid var(--color-border,#E2E8F0); }
    .jp-modal .modal-title { color:var(--color-text,#1E293B);font-size:16px;font-weight:700; }
    .jp-modal .modal-header .text-muted { color:var(--color-text-desc,#64748B)!important; }
    .jp-modal .btn-close { filter:none; }
    .jp-modal .modal-body { background:#fff;border-radius:0;color:var(--color-text,#1E293B);max-height:80vh;overflow-y:auto;padding:14px 18px; }
    .jp-modal .btn { border-radius:8px; }
    .jp-detail-section { background:#fff;border:1px solid var(--color-border,#E2E8F0);border-radius:8px;margin-bottom:12px;padding:14px; }
    .jp-detail-section:last-child { margin-bottom:0; }
    .jp-detail-section h3 { color:var(--primary,#004684);font-size:12px;font-weight:700;margin:0 0 10px; }
    .jp-detail-grid { display:grid;gap:12px;grid-template-columns:repeat(2,minmax(0,1fr)); }
    .jp-detail-field label { color:var(--color-text-desc,#64748B);display:block;font-size:12px;margin-bottom:4px; }
    .jp-detail-field div { background:var(--bg-input,#F8FAFC);border:1px solid var(--color-border,#E2E8F0);border-radius:8px;color:var(--color-text,#1E293B);font-size:14px;line-height:1.45;min-height:36px;overflow-wrap:anywhere;padding:8px 12px; }
    .jp-person-group-title { color:var(--color-text-desc,#64748B);font-size:10px;font-weight:700;letter-spacing:.04em;margin:12px 0 8px; }
    .jp-person { align-items:center;background:var(--bg-input,#F8FAFC);border:1px solid var(--color-border,#E2E8F0);border-radius:8px;display:flex;gap:10px;margin-bottom:8px;padding:10px 14px; }
    .jp-person-self { background:#EAF3FD;border-color:#D7E8F8; }
    .jp-person:last-child { margin-bottom:0; }
    .jp-person-initial { align-items:center;background:var(--primary,#004684);border-radius:8px;color:#fff;display:inline-flex;flex:0 0 28px;font-size:12px;height:28px;justify-content:center; }
    .jp-person-name { color:var(--color-text,#1E293B);font-size:14px;font-weight:600; }
    .jp-person-meta { color:var(--color-text-desc,#64748B);font-size:12px;margin-top:2px; }
    .jp-you-badge { background:var(--primary,#004684);border-radius:4px;color:#fff;font-size:9px;font-weight:700;padding:3px 6px; }
    @media (max-width: 650px) {
        .jp-detail-grid { grid-template-columns:1fr; }
    }
</style>

<?php foreach ($sidangModalEvents as $event): ?>
    <div class="modal fade jp-modal" id="sidangDetail<?= $escapeSidang($event['id']) ?>" tabindex="-1" aria-labelledby="sidangDetailLabel<?= $escapeSidang($event['id']) ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title" id="sidangDetailLabel<?= $escapeSidang($event['id']) ?>"><?= $escapeSidang($event['jenis_label']) ?></h2>
                        <div class="text-muted small mt-1"><?= $escapeSidang($sidangDateLabel($event['tanggal'])) ?> · <?= $escapeSidang($event['jam_mulai']) ?>–<?= $escapeSidang($event['jam_selesai']) ?></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <section class="jp-detail-section">
                        <h3>INFORMASI SIDANG</h3>
                        <div class="jp-detail-grid">
                            <div class="jp-detail-field"><label>Peran Anda</label><div><?= $escapeSidang($event['peran_label']) ?></div></div>
                            <div class="jp-detail-field"><label>Status</label><div><span class="badge rounded-pill fw-semibold <?= $escapeSidang($sidangStatusBadgeClass($event['status'])) ?>"><?= $escapeSidang($event['status_label']) ?></span></div></div>
                            <div class="jp-detail-field"><label>Lokasi</label><div><?= $escapeSidang($event['lokasi'] ?: 'Lokasi belum ditentukan') ?></div></div>
                            <div class="jp-detail-field"><label>Judul</label><div><?= $escapeSidang($event['judul'] ?: 'Judul belum tersedia') ?></div></div>
                            <?php if (($event['sub_judul'] ?? '') !== ''): ?>
                                <div class="jp-detail-field" style="grid-column:1/-1;"><label>Subjudul</label><div><?= $escapeSidang($event['sub_judul']) ?></div></div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="jp-detail-section">
                        <h3>PESERTA SIDANG</h3>
                        <?php if (!$event['peserta']): ?>
                            <div class="text-muted small">Data peserta belum tersedia.</div>
                        <?php else: ?>
                            <?php foreach ($event['peserta'] as $participant): ?>
                                <?php
                                $participantParts = preg_split('/\s+/', trim((string) $participant['nama']));
                                $initials = implode('', array_map(
                                    static fn($part) => mb_substr($part, 0, 1),
                                    array_slice($participantParts, 0, 2)
                                ));
                                ?>
                                <div class="jp-person">
                                    <span class="jp-person-initial"><?= $escapeSidang(mb_strtoupper($initials)) ?></span>
                                    <div>
                                        <div class="jp-person-name"><?= $escapeSidang($participant['nama']) ?></div>
                                        <div class="jp-person-meta">
                                            NIM <?= $escapeSidang($participant['nim']) ?> · <?= $escapeSidang($participant['program_studi']) ?> · <?= $escapeSidang($participant['kelas'] ?: 'Kelas belum tersedia') ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>

                    <section class="jp-detail-section">
                        <h3>DEWAN PENGUJI &amp; PEMBIMBING</h3>
                        <?php if (!$event['dewan_penguji']): ?>
                            <div class="text-muted small">Data dewan penguji belum tersedia.</div>
                        <?php else: ?>
                            <?php
                            $panel = array_values(array_filter(
                                $event['dewan_penguji'],
                                static fn($person) => $person['peran'] !== 'Pembimbing'
                            ));
                            $advisors = array_values(array_filter(
                                $event['dewan_penguji'],
                                static fn($person) => $person['peran'] === 'Pembimbing'
                            ));
                            ?>
                            <h4 class="jp-person-group-title">DEWAN PENGUJI</h4>
                            <?php if (!$panel): ?>
                                <div class="text-muted small">Data dewan penguji belum tersedia.</div>
                            <?php endif; ?>
                            <?php foreach ($panel as $person): ?>
                                <div class="jp-person <?= !empty($person['is_self']) ? 'jp-person-self' : '' ?>">
                                    <span class="jp-person-initial"><?= $escapeSidang(mb_strtoupper(mb_substr($person['nama'], 0, 1))) ?></span>
                                    <div>
                                        <div class="jp-person-name"><?= $escapeSidang($person['nama']) ?></div>
                                        <div class="jp-person-meta"><?= $escapeSidang($person['peran']) ?></div>
                                    </div>
                                    <?php if (!empty($person['is_self'])): ?><span class="jp-you-badge">Anda</span><?php endif; ?>
                                </div>
                            <?php endforeach; ?>

                            <h4 class="jp-person-group-title">PEMBIMBING</h4>
                            <?php if (!$advisors): ?>
                                <div class="text-muted small">Data pembimbing belum tersedia.</div>
                            <?php endif; ?>
                            <?php foreach ($advisors as $person): ?>
                                <div class="jp-person <?= !empty($person['is_self']) ? 'jp-person-self' : '' ?>">
                                    <span class="jp-person-initial"><?= $escapeSidang(mb_strtoupper(mb_substr($person['nama'], 0, 1))) ?></span>
                                    <div>
                                        <div class="jp-person-name"><?= $escapeSidang($person['nama']) ?></div>
                                        <div class="jp-person-meta"><?= $escapeSidang($person['peran']) ?></div>
                                    </div>
                                    <?php if (!empty($person['is_self'])): ?><span class="jp-you-badge">Anda</span><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
