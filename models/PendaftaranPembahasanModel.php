<?php
// models/PendaftaranPembahasanModel.php
// Loader::model('PendaftaranPembahasan') -> membuka file ini dan membuat new PendaftaranPembahasanModel().
//
// STATUS: DATA DUMMY (2 baris: 1 individu, 1 kelompok). Database belum fix, jadi model ini belum memakai $conn.
// Yang sudah final adalah BENTUK DATA yang dikembalikan (lihat dummy()) dan nama method-nya.
// Saat database siap: ganti isi getAll / countAll / getById dengan query,
// selama bentuk array hasilnya tetap sama, index.php dan form.php tidak perlu diubah.
//
// ----------------------------------------------------------------
// Usulan struktur tabel (silakan sesuaikan):
//   pengajuan_topik            : id, mahasiswa_id (pengaju / ketua), tipe('individu'|'kelompok'), nama_kelompok (null jika individu),
//                                tanggal, topik, topik_dosen, judul, sub_judul, abstrak, studi_kasus
//   pengajuan_anggota          : id, pengajuan_id, mahasiswa_id            (anggota kelompok, TANPA ketua; kosong jika individu)
//   pengajuan_dosen_pilihan    : id, pengajuan_id, dosen_id, urutan        (urutan 1..3)
//   pengajuan_referensi        : id, pengajuan_id, tipe('nasional'|'internasional'),
//                                penulis, judul, sumber, url
// Hasil query digabung menjadi satu array per pengajuan (lihat dummy()).
//
// Catatan performa: modal Detail membaca semua datanya dari baris tabel (data-row),
// jadi anggota / dosen / referensi ikut diambil untuk setiap baris di halaman itu.
// Kalau nanti terasa berat, pindahkan ke aksi /detail yang mengambil per id.
// ----------------------------------------------------------------

// require_once __DIR__ . '/../config/database.php';   // aktifkan saat memakai database

class PendaftaranPembahasanModel
{
    // kolom yang dicari oleh kotak pencarian (nama kunci di array hasil)
    private $searchable = ['mahasiswa', 'nim', 'nama_kelompok', 'topik', 'judul'];

    // pilihan urutan: 'kunci' => [kolom, arah]. Kunci harus sama dengan $sortOptions di index.php.
    // Saat pakai database, ubah ke SQL, mis. 'tanggal_desc' => 'p.tanggal DESC'
    private $sorts = [
        'mahasiswa_asc'  => ['mahasiswa', 'asc'],
        'mahasiswa_desc' => ['mahasiswa', 'desc'],
        'tanggal_desc'   => ['tanggal', 'desc'],
        'tanggal_asc'    => ['tanggal', 'asc'],
    ];
    private $defaultSort = 'tanggal_desc';

