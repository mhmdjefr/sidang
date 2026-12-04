<?php

require_once __DIR__ . '/MailHelper.php';
require_once __DIR__ . '/../config/database.php';

class NotificationMailer
{
    /**
     * Kirim notifikasi pembuatan akun mahasiswa baru oleh komite.
     */
    public static function sendAkunBaruMahasiswa(array $data)
    {
        $email = trim((string) ($data['email'] ?? ''));
        if ($email === '') {
            return ['ok' => false, 'error' => 'Email mahasiswa kosong'];
        }

        $statusLabel = (($data['status'] ?? 'aktif') === 'aktif') ? 'Aktif' : 'Nonaktif';

        return MailHelper::sendTemplate(
            $email,
            'Akun Portal SIDANG Mahasiswa Telah Dibuat',
            'Selamat Datang di Portal SIDANG',
            $data['nama'] ?? 'Mahasiswa',
            'Akun mahasiswa Anda pada Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ telah dibuat oleh Komite. Gunakan kredensial berikut untuk masuk:',
            [
                'Nama'          => $data['nama'] ?? '-',
                'NIM / Username'=> $data['nim'] ?? '-',
                'Password Awal' => $data['nim'] ?? '-',
                'Program Studi' => $data['prodi'] ?? '-',
                'Kelas'         => $data['kelas'] ?? '-',
                'Status Akun'   => $statusLabel,
            ],
            'Demi keamanan akun Anda, segera ubah password setelah berhasil login.',
            'Login ke Portal SIDANG',
            '/auth'
        );
    }

    /**
     * Kirim notifikasi pembuatan akun dosen baru oleh komite.
     */
    public static function sendAkunBaruDosen(array $data)
    {
        $email = trim((string) ($data['email'] ?? ''));
        if ($email === '') {
            return ['ok' => false, 'error' => 'Email dosen kosong'];
        }

        $roles = array_map('ucfirst', (array) ($data['roles'] ?? []));
        $roleLabel = !empty($roles) ? implode(', ', $roles) : 'Dosen';
        $statusLabel = (($data['status'] ?? 'aktif') === 'aktif') ? 'Aktif' : 'Nonaktif';

        return MailHelper::sendTemplate(
            $email,
            'Akun Portal SIDANG Dosen Telah Dibuat',
            'Selamat Datang di Portal SIDANG',
            $data['nama'] ?? 'Bapak/Ibu Dosen',
            'Akun dosen Anda pada Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ telah dibuat oleh Komite. Gunakan kredensial berikut untuk masuk:',
            [
                'Nama'          => $data['nama'] ?? '-',
                'NIP / Username'=> $data['nip'] ?? '-',
                'Password Awal' => $data['nip'] ?? '-',
                'Role'          => $roleLabel,
                'Status Akun'   => $statusLabel,
            ],
            'Demi keamanan akun Anda, segera ubah password setelah berhasil login.',
            'Login ke Portal SIDANG',
            '/auth'
        );
    }

    /**
     * Kirim notifikasi hasil verifikasi pengajuan pembahasan/skripsi (diterima/ditolak) ke mahasiswa terkait.
     */
    public static function sendPendaftaranPembahasanResult($pendaftaranId, $accepted, $alasan = '')
    {
        global $conn;
        $db = $conn;

        $stmt = $db->prepare(
            "SELECT p.kelompok_id,
                    k.nama_kelompok,
                    k.jenis_penelitian
               FROM pendaftaran p
               JOIN kelompok k ON k.id = p.kelompok_id
              WHERE p.id = ?
              LIMIT 1"
        );
        $stmt->execute([(int) $pendaftaranId]);
        $info = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$info) {
            return ['sent' => 0, 'errors' => ['Data pendaftaran tidak ditemukan']];
        }

        $kelompokId = (int) $info['kelompok_id'];

        $stmtMhs = $db->prepare(
            "SELECT m.id,
                    m.nim,
                    m.nama,
                    a.email,
                    COALESCE(NULLIF(pb.judul, ''), NULLIF(pb.sub_judul, ''), '-') AS judul
               FROM anggota_kelompok ak
               JOIN mahasiswa m ON m.id = ak.mahasiswa_id
               JOIN akun a ON a.id = m.akun_id
               LEFT JOIN pendaftaran_pembahasan pp
                 ON pp.pendaftaran_id = ? AND pp.mahasiswa_id = m.id
               LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
              WHERE ak.kelompok_id = ?
                AND ak.status_konfirmasi IN ('disetujui', 'menunggu')"
        );
        $stmtMhs->execute([(int) $pendaftaranId, $kelompokId]);
        $students = $stmtMhs->fetchAll(PDO::FETCH_ASSOC);

