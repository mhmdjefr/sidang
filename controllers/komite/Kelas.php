<?php

require_once __DIR__ . '/../../core/MasterAkademikController.php';

class Kelas extends MasterAkademikController
{
    protected $entity = 'kelas';
    protected $slug = 'komite/kelas';
    protected $viewPath = 'views/komite/kelas/index.php';
}
