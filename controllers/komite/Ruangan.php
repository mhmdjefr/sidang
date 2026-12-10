<?php

require_once __DIR__ . '/../../core/MasterAkademikController.php';

class Ruangan extends MasterAkademikController
{
    protected $entity = 'ruangan';
    protected $slug = 'komite/ruangan';
    protected $viewPath = 'views/komite/ruangan/index.php';
}
