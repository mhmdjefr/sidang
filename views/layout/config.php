<?php
/**
 * views/layout/config.php
 * Pengaturan umum layout. Path logo relatif terhadap BASE_URL.
 */
return [
    'appName'      => 'SIDANG',
    'appTagline'   => 'Sistem Penilaian Sempro dan Skripsi',
    'logoApp'      => '/assets/img/logoTIK.png',
    'logoInstansi' => '/assets/img/logoPNJ.png',
    'instansi'     => 'Politeknik Negeri Jakarta',
    'tahunAjaran'  => '2025/2026',

    // tujuan ikon home di breadcrumb, per key menu (lihat menu.php)
    'home' => [
        'komite'    => 'komite',
        'mahasiswa' => 'mahasiswa',
        'dosen'     => 'dosen/dasbor-pembimbing',
    ],
];