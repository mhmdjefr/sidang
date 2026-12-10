<?php
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$formatAngka = static function ($val) {
    if ($val === null || $val === '') {
        return '-';
    }
    $num = (float) $val;
    if (abs($num - round($num)) < 0.005) {
        return (string) (int) round($num);
    }
    return rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
};

$header           = $rekap['header'] ?? [];
$kriteria         = $rekap['kriteria'] ?? [];
$hasAnyScore      = !empty($rekap['has_any_score']);
$nilaiTotal       = $rekap['nilai_total'] ?? 0;
$dewan            = $rekap['dewan'] ?? [];
$statusInfo       = $statusInfo ?? ['label' => '-', 'tone' => 'neutral'];
$tanggalFormatted = $tanggalFormatted ?? '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara Seminar Proposal - <?= $e($mahasiswa['nama'] ?? '') ?></title>
    <link rel="stylesheet" href="<?= $e(BASE_URL) ?>/assets/css/bootstrap.min.css">
    <style>
        body {
            background: #f1f5f9;
            color: #0f172a;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .ba-sheet {
            max-width: 820px;
            margin: 24px auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 36px 40px;
        }
        .ba-kop {
            border-bottom: 3px double #0f172a;
            padding-bottom: 14px;
            margin-bottom: 20px;
        }
        @media print {
            body { background: #ffffff; }
            .ba-sheet {
                margin: 0;
                border: none;
                border-radius: 0;
                padding: 0;
                max-width: 100%;
            }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="ba-sheet">
        <div class="d-flex justify-content-between align-items-center mb-3 no-print">
            <a href="<?= $e(BASE_URL . '/' . ($slug ?? 'mahasiswa/rekap-hasil-proposal')) ?>" class="btn btn-sm btn-outline-secondary">
                &larr; Kembali
            </a>
            <button type="button" onclick="window.print()" class="btn btn-sm text-white fw-semibold" style="background-color:#004684;">
                Cetak / Simpan PDF
            </button>
        </div>

        <div class="ba-kop d-flex align-items-center gap-3">
            <img src="<?= $e(BASE_URL) ?>/assets/img/logoPNJ.png" alt="Logo PNJ" style="width:64px;height:64px;object-fit:contain;">
            <div class="text-center flex-grow-1">
                <div class="fw-bold" style="font-size: 1rem;">POLITEKNIK NEGERI JAKARTA</div>
                <div class="fw-bold" style="font-size: 0.92rem;">JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER</div>
                <div class="text-muted" style="font-size: 0.78rem;">Jl. Prof. DR. G.A. Siwabessy, Kampus UI, Depok 16425</div>
            </div>
        </div>

        <div class="text-center mb-4">
            <h5 class="fw-bold mb-1 text-uppercase">Berita Acara Seminar Proposal Skripsi</h5>
            <div class="text-muted small">
                Tahun Akademik <?= $e(($header['tahun_ajaran'] ?? '-') . ' ' . ucfirst((string) ($header['semester'] ?? ''))) ?>
            </div>
        </div>

        <table class="table table-sm table-borderless mb-4" style="font-size: 0.9rem;">
            <tr>
                <td style="width: 180px;">Nama Mahasiswa</td>
                <td style="width: 16px;">:</td>
                <td class="fw-semibold"><?= $e($mahasiswa['nama'] ?? '-') ?></td>
            </tr>
            <tr>
                <td>NIM</td>
                <td>:</td>
                <td><?= $e($mahasiswa['nim'] ?? '-') ?></td>
            </tr>
            <tr>
                <td>Program Studi / Kelas</td>
                <td>:</td>
                <td><?= $e(($mahasiswa['program_studi'] ?? '-') . (!empty($mahasiswa['kelas']) ? ' / ' . $mahasiswa['kelas'] : '')) ?></td>
            </tr>
            <tr>
                <td>Judul Proposal</td>
                <td>:</td>
                <td class="fw-semibold"><?= $e($header['judul_proposal'] ?? '-') ?></td>
            </tr>
            <tr>
                <td>Tanggal &amp; Lokasi</td>
                <td>:</td>
                <td><?= $e($tanggalFormatted) ?><?= !empty($header['lokasi']) ? ' &mdash; ' . $e($header['lokasi']) : '' ?></td>
            </tr>
            <tr>
                <td>Status Keputusan</td>
                <td>:</td>
                <td class="fw-bold"><?= $e($statusInfo['label']) ?></td>
            </tr>
        </table>

        <table class="table table-bordered align-middle mb-3" style="font-size: 0.85rem;">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width:45px;">No</th>
                    <th>Kriteria</th>
                    <th>Indikator Penilaian</th>
                    <th class="text-center" style="width:75px;">Bobot</th>
                    <th class="text-center" style="width:75px;">Skor</th>
                    <th class="text-center" style="width:85px;">Nilai</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($kriteria as $row): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td class="fw-semibold"><?= $e($row['nama']) ?></td>
                        <td style="font-size:0.8rem;"><?= $row['deskripsi'] !== '' ? nl2br($e($row['deskripsi'])) : '-' ?></td>
                        <td class="text-center"><?= $e($formatAngka($row['bobot'])) ?></td>
                        <td class="text-center"><?= $e($formatAngka($row['skor'])) ?></td>
                        <td class="text-center fw-semibold"><?= $e($formatAngka($row['nilai'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-light">
                    <th colspan="5" class="text-end">NILAI TOTAL</th>
                    <th class="text-center"><?= $hasAnyScore ? $e($formatAngka($nilaiTotal)) : '-' ?></th>
                </tr>
            </tfoot>
        </table>

        <div class="text-end small text-muted mb-4">
            Depok, <?= $e($tanggalFormatted) ?>
        </div>

        <div class="row g-3 text-center" style="font-size: 0.82rem;">
            <?php foreach ($dewan as $d): ?>
                <div class="col-6 col-md-3">
                    <div class="border rounded p-2 h-100 d-flex flex-column justify-content-between">
                        <div class="text-muted mb-3"><?= $e($d['role']) ?></div>
                        <div>
                            <div class="small text-success fw-semibold mb-1">
                                <?= !empty($d['validated']) ? 'Tervalidasi Digital' : 'Menunggu Validasi' ?>
                            </div>
                            <div class="fw-bold"><?= $e($d['nama']) ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
