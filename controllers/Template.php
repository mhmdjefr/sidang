<?php

require_once __DIR__ . '/../models/KomiteModel.php';

class Template
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->model = new KomiteModel();
        $this->load  = new Loader();
    }

    public function index()
    {
        $search = trim($_GET['q'] ?? '');
        $rows   = $this->model->getAll($search);

        $this->load->view('views/template/index.php', [
            'rows'   => $rows,
            'search' => $search,
        ]);
    }

    public function store()
    {
        $nama = trim($_POST['nama'] ?? '');

        if ($nama !== '') {
            $this->model->create(['nama' => $nama]);
        }

        header('Location: ' . BASE_URL . '/template');
        exit;
    }

    public function update($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Data not found';
            return;
        }

        $nama = trim($_POST['nama'] ?? '');

        if ($nama !== '') {
            $this->model->update($id, ['nama' => $nama]);
        }

        header('Location: ' . BASE_URL . '/template');
        exit;
    }

    public function delete($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Data not found';
            return;
        }

        $this->model->delete($id);
        header('Location: ' . BASE_URL . '/template');
        exit;
    }
}