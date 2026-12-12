<?php

require_once __DIR__ . '/../config/database.php';

class JadwalPengujiModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Ambil ID dosen berdasarkan akun yang sedang login.
     */
    public function getDosenIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE akun_id = :akun_id LIMIT 1');
        $stmt->execute([':akun_id' => (int) $akunId]);
        $dosenId = $stmt->fetchColumn();

        return $dosenId === false ? null : (int) $dosenId;
    }

    public function getStats($akunId, $tanggalMulai, $tanggalSelesai)
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT s.id) AS agenda_minggu_ini,
                    COUNT(DISTINCT CASE
                        WHEN s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal') THEN s.id
                    END) AS seminar_proposal,
                    COUNT(DISTINCT CASE
                        WHEN s.jenis_sidang = 'skripsi' THEN s.id
                    END) AS sidang_skripsi,
                    COUNT(DISTINCT peserta.mahasiswa_id) AS total_mahasiswa
               FROM sidang s
               JOIN penguji_sidang pj ON pj.sidang_id = s.id
               JOIN dosen d ON d.id = pj.dosen_id
          LEFT JOIN peserta_sidang peserta ON peserta.sidang_id = s.id
              WHERE d.akun_id = :akun_id
                AND s.tanggal BETWEEN :tanggal_mulai AND :tanggal_selesai"
        );
        $stmt->execute([
            ':akun_id' => (int) $akunId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'agenda_minggu_ini' => (int) ($stats['agenda_minggu_ini'] ?? 0),
            'seminar_proposal' => (int) ($stats['seminar_proposal'] ?? 0),
            'sidang_skripsi' => (int) ($stats['sidang_skripsi'] ?? 0),
            'total_mahasiswa' => (int) ($stats['total_mahasiswa'] ?? 0),
        ];
    }

    public function getDashboardSummary($akunId, $tanggalMulai, $tanggalSelesai)
    {
        $weekStats = $this->getStats($akunId, $tanggalMulai, $tanggalSelesai);

        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT ps.id) AS total_mahasiswa,
                    COUNT(DISTINCT CASE
                        WHEN s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal') THEN ps.id
                    END) AS total_sempro,
                    COUNT(DISTINCT CASE
                        WHEN s.jenis_sidang = 'skripsi' THEN ps.id
                    END) AS total_skripsi,
                    COUNT(DISTINCT CASE
                        WHEN s.status <> 'dibatalkan'
                         AND NOT EXISTS (
                             SELECT 1 FROM penilaian_sidang pn
                              WHERE pn.peserta_sidang_id = ps.id
                                AND pn.penguji_sidang_id = own_pj.id
                         )
                        THEN ps.id
                    END) AS belum_dinilai,
                    COUNT(DISTINCT CASE
                        WHEN s.status <> 'selesai'
                         AND s.status <> 'dibatalkan'
                         AND EXISTS (
                             SELECT 1 FROM penilaian_sidang pn
                              WHERE pn.peserta_sidang_id = ps.id
                                AND pn.penguji_sidang_id = own_pj.id
                         )
                         AND COALESCE(ps.hasil, '') <> 'revisi'
                        THEN ps.id
                    END) AS menunggu_revisi,
                    COUNT(DISTINCT CASE
                        WHEN ps.hasil = 'revisi' THEN ps.id
                    END) AS revisi_perlu_acc,
                    COUNT(DISTINCT CASE
                        WHEN s.status = 'selesai'
                         AND COALESCE(ps.hasil, '') <> 'revisi'
                        THEN ps.id
                    END) AS selesai_lulus
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
               JOIN penguji_sidang own_pj ON own_pj.sidang_id = s.id
               JOIN dosen d ON d.id = own_pj.dosen_id
              WHERE d.akun_id = :akun_id"
        );
        $stmt->execute([':akun_id' => (int) $akunId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $belumDinilai = (int) ($row['belum_dinilai'] ?? 0);
        $revisiPerluAcc = (int) ($row['revisi_perlu_acc'] ?? 0);

        return array_merge($weekStats, [
            'total_mahasiswa' => (int) ($row['total_mahasiswa'] ?? 0),
            'total_sempro' => (int) ($row['total_sempro'] ?? 0),
            'total_skripsi' => (int) ($row['total_skripsi'] ?? 0),
            'perlu_penilaian' => $belumDinilai + $revisiPerluAcc,
            'belum_dinilai' => $belumDinilai,
            'menunggu_revisi' => (int) ($row['menunggu_revisi'] ?? 0),
            'revisi_perlu_acc' => $revisiPerluAcc,
            'selesai_lulus' => (int) ($row['selesai_lulus'] ?? 0),
        ]);
    }

    public function countAssignedStudents($akunId)
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT ps.id)
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
               JOIN penguji_sidang own_pj ON own_pj.sidang_id = s.id
               JOIN dosen d ON d.id = own_pj.dosen_id
              WHERE d.akun_id = :akun_id"
        );
        $stmt->execute([':akun_id' => (int) $akunId]);

        return (int) $stmt->fetchColumn();
    }

    public function getAssignedStudents($akunId, $limit = 5, $offset = 0)
    {
        $stmt = $this->db->prepare(
            "SELECT ps.id AS peserta_sidang_id,
                    s.id AS sidang_id,
                    s.tanggal,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                    s.lokasi,
                    s.jenis_sidang,
                    s.status AS status_sidang,
                    ps.hasil,
                    m.id AS mahasiswa_id,
                    m.nama,
                    m.nim,
                    prodi.nama AS program_studi,
                    prodi.kode AS kode_prodi,
                    kelas.nama AS nama_kelas,
                    EXISTS (
                        SELECT 1 FROM penilaian_sidang pn
                         WHERE pn.peserta_sidang_id = ps.id
                           AND pn.penguji_sidang_id = own_pj.id
                    ) AS sudah_dinilai
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
               JOIN penguji_sidang own_pj ON own_pj.sidang_id = s.id
               JOIN dosen d ON d.id = own_pj.dosen_id
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               JOIN program_studi prodi ON prodi.id = m.program_studi_id
          LEFT JOIN kelas ON kelas.id = m.kelas_id
              WHERE d.akun_id = :akun_id
           ORDER BY s.tanggal DESC, s.jam_mulai ASC, m.nama ASC
              LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':akun_id', (int) $akunId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $stmt->execute();

        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            [$jenisLabel, $jenisClass] = $this->sidangType($row['jenis_sidang']);
            $shortType = $jenisClass === 'proposal' ? 'Sempro' : 'Skripsi';
            $date = new DateTimeImmutable($row['tanggal']);
            $dateShort = $date->format('j') . ' ' . $months[(int) $date->format('n')] . ' ' . $date->format('Y');

            $isGraded = (int) $row['sudah_dinilai'] === 1;
            $hasil = strtolower((string) ($row['hasil'] ?? ''));
            $statusSidang = strtolower((string) ($row['status_sidang'] ?? ''));

            if ($statusSidang === 'dibatalkan') {
                $statusLabel = 'Dibatalkan';
                $statusKey = 'danger';
                $aksiLabel = 'Lihat Detail';
                $aksiPath = 'dosen/jadwal-penguji';
            } elseif (!$isGraded) {
                $statusLabel = 'Belum Dinilai';
                $statusKey = 'warning';
                $aksiLabel = 'Input Nilai';
                $aksiPath = $jenisClass === 'proposal'
                    ? 'dosen/penilaian-proposal'
                    : 'dosen/penilaian-skripsi-penguji';
            } elseif ($hasil === 'revisi') {
                $statusLabel = 'Revisi Perlu ACC';
                $statusKey = 'primary';
                $aksiLabel = 'Cek Revisi';
                $aksiPath = $jenisClass === 'proposal'
                    ? 'dosen/revisi-proposal-penguji'
                    : 'dosen/revisi-skripsi-penguji';
            } elseif ($statusSidang === 'selesai') {
                $statusLabel = 'Selesai & Lulus';
                $statusKey = 'success';
                $aksiLabel = 'Lihat Detail';
                $aksiPath = 'dosen/jadwal-penguji';
            } else {
                $statusLabel = 'Menunggu Revisi';
                $statusKey = 'info';
                $aksiLabel = 'Cek Revisi';
                $aksiPath = $jenisClass === 'proposal'
                    ? 'dosen/revisi-proposal-penguji'
                    : 'dosen/revisi-skripsi-penguji';
            }

            $rows[] = [
                'peserta_sidang_id' => (int) $row['peserta_sidang_id'],
                'sidang_id' => (int) $row['sidang_id'],
                'mahasiswa_id' => (int) $row['mahasiswa_id'],
                'nama' => $row['nama'],
                'nim' => $row['nim'],
                'program_studi' => $row['program_studi'],
                'prodi_kelas' => $row['kode_prodi'] . ' - ' . ($row['nama_kelas'] ? strtoupper($row['nama_kelas']) : 'REGULER'),
                'jenis_label' => $jenisLabel,
                'short_type' => $shortType,
                'tanggal_short' => $dateShort,
                'jam_range' => $row['jam_mulai'] . ' - ' . $row['jam_selesai'] . ' WIB',
                'lokasi' => $row['lokasi'] ?: 'Lokasi belum ditentukan',
                'status_label' => $statusLabel,
                'status_key' => $statusKey,
                'aksi_label' => $aksiLabel,
                'aksi_path' => $aksiPath,
            ];
        }

        return $rows;
    }

    public function getEventsByMonth($akunId, $tanggalMulai, $tanggalSelesai)
    {
        return $this->fetchEvents(
            $akunId,
            's.tanggal BETWEEN :tanggal_mulai AND :tanggal_selesai',
            [
                ':tanggal_mulai' => $tanggalMulai,
                ':tanggal_selesai' => $tanggalSelesai,
            ]
        );
    }

    public function getUpcoming($akunId, $tanggalMulai, $limit = 5)
    {
        $events = $this->fetchEvents(
            $akunId,
            's.tanggal >= :tanggal_mulai',
            [':tanggal_mulai' => $tanggalMulai]
        );

        return array_slice($events, 0, max(0, (int) $limit));
    }

    public function getAdvisingEventsByMonth($dosenId, $tanggalMulai, $tanggalSelesai)
    {
        return $this->fetchEvents(
            null,
            's.tanggal BETWEEN :tanggal_mulai AND :tanggal_selesai',
            [
                ':tanggal_mulai' => $tanggalMulai,
                ':tanggal_selesai' => $tanggalSelesai,
            ],
            (int) $dosenId
        );
    }

    public function getUpcomingAdvisingEvents($dosenId, $tanggalMulai, $limit = 5)
    {
        $events = $this->fetchEvents(
            null,
            's.tanggal >= :tanggal_mulai',
            [':tanggal_mulai' => $tanggalMulai],
            (int) $dosenId
        );

        return array_slice($events, 0, max(0, (int) $limit));
    }

    private function fetchEvents($akunId, $dateCondition, array $dateParams, $advisorDosenId = null)
    {
        $assignmentJoin = $advisorDosenId === null
            ? 'JOIN penguji_sidang own_pj ON own_pj.sidang_id = s.id'
            : 'LEFT JOIN penguji_sidang own_pj
                    ON own_pj.sidang_id = s.id
                   AND own_pj.dosen_id = :own_dosen_id';
        $assignmentDosenJoin = $advisorDosenId === null
            ? 'JOIN dosen d ON d.id = own_pj.dosen_id'
            : 'LEFT JOIN dosen d ON d.id = own_pj.dosen_id';
        $roleCondition = $advisorDosenId === null
            ? 'd.akun_id = :akun_id'
            : "EXISTS (
                    SELECT 1
                      FROM peserta_sidang dosen_peserta
                      JOIN bimbingan_mahasiswa dosen_bimbingan
                        ON dosen_bimbingan.mahasiswa_id = dosen_peserta.mahasiswa_id
                       AND LOWER(TRIM(dosen_bimbingan.status)) NOT IN ('', 'diajukan', 'selesai')
                     WHERE dosen_peserta.sidang_id = s.id
                       AND dosen_bimbingan.dosen_id = :advisor_dosen_id
                )";

        $stmt = $this->db->prepare(
            "SELECT s.id AS sidang_id,
                    s.tanggal,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                    s.lokasi,
                    s.jenis_sidang,
                    s.status,
                    own_pj.peran_penguji,
                    panel_pj.peran_penguji AS peran_panel,
                    panel_d.id AS panel_dosen_id,
                    panel_d.nama AS nama_panel,
                    panel_d.akun_id AS panel_akun_id,
                    pembimbing_d.id AS pembimbing_dosen_id,
                    pembimbing_d.nama AS nama_pembimbing,
                    pembimbing_d.akun_id AS pembimbing_akun_id,
                    m.id AS mahasiswa_id,
                    m.nama AS nama_mahasiswa,
                    m.nim,
                    prodi.nama AS program_studi,
                    kelas.nama AS nama_kelas,
                    pembahasan.judul,
                    pembahasan.sub_judul
               FROM sidang s
               {$assignmentJoin}
               {$assignmentDosenJoin}
               JOIN peserta_sidang peserta ON peserta.sidang_id = s.id
               JOIN mahasiswa m ON m.id = peserta.mahasiswa_id
               JOIN program_studi prodi ON prodi.id = m.program_studi_id
          LEFT JOIN kelas ON kelas.id = m.kelas_id
          LEFT JOIN pendaftaran_sidang pendaftaran_sidang
                 ON pendaftaran_sidang.id = s.pendaftaran_sidang_id
          LEFT JOIN pendaftaran_pembahasan pendaftaran_pembahasan
                 ON pendaftaran_pembahasan.pendaftaran_id = pendaftaran_sidang.pendaftaran_id
                AND pendaftaran_pembahasan.mahasiswa_id = m.id
          LEFT JOIN pembahasan
                 ON pembahasan.id = pendaftaran_pembahasan.pembahasan_id
          LEFT JOIN penguji_sidang panel_pj ON panel_pj.sidang_id = s.id
          LEFT JOIN dosen panel_d ON panel_d.id = panel_pj.dosen_id
          LEFT JOIN bimbingan_mahasiswa pembimbing_bm
                 ON pembimbing_bm.mahasiswa_id = m.id
                AND LOWER(TRIM(pembimbing_bm.status)) NOT IN ('', 'diajukan', 'selesai')
          LEFT JOIN dosen pembimbing_d ON pembimbing_d.id = pembimbing_bm.dosen_id
              WHERE {$roleCondition}
                AND {$dateCondition}
           ORDER BY s.tanggal, s.jam_mulai, s.id, m.nama, panel_pj.peran_penguji"
        );
        if ($advisorDosenId === null) {
            $stmt->bindValue(':akun_id', (int) $akunId, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':own_dosen_id', $advisorDosenId, PDO::PARAM_INT);
            $stmt->bindValue(':advisor_dosen_id', $advisorDosenId, PDO::PARAM_INT);
        }
        foreach ($dateParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        $events = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $sidangId = (int) $row['sidang_id'];
            if (!isset($events[$sidangId])) {
                [$jenisLabel, $jenisClass] = $this->sidangType($row['jenis_sidang']);

                $events[$sidangId] = [
                    'id' => $sidangId,
                    'tanggal' => $row['tanggal'],
                    'jam_mulai' => $row['jam_mulai'],
                    'jam_selesai' => $row['jam_selesai'],
                    'lokasi' => $row['lokasi'],
                    'jenis_sidang' => $row['jenis_sidang'],
                    'jenis_label' => $jenisLabel,
                    'jenis_class' => $jenisClass,
                    'status' => $row['status'],
                    'status_label' => $this->statusLabel($row['status']),
                    'peran_penguji' => $row['peran_penguji'],
                    'peran_label' => $row['peran_penguji'] === null
                        ? 'Pembimbing'
                        : $this->roleLabel($row['peran_penguji']),
                    'judul' => $row['judul'] ?? '',
                    'sub_judul' => $row['sub_judul'] ?? '',
                    'peserta' => [],
                    'dewan_penguji' => [],
                ];
                if ($advisorDosenId !== null && $row['peran_penguji'] !== null) {
                    $events[$sidangId]['peran_label'] = 'Pembimbing · '
                        . $this->roleLabel($row['peran_penguji']);
                }
            }

            if ($row['mahasiswa_id'] !== null) {
                $mahasiswaId = (int) $row['mahasiswa_id'];
                $events[$sidangId]['peserta'][$mahasiswaId] = [
                    'nama' => $row['nama_mahasiswa'],
                    'nim' => $row['nim'],
                    'program_studi' => $row['program_studi'],
                    'kelas' => $row['nama_kelas'] ?? '',
                ];
            }

            if ($row['nama_panel'] !== null && $row['peran_panel'] !== null) {
                $events[$sidangId]['dewan_penguji']['panel:' . $row['peran_panel']] = [
                    'nama' => $row['nama_panel'],
                    'peran' => $this->panelRoleLabel($row['peran_panel']),
                    'urutan' => $this->panelRoleOrder($row['peran_panel']),
                    'is_self' => $advisorDosenId === null
                        ? (int) $row['panel_akun_id'] === (int) $akunId
                        : (int) $row['panel_dosen_id'] === $advisorDosenId,
                ];
            }

            if ($row['nama_pembimbing'] !== null) {
                $events[$sidangId]['dewan_penguji']['pembimbing:' . $row['pembimbing_dosen_id']] = [
                    'nama' => $row['nama_pembimbing'],
                    'peran' => 'Pembimbing',
                    'urutan' => 4,
                    'is_self' => $advisorDosenId === null
                        ? (int) $row['pembimbing_akun_id'] === (int) $akunId
                        : (int) $row['pembimbing_dosen_id'] === $advisorDosenId,
                ];
            }
        }

        foreach ($events as &$event) {
            $event['peserta'] = array_values($event['peserta']);
            usort($event['dewan_penguji'], static function ($left, $right) {
                $order = $left['urutan'] <=> $right['urutan'];
                return $order !== 0 ? $order : strcmp($left['nama'], $right['nama']);
            });
            foreach ($event['dewan_penguji'] as &$examiner) {
                unset($examiner['urutan']);
            }
            unset($examiner);
            $event['dewan_penguji'] = array_values($event['dewan_penguji']);
        }
        unset($event);

        return array_values($events);
    }

    private function sidangType($jenis)
    {
        $jenis = strtolower((string) $jenis);

        if (in_array($jenis, ['proposal', 'sempro', 'seminar_proposal'], true)) {
            return ['Seminar Proposal', 'proposal'];
        }

        if ($jenis === 'skripsi') {
            return ['Sidang Skripsi', 'skripsi'];
        }

        return [ucwords(str_replace('_', ' ', $jenis)), 'lainnya'];
    }

    private function panelRoleLabel($role)
    {
        switch (strtolower((string) $role)) {
            case 'ketua_penguji':
            case 'penguji_1':
                return 'Penguji 1 (Ketua Penguji)';
            case 'anggota_1':
            case 'penguji_2':
                return 'Penguji 2';
            case 'anggota_2':
            case 'penguji_3':
                return 'Penguji 3';
            default:
                return $this->roleLabel($role);
        }
    }

    private function panelRoleOrder($role)
    {
        switch (strtolower((string) $role)) {
            case 'ketua_penguji':
            case 'penguji_1':
                return 1;
            case 'anggota_1':
            case 'penguji_2':
                return 2;
            case 'anggota_2':
            case 'penguji_3':
                return 3;
            default:
                return 99;
        }
    }

    private function roleLabel($role)
    {
        $role = strtolower((string) $role);
        if (preg_match('/^penguji_([0-9]+)$/', $role, $matches)) {
            return 'Penguji ' . $matches[1];
        }

        return ucwords(str_replace('_', ' ', $role));
    }

    private function statusLabel($status)
    {
        $labels = [
            'terjadwal' => 'Terjadwal',
            'berlangsung' => 'Berlangsung',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];
        $status = strtolower((string) $status);

        return $labels[$status] ?? ucwords(str_replace('_', ' ', $status));
    }
}
