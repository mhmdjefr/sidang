<?php

abstract class MasterAkademikController
{
    protected $entity;
    protected $slug;
    private $load;
    private $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->load = new Loader();
        $this->model = $this->load->model('MasterAkademik');
    }

    public function index()
    {
        $data = $this->model->getPageData($this->entity);
        $data['slug'] = $this->slug;
        $data['flash'] = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $this->load->view('views/komite/manajemenAkademik/index.php', $data);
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
