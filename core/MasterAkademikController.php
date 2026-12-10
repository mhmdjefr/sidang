<?php

abstract class MasterAkademikController
{
    protected $entity;
    protected $slug;
    protected $viewPath = 'views/komite/manajemenAkademik/index.php';
    private $load;
    private $model;

    public function __construct()
    {
        $this->load = new Loader();
        $this->model = $this->load->model('MasterAkademik');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function index()
    {
        $data = $this->model->getPageData($this->entity);
        $allRecords = $data['records'] ?? [];

        $search  = trim($_GET['q'] ?? '');
        $filter  = trim($_GET['filter'] ?? '');
        $perPage = 10;

        $filtered = array_values(array_filter($allRecords, static function ($record) use ($search, $filter) {
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystackParts = [];
                foreach ($record as $val) {
                    if (is_scalar($val)) {
                        $haystackParts[] = (string) $val;
                    }
                }
                if (mb_strpos(mb_strtolower(implode(' ', $haystackParts)), $needle) === false) {
                    return false;
                }
            }

            if ($filter !== '') {
                if (($filter === 'aktif' || $filter === 'nonaktif') && array_key_exists('status', $record)) {
                    return ($record['status'] ?? '') === $filter;
                }
                if (strpos($filter, 'gedung:') === 0) {
                    return (string) ($record['gedung_id'] ?? '') === substr($filter, 7);
                }
                if (strpos($filter, 'jurusan:') === 0) {
                    return (string) ($record['jurusan_id'] ?? '') === substr($filter, 8);
                }
                if (strpos($filter, 'prodi:') === 0) {
                    return (string) ($record['program_studi_id'] ?? '') === substr($filter, 6);
                }
            }

            return true;
        }));

        $total       = count($filtered);
        $totalPages  = max(1, (int) ceil($total / $perPage));
        $page        = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
        $rows        = array_slice($filtered, ($page - 1) * $perPage, $perPage);

        $totalAktif = count(array_filter($allRecords, static function ($record) {
            return !array_key_exists('status', $record) || ($record['status'] ?? '') === 'aktif';
        }));

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view($this->viewPath, [
            'entity'      => $data['entity'],
            'slug'        => $this->slug,
            'title'       => $data['title'],
            'fields'      => $data['fields'],
            'records'     => $allRecords,
            'rows'        => $rows,
            'search'      => $search,
            'filter'      => $filter,
            'total'       => $total,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'perPage'     => $perPage,
            'totalAktif'  => $totalAktif,
            'totalAll'    => count($allRecords),
            'flash'       => $flash,
        ]);
    }

    public function store()
    {
        $this->save(null);
    }

    public function update($id)
    {
        $recordId = filter_var($id, FILTER_VALIDATE_INT);
        if ($recordId === false || $recordId < 1) {
            $this->redirect('warning', 'Data yang dipilih tidak valid.');
        }
        $this->save((int) $recordId);
    }

    public function delete($id)
    {
        $recordId = filter_var($id, FILTER_VALIDATE_INT);
        if ($recordId === false || $recordId < 1) {
            $this->redirect('warning', 'Data yang dipilih tidak valid.');
        }

        try {
            $deleted = $this->model->deleteEntity($this->entity, (int) $recordId);
            $this->redirect(
                $deleted ? 'success' : 'warning',
                $deleted ? 'Data berhasil dihapus.' : 'Data tidak ditemukan.'
            );
        } catch (PDOException $e) {
            error_log($e);
            $this->redirect('danger', $this->databaseErrorMessage($e, true));
        }
    }

    private function save($id)
    {
        try {
            $saved = $this->model->saveEntity($this->entity, $id, $_POST);
            $this->redirect(
                $saved ? 'success' : 'warning',
                !$saved
                    ? 'Data tidak ditemukan.'
                    : ($id === null ? 'Data berhasil ditambahkan.' : 'Data berhasil diperbarui.')
            );
        } catch (InvalidArgumentException $e) {
            $this->redirect('danger', $e->getMessage());
        } catch (PDOException $e) {
            error_log($e);
            $this->redirect('danger', $this->databaseErrorMessage($e, false));
        }
    }

    private function databaseErrorMessage(PDOException $e, $deleting)
    {
        $driverCode = $e->errorInfo[1] ?? null;
        if ($driverCode === 1062) {
            $messages = [
                'program_studi' => 'Kode program studi sudah digunakan.',
                'kelas' => 'Nama kelas tersebut sudah terdaftar pada program studi ini.',
                'gedung' => 'Kode gedung sudah digunakan.',
                'ruangan' => 'Nama ruangan tersebut sudah terdaftar pada gedung ini.',
            ];
            return $messages[$this->entity] ?? 'Data dengan nilai yang sama sudah terdaftar.';
        }

        if ($driverCode === 1451 && $deleting) {
            $messages = [
                'program_studi' => 'Program studi tidak dapat dihapus karena masih digunakan oleh kelas atau mahasiswa.',
                'kelas' => 'Kelas tidak dapat dihapus karena masih digunakan oleh mahasiswa.',
                'gedung' => 'Gedung tidak dapat dihapus karena masih memiliki ruangan.',
            ];
            return $messages[$this->entity] ?? 'Data masih digunakan oleh data lain.';
        }

        if ($driverCode === 1451) {
            return 'Data tidak dapat diperbarui karena masih digunakan oleh data lain.';
        }

        if ($driverCode === 1452) {
            return 'Pilihan yang digunakan tidak tersedia. Muat ulang halaman dan pilih data yang valid.';
        }

        return $deleting ? 'Data gagal dihapus karena masih digunakan atau terjadi kesalahan database.'
            : 'Data gagal disimpan. Periksa kembali isian Anda.';
    }

    private function redirect($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }
}
