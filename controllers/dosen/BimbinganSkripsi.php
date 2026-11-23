<?php

require_once __DIR__ . '/BimbinganProposal.php';

class BimbinganSkripsi extends BimbinganProposal
{
    protected function getPageConfig()
    {
        return [
            'title' => 'Bimbingan Skripsi',
            'label' => 'Skripsi',
            'route' => 'bimbingan-skripsi',
            'tahap' => 'skripsi',
            'review_key' => 'bimbingan_skripsi_reviews',
            'message_key' => 'bimbingan_skripsi_message',
            'list_view' => 'views/dosen/bimbinganProposal/index.php',
            'detail_view' => 'views/dosen/bimbinganProposal/detail.php',
        ];
    }

    protected function getStudents()
    {
        return [
            [
                'id' => 1,
                'nama' => 'Siti Rahmawati',
                'inisial' => 'SR',
                'nim' => '20210140089',
                'email' => 'siti.rahmawati@pnj.ac.id',
                'telepon' => '081298765432',
                'prodi_kelas' => 'TI - REGULER A',
                'prodi' => 'Teknik Informatika',
                'kelas' => 'Kelas A Reguler',
                'anggota' => ['Zaidan Alfarizi'],
                'judul' => 'Implementasi Arsitektur Microservices pada Sistem Layanan Kesehatan Berbasis Cloud',
                'subjudul' => 'Studi kasus: Sistem layanan kesehatan berbasis cloud',
                'status' => '7 Pertemuan Tersisa Untuk Memenuhi Syarat Sidang Skripsi',
                'status_type' => 'danger',
                'terverifikasi' => 1,
                'logbook' => [
                    [
                        'no' => 1, 'tanggal' => '12 Juli 2026', 'tanggal_pendek' => '12 Jul 2026',
                        'tanggal_jadwal' => 'Selasa, 24 Februari 2026',
                        'tempat' => 'Lab Jaringan Komputer PNJ', 'waktu' => '09:00 - 09:40 WIB',
                        'ruang' => 'Ruang AA-304 - Gedung AA',
                        'ringkasan' => 'Pembahasan hasil evaluasi model dan revisi bagan alir arsitektur sistem.',
                        'diskusi' => 'Membahas hasil evaluasi akurasi model pada data latih. Dosen menginstruksikan untuk menambahkan perbandingan metrik F1-Score serta penyesuaian parameter hyperparameter tuning. Revisi bagan alir arsitektur sistem pada Bab 3 Sub-bab 3.4.',
                        'rencana' => 'Membahas hasil evaluasi akurasi model pada data latih. Dosen menginstruksikan untuk menambahkan perbandingan metrik F1-Score serta penyesuaian parameter hyperparameter tuning. Revisi bagan alir arsitektur sistem pada Bab 3 Sub-bab 3.4.',
                        'status' => 'Menunggu Review',
                    ],
                    [
                        'no' => 2, 'tanggal' => '20 Juli 2026', 'tanggal_pendek' => '20 Jul 2026',
                        'tempat' => 'Ruang Dosen TIK', 'waktu' => '13:00 - 13:40 WIB',
                        'ruang' => 'Ruang Dosen TIK',
                        'ringkasan' => 'Review hasil pengujian dan penyesuaian dokumentasi implementasi.',
                        'diskusi' => 'Membahas hasil uji integrasi dan dokumentasi sistem. Beberapa hasil perlu disajikan dalam tabel perbandingan.',
                        'rencana' => 'Melengkapi tabel hasil pengujian dan memperbarui dokumentasi teknis.',
                        'status' => 'Menunggu Review',
                    ],
                    [
                        'no' => 3, 'tanggal' => '28 Juli 2026', 'tanggal_pendek' => '28 Jul 2026',
                        'tempat' => 'Lab Jaringan Komputer PNJ', 'waktu' => '10:00 - 10:40 WIB',
                        'ruang' => 'Ruang AA-304 - Gedung AA',
                        'ringkasan' => 'Review revisi hasil pengujian dan pembahasan draf bab hasil penelitian.',
                        'diskusi' => 'Meninjau hasil revisi pengujian dan kelengkapan analisis. Dosen meminta penjelasan hasil yang lebih terstruktur pada draf bab hasil.',
                        'rencana' => 'Menyelesaikan revisi bab hasil dan menyiapkan draf skripsi lengkap.',
                        'status' => 'Menunggu Review',
                    ],
                ],
            ],
            [
                'id' => 2,
                'nama' => 'Rian Wardana',
                'inisial' => 'RW',
                'nim' => '20210140077',
                'email' => 'rian.wardana@pnj.ac.id',
                'telepon' => '081234567890',
                'prodi_kelas' => 'TMD - REGULER A',
                'prodi' => 'Teknik Multimedia Digital',
                'kelas' => 'Kelas A Reguler',
                'anggota' => ['Bagas Prasetyo'],
                'judul' => 'Deteksi Objek Cacat Kemasan Produk Menggunakan YOLOv8 Berbasis Web Embedded',
                'subjudul' => '',
                'status' => '8 Pertemuan Tersisa Untuk Memenuhi Syarat Sidang Skripsi',
                'status_type' => 'danger',
                'terverifikasi' => 2,
                'logbook' => [
                    [
                        'no' => 1, 'tanggal' => '10 Juli 2026', 'tanggal_pendek' => '10 Jul 2026',
                        'tempat' => 'Ruang Dosen TIK', 'waktu' => '10:00 - 10:40 WIB',
                        'ruang' => 'Ruang Dosen TIK',
                        'ringkasan' => 'Pembahasan rancangan dataset dan persiapan implementasi model deteksi.',
                        'diskusi' => 'Meninjau pembagian dataset dan konfigurasi awal model YOLOv8.',
                        'rencana' => 'Menjalankan pelatihan model awal dan menyiapkan metrik evaluasi.',
                        'status' => 'Disetujui',
                    ],
                    [
                        'no' => 2, 'tanggal' => '17 Juli 2026', 'tanggal_pendek' => '17 Jul 2026',
                        'tempat' => 'Lab Jaringan Komputer PNJ', 'waktu' => '13:00 - 13:40 WIB',
                        'ruang' => 'Lab Jaringan Komputer PNJ',
                        'ringkasan' => 'Evaluasi performa model deteksi dan integrasi ke aplikasi web embedded.',
                        'diskusi' => 'Membahas hasil evaluasi model dan waktu inferensi. Dosen meminta penambahan perbandingan konfigurasi.',
                        'rencana' => 'Menguji beberapa konfigurasi model dan memperbaiki integrasi aplikasi.',
                        'status' => 'Menunggu Review',
                    ],
                ],
            ],
            [
                'id' => 3,
                'nama' => 'Dimas Pratama',
                'inisial' => 'DP',
                'nim' => '20210140065',
                'email' => 'dimas.pratama@pnj.ac.id',
                'telepon' => '081398765431',
                'prodi_kelas' => 'TMJ - REGULER A',
                'prodi' => 'Teknik Multimedia dan Jaringan',
                'kelas' => 'Kelas A Reguler',
                'anggota' => ['Kevin Sanjaya'],
                'judul' => 'Analisis Sentimen Ulasan Pengguna Aplikasi Mobile Banking Menggunakan IndoBERT',
                'subjudul' => '',
                'status' => '7 Pertemuan Tersisa Untuk Memenuhi Syarat Sidang Skripsi',
                'status_type' => 'danger',
                'terverifikasi' => 3,
                'logbook' => [
                    [
                        'no' => 1, 'tanggal' => '05 Juli 2026', 'tanggal_pendek' => '05 Jul 2026',
                        'tempat' => 'Ruang Dosen TIK', 'waktu' => '09:00 - 09:40 WIB',
                        'ruang' => 'Ruang Dosen TIK',
                        'ringkasan' => 'Pembahasan hasil pengumpulan data dan prapemrosesan teks ulasan.',
                        'diskusi' => 'Meninjau proses pembersihan data dan konsistensi label sentimen.',
                        'rencana' => 'Melanjutkan eksperimen dengan beberapa konfigurasi model.',
                        'status' => 'Disetujui',
                    ],
                    [
                        'no' => 2, 'tanggal' => '19 Juli 2026', 'tanggal_pendek' => '19 Jul 2026',
                        'tempat' => 'Lab Jaringan Komputer PNJ', 'waktu' => '10:00 - 10:40 WIB',
                        'ruang' => 'Lab Jaringan Komputer PNJ',
                        'ringkasan' => 'Review hasil eksperimen model IndoBERT dan analisis metrik klasifikasi.',
                        'diskusi' => 'Membahas precision, recall, dan F1-score setiap kelas serta kebutuhan analisis kesalahan klasifikasi.',
                        'rencana' => 'Melakukan analisis kesalahan dan menyiapkan visualisasi hasil eksperimen.',
                        'status' => 'Disetujui',
                    ],
                    [
                        'no' => 3, 'tanggal' => '28 Juli 2026', 'tanggal_pendek' => '28 Jul 2026',
                        'tempat' => 'Ruang Dosen TIK', 'waktu' => '13:00 - 13:40 WIB',
                        'ruang' => 'Ruang Dosen TIK',
                        'ringkasan' => 'Pembahasan draf hasil penelitian dan penyusunan kesimpulan.',
                        'diskusi' => 'Meninjau kesesuaian hasil penelitian dengan tujuan serta batasan penelitian.',
                        'rencana' => 'Merevisi draf hasil penelitian dan melengkapi kesimpulan.',
                        'status' => 'Menunggu Review',
                    ],
                ],
            ],
        ];
    }
}
