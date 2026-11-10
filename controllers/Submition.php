<?php

require_once __DIR__ . '/../models/SubmitionModel.php';

class Submition
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->model = new SubmitionModel();
        $this->load  = new Loader();
    }

    private function validate($data)
    {
        $errors = [];

        if (empty(trim($data['mahasiswa'] ?? ''))) {
            $errors['mahasiswa'] = 'Mahasiswa is required.';
        } 

        return $errors;
    }

    public function index()
    {
        $submition = $this->model->getAll();
        $this->load->view('views/submition/index.php', [
            'submition' => $submition,
        ]);
    }

    public function create()
    {
        $isEdit = false;
        $this->load->view('views/submition/form.php', [
            'isEdit' => $isEdit,
        ]);
    }

    public function store()
    {
        $errors = $this->validate($_POST);

        if (!empty($errors)) {
            $isEdit = false;
            $this->load->view('views/submition/form.php', [
                'isEdit' => $isEdit,
                'errors' => $errors,
            ]);
            return;
        }

        $this->model->create([
            'mahasiswa' => trim($_POST['mahasiswa']),
            'title' => trim($_POST['title']),
            'background_of_title' => trim($_POST['background_of_title']),
            'lecturer' => trim($_POST['lecturer']),
            'note' => trim($_POST['note']),
        ]);

        header('Location: ' . BASE_URL . '/submition');
        exit;
    }

    public function edit($id)
    {
        $submition = $this->model->getById($id);

        if ($submition === null) {
            http_response_code(404);
            echo '404 - Submition not found';
            return;
        }

        $isEdit = true;
        $this->load->view('views/submition/form.php', [
            'isEdit'    => $isEdit,
            'id'        => $id,
            'submition' => $submition,
        ]);
    }

    public function update($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Submition not found';
            return;
        }

        $errors = $this->validate($_POST);

        if (!empty($errors)) {
            $isEdit = true;
            $submition = $this->model->getById($id);
            $this->load->view('views/submition/form.php', [
                'isEdit'    => $isEdit,
                'id'        => $id,
                'submition' => $submition,
                'errors'    => $errors,
            ]);
            return;
        }

        $this->model->update($id, [
            'mahasiswa' => trim($_POST['mahasiswa']),
            'title' => trim($_POST['title']),
            'background_of_title' => trim($_POST['background_of_title']),
            'lecturer' => trim($_POST['lecturer']),
            'note' => trim($_POST['note']),
        ]);

        header('Location: ' . BASE_URL . '/submition');
        exit;
    }

    public function delete($id)
    {
        if ($this->model->getById($id) === null) {
            http_response_code(404);
            echo '404 - Submition not found';
            return;
        }

        $this->model->delete($id);
        header('Location: ' . BASE_URL . '/submition');
        exit;
    }
}
