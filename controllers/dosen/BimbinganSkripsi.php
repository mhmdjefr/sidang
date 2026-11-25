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
            'review_key' => 'bimbingan_skripsi_reviews',
            'message_key' => 'bimbingan_skripsi_message',
            'list_view' => 'views/dosen/bimbinganProposal/index.php',
            'detail_view' => 'views/dosen/bimbinganProposal/detail.php',
        ];
    }
}
