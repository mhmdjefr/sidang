<?php

require_once __DIR__ . '/../config/database.php';

class MahasiswaBimbinganModel
{
    private $db;

    private $sorts = [
        'nama_asc' => 'm.nama ASC, m.id ASC',
        'nama_desc' => 'm.nama DESC, m.id DESC',
        'proposal_first' => 'has_skripsi ASC, m.nama ASC, m.id ASC',
        'skripsi_first' => 'has_skripsi DESC, m.nama ASC, m.id ASC',
    ];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getDosenIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE akun_id = :akun_id LIMIT 1');
        $stmt->execute([':akun_id' => (int) $akunId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function getStudentNimById($dosenId, $mahasiswaId)
    {
        $stmt = $this->db->prepare(
            "SELECT m.nim
               FROM mahasiswa m
               JOIN anggota_kelompok ak
                 ON ak.mahasiswa_id = m.id
                AND ak.status_konfirmasi = 'disetujui'
               JOIN dosen_pembimbing_kelompok dpk
                 ON dpk.kelompok_id = ak.kelompok_id
                AND dpk.dosen_id = :dosen_id
                AND dpk.status = 'aktif'
              WHERE m.id = :mahasiswa_id
                AND m.status_mahasiswa IN ('aktif', 'pengajuan_proposal', 'pengajuan_skripsi')
              LIMIT 1"
        );
        $stmt->execute([
            ':dosen_id' => (int) $dosenId,
            ':mahasiswa_id' => (int) $mahasiswaId,
        ]);
        $nim = $stmt->fetchColumn();

        return $nim === false ? null : (string) $nim;
    }

    public function countStudents($dosenId, $search = '')
    {
        [$fromWhere, $params] = $this->fromWhere($dosenId, $search);
        $stmt = $this->db->prepare('SELECT COUNT(*)' . $fromWhere);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getStudents($dosenId, $search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$fromWhere, $params] = $this->fromWhere($dosenId, $search);
        $orderBy = $this->sorts[$sort] ?? $this->sorts['nama_asc'];
        $stmt = $this->db->prepare(
            "SELECT m.id AS mahasiswa_id,
                    assignment.kelompok_id,
                    m.nim,
                    m.nama,
                    COALESCE(a.email, '') AS email,
                    COALESCE(dp.nomor_telepon, '') AS telepon,
                    ps.kode AS kode_prodi,
                    ps.nama AS nama_prodi,
                    COALESCE(k.nama, '') AS kelas,
                    COALESCE(pb.judul, '') AS judul_skripsi,
                    COALESCE(t.nama, '') AS topik,
                    COALESCE(bg.has_skripsi, 0) AS has_skripsi,
                    COALESCE(bg.proposal_selesai, 0) AS proposal_selesai,
                    COALESCE(bg.skripsi_selesai, 0) AS skripsi_selesai,
                    COALESCE(bg.total_selesai, 0) AS total_selesai,
                    aturan.minimal_bimbingan
               {$fromWhere}
              ORDER BY {$orderBy}
              LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $stmt->execute();

        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($students as &$student) {
            $student['total_selesai'] = (int) $student['total_selesai'];
        }
        unset($student);

        return $students;
    }

    public function getDashboardSummary($dosenId, $weekStart, $weekEnd)
    {
        $supervisedStudents = $this->supervisedStudentsSubquery(':dosen_id');
        $waitingStudents = $this->supervisedStudentsSubquery(':logbook_student_dosen_id');
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total_mahasiswa,
                    COALESCE(SUM(EXISTS (
                        SELECT 1
                          FROM peserta_sidang ps
                          JOIN sidang s ON s.id = ps.sidang_id
                         WHERE ps.mahasiswa_id = supervised.mahasiswa_id
                           AND s.jenis_sidang = 'skripsi'
                           AND ps.hasil IN ('lulus', 'lulus_revisi')
                    )), 0) AS lulus_skripsi,
                    COALESCE(SUM(EXISTS (
                        SELECT 1
                          FROM pembahasan pb
                         WHERE pb.mahasiswa_id = supervised.mahasiswa_id
                    )), 0) AS topik_diajukan,
                    COALESCE(SUM(EXISTS (
                        SELECT 1
                          FROM peserta_sidang ps
                          JOIN sidang s ON s.id = ps.sidang_id
                         WHERE ps.mahasiswa_id = supervised.mahasiswa_id
                           AND s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                           AND ps.hasil IN ('lulus', 'lulus_revisi')
                    )), 0) AS sempro_lulus,
                    COALESCE(SUM(EXISTS (
                        SELECT 1
                          FROM bimbingan b
                          JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                         WHERE b.mahasiswa_id = supervised.mahasiswa_id
                           AND b.tahap = 'skripsi'
                           AND b.status = 'selesai'
                           AND j.dosen_id = :progress_dosen_id
                    )), 0) AS bimbingan_skripsi_selesai,
                    COALESCE(SUM(EXISTS (
                        SELECT 1
                          FROM v_kesiapan_sidang kesiapan
                         WHERE kesiapan.mahasiswa_id = supervised.mahasiswa_id
                           AND kesiapan.tahap = 'skripsi'
                           AND kesiapan.memenuhi_syarat = 1
                    )), 0) AS siap_sidang,
                    (
                        SELECT COUNT(DISTINCT b.mahasiswa_id)
                          FROM bimbingan b
                          JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                          JOIN logbook_mahasiswa l ON l.bimbingan_id = b.id
                          JOIN ({$waitingStudents}) waiting_student
                            ON waiting_student.mahasiswa_id = b.mahasiswa_id
                         WHERE j.dosen_id = :logbook_dosen_id
                           AND l.status = 'menunggu'
                    ) AS menunggu_log,
                    (
                        SELECT COUNT(*)
                          FROM jadwal_bimbingan j
                         WHERE j.dosen_id = :jadwal_dosen_id
                           AND j.tanggal BETWEEN :week_start AND :week_end
                           AND j.status <> 'dibatalkan'
                    ) AS jadwal_minggu_ini
               FROM ({$supervisedStudents}) supervised"
        );
        $stmt->execute([
            ':dosen_id' => (int) $dosenId,
            ':logbook_student_dosen_id' => (int) $dosenId,
            ':progress_dosen_id' => (int) $dosenId,
            ':logbook_dosen_id' => (int) $dosenId,
            ':jadwal_dosen_id' => (int) $dosenId,
            ':week_start' => $weekStart,
            ':week_end' => $weekEnd,
        ]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);

        foreach ($summary as &$value) {
            $value = (int) $value;
        }
        unset($value);

        return $summary;
    }

    public function getActiveAcademicPeriod()
    {
        $stmt = $this->db->query(
            "SELECT tahun_ajaran, semester
               FROM periode_akademik
              WHERE status = 'aktif'
              ORDER BY tanggal_mulai DESC, id DESC
              LIMIT 1"
        );

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getGroupMembersByGroupIds(array $groupIds)
    {
        $groupIds = array_values(array_unique(array_filter(
            array_map('intval', $groupIds),
            static fn($id) => $id > 0
        )));
        if ($groupIds === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($groupIds as $index => $groupId) {
            $placeholder = ':group_' . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = $groupId;
        }

        $stmt = $this->db->prepare(
            "SELECT ak.kelompok_id,
                    m.id AS mahasiswa_id,
                    m.nama,
                    m.nim
               FROM anggota_kelompok ak
               JOIN mahasiswa m ON m.id = ak.mahasiswa_id
              WHERE ak.kelompok_id IN (" . implode(', ', $placeholders) . ")
                AND ak.status_konfirmasi = 'disetujui'
              ORDER BY ak.kelompok_id, (ak.peran = 'ketua') DESC, m.nama ASC, m.id ASC"
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fromWhere($dosenId, $search)
    {
        $fromWhere = " FROM (
                            SELECT ak.mahasiswa_id, MAX(dpk.id) AS penugasan_id
                              FROM dosen_pembimbing_kelompok dpk
                              JOIN anggota_kelompok ak
                                ON ak.kelompok_id = dpk.kelompok_id
                               AND ak.status_konfirmasi = 'disetujui'
                             WHERE dpk.dosen_id = :dosen_id
                               AND dpk.status = 'aktif'
                             GROUP BY ak.mahasiswa_id
                       ) penugasan
                       JOIN dosen_pembimbing_kelompok assignment
                         ON assignment.id = penugasan.penugasan_id
                       JOIN mahasiswa m ON m.id = penugasan.mahasiswa_id
                       JOIN akun a ON a.id = m.akun_id
                       JOIN program_studi ps ON ps.id = m.program_studi_id
                       LEFT JOIN kelas k ON k.id = m.kelas_id
                       LEFT JOIN data_pribadi_mahasiswa dp ON dp.mahasiswa_id = m.id
                       LEFT JOIN (
                            SELECT b.mahasiswa_id,
                                   MAX(b.tahap = 'skripsi') AS has_skripsi,
                                   SUM(b.tahap = 'proposal' AND l.status = 'disetujui') AS proposal_selesai,
                                   SUM(b.tahap = 'skripsi' AND l.status = 'disetujui') AS skripsi_selesai,
                                   SUM(l.status = 'disetujui') AS total_selesai
                              FROM bimbingan b
                              JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                              LEFT JOIN logbook_mahasiswa l ON l.bimbingan_id = b.id
                             WHERE j.dosen_id = :logbook_dosen_id
                             GROUP BY b.mahasiswa_id
                       ) bg ON bg.mahasiswa_id = m.id
                       LEFT JOIN pembahasan pb ON pb.id = (
                            SELECT pb_terbaru.id
                              FROM pembahasan pb_terbaru
                             WHERE pb_terbaru.mahasiswa_id = m.id
                             ORDER BY pb_terbaru.updated_at DESC, pb_terbaru.id DESC
                             LIMIT 1
                       )
                       LEFT JOIN topik t ON t.id = pb.topik_id
                       LEFT JOIN aturan_tahap aturan
                         ON aturan.tahap = CASE
                                WHEN COALESCE(bg.has_skripsi, 0) = 1 THEN 'skripsi'
                                ELSE 'proposal'
                            END
                      WHERE 1 = 1";
        $params = [
            ':dosen_id' => (int) $dosenId,
            ':logbook_dosen_id' => (int) $dosenId,
        ];
        $fromWhere .= " AND m.status_mahasiswa IN ('aktif', 'pengajuan_proposal', 'pengajuan_skripsi')";

        if ($search !== '') {
            $like = '%' . $search . '%';
            $fromWhere .= " AND (
                                m.nama LIKE :q_nama
                                OR m.nim LIKE :q_nim
                                OR pb.judul LIKE :q_judul
                                OR t.nama LIKE :q_topik
                                OR ps.kode LIKE :q_kode
                                OR ps.nama LIKE :q_prodi
                                OR k.nama LIKE :q_kelas
                            )";
            $params += [
                ':q_nama' => $like,
                ':q_nim' => $like,
                ':q_judul' => $like,
                ':q_topik' => $like,
                ':q_kode' => $like,
                ':q_prodi' => $like,
                ':q_kelas' => $like,
            ];
        }

        return [$fromWhere, $params];
    }

    private function supervisedStudentsSubquery($dosenIdPlaceholder)
    {
        return "SELECT DISTINCT ak.mahasiswa_id
                  FROM dosen_pembimbing_kelompok dpk
                  JOIN anggota_kelompok ak
                    ON ak.kelompok_id = dpk.kelompok_id
                   AND ak.status_konfirmasi = 'disetujui'
                  JOIN mahasiswa m ON m.id = ak.mahasiswa_id
                 WHERE dpk.dosen_id = {$dosenIdPlaceholder}
                   AND dpk.status = 'aktif'
                   AND m.status_mahasiswa IN ('aktif', 'pengajuan_proposal', 'pengajuan_skripsi')";
    }
}
