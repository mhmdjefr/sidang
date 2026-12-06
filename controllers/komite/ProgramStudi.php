<?php

require_once __DIR__ . '/../../core/MasterAkademikController.php';

class ProgramStudi extends MasterAkademikController
{
    protected $entity = 'program_studi';
    protected $slug = 'komite/program-studi';
    protected $viewPath = 'views/komite/programstudi/index.php';
}
