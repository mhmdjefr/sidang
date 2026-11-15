<?php
/**
 * views/layout/menu.php
 *
 * Menu sidebar per role. Key array bebas (bukan awalan URL): 'komite', 'mahasiswa', 'dosen'.
 * Dosen = satu sidebar untuk peran pembimbing DAN penguji.
 *
 * Format item:
 *   ['label' => '...', 'icon' => 'bi-xxx', 'url' => 'path']                  -> menu tunggal
 *   ['label' => '...', 'icon' => 'bi-xxx', 'children' => [ ['label','url'] ]]  -> grup
 *
 *   - 'url' tanpa BASE_URL; pakai '#' untuk halaman yang belum ada.
 *   - 'exact' => true : aktif hanya jika URL persis (untuk Dasbor yang urlnya awalan URL
 *                       lain, mis. 'komite').
 *   - Tujuan ikon home di breadcrumb diatur di config.php ('home' => [key menu => url]).
 *   - Menu yang dipakai halaman ditentukan dari URL-nya (header.php mencari menu yang
 *     memuat url tsb). Halaman yang tidak ada di menu: isi $menuKey di view.
 *
 * Dosen: semua controller ada di satu folder (controllers/dosen/), jadi nama halaman
 * diberi akhiran -pembimbing / -penguji agar unik. Label yang kembar antar peran diberi
 * keterangan (Pembimbing) / (Penguji).
 */
return [

    // ------------------------------------------------------------ KOMITE
    'komite' => [
        ['label' => 'Dasbor', 'icon' => 'bi-grid', 'url' => 'komite', 'exact' => true],

        ['label' => 'Manajemen Akun', 'icon' => 'bi-person-gear', 'children' => [
            ['label' => 'Manajemen Mahasiswa', 'url' => 'komite/mahasiswa'],
            ['label' => 'Manajemen Dosen',     'url' => 'komite/dosen'],
        ]],

        ['label' => 'Manajemen Role',     'icon' => 'bi-shield-check', 'url' => 'komite/role'],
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
            ['label' => 'Pengajuan Sidang',   'url' => 'komite/pengajuan-sidang'],
            ['label' => 'Penjadwalan Sidang', 'url' => 'komite/sidang'],
        ]],

        ['label' => 'Manajemen Nilai', 'icon' => 'bi-bar-chart', 'children' => [
            ['label' => 'Nilai Proposal', 'url' => '#'],
            ['label' => 'Nilai Skripsi',  'url' => '#'],
        ]],
    ],

    // --------------------------------------------------------- MAHASISWA
    'mahasiswa' => [
        ['label' => 'Dasbor',           'icon' => 'bi-grid',              'url' => 'mahasiswa', 'exact' => true],
        ['label' => 'Jadwal',           'icon' => 'bi-calendar3',         '#' => 'mahasiswa/jadwal'],
        ['label' => 'Pengajuan Materi', 'icon' => 'bi-file-earmark-text', '#' => 'mahasiswa/pengajuan-materi'],

        ['label' => 'Bimbingan', 'icon' => 'bi-book', 'children' => [
            ['label' => 'Bimbingan Proposal', '#' => 'mahasiswa/bimbingan/bimbingan-proposal'],
            ['label' => 'Bimbingan Skripsi',  '#' => 'mahasiswa/bimbingan/bimbingan-skripsi'],
        ]],

        ['label' => 'Seminar Proposal', 'icon' => 'bi-card-checklist', 'children' => [
            ['label' => 'Rekap Hasil Proposal', '#' => 'mahasiswa/seminar/rekap-hasil-proposal'],
            ['label' => 'Revisi Proposal',      '#' => 'mahasiswa/seminar/revisi-proposal'],
        ]],

        ['label' => 'Sidang Skripsi', 'icon' => 'bi-mortarboard', 'children' => [
            ['label' => 'Rekap Hasil Skripsi', '#' => 'mahasiswa/sidang/rekap-hasil-skripsi'],
            ['label' => 'Revisi Skripsi',      '#' => 'mahasiswa/sidang/revisi-skripsi'],
        ]],
    ],

    // ------------------------------------------------------------- DOSEN
    // Satu sidebar untuk pembimbing + penguji. Halaman /dosen (Dasbor.php) tidak ada di
    // sidebar; hanya meneruskan ke dasbor pembimbing.
    'dosen' => [
        ['label' => 'Dasbor Pembimbing', 'icon' => 'bi-grid',      'url' => 'dosen/dasbor-pembimbing', 'exact' => true],
        ['label' => 'Dasbor Penguji',    'icon' => 'bi-grid',      'url' => 'dosen/dasbor-penguji',    'exact' => true],

        ['label' => 'Jadwal Pembimbing', 'icon' => 'bi-calendar3', 'url' => 'dosen/jadwal-pembimbing'],
        ['label' => 'Jadwal Penguji',    'icon' => 'bi-calendar3', 'url' => 'dosen/jadwal-penguji'],

        ['label' => 'Bimbingan', 'icon' => 'bi-book', 'children' => [
            ['label' => 'Mahasiswa Bimbingan', 'url' => 'dosen/mahasiswa-bimbingan'],
            ['label' => 'Bimbingan Proposal',  'url' => 'dosen/bimbingan-proposal'],
            ['label' => 'Bimbingan Skripsi',   'url' => 'dosen/bimbingan-skripsi'],
        ]],

        ['label' => 'Seminar Proposal', 'icon' => 'bi-card-checklist', 'children' => [
            ['label' => 'Pengajuan Seminar Proposal',  'url' => 'dosen/pengajuan-seminar-proposal'],
            ['label' => 'Penilaian Proposal',          'url' => '#'],
            ['label' => 'Revisi Proposal (Pembimbing)', 'url' => '#'],
            ['label' => 'Revisi Proposal (Penguji)',    'url' => '#'],
        ]],

        ['label' => 'Sidang Skripsi', 'icon' => 'bi-mortarboard', 'children' => [
            ['label' => 'Pengajuan Sidang Skripsi',     'url' => '#'],
            ['label' => 'Penilaian Skripsi (Pembimbing)', 'url' => '#'],
            ['label' => 'Penilaian Skripsi (Penguji)',    'url' => '#'],
            ['label' => 'Revisi Skripsi (Pembimbing)',    'url' => '#'],
            ['label' => 'Revisi Skripsi (Penguji)',       'url' => '#'],
        ]],

        ['label' => 'Rekap Hasil', 'icon' => 'bi-bar-chart', 'children' => [
            ['label' => 'Seminar Proposal', 'url' => '#'],
            ['label' => 'Sidang Skripsi',   'url' => '#'],
        ]],
    ],
];