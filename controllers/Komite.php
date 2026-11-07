<?php

require_once __DIR__ . '/../models/KomiteModel.php';

class Komite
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
        $komite = $this->model->getAll($search);
        $this->load->view('views/komite/index.php', [
            'komite' => $komite,
            'search'    => $search,
        ]);
    }

    public function create()
    {
        $isEdit = false;
        $this->load->view('views/komite/form.php', [
            'isEdit' => $isEdit,
        ]);
    }

    public function store()
    {
        $this->model->create([
            'nama' => trim($_POST['nama']),
        ]);

        header('Location: ' . BASE_URL . '/komite');
        exit;
    }

    public function edit($id)
    {
        $komite = $this->model->getById($id);

        if ($komite === null) {
            http_response_code(404);
            echo '404 - Komite not found';
            return;
        }

        $isEdit = true;
        $this->load->view('views/komite/form.php', [
            'isEdit'    => $isEdit,
            'id'        => $id,
            'komite' => $komite,
        ]);
    }

    public function update($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Komite not found';
            return;
        }

        $this->model->update($id, [
            'nama' => trim($_POST['nama']),
        ]);

        header('Location: ' . BASE_URL . '/komite');
        exit;
    }

    public function delete($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Komite not found';
            return;
        }

        $this->model->delete($id);
        header('Location: ' . BASE_URL . '/komite');
        exit;
    }
}
