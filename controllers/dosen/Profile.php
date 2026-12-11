<?php

require_once __DIR__ . '/../../models/ProfileModel.php';

class Profile
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->model = new ProfileModel();
        $this->load = new Loader();
    }

    public function index()
    {
        $profile = $this->model->getForAccount((int) $_SESSION['user_id'], 'dosen');
        if ($profile === null) {
            throw new RuntimeException('Data profil dosen tidak ditemukan.');
        }

        $this->load->view('views/dosen/profile/index.php', [
            'profile' => $profile,
            'profile_type' => 'dosen',
        ]);
    }
}
