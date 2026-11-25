<?php

class PengajuanSidang
{
    private $model;
    private $load;

    private const PER_PAGE   = 10;
    private const SORT_ALLOW = ['tanggal_asc', 'tanggal_desc', 'nama_asc', 'nama_desc'];
    private const BASE_PATH  = '/komite/pengajuanSidang';

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model('PengajuanSidang');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // ---- AUTENTIKASI DIMATIKAN SEMENTARA (masa pengembangan) ----
        // Aktifkan lagi nanti dengan menghapus tanda komentar di bawah:
        //
        // if (!isset($_SESSION['user_id'])) {
        //     header('Location: ' . BASE_URL . '/auth');
        //     exit;
        // }
        // if (($_SESSION['user_tipe'] ?? '') !== 'komite') {
        //     http_response_code(403);
        //     echo '403 - Anda tidak memiliki akses ke halaman ini';
        //     exit;
        // }
    }

    // GET /komite/pengajuan-sidang
    public function index()
    {
        $search = trim($_GET['q'] ?? '');

        // sort: hanya kunci yang diizinkan (harus sama dengan $orderMap di model)
        $sort = $_GET['sort'] ?? '';
        if (!in_array($sort, self::SORT_ALLOW, true)) {
            $sort = '';
        }

        // pagination
        $perPage     = self::PER_PAGE;
        $total       = (int) $this->model->countAll($search);
        $totalPages  = max(1, (int) ceil($total / $perPage));
        $currentPage = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAll($search, $sort, $perPage, ($currentPage - 1) * $perPage);

        $this->load->view('views/komite/pengajuanSidang/index.php', [
            'rows'          => $rows,
            'search'        => $search,
            'sort'          => $sort,
            'total'         => $total,
            'perPage'       => $perPage,
            'currentPage'   => $currentPage,
            'totalPages'    => $totalPages,
            'flash'         => $this->pullFlash(),
            'formatTanggal' => fn($tgl) => $this->formatTanggal($tgl),
        ]);
    }

    // GET /komite/pengajuan-sidang/{id}/jadwalkan
    public function jadwalkan($id)
    {
        $pengajuan = ctype_digit((string) $id) ? $this->model->getById($id) : null;
        if ($pengajuan === null) {
            http_response_code(404);
            echo '404 - Pengajuan not found';
            return;
        }

        $sidangModel = $this->load->model('Sidang');
        $dosenList   = $sidangModel->getDosenList();

        if (count($dosenList) < 3) {
            $this->flash('danger', 'Minimal harus ada 3 dosen di sistem untuk penjadwalan otomatis.');
            $this->redirect();
        }

        // Ambil pembimbing dari daftar pengajuan untuk menghindari bentrok penguji
        $pembimbingId = null;
        foreach ($sidangModel->getApplicationsForScheduling() as $app) {
            if ((int) $app['id'] === (int) $id) {
                $pembimbingId = (int) ($app['pembimbing_id'] ?? 0);
                break;
            }
        }

        // Pilih 3 dosen penguji berbeda (prioritaskan selain pembimbing)
        $kandidat = array_values(array_filter($dosenList, fn($d) => (int) $d['id'] !== $pembimbingId));
        if (count($kandidat) < 3) {
            $kandidat = $dosenList;
        }

        // Gunakan tanggal dari pengajuan (atau besok jika kosong/lewat)
        $rawTanggal = $pengajuan['tanggal_pengajuan'] ?? $pengajuan['tanggal'] ?? '';
        $tanggal    = ($rawTanggal && strtotime($rawTanggal) >= strtotime(date('Y-m-d')))
            ? date('Y-m-d', strtotime($rawTanggal))
            : date('Y-m-d', strtotime('+1 day'));

        try {
            $sidangModel->create([
                'pendaftaran_sidang_id' => (int) $id,
                'lokasi'                => 'Ruang Sidang 1',
                'tanggal'               => $tanggal,
                'jam_mulai'             => '09:00',
                'jam_selesai'           => '10:00',
                'penguji1'              => (int) $kandidat[0]['id'],
                'penguji2'              => (int) $kandidat[1]['id'],
                'penguji3'              => (int) $kandidat[2]['id'],
            ]);
            $this->flash('success', 'Pengajuan berhasil dijadwalkan otomatis.');
        } catch (Throwable $e) {
            $this->flash('danger', 'Gagal menjadwalkan sidang: ' . $e->getMessage());
        }

        $this->redirect('/komite/sidang');
    }

    private function formatTanggal($tgl)
    {
        if (!$tgl) {
            return '-';
        }
        $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $t     = strtotime($tgl);
        return date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    }

    private function flash($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash()
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    private function redirect($path = self::BASE_PATH)
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}