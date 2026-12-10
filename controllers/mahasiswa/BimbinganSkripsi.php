<?php

require_once __DIR__ . '/BimbinganProposal.php';

class BimbinganSkripsi extends BimbinganProposal
{
    protected function checkStageEligibility($mahasiswaId)
    {
        $check = $this->model->getProposalCompletionStatus($mahasiswaId);
        return $check['eligible'] ? null : $check['reason'];
    }

    protected function getPageConfig()
    {
        return [
            'title' => 'Logbook Bimbingan Skripsi',
            'label' => 'Skripsi',
            'syarat_label' => 'Sidang Skripsi',
            'ajukan_label' => 'Ajukan Sidang',
            'list_title' => 'Daftar Sesi Bimbingan Mahasiswa',
            'route' => 'bimbingan-skripsi',
            'tahap' => 'skripsi',
            'view' => 'views/mahasiswa/bimbinganSkripsi/index.php',
        ];
    }
}
