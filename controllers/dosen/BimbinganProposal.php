<?php

class BimbinganProposal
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
        $pageConfig = $this->getPageConfig();
        $search = trim($_GET['q'] ?? '');
        $sort = $_GET['sort'] ?? '';
        $students = $this->getStudents();

        if ($search !== '') {
            $students = array_values(array_filter($students, fn($student) =>
                stripos($student['nama'], $search) !== false ||
                stripos($student['nim'], $search) !== false ||
                stripos($student['judul'], $search) !== false
            ));
        }

        if ($sort === 'nama') {
            usort($students, fn($a, $b) => strcasecmp($a['nama'], $b['nama']));
        } elseif ($sort === 'logbook') {
            usort($students, fn($a, $b) => count($b['logbook']) <=> count($a['logbook']));
        }

        $jadwalTerdekat = [
            'tanggal' => 'Selasa, 17 Februari 2026',
            'tanggal_iso' => '2026-02-17',
            'jam_mulai' => '10:00',
            'jam_selesai' => '15:00',
            'mahasiswa' => [
                [
                    'nama' => 'Ahmad Fauzi',
                    'nim' => '20210140023',
                    'email' => 'ahmad.rizky@pnj.ac.id',
                    'telepon' => '081298765432',
                    'prodi' => 'Teknik Informatika (TI)',
                    'kelas' => 'Kelas A Reguler',
                    'judul' => 'Rancang Bangun Sistem Monitoring Kualitas Air Tambak Berbasis IoT dan Machine Learning',
                ],
                [
                    'nama' => 'Yoga Pratama',
                    'nim' => '20210140022',
                    'email' => 'yoga@pnj.ac.id',
                    'telepon' => '081298765431',
                    'prodi' => 'Teknik Informatika (TI)',
                    'kelas' => 'Kelas A Reguler',
                    'judul' => 'Rancang Bangun Sistem Monitoring Kualitas Air Tambak Berbasis IoT dan Machine Learning',
                ],
            ],
        ];

        $this->load->view($pageConfig['list_view'], [
            'slug' => 'dosen/' . $pageConfig['route'],
            'pageConfig' => $pageConfig,
            'dataList' => $students,
            'search' => $search,
            'sort' => $sort,
            'jadwalTerdekat' => $jadwalTerdekat,
            'pageTitle' => $pageConfig['title'],
            'bimbinganLabel' => $pageConfig['label'],
            'routeSlug' => $pageConfig['route'],
            'totalMahasiswa' => 24,
            'from' => count($students) > 0 ? 1 : 0,
            'to' => count($students),
        ]);
    }

    public function detail($id)
    {
        $pageConfig = $this->getPageConfig();
        $student = $this->findStudent($id);
        if ($student === null) {
            http_response_code(404);
            echo '404 - Mahasiswa tidak ditemukan';
            return;
        }

        $reviews = $_SESSION[$pageConfig['review_key']][$student['id']] ?? [];
        foreach ($student['logbook'] as &$entry) {
            if (isset($reviews[$entry['no']])) {
                $entry['status'] = $reviews[$entry['no']];
            }
        }
        unset($entry);

        $this->load->view($pageConfig['detail_view'], [
            'slug' => 'dosen/' . $pageConfig['route'],
            'pageConfig' => $pageConfig,
            'student' => $student,
            'message' => $_SESSION[$pageConfig['message_key']] ?? null,
            'bimbinganLabel' => $pageConfig['label'],
            'routeSlug' => $pageConfig['route'],
        ]);
        unset($_SESSION[$pageConfig['message_key']]);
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
        $pageConfig = $this->getPageConfig();
        $student = $this->findStudent($id);
        $sessionNumber = filter_var($_POST['session'] ?? null, FILTER_VALIDATE_INT);

        if ($student === null || $sessionNumber === false || $sessionNumber === null || !isset($student['logbook'][$sessionNumber - 1])) {
            http_response_code(400);
            echo '400 - Sesi bimbingan tidak valid';
            return;
        }

        $_SESSION[$pageConfig['review_key']][$student['id']][$sessionNumber] = $status;
        $_SESSION[$pageConfig['message_key']] = 'Sesi bimbingan ke-' . $sessionNumber . ' berhasil ' . strtolower($status) . '.';

        header('Location: ' . BASE_URL . '/dosen/' . $pageConfig['route'] . '/' . rawurlencode((string) $student['id']));
        exit;
    }

    protected function findStudent($id)
    {
        foreach ($this->getStudents() as $student) {
            if ((string) $student['id'] === (string) $id) {
                return $student;
            }
        }

        return null;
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
                'status' => 'Memenuhi Syarat Seminar Proposal',
                'terverifikasi' => 1,
                'logbook' => [
                    [
                        'no' => 1,
                        'tanggal' => '12 Juli 2026',
                        'tanggal_pendek' => '12 Jul 2026',
                        'tempat' => 'Lab Jaringan Komputer PNJ',
                        'waktu' => '09:00 - 09:40 WIB',
                        'ruang' => 'Ruang AA-304 - Gedung AA',
                        'ringkasan' => 'Pembahasan dan pengajuan draf awal Bab 1 terkait rumusan masalah dan latar belakang penelitian.',
                        'diskusi' => 'Membahas hasil evaluasi dan draf awal proposal. Dosen memberikan arahan untuk memperkuat rumusan masalah dan menambahkan referensi pendukung yang relevan.',
                        'rencana' => 'Merevisi latar belakang dan rumusan masalah, kemudian melanjutkan penyusunan tinjauan pustaka.',
                        'status' => 'Menunggu Review',
                    ],
                    [
                        'no' => 2,
                        'tanggal' => '20 Juli 2026',
                        'tanggal_pendek' => '20 Jul 2026',
                        'tempat' => 'Ruang Dosen TIK',
                        'waktu' => '13:00 - 13:40 WIB',
                        'ruang' => 'Ruang Dosen TIK',
                        'ringkasan' => 'Koreksi rumusan masalah dan penyesuaian metode penelitian agar sesuai dengan tujuan penelitian.',
                        'diskusi' => 'Membahas penyesuaian metode penelitian dan rancangan implementasi sistem. Dosen mengarahkan agar batasan penelitian dijelaskan secara lebih terukur.',
                        'rencana' => 'Melengkapi metode penelitian dan membuat diagram alir penelitian untuk dibahas pada pertemuan berikutnya.',
                        'status' => 'Menunggu Review',
                    ],
                    [
                        'no' => 3,
                        'tanggal' => '28 Juli 2026',
                        'tanggal_pendek' => '28 Jul 2026',
                        'tempat' => 'Lab Jaringan Komputer PNJ',
                        'waktu' => '10:00 - 10:40 WIB',
                        'ruang' => 'Lab Jaringan Komputer PNJ',
                        'ringkasan' => 'Review tinjauan pustaka, kerangka teori, serta rencana pengujian proposal.',
                        'diskusi' => 'Meninjau kerangka teori dan kesesuaian referensi dengan topik penelitian. Beberapa sumber perlu diperbarui dengan publikasi terbaru.',
                        'rencana' => 'Memperbarui referensi dan menyiapkan draf proposal lengkap untuk ditinjau.',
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
                'status' => 'Belum Memenuhi Syarat Minimal Bimbingan (Min. 3 Sesi)',
                'terverifikasi' => 2,
                'logbook' => [
                    [
                        'no' => 1, 'tanggal' => '10 Jan 2026', 'tanggal_pendek' => '10 Jan 2026',
                        'tempat' => 'Ruang Dosen TIK', 'waktu' => '10:00 - 10:40 WIB', 'ruang' => 'Ruang Dosen TIK',
                        'ringkasan' => 'Pengenalan topik dan diskusi awal judul penelitian.',
                        'diskusi' => 'Membahas topik penelitian dan ruang lingkup deteksi cacat kemasan.',
                        'rencana' => 'Menyusun outline proposal penelitian.', 'status' => 'Disetujui',
                    ],
                    [
                        'no' => 2, 'tanggal' => '17 Feb 2026', 'tanggal_pendek' => '17 Feb 2026',
                        'tempat' => 'Lab Jaringan Komputer PNJ', 'waktu' => '13:00 - 13:40 WIB', 'ruang' => 'Lab Jaringan Komputer PNJ',
                        'ringkasan' => 'Pembahasan metode dan rencana pengumpulan data.',
                        'diskusi' => 'Meninjau metode deteksi objek dan kebutuhan dataset untuk pengujian.',
                        'rencana' => 'Melengkapi rencana pengujian proposal.', 'status' => 'Menunggu Review',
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
                'status' => 'Memenuhi Syarat Seminar Proposal',
                'terverifikasi' => 3,
                'logbook' => [
                    [
                        'no' => 1, 'tanggal' => '05 Jan 2026', 'tanggal_pendek' => '05 Jan 2026',
                        'tempat' => 'Ruang Dosen TIK', 'waktu' => '09:00 - 09:40 WIB', 'ruang' => 'Ruang Dosen TIK',
                        'ringkasan' => 'Pembahasan judul dan rumusan masalah.',
                        'diskusi' => 'Membahas ruang lingkup penelitian dan rumusan masalah.',
                        'rencana' => 'Melanjutkan penyusunan proposal.', 'status' => 'Disetujui',
                    ],
                    [
                        'no' => 2, 'tanggal' => '19 Jan 2026', 'tanggal_pendek' => '19 Jan 2026',
                        'tempat' => 'Lab Jaringan Komputer PNJ', 'waktu' => '10:00 - 10:40 WIB', 'ruang' => 'Lab Jaringan Komputer PNJ',
                        'ringkasan' => 'Review Bab 1 lengkap.',
                        'diskusi' => 'Meninjau latar belakang, rumusan masalah, dan tujuan penelitian.',
                        'rencana' => 'Memperbaiki rumusan masalah poin ketiga.', 'status' => 'Disetujui',
                    ],
                    [
                        'no' => 3, 'tanggal' => '01 Feb 2026', 'tanggal_pendek' => '01 Feb 2026',
                        'tempat' => 'Ruang Dosen TIK', 'waktu' => '13:00 - 13:40 WIB', 'ruang' => 'Ruang Dosen TIK',
                        'ringkasan' => 'Tinjauan pustaka dan kajian teori IndoBERT.',
                        'diskusi' => 'Membahas kajian teori dan rancangan metode penelitian.',
                        'rencana' => 'Melanjutkan ke penyusunan metodologi penelitian.', 'status' => 'Disetujui',
                    ],
                ],
            ],
        ];
    }

    protected function getPageConfig()
    {
        return [
            'title' => 'Bimbingan Proposal',
            'label' => 'Proposal',
            'route' => 'bimbingan-proposal',
            'review_key' => 'bimbingan_proposal_reviews',
            'message_key' => 'bimbingan_proposal_message',
            'list_view' => 'views/dosen/bimbinganProposal/index.php',
            'detail_view' => 'views/dosen/bimbinganProposal/detail.php',
        ];
    }
}
