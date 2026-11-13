<?php
/**
 * views/layout/menu.php
 *
 * Menu sidebar per role. Key array = awalan slug halaman:
 *   'komite', 'mahasiswa', 'dosen', 'dosen/pembimbing', 'dosen/penguji'
 * (header.php memilih key terpanjang yang cocok dengan $slug).
 *
 * Format item:
 *   ['label' => '...', 'icon' => 'bi-xxx', 'url' => 'path']                 -> menu tunggal
 *   ['label' => '...', 'icon' => 'bi-xxx', 'children' => [ ['label','url'] ]] -> grup
 * 'url' ditulis tanpa BASE_URL. Pakai '#' untuk halaman yang belum ada.
 * Item dengan url sama dengan key role = Dasbor (aktif hanya jika persis).
 */
return [

    // ------------------------------------------------------------ KOMITE
    'komite' => [
        ['label' => 'Dashboard', 'icon' => 'bi-grid', 'url' => 'komite'],

        ['label' => 'Manajemen Akun', 'icon' => 'bi-person-gear', 'children' => [
            ['label' => 'Manajemen Mahasiswa', 'url' => 'komite/mahasiswa'],
            ['label' => 'Manajemen Dosen',     'url' => 'komite/dosen'],
        ]],

        ['label' => 'Manajemen Role',     'icon' => 'bi-shield-check', 'url' => '#'],
        ['label' => 'Manajemen Kegiatan', 'icon' => 'bi-calendar3',    'url' => 'komite/kegiatan'],

        ['label' => 'Manajemen Skripsi', 'icon' => 'bi-mortarboard', 'children' => [
            ['label' => 'Pengajuan Proposal', 'url' => 'komite/pendaftaran-pembahasan'],
            ['label' => 'Skripsi',            'url' => '#'],
        ]],

        ['label' => 'Manajemen Bimbingan', 'icon' => 'bi-book', 'children' => [
            ['label' => 'Pembagian Bimbingan', 'url' => '#'],
            ['label' => 'Bimbingan Proposal',  'url' => '#'],
            ['label' => 'Bimbingan Skripsi',   'url' => '#'],
        ]],

        ['label' => 'Manajemen Seminar', 'icon' => 'bi-person-workspace', 'children' => [
            ['label' => 'Pengajuan Seminar',   'url' => '#'],
            ['label' => 'Penjadwalan Seminar', 'url' => '#'],
        ]],

        ['label' => 'Manajemen Sidang', 'icon' => 'bi-people', 'children' => [
            ['label' => 'Pengajuan Sidang',   'url' => '#'],
            ['label' => 'Penjadwalan Sidang', 'url' => '#'],
        ]],

        ['label' => 'Manajemen Nilai', 'icon' => 'bi-bar-chart', 'children' => [
            ['label' => 'Nilai Proposal', 'url' => '#'],
            ['label' => 'Nilai Skripsi',  'url' => '#'],
        ]],
    ],

    // --------------------------------------------------------- MAHASISWA
    'mahasiswa' => [
        ['label' => 'Dasbor',          'icon' => 'bi-grid',                'url' => 'mahasiswa'],
        ['label' => 'Jadwal',          'icon' => 'bi-calendar3',           'url' => 'mahasiswa/jadwal'],
        ['label' => 'Pengajuan Materi','icon' => 'bi-file-earmark-text',   'url' => 'mahasiswa/pengajuan-materi'],

        ['label' => 'Bimbingan', 'icon' => 'bi-book', 'children' => [
            ['label' => 'Bimbingan Proposal', 'url' => 'mahasiswa/bimbingan/bimbingan-proposal'],
            ['label' => 'Bimbingan Skripsi',  'url' => 'mahasiswa/bimbingan/bimbingan-skripsi'],
        ]],

        ['label' => 'Seminar Proposal', 'icon' => 'bi-card-checklist', 'children' => [
            ['label' => 'Rekap Hasil Proposal', 'url' => 'mahasiswa/seminar/rekap-hasil-proposal'],
            ['label' => 'Revisi Proposal',      'url' => 'mahasiswa/seminar/revisi-proposal'],
        ]],

        ['label' => 'Sidang Skripsi', 'icon' => 'bi-mortarboard', 'children' => [
            ['label' => 'Rekap Hasil Skripsi', 'url' => 'mahasiswa/sidang/rekap-hasil-skripsi'],
            ['label' => 'Revisi Skripsi',      'url' => 'mahasiswa/sidang/revisi-skripsi'],
        ]],
    ],

    // ------------------------------------------------------------- DOSEN
    // Halaman awal /dosen (sebelum memilih peran pembimbing / penguji)
    'dosen' => [
        ['label' => 'Dasbor',                'icon' => 'bi-grid',            'url' => 'dosen'],
        ['label' => 'Sebagai Pembimbing',    'icon' => 'bi-person-check',    'url' => 'dosen/pembimbing'],
        ['label' => 'Sebagai Penguji',       'icon' => 'bi-person-workspace','url' => 'dosen/penguji'],
    ],

    'dosen/pembimbing' => [
        ['label' => 'Dasbor',  'icon' => 'bi-grid',      'url' => 'dosen/pembimbing'],
        ['label' => 'Jadwal',  'icon' => 'bi-calendar3', 'url' => 'dosen/pembimbing/jadwal'],

        ['label' => 'Bimbingan', 'icon' => 'bi-book', 'children' => [
            ['label' => 'Mahasiswa Bimbingan', 'url' => 'dosen/pembimbing/bimbingan/mahasiswa-bimbingan'],
            ['label' => 'Bimbingan Proposal',  'url' => 'dosen/pembimbing/bimbingan/bimbingan-proposal'],
            ['label' => 'Bimbingan Skripsi',   'url' => 'dosen/pembimbing/bimbingan/bimbingan-skripsi'],
        ]],

        ['label' => 'Seminar Proposal', 'icon' => 'bi-card-checklist', 'children' => [
            ['label' => 'Pengajuan Seminar Proposal', 'url' => 'dosen/pembimbing/seminar/pengajuan-seminar-proposal'],
            ['label' => 'Revisi Proposal',            'url' => 'dosen/pembimbing/seminar/revisi-proposal'],
        ]],

        ['label' => 'Sidang Skripsi', 'icon' => 'bi-mortarboard', 'children' => [
            ['label' => 'Pengajuan Sidang Skripsi', 'url' => 'dosen/pembimbing/sidang/pengajuan-sidang-skripsi'],
            ['label' => 'Penilaian Skripsi',        'url' => 'dosen/pembimbing/sidang/penilaian-skripsi'],
            ['label' => 'Revisi Skripsi',           'url' => 'dosen/pembimbing/sidang/revisi-skripsi'],
        ]],

        ['label' => 'Rekap Hasil', 'icon' => 'bi-bar-chart', 'children' => [
            ['label' => 'Seminar Proposal', 'url' => 'dosen/pembimbing/rekap/seminar-proposal'],
            ['label' => 'Sidang Skripsi',   'url' => 'dosen/pembimbing/rekap/sidang-skripsi'],
        ]],
    ],

    'dosen/penguji' => [
        ['label' => 'Dasbor',  'icon' => 'bi-grid',      'url' => 'dosen/penguji'],
        ['label' => 'Jadwal',  'icon' => 'bi-calendar3', 'url' => 'dosen/penguji/jadwal'],

        ['label' => 'Seminar Proposal', 'icon' => 'bi-card-checklist', 'children' => [
            ['label' => 'Penilaian', 'url' => 'dosen/penguji/seminar/penilaian'],
            ['label' => 'Revisi',    'url' => 'dosen/penguji/seminar/revisi'],
        ]],

        ['label' => 'Sidang Skripsi', 'icon' => 'bi-mortarboard', 'children' => [
            ['label' => 'Penilaian', 'url' => 'dosen/penguji/sidang/penilaian'],
            ['label' => 'Revisi',    'url' => 'dosen/penguji/sidang/revisi'],
        ]],

        ['label' => 'Rekap Hasil', 'icon' => 'bi-bar-chart', 'children' => [
            ['label' => 'Seminar Proposal', 'url' => 'dosen/penguji/rekap/seminar-proposal'],
            ['label' => 'Skripsi',          'url' => 'dosen/penguji/rekap/skripsi'],
        ]],
    ],
];
