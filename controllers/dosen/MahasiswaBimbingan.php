<?php

class MahasiswaBimbingan
{
    private $load;
    private $model;

    private const PER_PAGE = 10;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
        $this->model = $this->load->model('MahasiswaBimbingan');
    }

    public function index()
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $this->renderIndex($dosenId);
    }

    public function detail($id)
    {
        $dosenId = $this->requireDosenId();
        if ($dosenId === null) {
            return;
        }

        $mahasiswaId = filter_var($id, FILTER_VALIDATE_INT);
        if ($mahasiswaId === false || $mahasiswaId === null || $mahasiswaId < 1) {
            http_response_code(404);
            echo '404 - Mahasiswa bimbingan tidak ditemukan';
            return;
        }

        $nim = $this->model->getStudentNimById($dosenId, $mahasiswaId);
        if ($nim === null) {
            http_response_code(404);
            echo '404 - Mahasiswa bimbingan tidak ditemukan';
            return;
        }

        $this->renderIndex($dosenId, $nim, true);
    }

    private function renderIndex($dosenId, $searchOverride = null, $openDetail = false)
    {
        $search = $searchOverride !== null
            ? $searchOverride
            : (isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '');
        $sort = $searchOverride !== null
            ? ''
            : (isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : '');
        if (!in_array($sort, ['nama_asc', 'nama_desc', 'proposal_first', 'skripsi_first'], true)) {
            $sort = '';
        }

        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $currentPage = $requestedPage === false ? 1 : max(1, (int) $requestedPage);
        $totalMahasiswa = $this->model->countStudents($dosenId, $search);
        $totalPages = max(1, (int) ceil($totalMahasiswa / self::PER_PAGE));
        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * self::PER_PAGE;

        $mahasiswaList = $this->model->getStudents(
            $dosenId,
            $search,
            $sort,
            self::PER_PAGE,
            $offset
        );

        $groupIds = array_column($mahasiswaList, 'kelompok_id');
        $membersByGroup = [];
        foreach ($this->model->getGroupMembersByGroupIds($groupIds) as $member) {
            $membersByGroup[$member['kelompok_id']][] = $member;
        }

        foreach ($mahasiswaList as &$mahasiswa) {
            $isSkripsi = (int) $mahasiswa['has_skripsi'] === 1;
            $stage = $isSkripsi ? 'skripsi' : 'proposal';
            $completedMeetings = (int) $mahasiswa[$stage . '_selesai'];
            $minimumMeetings = $mahasiswa['minimal_bimbingan'];

            $mahasiswa['prodi'] = $mahasiswa['nama_prodi'] . ' (' . $mahasiswa['kode_prodi'] . ')';
            $mahasiswa['prodi_kelas'] = $mahasiswa['kode_prodi'] . ' - '
                . ($mahasiswa['kelas'] !== '' ? $mahasiswa['kelas'] : 'Kelas belum tersedia');
            $mahasiswa['tahap'] = $isSkripsi ? 'Bimbingan Skripsi' : 'Bimbingan Proposal';
            $mahasiswa['status_type'] = $isSkripsi ? 'primary' : 'warning';
            $mahasiswa['status_label'] = ucfirst($stage) . ' - ' . $completedMeetings . ' Pertemuan';
            $mahasiswa['pertemuan'] = $completedMeetings . ' Pertemuan Terlaksana';

            if ($minimumMeetings === null) {
                $mahasiswa['syarat_status'] = 'Aturan minimal bimbingan tahap ini belum diatur.';
                $mahasiswa['syarat_state'] = 'unknown';
            } else {
                $isEligible = $completedMeetings >= (int) $minimumMeetings;
                $mahasiswa['syarat_status'] = ($isEligible ? 'Memenuhi' : 'Belum memenuhi')
                    . ' syarat minimal bimbingan (' . $completedMeetings . '/'
                    . (int) $minimumMeetings . ' pertemuan).';
                $mahasiswa['syarat_state'] = $isEligible ? 'valid' : 'invalid';
            }

            $mahasiswa['anggota'] = [];
            foreach ($membersByGroup[$mahasiswa['kelompok_id']] ?? [] as $index => $member) {
                $mahasiswa['anggota'][] = [
                    'nomor' => $index + 1,
                    'nama' => $member['nama'],
                    'nim' => $member['nim'],
                ];
            }
        }
        unset($mahasiswa);

        $this->load->view('views/dosen/mahasiswaBimbingan/index.php', [
            'slug'           => 'dosen/mahasiswa-bimbingan',
            'mahasiswaList'  => $mahasiswaList,
            'search'         => $search,
            'sort'           => $sort,
            'totalMahasiswa' => $totalMahasiswa,
            'total'          => $totalMahasiswa,
            'perPage'        => self::PER_PAGE,
            'currentPage'    => $currentPage,
            'totalPages'     => $totalPages,
            'from'           => $totalMahasiswa > 0 ? $offset + 1 : 0,
            'to'             => $totalMahasiswa > 0 ? min($totalMahasiswa, $offset + count($mahasiswaList)) : 0,
            'openDetail'     => $openDetail,
        ]);
    }

    private function requireDosenId()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        if (strtolower((string) ($_SESSION['user_tipe'] ?? '')) !== 'dosen') {
            http_response_code(403);
            echo '403 - Halaman ini hanya untuk dosen';
            return null;
        }

        $dosenId = $this->model->getDosenIdByAkunId($akunId);
        if ($dosenId === null) {
            http_response_code(403);
            echo '403 - Profil dosen tidak ditemukan';
            return null;
        }

        return $dosenId;
    }
}