    // ================================================================
    // BENTUK DATA (kontrak untuk index.php & form.php)
    // ================================================================
    private function dummy()
    {
        // referensi dipakai bersama oleh kedua contoh di bawah
        $referensi = [
            ['tipe' => 'nasional', 'penulis' => 'S. Pratama et al.',
             'judul' => 'Implementasi IoT untuk Keamanan Gedung',
             'sumber' => 'Jurnal Teknologi Informasi, vol. 10, no. 2, pp. 45-50, 2025.',
             'url' => 'https://jurnal.nasional.ac.id/item/1'],
            ['tipe' => 'nasional', 'penulis' => 'D. Kurniawan',
             'judul' => 'Analisis Keamanan Jaringan Kampus',
             'sumber' => 'Jurnal Rekayasa Sistem, vol. 8, no. 1, pp. 12-19, 2024.',
             'url' => 'https://jurnal.nasional.ac.id/item/2'],
            ['tipe' => 'nasional', 'penulis' => 'R. Santoso',
             'judul' => 'Sistem Otomasi Berbasis ESP32',
             'sumber' => 'Jurnal Informatika Global, vol. 12, no. 3, pp. 101-110, 2025.',
             'url' => 'https://jurnal.nasional.ac.id/item/3'],
            ['tipe' => 'internasional', 'penulis' => 'J. Smith and A. Doe',
             'judul' => 'Smart Campus Security Using IoT Frameworks',
             'sumber' => 'IEEE Access, vol. 13, pp. 1234-1245, 2025.',
             'url' => 'https://doi.org/10.1109/ACCESS.2025.12345'],
            ['tipe' => 'internasional', 'penulis' => 'M. Johnson',
             'judul' => 'Microcontroller-Based Access Control Systems',
             'sumber' => 'Elsevier Computer Networks, vol. 220, p. 109432, 2024.',
             'url' => 'https://doi.org/10.1016/j.comnet.2024.109432'],
        ];

        $dosen = [
            ['nama' => 'Dr. Eng. Muhammad Arif, M.T.',   'nip' => '198001152005011001'],
            ['nama' => 'Siti Rahmawati, S.Kom., M.T.I.', 'nip' => '198503202008122002'],
            ['nama' => 'Budi Santoso, Ph.D.',            'nip' => '197512102000121003'],
        ];

        return [
            // ---------- contoh 1: INDIVIDU (tidak ada anggota, tidak ada nama kelompok) ----------
            [
                'id'            => 1,

                // --- tampil di tabel ---
                'tipe'          => 'individu',              // 'individu' | 'kelompok'
                'nama_kelompok' => null,
                'mahasiswa'     => 'Ahmad Rizky Pratama',   // pengaju (= ketua jika kelompok)
                'nim'           => '2507411010',
                'tanggal'       => '2026-07-17',            // format Y-m-d                
                'judul'         => 'Rancang Bangun Sistem Otomasi Keamanan Berbasis IoT',

                // --- tampil di modal Detail ---
                'topik_sendiri' => true,
                'topik_dosen'   => '',
                'sub_judul'     => 'Studi Kasus Laboratorium Jaringan Komputer PNJ',
                'abstrak'       => 'Penelitian ini bertujuan untuk merancang sistem pemantauan dan pengamanan akses laboratorium '
                                 . 'menggunakan modul mikrokontroler dan integrasi web server guna mempermudah verifikasi dan '
                                 . 'pencatatan riwayat pengunjung secara tersentralisasi.',
                'studi_kasus'   => 'Jurusan Teknik Informatika dan Komputer Politeknik Negeri Jakarta',
                'anggota'       => [],                      // kosong jika individu
                'dosen'         => $dosen,
                'referensi'     => $referensi,
            ],

            // ---------- contoh 2: KELOMPOK ----------
            [
                'id'            => 2,

                'tipe'          => 'kelompok',
                'nama_kelompok' => 'Kelompok Smart Campus',
                'mahasiswa'     => 'Nabila Safitri',      
                'nim'           => '2507411031',
                'tanggal'       => '2026-07-15',                                

                'topik_sendiri' => false,
                'judul'   => 'Keamanan Jaringan Terpusat Berbasis IoT',
                'sub_judul'     => 'Studi Kasus Gedung Teknik Informatika dan Komputer PNJ',
                'abstrak'       => 'Penelitian ini menganalisis kinerja jaringan nirkabel kampus dan membangun dasbor '
                                 . 'pemantauan terpusat untuk mendeteksi gangguan secara lebih cepat.',
                'studi_kasus'   => 'Jurusan Teknik Informatika dan Komputer Politeknik Negeri Jakarta',
                'anggota'       => [
                    ['nama' => 'Zaidan Alfarizi', 'nim' => '2507411015'],
                    ['nama' => 'Aisyah Putri',    'nim' => '2507411022'],
                ],
                'dosen'         => $dosen,
                'referensi'     => $referensi,
            ],
        ];
    }

    // ================================================================
    // DUMMY: cari + urutkan di PHP. Ganti dengan query saat database siap.
    // ================================================================
    private function filtered($search, $sort)
    {
        $rows = $this->dummy();

        if ($search !== null && $search !== '') {
            $rows = array_values(array_filter($rows, function ($row) use ($search) {
                foreach ($this->searchable as $col) {
                    if (stripos((string) ($row[$col] ?? ''), $search) !== false) {
                        return true;
                    }
                }
                return false;
            }));
        }

        [$col, $dir] = $this->sorts[$sort] ?? $this->sorts[$this->defaultSort];
        usort($rows, fn($a, $b) => $dir === 'asc'
            ? strcmp((string) $a[$col], (string) $b[$col])
            : strcmp((string) $b[$col], (string) $a[$col]));

        return $rows;
    }

    public function getAll($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        return array_slice($this->filtered($search, $sort), (int) $offset, (int) $limit);
    }

    public function countAll($search = '')
    {
        return count($this->filtered($search, ''));
    }

    public function getById($id)
    {
        foreach ($this->dummy() as $row) {
            if ((string) $row['id'] === (string) $id) {
                return $row;
            }
        }
        return null;
    }
}