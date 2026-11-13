<?php

class PengajuanSeminar
{
    private $load;

    public function __construct()
    {
        $this->load = new Loader();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function index()
    {
        $students = $this->getApplications();
        $search = trim($_GET['q'] ?? '');
        $sort = $_GET['sort'] ?? '';

        foreach ($students as &$student) {
            $student['review'] = $_SESSION['pengajuan_seminar_reviews'][$student['id']] ?? null;
        }
        unset($student);

        if ($search !== '') {
            $students = array_values(array_filter($students, fn($student) =>
                stripos($student['nama'], $search) !== false ||
                stripos($student['nim'], $search) !== false ||
                stripos($student['judul'], $search) !== false
            ));
        }

        if ($sort === 'nama') {
            usort($students, fn($a, $b) => strcasecmp($a['nama'], $b['nama']));
        } elseif ($sort === 'bimbingan') {
            usort($students, fn($a, $b) => $b['total_bimbingan'] <=> $a['total_bimbingan']);
        }

        $this->load->view('views/dosen/pengajuanSeminar/index.php', [
            'slug' => 'dosen/pengajuan-seminar-proposal',
            'dataList' => $students,
            'search' => $search,
            'sort' => $sort,
            'message' => $_SESSION['pengajuan_seminar_message'] ?? null,
            'totalMahasiswa' => 24,
            'from' => count($students) > 0 ? 1 : 0,
            'to' => count($students),
        ]);
        unset($_SESSION['pengajuan_seminar_message']);
    }

    public function accept($id)
    {
        $this->review($id, 'Diterima');
    }

    public function reject($id)
    {
        $this->review($id, 'Ditolak');
    }

    private function review($id, $status)
    {
        $application = $this->findApplication($id);
        if ($application === null) {
            http_response_code(404);
            echo '404 - Pengajuan tidak ditemukan';
            return;
        }

        $_SESSION['pengajuan_seminar_reviews'][$application['id']] = $status;
        $_SESSION['pengajuan_seminar_message'] = 'Pengajuan seminar proposal ' . strtolower($status) . '.';

        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '' && strpos($referer, BASE_URL) !== false) {
            header('Location: ' . $referer);
        } else {
            header('Location: ' . BASE_URL . '/dosen/pengajuan-seminar-proposal');
        }
        exit;
    }

    private function findApplication($id)
    {
        foreach ($this->getApplications() as $application) {
            if ((string) $application['id'] === (string) $id) {
                return $application;
            }
        }

        return null;
    }

    private function getApplications()
    {
        return [
            [
                'id' => 1,
                'nama' => 'Siti Rahmawati',
                'nim' => '20210140089',
                'prodi_kelas' => 'TI - REGULER A',
                'total_bimbingan' => 3,
                'nama_lengkap' => 'Siti Rahmawati',
                'prodi' => 'Teknik Informatika (TI)',
                'kelas' => 'Kelas A Reguler',
                'judul' => 'Implementasi Arsitektur Microservices pada Sistem Layanan Kesehatan Berbasis Cloud',
                'subjudul' => 'Studi Kasus Layanan Kesehatan Berbasis Cloud',
                'abstrak' => 'Penelitian ini membahas perancangan dan implementasi sistem layanan kesehatan berbasis cloud dengan arsitektur microservices. Sistem dirancang agar layanan dapat dikembangkan, diuji, dan diskalakan secara terpisah.',
                'studi_kasus' => 'Sistem layanan kesehatan pada fasilitas kesehatan di wilayah Depok.',
            ],
            [
                'id' => 2,
                'nama' => 'Rian Wardana',
                'nim' => '20210140077',
                'prodi_kelas' => 'TMD - REGULER A',
                'total_bimbingan' => 4,
                'nama_lengkap' => 'Rian Wardana',
                'prodi' => 'Teknik Multimedia Digital (TMD)',
                'kelas' => 'Kelas A Reguler',
                'judul' => 'Deteksi Objek Cacat Kemasan Produk Menggunakan YOLOv8 Berbasis Web Embedded',
                'subjudul' => 'Deteksi cacat kemasan produk pada lini produksi',
                'abstrak' => 'Penelitian ini mengembangkan sistem deteksi objek untuk mengidentifikasi cacat kemasan produk menggunakan YOLOv8. Model diintegrasikan ke aplikasi web embedded untuk mendukung proses pemeriksaan produk.',
                'studi_kasus' => 'Pemeriksaan kemasan produk pada lini produksi skala laboratorium.',
            ],
            [
                'id' => 3,
                'nama' => 'Dimas Pratama',
                'nim' => '20210140065',
                'prodi_kelas' => 'TMJ - REGULER A',
                'total_bimbingan' => 3,
                'nama_lengkap' => 'Dimas Pratama',
                'prodi' => 'Teknik Multimedia dan Jaringan (TMJ)',
                'kelas' => 'Kelas A Reguler',
                'judul' => 'Analisis Sentimen Ulasan Pengguna Aplikasi Mobile Banking Menggunakan IndoBERT',
                'subjudul' => 'Analisis sentimen ulasan berbahasa Indonesia',
                'abstrak' => 'Penelitian ini menganalisis sentimen pengguna berdasarkan ulasan aplikasi mobile banking. Model IndoBERT digunakan untuk mengklasifikasikan ulasan dan mengevaluasi performa klasifikasi sentimen.',
                'studi_kasus' => 'Ulasan pengguna aplikasi mobile banking pada platform distribusi aplikasi.',
            ],
        ];
    }
}