        $pembimbingNama = '-';
        if ($accepted) {
            $stmtDsn = $db->prepare(
                "SELECT d.nama
                   FROM dosen_pembimbing_kelompok dpk
                   JOIN dosen d ON d.id = dpk.dosen_id
                  WHERE dpk.kelompok_id = ? AND dpk.status = 'aktif'
                  ORDER BY dpk.id ASC
                  LIMIT 1"
            );
            $stmtDsn->execute([$kelompokId]);
            $pembimbingNama = $stmtDsn->fetchColumn() ?: 'Belum ditetapkan';
        }

        $sent   = 0;
        $errors = [];

        foreach ($students as $mhs) {
            $email = trim((string) ($mhs['email'] ?? ''));
            if ($email === '') {
                continue;
            }

            if ($accepted) {
                $res = MailHelper::sendTemplate(
                    $email,
                    'Pengajuan Skripsi / Pembahasan Diterima',
                    'Pengajuan Pembahasan Diterima',
                    $mhs['nama'],
                    'Pengajuan materi/pembahasan skripsi Anda telah diverifikasi dan DITERIMA oleh Komite.',
                    [
                        'NIM'              => $mhs['nim'],
                        'Kelompok'         => $info['nama_kelompok'],
                        'Judul'            => $mhs['judul'],
                        'Dosen Pembimbing' => $pembimbingNama,
                    ],
                    'Silakan melanjutkan proses bimbingan sesuai jadwal yang telah ditentukan.',
                    'Buka Portal Mahasiswa',
                    '/mahasiswa'
                );
            } else {
                $res = MailHelper::sendTemplate(
                    $email,
                    'Pengajuan Skripsi / Pembahasan Ditolak',
                    'Pengajuan Pembahasan Ditolak',
                    $mhs['nama'],
                    'Mohon maaf, pengajuan materi/pembahasan skripsi Anda DITOLAK oleh Komite.',
                    [
                        'NIM'              => $mhs['nim'],
                        'Kelompok'         => $info['nama_kelompok'],
                        'Judul'            => $mhs['judul'],
                        'Alasan Penolakan' => $alasan !== '' ? $alasan : '-',
                    ],
                    'Silakan perbaiki usulan materi sesuai catatan komite dan ajukan kembali.',
                    'Perbaiki Pengajuan',
                    '/mahasiswa/pengajuan-materi'
                );
            }

            if ($res['ok']) {
                $sent++;
            } else {
                $errors[] = $email . ': ' . ($res['error'] ?? 'Gagal kirim');
            }
        }

