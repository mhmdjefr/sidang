<?php

class MahasiswaBimbingan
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
        $search = trim($_GET['q'] ?? '');
        $sort   = $_GET['sort'] ?? '';

        // Data mahasiswa bimbingan sesuai mockup
        $semuaMahasiswa = [
            [
                'id'            => 1,
                'nama'          => 'Siti Rahmawati',
                'nim'           => '20210140089',
                'email'         => 'siti.rahmawati@pnj.ac.id',
                'telepon'       => '081298765432',
                'prodi_kelas'   => 'TI - REGULER A',
                'prodi'         => 'Teknik Informatika (TI)',
                'kelas'         => 'Kelas A Reguler',
                'judul_skripsi' => 'Implementasi Arsitektur Microservices pada Sistem Layanan Kesehatan Berbasis Cloud',
                'tahap'         => 'Bimbingan Proposal',
                'status_label'  => 'Proposal - 3 Pertemuan',
                'status_type'   => 'warning', // yellow badge
                'pertemuan'     => '3 Pertemuan Terlaksana',
                'syarat_status' => 'Memenuhi Syarat Seminar Proposal',
                'syarat_valid'  => true,
                'anggota'       => [
                    ['nomor' => 1, 'nama' => 'Zaidan Alfarizi', 'nim' => '2507411015'],
                    ['nomor' => 2, 'nama' => 'Aisyah Putri',    'nim' => '2507411022'],
                ],
            ],
            [
                'id'            => 2,
                'nama'          => 'Rian Wardana',
                'nim'           => '20210140077',
                'email'         => 'rian.wardana@pnj.ac.id',
                'telepon'       => '081234567890',
                'prodi_kelas'   => 'TMD - REGULER A',
                'prodi'         => 'Teknik Multimedia Digital (TMD)',
                'kelas'         => 'Kelas A Reguler',
                'judul_skripsi' => 'Deteksi Objek Cacat Kemasan Produk Menggunakan YOLOv8 Berbasis Web Embedded',
                'tahap'         => 'Bimbingan Proposal',
                'status_label'  => 'Proposal - 1 Pertemuan',
                'status_type'   => 'warning',
                'pertemuan'     => '1 Pertemuan Terlaksana',
                'syarat_status' => 'Belum Memenuhi Syarat Minimal Bimbingan (Min. 3 Sesi)',
                'syarat_valid'  => false,
                'anggota'       => [
                    ['nomor' => 1, 'nama' => 'Bagas Prasetyo', 'nim' => '2507411018'],
                    ['nomor' => 2, 'nama' => 'Dina Lestari',   'nim' => '2507411024'],
                ],
            ],
            [
                'id'            => 3,
                'nama'          => 'Dimas Pratama',
                'nim'           => '20210140065',
                'email'         => 'dimas.pratama@pnj.ac.id',
                'telepon'       => '081398765431',
                'prodi_kelas'   => 'TMJ - REGULER A',
                'prodi'         => 'Teknik Multimedia dan Jaringan (TMJ)',
                'kelas'         => 'Kelas A Reguler',
                'judul_skripsi' => 'Analisis Sentimen Ulasan Pengguna Aplikasi Mobile Banking Menggunakan IndoBERT',
                'tahap'         => 'Bimbingan Skripsi',
                'status_label'  => 'Skripsi - 2 Pertemuan',
                'status_type'   => 'primary', // blue badge
                'pertemuan'     => '2 Pertemuan Terlaksana',
                'syarat_status' => 'Memenuhi Syarat Bimbingan Draf Skripsi',
                'syarat_valid'  => true,
                'anggota'       => [
                    ['nomor' => 1, 'nama' => 'Kevin Sanjaya', 'nim' => '2507411030'],
                    ['nomor' => 2, 'nama' => 'Maya Indah',    'nim' => '2507411035'],
                ],
            ],
        ];

        // Filter search jika ada
        if ($search !== '') {
            $mahasiswaList = array_values(array_filter($semuaMahasiswa, function ($m) use ($search) {
                return stripos($m['nama'], $search) !== false ||
                       stripos($m['nim'], $search) !== false ||
                       stripos($m['judul_skripsi'], $search) !== false ||
                       stripos($m['prodi_kelas'], $search) !== false;
            }));
        } else {
            $mahasiswaList = $semuaMahasiswa;
        }

        $this->load->view('views/dosen/mahasiswaBimbingan/index.php', [
            'slug'           => 'dosen/mahasiswa-bimbingan',
            'mahasiswaList'  => $mahasiswaList,
            'search'         => $search,
            'sort'           => $sort,
            'totalMahasiswa' => 24, // sesuai mockup '1 - 3 dari 24 Mahasiswa'
            'currentPage'    => 1,
            'from'           => 1,
            'to'             => count($mahasiswaList),
        ]);
    }
}

