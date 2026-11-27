<?php

class TopikSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('topik');

        $this->insert('topik', [
            // Topik dosen (dihubungkan di TopikDosenSeeder)
            ['nama' => 'Sistem Informasi Akademik',                        'status' => 'aktif'],
            ['nama' => 'Jaringan Komputer dan Keamanan Siber',             'status' => 'aktif'],
            ['nama' => 'Multimedia dan Pengolahan Citra Digital',          'status' => 'aktif'],

            // Topik usulan mandiri mahasiswa (TIDAK dimasukkan ke topik_dosen)
            ['nama' => 'Rancang Bangun Sistem Monitoring Kualitas Udara Berbasis IoT', 'status' => 'aktif'],
        ], false);
    }
}

class TopikDosenSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('topik_dosen');

        // Topik usulan mandiri mahasiswa ("Rancang Bangun Sistem Monitoring Kualitas Udara
        // Berbasis IoT") sengaja TIDAK dimasukkan ke sini.
        $this->insert('topik_dosen', [
            [
                'topik_id' => $this->idOf('topik', 'nama', 'Sistem Informasi Akademik'),
                'dosen_id' => $this->idOf('dosen', 'nip', '20390144503122011'),
            ],
            [
                'topik_id' => $this->idOf('topik', 'nama', 'Jaringan Komputer dan Keamanan Siber'),
                'dosen_id' => $this->idOf('dosen', 'nip', '20390144503122022'),
            ],
            [
                'topik_id' => $this->idOf('topik', 'nama', 'Multimedia dan Pengolahan Citra Digital'),
                'dosen_id' => $this->idOf('dosen', 'nip', '20390144503122033'),
            ],
        ], false);
    }
}

class PembahasanSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pembahasan');

        $this->insert('pembahasan', [
            // Alya (individu): TOPIK DOSEN
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411001'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Sistem Informasi Akademik'),
                'judul' => '',
                'sub_judul'    => 'Pengembangan Modul Kartu Rencana Studi Terintegrasi Berbasis Web Services',
                'abstrak'      => 'Penelitian ini berfokus pada pengembangan arsitektur web services untuk modul Kartu Rencana Studi (KRS) guna mengatasi tingginya lonjakan trafik pendaftaran akademik secara bersamaan.',
                'studi_kasus'  => 'Jurusan Teknik Informatika dan Komputer PNJ',
                'status'       => 'draft',
            ],

            // Kelompok Demo (Bima & Danu): TOPIK USULAN MANDIRI (tidak ada di topik_dosen)
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411002'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Rancang Bangun Sistem Monitoring Kualitas Udara Berbasis IoT'),
                'judul' => '',
                'sub_judul'    => 'Implementasi Sensor MQ-135 dan Protokol MQTT pada Ruang Terbuka Hijau Kampus',
                'abstrak'      => 'Penelitian ini mengusulkan rancang bangun perangkat sensor nirkabel berbasis ESP32 dan protokol MQTT untuk memantau indeks standar pencemar udara (ISPU) secara real-time dan terpusat di area kampus.',
                'studi_kasus'  => 'Lingkungan Kampus Politeknik Negeri Jakarta',
                'status'       => 'draft',
            ],
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411004'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Rancang Bangun Sistem Monitoring Kualitas Udara Berbasis IoT'),
                'judul'        => '',
                'sub_judul'    => 'Implementasi Sensor MQ-135 dan Protokol MQTT pada Ruang Terbuka Hijau Kampus',
                'abstrak'      => 'Penelitian ini mengusulkan rancang bangun perangkat sensor nirkabel berbasis ESP32 dan protokol MQTT untuk memantau indeks standar pencemar udara (ISPU) secara real-time dan terpusat di area kampus.',
                'studi_kasus'  => 'Lingkungan Kampus Politeknik Negeri Jakarta',
                'status'       => 'draft',
            ],

            // Kelompok B (Citra & Eka): TOPIK DOSEN (Sistem Informasi Akademik)
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411003'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Sistem Informasi Akademik'),
                'judul'        => '',
                'sub_judul'    => 'Rancang Bangun Sistem Informasi Peminjaman Laboratorium Berbasis Web dengan Validasi Jadwal Otomatis',
                'abstrak'      => 'Penelitian ini merancang sistem informasi peminjaman laboratorium berbasis web yang dilengkapi validasi bentrok jadwal otomatis, persetujuan berjenjang oleh laboran, dan notifikasi status pengajuan kepada mahasiswa maupun dosen.',
                'studi_kasus'  => 'Laboratorium Jurusan Teknik Informatika dan Komputer PNJ',
                'status'       => 'draft',
            ],
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411005'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Sistem Informasi Akademik'),
                'judul'        => '',
                'sub_judul'    => 'Rancang Bangun Sistem Informasi Peminjaman Laboratorium Berbasis Web dengan Validasi Jadwal Otomatis',
                'abstrak'      => 'Penelitian ini merancang sistem informasi peminjaman laboratorium berbasis web yang dilengkapi validasi bentrok jadwal otomatis, persetujuan berjenjang oleh laboran, dan notifikasi status pengajuan kepada mahasiswa maupun dosen.',
                'studi_kasus'  => 'Laboratorium Jurusan Teknik Informatika dan Komputer PNJ',
                'status'       => 'draft',
            ],

            // Fajar (individu): TOPIK DOSEN (Jaringan Komputer dan Keamanan Siber)
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411006'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Jaringan Komputer dan Keamanan Siber'),
                'judul' => '',
                'sub_judul'    => 'Perbandingan Kinerja Snort dan Suricata sebagai Intrusion Detection System pada Jaringan Kampus',
                'abstrak'      => 'Penelitian ini membandingkan kemampuan Snort dan Suricata sebagai Intrusion Detection System dalam mendeteksi serangan port scanning dan DDoS pada jaringan LAN, serta merancang dashboard notifikasi peringatan secara real-time.',
                'studi_kasus'  => 'Jaringan LAN Gedung Jurusan Teknik Informatika dan Komputer PNJ',
                'status'       => 'draft',
            ],

            // Gita (individu): TOPIK DOSEN (Multimedia dan Pengolahan Citra Digital)
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411007'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Multimedia dan Pengolahan Citra Digital'),
                'judul' => '',
                'sub_judul'    => 'Klasifikasi Citra Daun Tanaman Obat Menggunakan Convolutional Neural Network dan MobileNetV2',
                'abstrak'      => 'Penelitian ini membangun model klasifikasi citra daun tanaman obat menggunakan Convolutional Neural Network dengan transfer learning MobileNetV2, kemudian mengintegrasikannya ke aplikasi web agar pengguna dapat mengenali jenis tanaman melalui foto.',
                'studi_kasus'  => 'Dataset Citra Tanaman Obat Keluarga (TOGA)',
                'status'       => 'draft',
            ],

            // Hendra (individu): TOPIK DOSEN (Sistem Informasi Akademik)
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411008'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Sistem Informasi Akademik'),
                'judul' => '',
                'sub_judul'    => 'Perancangan Sistem Penjadwalan Perkuliahan Otomatis Berbasis Algoritma Genetika',
                'abstrak'      => 'Penelitian ini merancang sistem penjadwalan perkuliahan otomatis berbasis algoritma genetika yang mempertimbangkan ketersediaan dosen, kapasitas ruang, dan bentrok kelas untuk menghasilkan jadwal semester yang optimal.',
                'studi_kasus'  => 'Penjadwalan Perkuliahan Jurusan Teknik Informatika dan Komputer PNJ',
                'status'       => 'draft',
            ],

            // Kelompok C (Indah & Joko): TOPIK DOSEN (Jaringan Komputer dan Keamanan Siber)
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411009'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Jaringan Komputer dan Keamanan Siber'),
                'judul'        => '',
                'sub_judul'    => 'Implementasi Captive Portal dengan Autentikasi RADIUS untuk Pengamanan Jaringan Hotspot Kampus',
                'abstrak'      => 'Penelitian ini mengimplementasikan captive portal dengan autentikasi terpusat FreeRADIUS pada jaringan hotspot kampus, dilengkapi pembatasan bandwidth per pengguna serta pencatatan sesi untuk kebutuhan audit keamanan.',
                'studi_kasus'  => 'Jaringan Hotspot Gedung Jurusan Teknik Informatika dan Komputer PNJ',
                'status'       => 'draft',
            ],
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411010'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Jaringan Komputer dan Keamanan Siber'),
                'judul'        => '',
                'sub_judul'    => 'Implementasi Captive Portal dengan Autentikasi RADIUS untuk Pengamanan Jaringan Hotspot Kampus',
                'abstrak'      => 'Penelitian ini mengimplementasikan captive portal dengan autentikasi terpusat FreeRADIUS pada jaringan hotspot kampus, dilengkapi pembatasan bandwidth per pengguna serta pencatatan sesi untuk kebutuhan audit keamanan.',
                'studi_kasus'  => 'Jaringan Hotspot Gedung Jurusan Teknik Informatika dan Komputer PNJ',
                'status'       => 'draft',
            ],

            // Kelompok D (Kartika & Lukman): TOPIK DOSEN (Multimedia dan Pengolahan Citra Digital)
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411011'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Multimedia dan Pengolahan Citra Digital'),
                'judul'        => '',
                'sub_judul'    => 'Pengembangan Aplikasi Augmented Reality Pengenalan Komponen Perangkat Keras Komputer Berbasis Android',
                'abstrak'      => 'Penelitian ini mengembangkan aplikasi augmented reality berbasis Android untuk menampilkan model tiga dimensi komponen perangkat keras komputer beserta informasi fungsinya sebagai media pembelajaran interaktif bagi mahasiswa semester awal.',
                'studi_kasus'  => 'Mata Kuliah Pengantar Teknologi Informasi Jurusan Teknik Informatika dan Komputer PNJ',
                'status'       => 'draft',
            ],
            [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', '2507411012'),
                'topik_id'     => $this->idOf('topik', 'nama', 'Multimedia dan Pengolahan Citra Digital'),
                'judul'        => '',
                'sub_judul'    => 'Pengembangan Aplikasi Augmented Reality Pengenalan Komponen Perangkat Keras Komputer Berbasis Android',
                'abstrak'      => 'Penelitian ini mengembangkan aplikasi augmented reality berbasis Android untuk menampilkan model tiga dimensi komponen perangkat keras komputer beserta informasi fungsinya sebagai media pembelajaran interaktif bagi mahasiswa semester awal.',
                'studi_kasus'  => 'Mata Kuliah Pengantar Teknologi Informasi Jurusan Teknik Informatika dan Komputer PNJ',
                'status'       => 'draft',
            ],
        ], false);
    }
}

class ReferensiPembahasanSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('referensi_pembahasan');

        $referensi = [
            // ===== Alya =====
            '2507411001' => [
                [
                    'referensi' => 'Pratama, A., & Rahmawati, S. (2024). Analisis dan Desain Sistem Informasi Akademik Menggunakan Pendekatan Service Oriented Architecture. Jurnal Rekayasa Sistem dan Teknologi Informasi (RESTI), 8(2), 215-224.',
                    'link'      => 'https://doi.org/10.29207/resti.v8i2.5432',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Hartono, R., & Putri, A. (2023). Penerapan Single Sign-On (SSO) pada Portal Layanan Sekolah Menengah Atas. Jurnal Komputer Terapan, 9(1), 45-53.',
                    'link'      => 'https://jurnal.pcr.ac.id/index.php/jkt/article/view/1254',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Wibowo, A., & Kurniawan, D. (2023). Implementasi RESTful Web Services pada Sistem Informasi Akademik untuk Integrasi Data Antar Aplikasi. Jurnal Teknologi Informasi dan Ilmu Komputer (JTIIK), 10(2), 301-310.',
                    'link'      => 'https://doi.org/10.25126/jtiik.2023106123',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Sommerville, I. (2021). Software Engineering (10th ed.). Pearson Education, Boston.',
                    'link'      => 'https://www.pearson.com/en-us/subject-catalog/p/software-engineering/P200000003445',
                    'jenis'     => 'internasional',
                ],
                [
                    'referensi' => 'Al-Emran, M., Mezhuyev, V., & Kamaludin, A. (2020). Towards a new model for determining students satisfaction with learning management systems. Education and Information Technologies, 25(6), 5289-5307.',
                    'link'      => 'https://doi.org/10.1007/s10639-020-10222-2',
                    'jenis'     => 'internasional',
                ],
            ],

            // ===== Bima (ketua Kelompok Demo) =====
            '2507411002' => [
                [
                    'referensi' => 'Santoso, B., & Setiawan, A. (2023). Sistem Monitoring Kualitas Udara Berbasis Mikrokontroler ESP32 dan Dashboard Web. Jurnal Rekayasa Elektrika, 19(2), 89-97.',
                    'link'      => 'https://doi.org/10.17529/jre.v19i2.28912',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Santoso, B., & Setiawan, A. (2023). Sistem Monitoring Kualitas Udara Berbasis pisau ESP32 dan Dashboard Web. Jurnal Rekayasa Elektrika, 19(2), 89-97.',
                    'link'      => 'https://doi.org/10.17529/jre.v19i2.28913',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Firmansyah, M., & Hidayat, T. (2024). Evaluasi Kinerja Protokol MQTT pada Pengiriman Data Sensor Lingkungan Multi-Node. Jurnal RESTI (Rekayasa Sistem dan Teknologi Informasi), 8(1), 56-64.',
                    'link'      => 'https://doi.org/10.29207/resti.v8i1.5120',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Gao, Y., & Dong, X. (2022). Air Quality Monitoring and Prediction System Based on Internet of Things and Machine Learning. IEEE Internet of Things Journal, 9(18), 17850-17861.',
                    'link'      => 'https://doi.org/10.1109/JIOT.2022.3160456',
                    'jenis'     => 'internasional',
                ],
                [
                    'referensi' => 'Ray, P. P. (2018). A survey on Internet of Things architectures. Journal of King Saud University - Computer and Information Sciences, 30(3), 291-319.',
                    'link'      => 'https://doi.org/10.1016/j.jksuci.2016.10.003',
                    'jenis'     => 'internasional',
                ],
            ],

            // ===== Citra (ketua Kelompok B: peminjaman laboratorium) =====
            '2507411003' => [
                [
                    'referensi' => 'Nugroho, A., & Fitriani, D. (2023). Rancang Bangun Sistem Informasi Peminjaman Ruang dan Laboratorium Berbasis Web Menggunakan Framework Laravel. Jurnal Teknologi dan Sistem Informasi (JTSI), 4(2), 120-129.',
                    'link'      => 'https://doi.org/10.33365/jtsi.v4i2.2874',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Permana, R., & Salsabila, N. (2024). Penerapan Validasi Bentrok Jadwal pada Sistem Reservasi Fasilitas Kampus. Jurnal Sistem Informasi dan Informatika (JUSIFOR), 3(1), 14-22.',
                    'link'      => 'https://doi.org/10.33998/jusifor.2024.3.1.1187',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Hakim, L., & Anggoro, B. (2022). Evaluasi Usability Sistem Informasi Akademik Menggunakan System Usability Scale (SUS). Jurnal Teknologi Informasi dan Ilmu Komputer (JTIIK), 9(5), 1021-1030.',
                    'link'      => 'https://doi.org/10.25126/jtiik.2022955218',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Fielding, R. T., & Taylor, R. N. (2002). Principled design of the modern Web architecture. ACM Transactions on Internet Technology, 2(2), 115-150.',
                    'link'      => 'https://doi.org/10.1145/514183.514185',
                    'jenis'     => 'internasional',
                ],
                [
                    'referensi' => 'Davis, F. D. (1989). Perceived usefulness, perceived ease of use, and user acceptance of information technology. MIS Quarterly, 13(3), 319-340.',
                    'link'      => 'https://doi.org/10.2307/249008',
                    'jenis'     => 'internasional',
                ],
            ],

            // ===== Fajar (IDS Snort vs Suricata) =====
            '2507411006' => [
                [
                    'referensi' => 'Wijaya, K., & Nugroho, D. (2023). Implementasi Intrusion Detection System Menggunakan Snort pada Jaringan Lokal Berbasis Linux. Jurnal Teknologi dan Sistem Komputer, 11(2), 101-109.',
                    'link'      => 'https://doi.org/10.14710/jtsiskom.2023.14521',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Kusuma, R., & Anggraini, L. (2024). Analisis Perbandingan Kinerja Suricata dan Snort dalam Mendeteksi Serangan DDoS. Jurnal Sistem dan Teknologi Informasi (JUSTIN), 12(1), 33-41.',
                    'link'      => 'https://doi.org/10.26418/justin.v12i1.71203',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Rahman, F., & Utami, S. (2022). Rancang Bangun Dashboard Monitoring Keamanan Jaringan Berbasis Web Menggunakan ELK Stack. Jurnal Edukasi dan Penelitian Informatika (JEPIN), 8(1), 77-85.',
                    'link'      => 'https://doi.org/10.26418/jp.v8i1.55210',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Sommer, R., & Paxson, V. (2010). Outside the Closed World: On Using Machine Learning for Network Intrusion Detection. IEEE Symposium on Security and Privacy, 305-316.',
                    'link'      => 'https://doi.org/10.1109/SP.2010.25',
                    'jenis'     => 'internasional',
                ],
                [
                    'referensi' => 'Khraisat, A., Gondal, I., Vamplew, P., & Kamruzzaman, J. (2019). Survey of intrusion detection systems: techniques, datasets and challenges. Cybersecurity, 2(1), 20.',
                    'link'      => 'https://doi.org/10.1186/s42400-019-0038-7',
                    'jenis'     => 'internasional',
                ],
            ],

            // ===== Gita (CNN citra daun) =====
            '2507411007' => [
                [
                    'referensi' => 'Prasetyo, E., & Handayani, S. (2023). Klasifikasi Jenis Tanaman Obat Berdasarkan Citra Daun Menggunakan Convolutional Neural Network. Jurnal Teknik Informatika dan Sistem Informasi (JATISI), 10(3), 512-523.',
                    'link'      => 'https://doi.org/10.35957/jatisi.v10i3.5521',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Nurhidayat, F., & Maulana, I. (2024). Penerapan Transfer Learning MobileNetV2 untuk Identifikasi Citra Daun. Jurnal Informatika Polinema, 10(2), 187-194.',
                    'link'      => 'https://doi.org/10.33795/jip.v10i2.4876',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Wicaksono, B., & Sari, N. (2022). Identifikasi Tanaman Herbal Berdasarkan Citra Daun Menggunakan Ekstraksi Fitur dan Klasifikasi K-Nearest Neighbor. Jurnal Teknologi dan Sistem Komputer, 10(4), 245-252.',
                    'link'      => 'https://doi.org/10.14710/jtsiskom.2022.14102',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'LeCun, Y., Bengio, Y., & Hinton, G. (2015). Deep learning. Nature, 521(7553), 436-444.',
                    'link'      => 'https://doi.org/10.1038/nature14539',
                    'jenis'     => 'internasional',
                ],
                [
                    'referensi' => 'Howard, A. G., Zhu, M., Chen, B., Kalenichenko, D., Wang, W., Weyand, T., Andreetto, M., & Adam, H. (2017). MobileNets: Efficient Convolutional Neural Networks for Mobile Vision Applications. arXiv preprint arXiv:1704.04861.',
                    'link'      => 'https://arxiv.org/abs/1704.04861',
                    'jenis'     => 'internasional',
                ],
            ],

            // ===== Hendra (penjadwalan algoritma genetika) =====
            '2507411008' => [
                [
                    'referensi' => 'Saputra, H., & Lestari, M. (2023). Optimasi Penjadwalan Mata Kuliah Menggunakan Algoritma Genetika. Jurnal Teknologi Informasi dan Ilmu Komputer (JTIIK), 10(4), 801-810.',
                    'link'      => 'https://doi.org/10.25126/jtiik.2023106789',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Ramadhani, D., & Wibowo, A. (2024). Sistem Penjadwalan Perkuliahan Otomatis dengan Constraint Satisfaction dan Algoritma Genetika. Jurnal Sistem Informasi Bisnis (JSINBIS), 14(1), 22-30.',
                    'link'      => 'https://doi.org/10.21456/vol14iss1pp22-30',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Pratiwi, E., & Gunawan, R. (2022). Penerapan Algoritma Genetika untuk Penjadwalan Mata Pelajaran di Sekolah Menengah. Jurnal Ilmiah Teknologi Informasi Terapan (JITTER), 8(3), 201-209.',
                    'link'      => 'https://doi.org/10.33197/jitter.vol8.iss3.2022.871',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Holland, J. H. (1992). Adaptation in Natural and Artificial Systems. MIT Press, Cambridge, MA.',
                    'link'      => 'https://mitpress.mit.edu/9780262581110/adaptation-in-natural-and-artificial-systems/',
                    'jenis'     => 'internasional',
                ],
                [
                    'referensi' => 'Pillay, N. (2014). A survey of school timetabling research. Annals of Operations Research, 218(1), 261-293.',
                    'link'      => 'https://doi.org/10.1007/s10479-013-1321-8',
                    'jenis'     => 'internasional',
                ],
            ],

            // ===== Indah (ketua Kelompok C: captive portal RADIUS) =====
            '2507411009' => [
                [
                    'referensi' => 'Ramadhan, I., & Puspita, W. (2023). Implementasi Captive Portal dengan Autentikasi RADIUS pada Jaringan Hotspot Kampus. Jurnal Teknik Informatika, 16(1), 55-64.',
                    'link'      => 'https://doi.org/10.15408/jti.v16i1.31205',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Setiawan, Y., & Lubis, H. (2023). Analisis Keamanan Jaringan Nirkabel WPA2-Enterprise Menggunakan FreeRADIUS dan Active Directory. Jurnal Sistem Komputer dan Informatika (JSON), 5(1), 90-99.',
                    'link'      => 'https://doi.org/10.30865/json.v5i1.6321',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Maulidin, S., & Kurnia, E. (2024). Perancangan Manajemen Bandwidth dan Autentikasi Pengguna Hotspot Berbasis MikroTik. Jurnal Informatika dan Rekayasa Komputer (JAKAKOM), 4(1), 38-46.',
                    'link'      => 'https://doi.org/10.33998/jakakom.2024.4.1.1203',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Rigney, C., Willens, S., Rubens, A., & Simpson, W. (2000). Remote Authentication Dial In User Service (RADIUS). RFC 2865, IETF.',
                    'link'      => 'https://www.rfc-editor.org/rfc/rfc2865',
                    'jenis'     => 'internasional',
                ],
                [
                    'referensi' => 'Aboba, B., Blunk, L., Vollbrecht, J., Carlson, J., & Levkowetz, H. (2004). Extensible Authentication Protocol (EAP). RFC 3748, IETF.',
                    'link'      => 'https://www.rfc-editor.org/rfc/rfc3748',
                    'jenis'     => 'internasional',
                ],
            ],

            // ===== Kartika (ketua Kelompok D: augmented reality) =====
            '2507411011' => [
                [
                    'referensi' => 'Aditya, R., & Safitri, L. (2023). Pengembangan Aplikasi Augmented Reality Pengenalan Perangkat Keras Komputer Menggunakan Unity dan Vuforia. Jurnal Teknologi Informasi dan Multimedia, 5(2), 130-139.',
                    'link'      => 'https://doi.org/10.35746/jtim.v5i2.412',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Hidayati, N., & Kusnadi, A. (2022). Pemanfaatan Marker-Based Augmented Reality sebagai Media Pembelajaran Interaktif. Jurnal Teknologi Informasi dan Ilmu Komputer (JTIIK), 9(6), 1189-1198.',
                    'link'      => 'https://doi.org/10.25126/jtiik.2022966421',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Susanto, T., & Amalia, P. (2024). Evaluasi Aplikasi Media Pembelajaran Augmented Reality dengan Metode Multimedia Development Life Cycle (MDLC). Jurnal Sistem Informasi dan Teknologi (SINTEK), 4(1), 25-33.',
                    'link'      => 'https://doi.org/10.31294/sintek.v4i1.3012',
                    'jenis'     => 'nasional',
                ],
                [
                    'referensi' => 'Azuma, R. T. (1997). A Survey of Augmented Reality. Presence: Teleoperators and Virtual Environments, 6(4), 355-385.',
                    'link'      => 'https://doi.org/10.1162/pres.1997.6.4.355',
                    'jenis'     => 'internasional',
                ],
                [
                    'referensi' => 'Billinghurst, M., Clark, A., & Lee, G. (2015). A Survey of Augmented Reality. Foundations and Trends in Human-Computer Interaction, 8(2-3), 73-272.',
                    'link'      => 'https://doi.org/10.1561/1100000049',
                    'jenis'     => 'internasional',
                ],
            ],
        ];

        // Anggota kelompok memakai daftar referensi yang sama dengan ketuanya
        foreach (['2507411004'] as $nimAnggota) {
            $referensi[$nimAnggota] = $referensi['2507411002'];
        }
        foreach (['2507411005'] as $nimAnggota) {
            $referensi[$nimAnggota] = $referensi['2507411003'];
        }
        foreach (['2507411010'] as $nimAnggota) {
            $referensi[$nimAnggota] = $referensi['2507411009'];
        }
        foreach (['2507411012'] as $nimAnggota) {
            $referensi[$nimAnggota] = $referensi['2507411011'];
        }
        $rows = [];

        foreach ($referensi as $nim => $daftar) {
            // Tiap mahasiswa demo hanya punya satu pembahasan.
            $pembahasanId = $this->idWhere('pembahasan', [
                'mahasiswa_id' => $this->idOf('mahasiswa', 'nim', $nim),
            ]);

            foreach ($daftar as $ref) {
                $rows[] = ['pembahasan_id' => $pembahasanId] + $ref;
            }
        }

        $this->insert('referensi_pembahasan', $rows, false);
    }
}

class Grup5PembahasanSeeder extends Seeder
{
    public function run()
    {
        (new TopikSeederComponent())->run();
        (new TopikDosenSeederComponent())->run();
        (new PembahasanSeederComponent())->run();
        (new ReferensiPembahasanSeederComponent())->run();
    }
}