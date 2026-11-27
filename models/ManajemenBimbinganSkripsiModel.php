<?php

require_once __DIR__ . '/../config/database.php';

class ManajemenBimbinganSkripsiModel
{
    private $conn;

    private $orderByMap = [
        'nama' => 'm.nama ASC, m.id ASC',
        'status' => "CASE
            WHEN COALESCE(bg.completed_sessions, 0) >= :minimum_order_complete THEN 0
            WHEN COALESCE(bg.explicitly_late, 0) = 1 OR pa.tanggal_selesai < CURRENT_DATE THEN 2
            ELSE 1
        END ASC, m.nama ASC, m.id ASC",
        'jumlah' => 'total_bimbingan DESC, m.nama ASC, m.id ASC',
    ];

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
    }

    public function countBimbinganSkripsi($search = '')
    {
        [$where, $params] = $this->searchBimbinganSkripsi($search);
        $stmt = $this->conn->prepare(
            'SELECT COUNT(DISTINCT m.id) ' . $this->fromBimbinganSkripsi() . $where
        );
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getBimbinganSkripsiSummary($minimumSessions)
    {
        $sql = "
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(completed_sessions >= :minimum_complete), 0) AS tercapai,
                COALESCE(SUM(completed_sessions < :minimum_late AND is_late = 1), 0) AS terlambat,
                COALESCE(SUM(completed_sessions < :minimum_running AND is_late = 0), 0) AS berjalan
            FROM (
                SELECT
                    m.id,
                    COALESCE(bg.completed_sessions, 0) AS completed_sessions,
                    CASE
                        WHEN COALESCE(bg.explicitly_late, 0) = 1
                          OR pa.tanggal_selesai < CURRENT_DATE
                        THEN 1 ELSE 0
                    END AS is_late
        " . $this->fromBimbinganSkripsi() . "
            ) summary
        ";
        $stmt = $this->conn->prepare($sql);
        $minimumSessions = max(1, (int) $minimumSessions);
        $stmt->execute([
            ':minimum_complete' => $minimumSessions,
            ':minimum_late' => $minimumSessions,
            ':minimum_running' => $minimumSessions,
        ]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => (int) ($summary['total'] ?? 0),
            'tercapai' => (int) ($summary['tercapai'] ?? 0),
            'berjalan' => (int) ($summary['berjalan'] ?? 0),
            'terlambat' => (int) ($summary['terlambat'] ?? 0),
        ];
    }

    public function getAllBimbinganSkripsi($search = '', $sort = '', $limit = 10, $offset = 0, $minimumSessions = 10)
    {
        [$where, $params] = $this->searchBimbinganSkripsi($search);
        $minimumSessions = max(1, (int) $minimumSessions);
        $orderBy = $this->orderByMap[$sort] ?? $this->orderByMap['nama'];
        $sql = "
            SELECT
                m.id,
                m.id AS mahasiswa_id,
                m.nama AS nama_mahasiswa,
                m.nim,
                ps.nama AS program_studi,
                ps.kode AS kode_prodi,
                COALESCE(k.nama, '') AS kelas,
                d.nama AS nama_pembimbing,
                d.nip AS nip_pembimbing,
                COALESCE(bg.total_bimbingan, 0) AS total_bimbingan,
                COALESCE(bg.completed_sessions, 0) AS completed_sessions,
                CASE
                    WHEN COALESCE(bg.explicitly_late, 0) = 1
                      OR pa.tanggal_selesai < CURRENT_DATE
                    THEN 1 ELSE 0
                END AS is_late
        " . $this->fromBimbinganSkripsi() . $where . "
            ORDER BY {$orderBy}
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        if ($sort === 'status') {
            $stmt->bindValue(':minimum_order_complete', $minimumSessions, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBimbinganSkripsiSessions(array $mahasiswaIds)
    {
        $mahasiswaIds = array_values(array_unique(array_filter(
            array_map('intval', $mahasiswaIds),
            static function ($id) {
                return $id > 0;
            }
        )));
        if (!$mahasiswaIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($mahasiswaIds), '?'));
        $stmt = $this->conn->prepare("
            SELECT
                b.mahasiswa_id,
                b.id,
                b.status AS status_bimbingan,
                j.tanggal,
                TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam_mulai,
                TIME_FORMAT(j.jam_selesai, '%H:%i') AS jam_selesai,
                j.tempat,
                l.id AS logbook_id,
                l.materi_pembahasan AS ringkasan,
                l.capaian,
                l.status AS status_logbook
            FROM bimbingan b
            JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
            LEFT JOIN logbook_mahasiswa l ON l.bimbingan_id = b.id
            WHERE b.tahap = 'skripsi'
              AND b.status NOT IN ('ditolak', 'dibatalkan')
              AND b.mahasiswa_id IN ({$placeholders})
            ORDER BY b.mahasiswa_id, j.tanggal, j.jam_mulai, b.id, l.id
        ");
        $stmt->execute($mahasiswaIds);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fromBimbinganSkripsi()
    {
        return "
            FROM (
                SELECT ak.mahasiswa_id, MAX(dpk.id) AS penugasan_id
                FROM dosen_pembimbing_kelompok dpk
                JOIN anggota_kelompok ak
                  ON ak.kelompok_id = dpk.kelompok_id
                 AND ak.status_konfirmasi = 'disetujui'
                WHERE dpk.status = 'aktif'
                  AND EXISTS (
                      SELECT 1
                      FROM peserta_sidang ps
                      JOIN sidang s ON s.id = ps.sidang_id
                      WHERE ps.mahasiswa_id = ak.mahasiswa_id
                        AND s.mahasiswa_id = ak.mahasiswa_id
                        AND s.jenis_sidang = 'proposal'
                        AND s.status <> 'dibatalkan'
                        AND ps.hasil = 'lulus'
                  )
                GROUP BY ak.mahasiswa_id
            ) penugasan
            JOIN dosen_pembimbing_kelompok dpk ON dpk.id = penugasan.penugasan_id
            JOIN anggota_kelompok ak
              ON ak.mahasiswa_id = penugasan.mahasiswa_id
             AND ak.kelompok_id = dpk.kelompok_id
             AND ak.status_konfirmasi = 'disetujui'
            JOIN mahasiswa m ON m.id = penugasan.mahasiswa_id
            JOIN dosen d ON d.id = dpk.dosen_id
            JOIN kelompok kel ON kel.id = dpk.kelompok_id
            JOIN periode_akademik pa ON pa.id = kel.periode_akademik_id
            JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas k ON k.id = m.kelas_id
            LEFT JOIN (
                SELECT
                    b.mahasiswa_id,
                    COUNT(DISTINCT CASE
                        WHEN b.status NOT IN ('ditolak', 'dibatalkan') THEN b.id
                    END) AS total_bimbingan,
                    COUNT(DISTINCT CASE
                        WHEN b.status NOT IN ('ditolak', 'dibatalkan')
                         AND (b.status = 'selesai' OR l.status = 'disetujui') THEN b.id
                    END) AS completed_sessions,
                    MAX(CASE WHEN b.status = 'terlambat' THEN 1 ELSE 0 END) AS explicitly_late
                FROM bimbingan b
                LEFT JOIN logbook_mahasiswa l ON l.bimbingan_id = b.id
                WHERE b.tahap = 'skripsi'
                GROUP BY b.mahasiswa_id
            ) bg ON bg.mahasiswa_id = m.id
        ";
    }

    private function searchBimbinganSkripsi($search)
    {
        if ($search === '') {
            return ['', []];
        }

        $like = '%' . $search . '%';
        return [
            ' WHERE (m.nama LIKE :nama OR m.nim LIKE :nim OR d.nama LIKE :dosen OR d.nip LIKE :nip)',
            [
                ':nama' => $like,
                ':nim' => $like,
                ':dosen' => $like,
                ':nip' => $like,
            ],
        ];
    }
}
