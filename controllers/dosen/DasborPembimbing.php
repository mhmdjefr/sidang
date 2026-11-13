<?php

class DasborPembimbing
{
    private $load;
    private $db;

    public function __construct()
    {
        $this->load = new Loader();

        global $conn;
        $this->db = $conn;

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function index()
    {
        // Default data sesuai mockup contoh gambar
        $stats = [
            'mahasiswa_bimbingan' => 15,
            'lulus_skripsi'       => 0,
            'menunggu_log'        => 7,
            'jadwal_minggu_ini'   => '3 Sesi',
        ];

        $progres = [
            [
                'title'       => 'Pengajuan Topik',
                'percentage'  => 100,
                'bar_color'   => '#00A6A6',
                'text_color'  => '#059669',
                'description' => '15 dari 15 topik telah disetujui admin',
            ],
            [
                'title'       => 'Seminar Proposal',
                'percentage'  => 53,
                'bar_color'   => '#00A6A6',
                'text_color'  => '#00A6A6',
                'description' => '8 Mahasiswa telah menyelesaikan sempro',
            ],
            [
                'title'       => 'Bimbingan dan Draf',
                'percentage'  => 40,
                'bar_color'   => '#00A6A6',
                'text_color'  => '#00A6A6',
                'description' => '6 mahasiswa aktif pengerjaan draf bab 4-5',
            ],
            [
                'title'       => 'Siap Sidang Skripsi',
                'percentage'  => 7,
                'bar_color'   => '#00A6A6',
                'text_color'  => '#00A6A6',
                'description' => '1 mahasiswa berkas dan dokumen lengkap',
            ],
        ];

        $mahasiswaList = [
            [
                'nama'            => 'Ahmad Rizky',
                'nim'             => '2207421001',
                'prodi_kelas'     => 'TI - REGULER A',
                'total_bimbingan' => '10 Terlaksana',
            ],
            [
                'nama'            => 'Bintang Putra',
                'nim'             => '2207421002',
                'prodi_kelas'     => 'TMD - REGULER A',
                'total_bimbingan' => '13 Terlaksana',
            ],
            [
                'nama'            => 'Rafid Ismail',
                'nim'             => '2207421003',
                'prodi_kelas'     => 'TMJ - REGULER A',
                'total_bimbingan' => '11 Terlaksana',
            ],
        ];

        $this->load->view('views/dosen/dasborPembimbing/index.php', [
            'stats'          => $stats,
            'progres'        => $progres,
            'mahasiswaList'  => $mahasiswaList,
            'totalMahasiswa' => 15,
            'currentPage'    => 1,
            'from'           => 1,
            'to'             => 3,
            'tahunAjaran'    => 'Tahun Ajaran: 2026/2027 — Semester Ganjil',
            'siklusTahun'    => '2025/2026',
        ]);
    }
}
