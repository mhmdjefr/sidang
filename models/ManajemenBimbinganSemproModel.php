<?php

// Deployment tracking: assignment operations use individual mahasiswa IDs.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/ManajemenBimbinganModel.php';

class ManajemenBimbinganSemproModel
{
    private $conn;
    private $assignmentModel;

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
        $this->assignmentModel = new ManajemenBimbinganModel();
    }

    public function countAllPembagianBimbingan($search = '')
    {
        return $this->assignmentModel->countAllPembagianBimbingan($search);
    }

    public function getAllPembagianBimbingan($search = '', $limit = 10, $offset = 0)
    {
        return $this->assignmentModel->getAllPembagianBimbingan($search, $limit, $offset);
    }

    public function countBimbinganProposal($search = '')
    {
        [$where, $params] = $this->searchBimbinganProposal($search);
        $stmt = $this->conn->prepare(
            "SELECT COUNT(DISTINCT m.id) " . $this->fromBimbinganProposal() . $where
        );
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getBimbinganProposalSummary($minimumSessions)
    {
        $sql = "
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(completed_sessions >= :minimum_complete), 0) AS tercapai,
                COALESCE(SUM(
                    completed_sessions < :minimum_late AND is_late = 1
                ), 0) AS terlambat,
                COALESCE(SUM(
                    completed_sessions < :minimum_running AND is_late = 0
                ), 0) AS berjalan
            FROM (
                SELECT
                    m.id,
                    COALESCE(bg.completed_sessions, 0) AS completed_sessions,
                    CASE
                        WHEN COALESCE(bg.explicitly_late, 0) = 1
                          OR pa.tanggal_selesai < CURRENT_DATE
                        THEN 1 ELSE 0
                    END AS is_late
        " . $this->fromBimbinganProposal() . "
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

    public function getAllBimbinganProposal($search = '', $sort = '', $limit = 10, $offset = 0, $minimumSessions = 3)
    {
        [$where, $params] = $this->searchBimbinganProposal($search);
        $orderBy = [
            'nama' => 'm.nama ASC, m.id ASC',
            'status' => "CASE
                WHEN COALESCE(bg.completed_sessions, 0) >= " . (int) $minimumSessions . " THEN 0
                WHEN COALESCE(bg.explicitly_late, 0) = 1 OR pa.tanggal_selesai < CURRENT_DATE THEN 2
                ELSE 1
            END ASC, m.nama ASC, m.id ASC",
            'jumlah' => 'total_bimbingan DESC, m.nama ASC, m.id ASC',
        ][$sort] ?? 'm.nama ASC, m.id ASC';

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
        " . $this->fromBimbinganProposal() . $where . "
            ORDER BY {$orderBy}
            LIMIT " . max(1, (int) $limit) . " OFFSET " . max(0, (int) $offset);
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBimbinganProposalSessions(array $mahasiswaIds)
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
            WHERE b.tahap = 'proposal'
              AND b.status NOT IN ('ditolak', 'dibatalkan')
              AND b.mahasiswa_id IN ({$placeholders})
            ORDER BY b.mahasiswa_id, j.tanggal, j.jam_mulai, b.id, l.id
        ");
        $stmt->execute($mahasiswaIds);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fromBimbinganProposal()
    {
        return "
            FROM bimbingan_mahasiswa bm
            JOIN mahasiswa m ON m.id = bm.mahasiswa_id
            JOIN dosen d ON d.id = bm.dosen_id
            LEFT JOIN (
                SELECT mahasiswa_id, MAX(kelompok_id) AS kelompok_id
                  FROM anggota_kelompok
                 WHERE status_konfirmasi = 'disetujui'
                 GROUP BY mahasiswa_id
            ) ak ON ak.mahasiswa_id = m.id
            LEFT JOIN kelompok kel ON kel.id = ak.kelompok_id
            LEFT JOIN periode_akademik pa ON pa.id = kel.periode_akademik_id
            JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas k ON k.id = m.kelas_id
            LEFT JOIN (
                SELECT
                    b.mahasiswa_id,
                    COUNT(DISTINCT CASE
                        WHEN b.status NOT IN ('ditolak', 'dibatalkan') THEN b.id
                    END) AS total_bimbingan,
                    COUNT(DISTINCT CASE
                        WHEN b.status = 'selesai' OR l.status = 'disetujui' THEN b.id
                    END) AS completed_sessions,
                    MAX(CASE WHEN b.status = 'terlambat' THEN 1 ELSE 0 END) AS explicitly_late
                FROM bimbingan b
                LEFT JOIN logbook_mahasiswa l ON l.bimbingan_id = b.id
                WHERE b.tahap = 'proposal'
                GROUP BY b.mahasiswa_id
            ) bg ON bg.mahasiswa_id = m.id
            WHERE LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
        ";
    }

    private function searchBimbinganProposal($search)
    {
        if ($search === '') {
            return ['', []];
        }

        $like = '%' . $search . '%';
        return [
            " WHERE (m.nama LIKE ? OR m.nim LIKE ? OR d.nama LIKE ? OR d.nip LIKE ?)",
            [$like, $like, $like, $like],
        ];
    }

    public function getDaftarDosenPembimbing()
    {
        return $this->assignmentModel->getDaftarDosenPembimbing();
    }

    public function getPilihanPembagianBimbingan()
    {
        return $this->assignmentModel->getPilihanPembagianBimbingan();
    }

    public function createPembagianBimbingan($dosenId, array $mahasiswaIds)
    {
        return $this->assignmentModel->createPembagianBimbingan($dosenId, $mahasiswaIds);
    }

    public function updatePembagianBimbingan($dosenId, array $mahasiswaIds)
    {
        return $this->assignmentModel->updatePembagianBimbingan($dosenId, $mahasiswaIds);
    }

}