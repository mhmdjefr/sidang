<?php

require_once __DIR__ . '/../../core/MasterAkademikController.php';

class Gedung extends MasterAkademikController
{
    protected $entity = 'gedung';
    protected $slug = 'komite/gedung';
    protected $viewPath = 'views/komite/gedung/index.php';
}
