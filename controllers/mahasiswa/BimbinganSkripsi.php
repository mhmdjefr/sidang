<?php

require_once __DIR__ . '/BimbinganProposal.php';

class BimbinganSkripsi extends BimbinganProposal
{
    protected function getPageConfig()
    {
        return [
            'title' => 'Bimbingan Skripsi',
            'label' => 'Skripsi',
            'route' => 'bimbingan-skripsi',
            'tahap' => 'skripsi',
        ];
    }
}
