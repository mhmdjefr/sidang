<?php

require_once __DIR__ . '/../config/database.php';

class BimbinganModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getDosenIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE akun_id = ? LIMIT 1');
        $stmt->execute([(int) $akunId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function getMinimumSessions($tahap)
    {
        $this->assertStage($tahap);
        $stmt = $this->db->prepare('SELECT minimal_bimbingan FROM aturan_tahap WHERE tahap = ? LIMIT 1');
        $stmt->execute([$tahap]);
        $minimum = $stmt->fetchColumn();

        return $minimum === false ? null : (int) $minimum;
    }

    public function countSupervisedStudents($dosenId, $search = '')
    {
        [$fromWhere, $params] = $this->studentDirectoryFromWhere($dosenId, $search);
        $stmt = $this->db->prepare('SELECT COUNT(DISTINCT m.id)' . $fromWhere);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getSupervisedStudents($dosenId, $tahap, $search = '', $sort = '', $limit = 10, $offset = 0)
    {
        $this->assertStage($tahap);
        $logbookJoin = " LEFT JOIN (
                             SELECT b.mahasiswa_id,
                                    COUNT(l.id) AS total_logbook,
                                    SUM(l.status = 'disetujui') AS terverifikasi
                               FROM bimbingan b
                               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                               LEFT JOIN logbook_mahasiswa l ON l.bimbingan_id = b.id
                              WHERE b.tahap = :logbook_tahap
                                AND j.dosen_id = :logbook_dosen_id
                              GROUP BY b.mahasiswa_id
                         ) logbook ON logbook.mahasiswa_id = m.id";
        [$fromWhere, $params] = $this->studentDirectoryFromWhere($dosenId, $search, $logbookJoin);
        $orderBy = [
            'nama' => 'm.nama ASC, m.id ASC',
            'logbook' => 'COALESCE(logbook.total_logbook, 0) DESC, m.nama ASC, m.id ASC',
        ][$sort] ?? 'm.nama ASC, m.id ASC';

        $sql = "SELECT m.id,
                       m.nama,
                       m.nim,
                       ps.kode AS kode_prodi,
                       COALESCE(k.nama, '') AS kelas,
                       COALESCE(NULLIF(pb.judul, ''), NULLIF(pb.sub_judul, ''), t.nama, '') AS judul,
                       COALESCE(logbook.total_logbook, 0) AS total_logbook,
                       COALESCE(logbook.terverifikasi, 0) AS terverifikasi
                  {$fromWhere}
                 ORDER BY {$orderBy}
                 LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':logbook_tahap', $tahap);
        $stmt->bindValue(':logbook_dosen_id', (int) $dosenId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $stmt->execute();

        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($students as &$student) {
            $student['prodi_kelas'] = trim($student['kode_prodi'] . ' - ' . $student['kelas'], ' -');
            $student['total_logbook'] = (int) $student['total_logbook'];
            $student['terverifikasi'] = (int) $student['terverifikasi'];
        }
        unset($student);

        return $students;
    }

    public function getSupervisedStudentDetail($dosenId, $mahasiswaId, $tahap)
    {
        $this->assertStage($tahap);
        [$fromWhere, $params] = $this->studentDirectoryFromWhere($dosenId, '');
        $stmt = $this->db->prepare(
            "SELECT m.id,
                    m.nama,
                    m.nim,
                    a.email,
                    COALESCE(dp.nomor_telepon, '') AS telepon,
                    ps.nama AS prodi,
                    COALESCE(k.nama, '') AS kelas,
                    COALESCE(NULLIF(pb.judul, ''), NULLIF(pb.sub_judul, ''), t.nama, '') AS judul,
                    CASE
                        WHEN NULLIF(pb.judul, '') IS NOT NULL THEN COALESCE(pb.sub_judul, '')
                        ELSE ''
                    END AS subjudul,
                    COALESCE((
                        SELECT MAX(ak.kelompok_id)
                          FROM anggota_kelompok ak
                         WHERE ak.mahasiswa_id = m.id
                           AND ak.status_konfirmasi = 'disetujui'
                    ), 0) AS kelompok_id
               {$fromWhere}
              AND m.id = :mahasiswa_id
              LIMIT 1"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':mahasiswa_id', (int) $mahasiswaId, PDO::PARAM_INT);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($student === false) {
            return null;
        }

        $student['id'] = (int) $student['id'];
        $student['inisial'] = $this->initials($student['nama']);
        $student['anggota'] = $this->getGroupMembers($student['kelompok_id'], $student['id']);
        $student['logbook'] = $this->getLogbooksForDosen($dosenId, $student['id'], $tahap);
        unset($student['kelompok_id']);

        return $student;
    }

    public function reviewLogbook($dosenId, $mahasiswaId, $tahap, $logbookId, $status, $catatan = '')
    {
        $this->assertStage($tahap);
        if (!in_array($status, ['disetujui', 'revisi'], true)) {
            throw new InvalidArgumentException('Status review logbook tidak valid.');
        }
        if ($status === 'revisi' && trim((string) $catatan) === '') {
            throw new InvalidArgumentException('Catatan revisi wajib diisi.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE logbook_mahasiswa l
                   JOIN bimbingan b ON b.id = l.bimbingan_id
                   JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                   JOIN bimbingan_mahasiswa bm
                     ON bm.mahasiswa_id = b.mahasiswa_id
                    AND bm.dosen_id = j.dosen_id
                    AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                    SET l.status = :status,
                        l.catatan_dosen = :catatan,
                        l.waktu_verifikasi = CURRENT_TIMESTAMP
                  WHERE l.id = :logbook_id
                    AND b.mahasiswa_id = :mahasiswa_id
                    AND b.tahap = :tahap
                    AND j.dosen_id = :dosen_id
                    AND l.status = 'menunggu'"
            );
            $stmt->execute([
                ':status' => $status,
                ':catatan' => trim((string) $catatan),
                ':logbook_id' => (int) $logbookId,
                ':mahasiswa_id' => (int) $mahasiswaId,
                ':tahap' => $tahap,
                ':dosen_id' => (int) $dosenId,
            ]);

            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            if ($status === 'disetujui') {
                $complete = $this->db->prepare(
                    "UPDATE bimbingan b
                       JOIN logbook_mahasiswa l ON l.bimbingan_id = b.id
                       JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                       SET b.status = 'selesai'
                     WHERE l.id = :logbook_id
                       AND l.status = 'disetujui'
                       AND b.mahasiswa_id = :mahasiswa_id
                       AND b.tahap = :tahap
                       AND j.dosen_id = :dosen_id"
                );
                $complete->execute([
                    ':logbook_id' => (int) $logbookId,
                    ':mahasiswa_id' => (int) $mahasiswaId,
                    ':tahap' => $tahap,
                    ':dosen_id' => (int) $dosenId,
                ]);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getMahasiswaIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare(
            "SELECT id
               FROM mahasiswa
              WHERE akun_id = ?
                AND status_mahasiswa IN ('aktif', 'pengajuan_proposal', 'pengajuan_skripsi')
              LIMIT 1"
        );
        $stmt->execute([(int) $akunId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function getAvailableSlotsForMahasiswa($mahasiswaId)
    {
        $stmt = $this->db->prepare(
            "SELECT j.id,
                    j.tanggal,
                    TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(j.jam_selesai, '%H:%i') AS jam_selesai,
                    j.tempat,
                    j.kuota_bimbingan AS kuota,
                    d.nama AS nama_dosen,
                    (
                        SELECT COUNT(*)
                          FROM bimbingan b
                         WHERE b.jadwal_bimbingan_id = j.id
                           AND b.status NOT IN ('ditolak', 'dibatalkan')
                    ) AS jumlah_terisi
               FROM jadwal_bimbingan j
               JOIN dosen d ON d.id = j.dosen_id
              WHERE j.status = 'tersedia'
                AND (
                    j.tanggal > CURDATE()
                    OR (j.tanggal = CURDATE() AND j.jam_mulai > CURTIME())
                )
                AND EXISTS (
                    SELECT 1
                      FROM bimbingan_mahasiswa bm
                     WHERE bm.mahasiswa_id = :mahasiswa_supervisi
                       AND bm.dosen_id = j.dosen_id
                       AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                )
                AND NOT EXISTS (
                    SELECT 1
                      FROM bimbingan milik
                     WHERE milik.jadwal_bimbingan_id = j.id
                       AND milik.mahasiswa_id = :mahasiswa_pemesanan
                )
                AND (
                    SELECT COUNT(*)
                      FROM bimbingan terisi
                     WHERE terisi.jadwal_bimbingan_id = j.id
                       AND terisi.status NOT IN ('ditolak', 'dibatalkan')
                ) < j.kuota_bimbingan
              ORDER BY j.tanggal, j.jam_mulai, d.nama"
        );
        $stmt->execute([
            ':mahasiswa_supervisi' => (int) $mahasiswaId,
            ':mahasiswa_pemesanan' => (int) $mahasiswaId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBookingsForMahasiswa($mahasiswaId, $tahap)
    {
        $this->assertStage($tahap);

        $stmt = $this->db->prepare(
            "SELECT b.id,
                    b.tahap,
                    b.status,
                    j.id AS jadwal_id,
                    j.tanggal,
                    TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(j.jam_selesai, '%H:%i') AS jam_selesai,
                    j.tempat,
                    d.nama AS nama_dosen
               FROM bimbingan b
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
               JOIN dosen d ON d.id = j.dosen_id
              WHERE b.mahasiswa_id = :mahasiswa_id
                AND b.tahap = :tahap
              ORDER BY (j.tanggal >= CURDATE()) DESC, j.tanggal, j.jam_mulai"
        );
        $stmt->execute([
            ':mahasiswa_id' => (int) $mahasiswaId,
            ':tahap' => $tahap,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createBooking($mahasiswaId, $jadwalId, $tahap)
    {
        $this->assertStage($tahap);

        $stmt = $this->db->prepare(
            'INSERT INTO bimbingan (jadwal_bimbingan_id, mahasiswa_id, tahap)
             VALUES (:jadwal_id, :mahasiswa_id, :tahap)'
        );
        $stmt->execute([
            ':jadwal_id' => (int) $jadwalId,
            ':mahasiswa_id' => (int) $mahasiswaId,
            ':tahap' => $tahap,
        ]);

        return (int) $this->db->lastInsertId();
    }

    private function assertStage($tahap)
    {
        if (!in_array($tahap, ['proposal', 'skripsi'], true)) {
            throw new InvalidArgumentException('Tahap bimbingan tidak valid.');
        }
    }

    private function studentDirectoryFromWhere($dosenId, $search, $extraJoin = '')
    {
        $fromWhere = " FROM bimbingan_mahasiswa bm
                       JOIN mahasiswa m ON m.id = bm.mahasiswa_id
                       JOIN akun a ON a.id = m.akun_id
                       JOIN program_studi ps ON ps.id = m.program_studi_id
                       LEFT JOIN kelas k ON k.id = m.kelas_id
                       LEFT JOIN data_pribadi_mahasiswa dp ON dp.mahasiswa_id = m.id
                       LEFT JOIN pembahasan pb ON pb.id = (
                            SELECT pb_terbaru.id
                              FROM pembahasan pb_terbaru
                             WHERE pb_terbaru.mahasiswa_id = m.id
                             ORDER BY pb_terbaru.updated_at DESC, pb_terbaru.id DESC
                             LIMIT 1
                       )
                        LEFT JOIN topik t ON t.id = pb.topik_id
                       {$extraJoin}
                      WHERE bm.dosen_id = :dosen_id
                        AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                        AND m.status_mahasiswa IN ('aktif', 'pengajuan_proposal', 'pengajuan_skripsi')";
        $params = [':dosen_id' => (int) $dosenId];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $fromWhere .= " AND (
                                m.nama LIKE :q_nama
                                OR m.nim LIKE :q_nim
                                OR pb.judul LIKE :q_judul
                                OR pb.sub_judul LIKE :q_sub_judul
                                OR t.nama LIKE :q_topik
                                OR ps.kode LIKE :q_prodi
                                OR k.nama LIKE :q_kelas
                            )";
            $params += [
                ':q_nama' => $like,
                ':q_nim' => $like,
                ':q_judul' => $like,
                ':q_sub_judul' => $like,
                ':q_topik' => $like,
                ':q_prodi' => $like,
                ':q_kelas' => $like,
            ];
        }

        return [$fromWhere, $params];
    }

    private function getGroupMembers($kelompokId, $mahasiswaId)
    {
        $stmt = $this->db->prepare(
            "SELECT m.nama
               FROM anggota_kelompok ak
               JOIN mahasiswa m ON m.id = ak.mahasiswa_id
              WHERE ak.kelompok_id = :kelompok_id
                AND ak.mahasiswa_id <> :mahasiswa_id
                AND ak.status_konfirmasi = 'disetujui'
              ORDER BY ak.id ASC, m.nama ASC"
        );
        $stmt->execute([
            ':kelompok_id' => (int) $kelompokId,
            ':mahasiswa_id' => (int) $mahasiswaId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    private function getLogbooksForDosen($dosenId, $mahasiswaId, $tahap)
    {
        $stmt = $this->db->prepare(
            "SELECT l.id,
                    l.materi_pembahasan,
                    l.capaian,
                    l.status,
                    l.catatan_dosen,
                    l.waktu_pembuatan,
                    j.tanggal AS tanggal_jadwal,
                    TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(j.jam_selesai, '%H:%i') AS jam_selesai,
                    j.tempat
               FROM logbook_mahasiswa l
               JOIN bimbingan b ON b.id = l.bimbingan_id
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
              WHERE b.mahasiswa_id = :mahasiswa_id
                AND b.tahap = :tahap
                AND j.dosen_id = :dosen_id
              ORDER BY j.tanggal, j.jam_mulai, l.waktu_pembuatan, l.id"
        );
        $stmt->execute([
            ':mahasiswa_id' => (int) $mahasiswaId,
            ':tahap' => $tahap,
            ':dosen_id' => (int) $dosenId,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $historyByLogbook = $this->getLogbookHistoryByIds(array_column($rows, 'id'));

        $statusLabels = [
            'menunggu' => 'Menunggu Review',
            'disetujui' => 'Disetujui',
            'revisi' => 'Perlu Perbaikan',
        ];
        $weekdayNames = [
            1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
            5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
        ];
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $shortMonthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $logbooks = [];
        foreach ($rows as $index => $row) {
            $scheduledAt = new DateTimeImmutable($row['tanggal_jadwal']);
            $status = strtolower((string) $row['status']);
            $timeRange = $row['jam_mulai'] . ' - ' . $row['jam_selesai'] . ' WIB';
            $location = $row['tempat'] ?: 'Lokasi belum ditentukan';
            $dayName = $weekdayNames[(int) $scheduledAt->format('N')];
            $monthNumber = (int) $scheduledAt->format('n');
            $year = $scheduledAt->format('Y');
            $day = $scheduledAt->format('j');
            $fullDate = $dayName . ', ' . $day . ' ' . $monthNames[$monthNumber] . ' ' . $year;
            $previousVersions = $historyByLogbook[(int) $row['id']] ?? [];
            $versionSubmittedAt = $row['waktu_pembuatan'];
            $history = [];
            foreach ($previousVersions as $previousVersion) {
                $previousStatus = strtolower((string) $previousVersion['status']);
                $history[] = [
                    'versi' => (int) $previousVersion['versi'],
                    'diskusi' => $previousVersion['materi_pembahasan'],
                    'rencana' => $previousVersion['capaian'] ?? '',
                    'catatan_dosen' => $previousVersion['catatan_dosen'] ?? '',
                    'status_raw' => $previousStatus,
                    'status' => $statusLabels[$previousStatus] ?? ucfirst($previousStatus),
                    'waktu' => (new DateTimeImmutable($versionSubmittedAt))->format('d/m/Y H:i'),
                    'waktu_review' => $previousVersion['waktu_verifikasi'] !== null
                        ? (new DateTimeImmutable($previousVersion['waktu_verifikasi']))->format('d/m/Y H:i')
                        : '',
                ];
                $versionSubmittedAt = $previousVersion['waktu_diarsipkan'];
            }

            $logbooks[] = [
                'id' => (int) $row['id'],
                'no' => $index + 1,
                'tanggal' => $fullDate,
                'tanggal_pendek' => $dayName . ', ' . $day . ' ' . $shortMonthNames[$monthNumber] . ' ' . $year,
                'tanggal_jadwal' => $fullDate,
                'tempat' => $location,
                'waktu' => $timeRange,
                'ruang' => $location,
                'ringkasan' => $row['materi_pembahasan'],
                'diskusi' => $row['materi_pembahasan'],
                'rencana' => $row['capaian'] ?? '',
                'catatan_dosen' => $row['catatan_dosen'] ?? '',
                'status_raw' => $status,
                'status' => $statusLabels[$status] ?? ucfirst($status),
                'versi' => count($previousVersions) + 1,
                'waktu_versi' => (new DateTimeImmutable($versionSubmittedAt))->format('d/m/Y H:i'),
                'riwayat' => $history,
            ];
        }

        return $logbooks;
    }

    private function getLogbookHistoryByIds(array $logbookIds)
    {
        $logbookIds = array_values(array_unique(array_filter(
            array_map('intval', $logbookIds),
            static fn($id) => $id > 0
        )));
        if ($logbookIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($logbookIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT logbook_id,
                    versi,
                    materi_pembahasan,
                    capaian,
                    status,
                    catatan_dosen,
                    waktu_pembuatan,
                    waktu_verifikasi,
                    waktu_diarsipkan
               FROM riwayat_logbook_mahasiswa
              WHERE logbook_id IN ({$placeholders})
              ORDER BY logbook_id, versi"
        );
        $stmt->execute($logbookIds);

        $historyByLogbook = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $version) {
            $historyByLogbook[(int) $version['logbook_id']][] = $version;
        }

        return $historyByLogbook;
    }

    private function initials($name)
    {
        $words = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
        $initials = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials;
    }
}