<?php
// controllers/komite/PembahasanSkripsi.php
// Halaman data pembahasan skripsi mahasiswa (pendaftaran yang diterima) untuk komite.
// Actions: index (GET), update (POST)

class PembahasanSkripsi
{
    private $model;
    private $load;

    // ================================================================
    // KONFIGURASI
    // ================================================================
    private $viewPath  = 'views/komite/pembahasanSkripsi/index.php';
    private $modelName = 'ManajemenSkripsi'; 
    private $perPage   = 10;
    private $slug      = 'komite/pembahasan-skripsi';
    // ================================================================

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model($this->modelName);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // ================================================================
    // INDEX (GET) — tampilkan data pembahasan skripsi (pendaftaran diterima)
    // ================================================================
    public function index()
    {
        $search  = trim($_GET['q'] ?? '');
        $filter  = trim($_GET['filter'] ?? ''); // '', 'individu', 'kelompok'
        $perPage = $this->perPage;

        $total      = $this->model->countPembahasan($search, $filter);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAllPembahasan($search, $filter, $perPage, ($page - 1) * $perPage);
        foreach ($rows as &$row) {
            $row = $this->prepareRow($row);
        }
        unset($row);

        $from = $total > 0 ? (($page - 1) * $perPage) + 1 : 0;
        $to = $total > 0 ? $from + count($rows) - 1 : 0;
        $topikDosenList = $this->model->getAllTopikDosen();

        // Flash message dari update
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view($this->viewPath, [
            'rows'           => $rows,
            'topikDosenList' => $topikDosenList,
            'search'         => $search,
            'filter'         => $filter,
            'total'          => $total,
            'currentPage'    => $page,
            'totalPages'     => $totalPages,
            'perPage'        => $perPage,
            'from'           => $from,
            'to'             => $to,
            'paginationStart' => max(1, $page - 2),
            'paginationEnd'   => min($totalPages, $page + 2),
            'flash'          => $flash,
        ]);
    }

    private function prepareRow(array $row)
    {
        $row['tanggal_fmt'] = $this->formatTanggal($row['tanggal'] ?? null);

        if (($row['tipe'] ?? 'individu') === 'kelompok') {
            $row['mahasiswa_display'] = $row['nama_kelompok'] ?? '';
            $row['mahasiswa_subtext'] = 'Ketua: ' . ($row['mahasiswa'] ?? '');
        } else {
            $row['mahasiswa_display'] = $row['mahasiswa'] ?? '';
            $row['mahasiswa_subtext'] = 'NIM: ' . ($row['nim'] ?? '');
        }

        $row['row_payload'] = [
            'id'            => $row['id'],
            'tipe'          => $row['tipe'] ?? 'individu',
            'nama_kelompok' => $row['nama_kelompok'] ?? '',
            'mahasiswa'     => $row['mahasiswa'] ?? '',
            'nim'           => $row['nim'] ?? '',
            'program_studi' => $row['program_studi'] ?? '',
            'kelas'         => $row['kelas'] ?? '',
            'tanggal'       => $row['tanggal'] ?? '',
            'tanggal_fmt'   => $row['tanggal_fmt'],
            'topik_id'      => $row['topik_id'] ?? '',
            'topik_dosen'   => $row['topik_dosen'] ?? '',
            'topik_usulan'  => $row['topik_usulan'] ?? '',
            'judul'         => $row['judul'] ?? '',
            'sub_judul'     => $row['sub_judul'] ?? '',
            'abstrak'       => $row['abstrak'] ?? '',
            'studi_kasus'   => $row['studi_kasus'] ?? '',
            'anggota'       => $row['anggota'] ?? [],
            'dosen'         => $row['dosen'] ?? [],
            'referensi'     => $row['referensi'] ?? [],
            'status_label'  => $row['status_label'] ?? 'Berjalan',
            'status_badge'  => $row['status_badge'] ?? 'badge-berlangsung',
        ];

        return $row;
    }

    private function formatTanggal($date)
    {
        $time = $date ? strtotime($date) : false;
        if (!$time) {
            return '-';
        }

        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time);
    }

    // ================================================================
    // UPDATE (POST) — perbarui rincian topik & judul penelitian
    // URL: /komite/pembahasan-skripsi/{id}/update
    // ================================================================
    public function update($id)
    {
        try {
            $data = [
                'topik_id'     => !empty($_POST['topik_id']) ? (int) $_POST['topik_id'] : null,
                'topik_usulan' => trim($_POST['judul'] ?? $_POST['topik_usulan'] ?? ''),
                'sub_judul'    => trim($_POST['sub_judul'] ?? ''),
                'abstrak'      => trim($_POST['abstrak'] ?? ''),
                'studi_kasus'  => trim($_POST['studi_kasus'] ?? ''),
            ];

            $result = $this->model->updatePembahasan($id, $data);
            if ($result) {
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Rincian topik & judul pembahasan skripsi berhasil diperbarui.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Data pembahasan skripsi tidak ditemukan atau gagal diperbarui.'];
            }
        } catch (\Throwable $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Gagal memperbarui data: ' . $e->getMessage()];
        }

        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }

    // Fallback jika diakses via URL langsung
    public function detail($id = null)
    {
        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }

    public function edit($id = null)
    {
        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }
}