        return ['sent' => $sent, 'errors' => $errors];
    }

    /**
     * Kirim notifikasi pembagian bimbingan ke dosen pembimbing dan mahasiswa terkait.
     */
    public static function sendPembagianBimbingan($dosenId, array $mahasiswaIds, $isUpdate = false)
    {
        global $conn;
        $db = $conn;

        $mahasiswaIds = array_values(array_unique(array_filter(array_map('intval', $mahasiswaIds), fn($id) => $id > 0)));
        if (empty($mahasiswaIds)) {
            return ['sent' => 0, 'errors' => []];
        }

        $stmtDosen = $db->prepare(
            "SELECT d.nama, d.nip, a.email
               FROM dosen d
               JOIN akun a ON a.id = d.akun_id
              WHERE d.id = ?
              LIMIT 1"
        );
        $stmtDosen->execute([(int) $dosenId]);
        $dosen = $stmtDosen->fetch(PDO::FETCH_ASSOC);
        if (!$dosen) {
            return ['sent' => 0, 'errors' => ['Data dosen tidak ditemukan']];
        }

        $placeholders = implode(',', array_fill(0, count($mahasiswaIds), '?'));
        $stmtMhs = $db->prepare(
            "SELECT m.id AS mahasiswa_id,
                    COALESCE(k.nama_kelompok, 'Individu') AS nama_kelompok,
                    m.nama,
                    m.nim,
                    a.email
               FROM bimbingan_mahasiswa bm
               JOIN mahasiswa m ON m.id = bm.mahasiswa_id
               JOIN akun a ON a.id = m.akun_id
               LEFT JOIN (
                   SELECT ak.mahasiswa_id, MAX(k.nama_kelompok) AS nama_kelompok
                   FROM anggota_kelompok ak
                   JOIN kelompok k ON k.id = ak.kelompok_id
                   WHERE ak.status_konfirmasi = 'disetujui'
                   GROUP BY ak.mahasiswa_id
               ) k ON k.mahasiswa_id = m.id
              WHERE bm.dosen_id = ? AND bm.status = 'aktif'
                AND m.id IN ({$placeholders})
              ORDER BY k.nama_kelompok ASC, m.nama ASC"
        );
        $stmtMhs->execute(array_merge([(int) $dosenId], $mahasiswaIds));
        $rows = $stmtMhs->fetchAll(PDO::FETCH_ASSOC);

        $sent   = 0;
        $errors = [];

        // 1. Email ke Dosen Pembimbing
        $daftarMahasiswa = [];
        foreach ($rows as $r) {
            $daftarMahasiswa[] = "{$r['nama']} ({$r['nim']}) - {$r['nama_kelompok']}";
        }
        $dosenEmail = trim((string) ($dosen['email'] ?? ''));
        if ($dosenEmail !== '' && !empty($daftarMahasiswa)) {
            $judulDosen = $isUpdate
                ? 'Pembaruan Daftar Mahasiswa Bimbingan'
                : 'Penugasan Dosen Pembimbing Skripsi';
            $introDosen = $isUpdate
                ? 'Komite telah memperbarui daftar mahasiswa bimbingan Anda.'
                : 'Komite telah menetapkan Anda sebagai Dosen Pembimbing untuk mahasiswa berikut.';

            $res = MailHelper::sendTemplate(
                $dosenEmail,
                $judulDosen,
                $judulDosen,
                $dosen['nama'],
                $introDosen,
                [
                    'Jumlah Mahasiswa' => count($daftarMahasiswa) . ' Mahasiswa',
                    'Daftar Bimbingan' => implode('; ', $daftarMahasiswa),
                ],
                'Silakan cek menu Mahasiswa Bimbingan pada Portal SIDANG untuk detail topik masing-masing mahasiswa.',
                'Lihat Mahasiswa Bimbingan',
                '/dosen/mahasiswa-bimbingan'
            );
            if ($res['ok']) {
                $sent++;
            } else {
                $errors[] = $dosenEmail . ': ' . ($res['error'] ?? 'Gagal kirim');
            }
        }

        // 2. Email ke masing-masing Mahasiswa
        foreach ($rows as $r) {
            $mhsEmail = trim((string) ($r['email'] ?? ''));
            if ($mhsEmail === '') {
                continue;
            }
            $res = MailHelper::sendTemplate(
                $mhsEmail,
                'Penetapan Dosen Pembimbing Skripsi',
                'Dosen Pembimbing Telah Ditetapkan',
                $r['nama'],
                'Komite telah menetapkan dosen pembimbing untuk proses bimbingan skripsi Anda.',
                [
                    'NIM'              => $r['nim'],
                    'Kelompok'         => $r['nama_kelompok'],
                    'Dosen Pembimbing' => $dosen['nama'],
                    'NIP'              => $dosen['nip'],
                ],
                'Silakan segera menghubungi dosen pembimbing Anda untuk memulai sesi bimbingan.',
                'Buka Menu Bimbingan',
                '/mahasiswa/bimbingan-proposal'
            );
            if ($res['ok']) {
                $sent++;
            } else {
                $errors[] = $mhsEmail . ': ' . ($res['error'] ?? 'Gagal kirim');
            }
        }

        return ['sent' => $sent, 'errors' => $errors];
    }

    /**
     * Kirim notifikasi jadwal sidang (baru/diperbarui) ke mahasiswa peserta dan dosen penguji.
     */
    public static function sendJadwalSidangByPendaftaran($pendaftaranSidangId, $isUpdate = false)
    {
        global $conn;
        $db = $conn;

        $stmt = $db->prepare(
            "SELECT s.id,
                    s.jenis_sidang,
                    s.tanggal,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                    s.lokasi,
                    k.nama_kelompok
               FROM sidang s
               JOIN kelompok k ON k.id = s.kelompok_id
              WHERE s.pendaftaran_sidang_id = ?
              LIMIT 1"
        );
        $stmt->execute([(int) $pendaftaranSidangId]);
        $sidang = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sidang) {
            return ['sent' => 0, 'errors' => ['Data sidang tidak ditemukan']];
        }

        return self::sendJadwalSidang($sidang, $isUpdate);
    }

    /**
     * Kirim notifikasi jadwal sidang berdasarkan ID sidang.
     */
    public static function sendJadwalSidangById($sidangId, $isUpdate = false)
    {
        global $conn;
        $db = $conn;

        $stmt = $db->prepare(
            "SELECT s.id,
                    s.jenis_sidang,
                    s.tanggal,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                    s.lokasi,
                    k.nama_kelompok
               FROM sidang s
               JOIN kelompok k ON k.id = s.kelompok_id
              WHERE s.id = ?
              LIMIT 1"
        );
        $stmt->execute([(int) $sidangId]);
        $sidang = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sidang) {
            return ['sent' => 0, 'errors' => ['Data sidang tidak ditemukan']];
        }

        return self::sendJadwalSidang($sidang, $isUpdate);
    }

    private static function sendJadwalSidang(array $sidang, $isUpdate)
    {
        global $conn;
        $db = $conn;

        $sidangId = (int) $sidang['id'];
        $jenisLabel = (strtolower((string) $sidang['jenis_sidang']) === 'proposal')
            ? 'Seminar Proposal'
            : 'Sidang Skripsi';
        $tanggalFormatted = date('d M Y', strtotime($sidang['tanggal']));
        $waktuFormatted   = $sidang['jam_mulai'] . ' - ' . $sidang['jam_selesai'];

        // Ambil peserta mahasiswa
        $stmtMhs = $db->prepare(
            "SELECT m.nama, m.nim, a.email
               FROM peserta_sidang ps
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               JOIN akun a ON a.id = m.akun_id
              WHERE ps.sidang_id = ?
              ORDER BY m.nama ASC"
        );
        $stmtMhs->execute([$sidangId]);
        $students = $stmtMhs->fetchAll(PDO::FETCH_ASSOC);

        // Ambil dosen penguji
        $stmtPenguji = $db->prepare(
            "SELECT pj.peran_penguji, d.nama, d.nip, a.email
               FROM penguji_sidang pj
               JOIN dosen d ON d.id = pj.dosen_id
               JOIN akun a ON a.id = d.akun_id
              WHERE pj.sidang_id = ?
              ORDER BY pj.peran_penguji ASC"
        );
        $stmtPenguji->execute([$sidangId]);
        $examiners = $stmtPenguji->fetchAll(PDO::FETCH_ASSOC);

        $pengujiText = [];
        foreach ($examiners as $ex) {
            $peran = str_replace('_', ' ', ucfirst((string) $ex['peran_penguji']));
            $pengujiText[] = "{$peran}: {$ex['nama']}";
        }
        $pesertaText = [];
        foreach ($students as $st) {
            $pesertaText[] = "{$st['nama']} ({$st['nim']})";
        }

        $sent   = 0;
        $errors = [];

        // 1. Kirim ke Mahasiswa peserta
        foreach ($students as $st) {
            $email = trim((string) ($st['email'] ?? ''));
            if ($email === '') {
                continue;
            }
            $subject = ($isUpdate ? 'Pembaruan Jadwal ' : 'Jadwal ') . $jenisLabel;
            $intro   = $isUpdate
                ? "Jadwal {$jenisLabel} Anda telah diperbarui oleh Komite."
                : "Jadwal {$jenisLabel} Anda telah ditetapkan oleh Komite.";

            $res = MailHelper::sendTemplate(
                $email,
                $subject,
                $subject,
                $st['nama'],
                $intro,
                [
                    'Jenis Sidang'  => $jenisLabel,
                    'Kelompok'      => $sidang['nama_kelompok'],
                    'Tanggal'       => $tanggalFormatted,
                    'Waktu'         => $waktuFormatted,
                    'Lokasi'        => $sidang['lokasi'],
                    'Tim Penguji'   => !empty($pengujiText) ? implode(' | ', $pengujiText) : '-',
                ],
                'Harap hadir tepat waktu dan mempersiapkan berkas yang diperlukan.',
                'Lihat Jadwal Saya',
                '/mahasiswa/jadwal'
            );
            if ($res['ok']) {
                $sent++;
            } else {
                $errors[] = $email . ': ' . ($res['error'] ?? 'Gagal kirim');
            }
        }

        // 2. Kirim ke Dosen Penguji
        foreach ($examiners as $ex) {
            $email = trim((string) ($ex['email'] ?? ''));
            if ($email === '') {
                continue;
            }
            $peranLabel = str_replace('_', ' ', ucfirst((string) $ex['peran_penguji']));
            $subject = ($isUpdate ? 'Pembaruan Jadwal Menguji ' : 'Penugasan Menguji ') . $jenisLabel;
            $intro   = $isUpdate
                ? "Jadwal menguji {$jenisLabel} Anda telah diperbarui oleh Komite."
                : "Anda ditugaskan sebagai {$peranLabel} pada jadwal {$jenisLabel} berikut.";

            $res = MailHelper::sendTemplate(
                $email,
                $subject,
                $subject,
                $ex['nama'],
                $intro,
                [
                    'Peran Penguji' => $peranLabel,
                    'Jenis Sidang'  => $jenisLabel,
                    'Peserta'       => !empty($pesertaText) ? implode(', ', $pesertaText) : '-',
                    'Kelompok'      => $sidang['nama_kelompok'],
                    'Tanggal'       => $tanggalFormatted,
                    'Waktu'         => $waktuFormatted,
                    'Lokasi'        => $sidang['lokasi'],
                ],
                'Silakan cek Jadwal Penguji pada Portal SIDANG untuk detail lebih lanjut.',
                'Lihat Jadwal Penguji',
                '/dosen/jadwal-penguji'
            );
            if ($res['ok']) {
                $sent++;
            } else {
                $errors[] = $email . ': ' . ($res['error'] ?? 'Gagal kirim');
            }
        }

        return ['sent' => $sent, 'errors' => $errors];
    }

    // ─────────────────────────────────────────────────────────────────
    //  BIMBINGAN NOTIFICATIONS
    // ─────────────────────────────────────────────────────────────────

    /**
     * Notifikasi ke DOSEN ketika mahasiswa memesan slot bimbingan.
     * Dipanggil oleh controllers/mahasiswa/BimbinganProposal.php setelah createBooking().
     *
     * @param int    $bimbinganId  ID baris di tabel `bimbingan`
     */
    public static function sendBimbinganDiajukan(int $bimbinganId)
    {
        global $conn;
        $db = $conn;

        $stmt = $db->prepare(
            "SELECT
                 b.tahap,
                 m.nama  AS nama_mhs,
                 m.nim,
                 a_mhs.email AS email_mhs,
                 d.nama  AS nama_dosen,
                 a_dos.email AS email_dosen,
                 j.tanggal,
                 TIME_FORMAT(j.jam_mulai,'%H:%i')  AS jam_mulai,
                 TIME_FORMAT(j.jam_selesai,'%H:%i') AS jam_selesai,
                 j.tempat
               FROM bimbingan b
               JOIN mahasiswa m   ON m.id  = b.mahasiswa_id
               JOIN akun a_mhs    ON a_mhs.id = m.akun_id
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
               JOIN dosen d       ON d.id  = j.dosen_id
               JOIN akun a_dos    ON a_dos.id = d.akun_id
              WHERE b.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $bimbinganId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'error' => 'Bimbingan tidak ditemukan'];
        }

        $tahapLabel = $row['tahap'] === 'skripsi' ? 'Skripsi' : 'Proposal';
        $tgl = date('d F Y', strtotime($row['tanggal']));

        return MailHelper::sendTemplate(
            $row['email_dosen'],
            "Permintaan Bimbingan {$tahapLabel} — {$row['nama_mhs']}",
            "Permintaan Bimbingan {$tahapLabel} Baru",
            $row['nama_dosen'],
            "Mahasiswa berikut mengajukan permintaan jadwal bimbingan {$tahapLabel}:",
            [
                'Mahasiswa' => $row['nama_mhs'] . ' (' . $row['nim'] . ')',
                'Tanggal'   => $tgl,
                'Waktu'     => $row['jam_mulai'] . ' – ' . $row['jam_selesai'] . ' WIB',
                'Tempat'    => $row['tempat'] ?: '-',
                'Tahap'     => $tahapLabel,
            ],
            'Silakan tinjau dan konfirmasi jadwal bimbingan pada portal.',
            'Lihat Bimbingan',
            '/dosen/bimbingan-' . strtolower($tahapLabel)
        );
    }

    /**
     * Notifikasi ke MAHASISWA ketika dosen menyetujui atau meminta revisi logbook.
     * Dipanggil oleh controllers/dosen/BimbinganProposal.php setelah reviewLogbook().
     *
     * @param int    $logbookId  ID baris di tabel `logbook_mahasiswa`
     * @param string $status     'disetujui' | 'revisi'
     * @param string $catatan    Catatan dosen
     */
    public static function sendLogbookReviewed(int $logbookId, string $status, string $catatan = '')
    {
        global $conn;
        $db = $conn;

        $stmt = $db->prepare(
            "SELECT
                 l.materi_pembahasan,
                 l.status AS logbook_status,
                 b.tahap,
                 m.nama  AS nama_mhs,
                 a_mhs.email AS email_mhs,
                 d.nama  AS nama_dosen,
                 j.tanggal,
                 TIME_FORMAT(j.jam_mulai,'%H:%i')  AS jam_mulai,
                 TIME_FORMAT(j.jam_selesai,'%H:%i') AS jam_selesai
               FROM logbook_mahasiswa l
               JOIN bimbingan b ON b.id = l.bimbingan_id
               JOIN mahasiswa m ON m.id = b.mahasiswa_id
               JOIN akun a_mhs  ON a_mhs.id = m.akun_id
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
               JOIN dosen d     ON d.id = j.dosen_id
              WHERE l.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $logbookId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'error' => 'Logbook tidak ditemukan'];
        }

        $tahapLabel   = $row['tahap'] === 'skripsi' ? 'Skripsi' : 'Proposal';
        $statusLabel  = $status === 'disetujui' ? 'Disetujui ✓' : 'Perlu Perbaikan';
        $tgl          = date('d F Y', strtotime($row['tanggal']));
        $detailCatatan = ($catatan !== '') ? $catatan : '-';

        return MailHelper::sendTemplate(
            $row['email_mhs'],
            "Logbook Bimbingan {$tahapLabel} — {$statusLabel}",
            "Review Logbook Bimbingan {$tahapLabel}",
            $row['nama_mhs'],
            "Dosen pembimbing Anda ({$row['nama_dosen']}) telah me-review logbook bimbingan {$tahapLabel}:",
            [
                'Status'            => $statusLabel,
                'Tanggal Bimbingan' => $tgl,
                'Waktu'             => $row['jam_mulai'] . ' – ' . $row['jam_selesai'] . ' WIB',
                'Materi'            => mb_substr($row['materi_pembahasan'], 0, 120),
                'Catatan Dosen'     => $detailCatatan,
            ],
            $status === 'revisi'
                ? 'Silakan perbaiki logbook sesuai catatan dosen dan ajukan kembali.'
                : 'Logbook Anda telah disetujui. Terus semangat!',
            'Lihat Logbook',
            '/mahasiswa/bimbingan-' . strtolower($tahapLabel)
        );
    }

    /**
     * Notifikasi ke MAHASISWA (dan opsional ke DOSEN) ketika persetujuan pembimbing
     * dibuat secara otomatis (setelah memenuhi minimal bimbingan).
     *
     * @param int    $mahasiswaId
     * @param string $tahap        'proposal' | 'skripsi'
     * @param int    $jumlahDisetujui
     * @param int    $minimal
     */
    public static function sendAutoPersetujuanDibuat(int $mahasiswaId, string $tahap, int $jumlahDisetujui, int $minimal)
    {
        global $conn;
        $db = $conn;

        $stmt = $db->prepare(
            "SELECT m.nama, a.email
               FROM mahasiswa m
               JOIN akun a ON a.id = m.akun_id
              WHERE m.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $mahasiswaId]);
        $mhs = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$mhs) {
            return ['ok' => false, 'error' => 'Mahasiswa tidak ditemukan'];
        }

        $tahapLabel  = $tahap === 'skripsi' ? 'Skripsi' : 'Proposal';
        $ajukanLabel = $tahap === 'skripsi' ? 'Sidang Skripsi' : 'Seminar Proposal';

        return MailHelper::sendTemplate(
            $mhs['email'],
            "Persetujuan Pembimbing {$tahapLabel} Telah Dibuat Otomatis",
            "Persetujuan Pembimbing {$tahapLabel} Dibuat",
            $mhs['nama'],
            "Selamat! Anda telah memenuhi syarat minimal bimbingan {$tahapLabel} ({$jumlahDisetujui}/{$minimal} logbook disetujui). Persetujuan pembimbing telah dibuat secara otomatis dan menunggu konfirmasi dosen.",
            [
                'Tahap'              => $tahapLabel,
                'Logbook Disetujui'  => "{$jumlahDisetujui} dari {$minimal} minimal",
                'Status Persetujuan' => 'Menunggu Konfirmasi Dosen',
            ],
            "Pantau status persetujuan pada halaman Bimbingan {$tahapLabel} Anda.",
            "Lihat Bimbingan {$tahapLabel}",
            '/mahasiswa/bimbingan-' . strtolower($tahapLabel)
        );
    }
}
