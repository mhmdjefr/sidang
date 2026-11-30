<?php

class RubrikSkripsi
{
    private $slug = 'komite/rubrik-skripsi';
    private $viewPath = 'views/komite/rubrikSkripsi/';
    private $jenisSidang = 'skripsi';
    private $perPage = 10;

    private $load;
    private $model;

    public function __construct()
    {
        $this->load = new Loader();
        $this->model = $this->load->model('RubrikPenilaian');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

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

    public function index()
    {
        $search = trim($_GET['q'] ?? '');
        $total = $this->model->countAll($this->jenisSidang, $search);
        $totalPages = max(1, (int) ceil($total / $this->perPage));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
        $rows = $this->model->getAll(
            $this->jenisSidang,
            $search,
            $this->perPage,
            ($page - 1) * $this->perPage
        );

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view($this->viewPath . 'index.php', [
            'rows' => $rows,
            'periodeList' => $this->model->getPeriodeListByJenis($this->jenisSidang),
            'search' => $search,
            'total' => $total,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'perPage' => $this->perPage,
            'flash' => $flash,
        ]);
    }

    public function create()
    {
        $this->back();
    }

    public function detail($id)
    {
        $rubrik = $this->model->getById($id, $this->jenisSidang);
        if ($rubrik === null) {
            $this->redirect('warning', 'Rubrik tidak ditemukan.');
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view($this->viewPath . 'detail.php', [
            'rubrik' => $rubrik,
            'kriteria' => $this->model->getKriteriaByVersi($id),
            'jenisList' => $this->model->getJenisKriteria($this->jenisSidang),
            'flash' => $flash,
        ]);
    }

    public function store($id = null)
    {
        if ($id !== null) {
            $rubrik = $this->model->getById($id, $this->jenisSidang);
            if ($rubrik === null) {
                $this->redirect('warning', 'Rubrik tidak ditemukan.');
            }

            $data = $this->getKriteriaFormData();
            if ($error = $this->validateKriteria($data)) {
                $this->redirectDetail($id, 'danger', $error);
            }

            try {
                $created = $this->model->createKriteria($id, $this->jenisSidang, $data);
            } catch (Throwable $e) {
                error_log($e);
                $this->redirectDetail($id, 'danger', 'Kriteria gagal ditambahkan. Periksa kembali isian Anda.');
            }

            $this->redirectDetail(
                $id,
                $created ? 'success' : 'warning',
                $created ? 'Kriteria penilaian berhasil ditambahkan.' : 'Rubrik sudah melewati tenggat perubahan atau terkunci.'
            );
        }

        $data = $this->getFormData();
        if ($error = $this->validate($data)) {
            $this->redirect('danger', $error);
        }

        try {
            $created = $this->model->create($this->jenisSidang, $data);
        } catch (Throwable $e) {
            error_log($e);
            $this->redirect('danger', 'Rubrik gagal disimpan. Periksa kembali isian Anda.');
        }

        if (!$created) {
            if (!$this->model->hasKegiatanForPeriode($data['periode_akademik_id'])) {
                $this->redirect('warning', 'Periode akademik ini belum memiliki kegiatan akademik. Buat kegiatan akademik terlebih dahulu.');
            }
            $this->redirect('warning', 'Satu periode hanya dapat digunakan pada satu rubrik skripsi.');
        }

        $this->redirect('success', 'Rubrik penilaian skripsi berhasil ditambahkan.');
    }

    public function update($id)
    {
        $kriteriaId = trim($_POST['kriteria_nilai_id'] ?? '');
        if ($kriteriaId !== '') {
            if ($this->model->getById($id, $this->jenisSidang) === null) {
                $this->redirect('warning', 'Rubrik tidak ditemukan.');
            }

            if (!ctype_digit($kriteriaId) || (int) $kriteriaId < 1) {
                $this->redirectDetail($id, 'danger', 'Kriteria yang dipilih tidak valid.');
            }

            $data = $this->getKriteriaFormData();
            if ($error = $this->validateKriteria($data)) {
                $this->redirectDetail($id, 'danger', $error);
            }

            try {
                $updated = $this->model->updateKriteria($id, $kriteriaId, $this->jenisSidang, $data);
            } catch (Throwable $e) {
                error_log($e);
                $this->redirectDetail($id, 'danger', 'Kriteria gagal diperbarui. Periksa kembali isian Anda.');
            }

            $this->redirectDetail(
                $id,
                $updated ? 'success' : 'warning',
                $updated ? 'Kriteria penilaian berhasil diperbarui.' : 'Rubrik sudah melewati tenggat perubahan atau terkunci.'
            );
        }

        $rubrik = $this->model->getById($id, $this->jenisSidang);
        if ($rubrik === null) {
            $this->redirect('warning', 'Rubrik tidak ditemukan.');
        }
        if ((int) ($rubrik['boleh_ubah'] ?? 0) !== 1) {
            $this->redirect('warning', 'Rubrik sudah melewati tenggat perubahan atau terkunci.');
        }

        $data = $this->getFormData();
        if ($error = $this->validate($data, (int) $rubrik['periode_akademik_id'])) {
            $this->redirect('danger', $error);
        }

        try {
            $updated = $this->model->update($id, $this->jenisSidang, $data);
        } catch (Throwable $e) {
            error_log($e);
            $this->redirect('danger', 'Rubrik gagal diperbarui. Periksa kembali isian Anda.');
        }

        if (!$updated) {
            $this->redirect('warning', 'Periode yang dipilih sudah digunakan atau rubrik terkunci.');
        }

        $this->redirect('success', 'Rubrik penilaian skripsi berhasil diperbarui.');
    }

    public function confirm($id)
    {
        $row = $this->model->getById($id, $this->jenisSidang);
        if ($row === null) {
            $this->redirect('warning', 'Rubrik tidak ditemukan.');
        }

        $kriteriaId = trim($_GET['hapus_kriteria_id'] ?? '');
        if ($kriteriaId !== '') {
            $kriteria = ctype_digit($kriteriaId)
                ? $this->model->getKriteriaById($id, $kriteriaId)
                : null;
            if ($kriteria === null) {
                $this->redirectDetail($id, 'warning', 'Kriteria tidak ditemukan.');
            }

            $this->load->view($this->viewPath . 'confirm.php', [
                'row' => $row,
                'kriteria' => $kriteria,
                'mode' => 'kriteria',
            ]);
            return;
        }

        $this->load->view($this->viewPath . 'confirm.php', [
            'row' => $row,
            'mode' => 'rubrik',
        ]);
    }

    public function delete($id)
    {
        $kriteriaId = trim($_POST['hapus_kriteria_id'] ?? '');
        if ($kriteriaId !== '') {
            if (!ctype_digit($kriteriaId) || (int) $kriteriaId < 1) {
                $this->redirectDetail($id, 'danger', 'Kriteria yang dipilih tidak valid.');
            }

            try {
                $deleted = $this->model->deleteKriteria($id, $kriteriaId, $this->jenisSidang);
            } catch (Throwable $e) {
                error_log($e);
                $this->redirectDetail($id, 'danger', 'Kriteria tidak dapat dihapus karena sudah digunakan atau rubrik terkunci.');
            }

            $this->redirectDetail(
                $id,
                $deleted ? 'success' : 'warning',
                $deleted ? 'Kriteria penilaian berhasil dihapus.' : 'Rubrik sudah melewati tenggat perubahan atau terkunci.'
            );
        }

        try {
            $deleted = $this->model->delete($id, $this->jenisSidang);
        } catch (Throwable $e) {
            error_log($e);
            $this->redirect('danger', 'Rubrik tidak dapat dihapus karena sudah dikunci atau digunakan.');
        }

        if (!$deleted) {
            $this->redirect('warning', 'Rubrik tidak dapat dihapus karena tenggat perubahan telah lewat atau rubrik sudah dikunci.');
        }

        $this->redirect('success', 'Rubrik penilaian skripsi berhasil dihapus.');
    }

    private function getFormData()
    {
        return [
            'nama' => trim($_POST['nama'] ?? ''),
            'periode_akademik_id' => trim($_POST['periode_akademik_id'] ?? ''),
            'dikunci_pada' => trim($_POST['dikunci_pada'] ?? ''),
        ];
    }

    private function getKriteriaFormData()
    {
        return [
            'nama' => trim($_POST['nama'] ?? ''),
            'deskripsi' => trim($_POST['jenis'] ?? ''),
            'batas_bawah' => trim($_POST['batas_bawah'] ?? ''),
            'batas_atas' => trim($_POST['batas_atas'] ?? ''),
        ];
    }

    private function validateKriteria(array $data)
    {
        if ($data['nama'] === '' || $data['deskripsi'] === ''
            || $data['batas_bawah'] === '' || $data['batas_atas'] === '') {
            return 'Semua bidang bertanda bintang wajib diisi.';
        }

        if (mb_strlen($data['nama']) > 120) {
            return 'Nama kriteria maksimal 120 karakter.';
        }

        if (!is_numeric($data['batas_bawah']) || !is_numeric($data['batas_atas'])
            || (float) $data['batas_bawah'] < 0 || (float) $data['batas_atas'] > 100
            || (float) $data['batas_bawah'] > (float) $data['batas_atas']) {
            return 'Rentang nilai harus berada antara 0 dan 100, dengan batas bawah tidak melebihi batas atas.';
        }

        return null;
    }

    private function validate(array $data, $periodeSaatIni = null)
    {
        if ($data['nama'] === '' || $data['periode_akademik_id'] === '' || $data['dikunci_pada'] === '') {
            return 'Semua bidang bertanda bintang wajib diisi.';
        }

        if (mb_strlen($data['nama']) > 100) {
            return 'Nama rubrik maksimal 100 karakter.';
        }

        $periodeList = $this->model->getPeriodeListByJenis($this->jenisSidang);
        $periode = null;
        if (ctype_digit($data['periode_akademik_id'])) {
            foreach ($periodeList as $item) {
                if ((int) $item['id'] === (int) $data['periode_akademik_id']) {
                    $periode = $item;
                    break;
                }
            }
        }
        if ($periode === null) {
            return 'Periode akademik tidak valid.';
        }
        if ((int) ($periode['sudah_dipakai'] ?? 0) === 1
            && (int) $data['periode_akademik_id'] !== (int) $periodeSaatIni) {
            return 'Periode tersebut sudah digunakan pada rubrik skripsi lain.';
        }

        $tanggal = DateTime::createFromFormat('!Y-m-d', $data['dikunci_pada']);
        if (!$tanggal || $tanggal->format('Y-m-d') !== $data['dikunci_pada']) {
            return 'Format tenggat perubahan tidak valid.';
        }

        return null;
    }

    private function redirect($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        $this->back();
    }

    private function back()
    {
        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }

    private function redirectDetail($id, $type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . BASE_URL . '/' . $this->slug . '/' . (int) $id);
        exit;
    }
}