<?php

class JadwalPembimbing
{
    private $load;
    private $db;

    public function __construct()
    {
        $this->load = new Loader();

        global $conn;
        $this->db = $conn;

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function index()
    {
        $stats = [
            'agenda_minggu_ini' => [
                'count'  => 7,
                'detail' => '3 Sidang Skripsi · 4 Bimbingan',
            ],
            'bimbingan_terjadwal' => [
                'count'  => 4,
                'detail' => '1 Telah Terlaksana',
            ],
            'slot_terbuka' => [
                'count'  => 0,
                'detail' => 'Semua Slot Telah Terisi',
            ],
        ];

        $jadwalTerdekat = [
            [
                'id'       => 1,
                'waktu'    => '09:00 - 09:40 WIB',
                'kategori' => 'Seminar Proposal',
                'nama'     => 'Ahmad Fauzi',
                'nim'      => '20210140023',
                'prodi'    => 'Teknik Informatika',
                'judul'    => 'Rancang Bangun Sistem Monitoring Kualitas Air Tambak Berbasis IoT da...',
                'lokasi'   => 'Online (Meeting)',
                'peran'    => 'Ketua Sidang',
                'kuorum'   => 'Kuorum Valid',
            ],
            [
                'id'       => 2,
                'waktu'    => '13:00 - 13:40 WIB',
                'kategori' => 'Seminar Proposal',
                'nama'     => 'Siti Rahmawati',
                'nim'      => '20210140089',
                'prodi'    => 'Teknik Multimedia...',
                'judul'    => 'Implementasi Arsitektur Microservices pada Sistem Layanan Kesehatan...',
                'lokasi'   => 'Online (Meeting)',
                'peran'    => 'Pembimbing',
                'kuorum'   => 'Kuorum Valid',
            ],
        ];

        $detailSeminar = [
            'mahasiswa' => [
                'nama'      => 'Ahmad Fauzi',
                'nim'       => '20210140023',
                'prodi'     => 'Teknik Informatika',
                'kelas'     => 'Kelas A Reguler',
                'tim'       => 'Rizky Pratama',
            ],
            'judul' => 'Rancang Bangun Sistem Monitoring Kualitas Air Tambak Berbasis IoT dan Machine Learning',
            'subjudul' => 'Studi kasus: Tambak Udang Vaname di Pesisir Pantai Utara',
            'waktu' => [
                'tanggal' => 'Selasa, 24 Feb 2026',
                'jam'     => '09:00 - 09:40 WIB',
                'tipe'    => 'ONLINE',
                'meeting' => 'https://meet.google.com',
            ],
            'dewan' => [
                [
                    'inisial' => 'SP',
                    'nama'    => 'Dr. Supriyanto, M.T.',
                    'peran'   => 'Pembimbing',
                    'is_user' => true,
                ],
                [
                    'inisial' => 'BR',
                    'nama'    => 'Prof. Dr. Ir. Budi Raharjo, M.Sc.',
                    'peran'   => 'Ketua Sidang',
                    'is_user' => false,
                ],
                [
                    'inisial' => 'RJ',
                    'nama'    => 'Dr. Eng. Ratna Juwita, S.T., M.T.',
                    'peran'   => 'Penguji 2',
                    'is_user' => false,
                ],
                [
                    'inisial' => 'HP',
                    'nama'    => 'Ir. Hendro Prasetyo, M.Kom.',
                    'peran'   => 'Penguji 3',
                    'is_user' => false,
                ],
            ],
        ];

        $this->load->view('views/dosen/jadwalPembimbing/index.php', [
            'slug'           => 'dosen/jadwal-pembimbing',
            'stats'          => $stats,
            'jadwalTerdekat' => $jadwalTerdekat,
            'detailSeminar'  => $detailSeminar,
            'hariIni'        => 'Selasa, 24 Februari',
            'bulanTahun'     => 'Februari 2026',
        ]);
    }
}

