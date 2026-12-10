<?php
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$formatSkor = static function ($val) {
    if ($val === null || $val === '') {
        return '-';
    }
    return number_format((float) $val, 1, '.', '');
};

$header           = $rekap['header'] ?? [];
$np               = $rekap['nilai_penguji'] ?? [];
$nb               = $rekap['nilai_pembimbing'] ?? null;
$ns               = $rekap['nilai_akhir'] ?? null;
$grade            = $rekap['grade'] ?? ['angka_mutu' => '-', 'huruf_mutu' => '-', 'predikat' => '-'];
$dewan            = $rekap['dewan'] ?? [];
$statusInfo       = $statusInfo ?? ['label' => '-', 'tone' => 'neutral'];
$tanggalFormatted = $tanggalFormatted ?? '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara Sidang Skripsi - <?= $e($mahasiswa['nama'] ?? '') ?></title>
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
            <a href="<?= $e(BASE_URL . '/' . ($slug ?? 'mahasiswa/rekap-hasil-skripsi')) ?>" class="btn btn-sm btn-outline-secondary">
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
            <h5 class="fw-bold mb-1 text-uppercase">Berita Acara Sidang Skripsi</h5>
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
                <td>Judul Skripsi</td>
                <td>:</td>
                <td class="fw-semibold"><?= $e($header['judul_skripsi'] ?? '-') ?></td>
            </tr>
            <tr>
                <td>Tanggal &amp; Lokasi</td>
                <td>:</td>
                <td><?= $e($tanggalFormatted) ?><?= !empty($header['lokasi']) ? ' &mdash; ' . $e($header['lokasi']) : '' ?></td>
            </tr>
            <tr>
                <td>Status Kelulusan</td>
                <td>:</td>
                <td class="fw-bold"><?= $e($statusInfo['label']) ?></td>
            </tr>
        </table>

        <table class="table table-bordered text-center align-middle mb-4" style="font-size: 0.85rem;">
            <thead class="table-light">
                <tr>
                    <th colspan="4">Nilai Penguji</th>
                    <th>Nilai Pembimbing</th>
                    <th>Nilai Akhir (NS)</th>
                    <th>Huruf Mutu</th>
                </tr>
                <tr>
                    <th>Penguji 1</th>
                    <th>Penguji 2</th>
                    <th>Penguji 3</th>
                    <th>NRP</th>
                    <th>NB</th>
                    <th>Angka Mutu: <?= $e($grade['angka_mutu']) ?></th>
                    <th><?= $e($grade['predikat']) ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold"><?= $e($formatSkor($np['penguji_1'] ?? null)) ?></td>
                    <td class="fw-semibold"><?= $e($formatSkor($np['penguji_2'] ?? null)) ?></td>
                    <td class="fw-semibold"><?= $e($formatSkor($np['penguji_3'] ?? null)) ?></td>
                    <td class="fw-bold"><?= $e($formatSkor($np['nrp'] ?? null)) ?></td>
                    <td class="fw-bold"><?= $e($formatSkor($nb)) ?></td>
                    <td class="fw-bold"><?= $e($formatSkor($ns)) ?></td>
                    <td class="fw-bold"><?= $e($grade['huruf_mutu']) ?></td>
                </tr>
            </tbody>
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
