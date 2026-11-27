<?php

require_once __DIR__ . '/../config/database.php';

class ManajemenBimbinganSemproModel
{
    private $conn;

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
    }

    private function fromPembagianBimbingan()
    {
        return "
            FROM dosen d
            JOIN dosen_pembimbing_kelompok dpk
              ON dpk.dosen_id = d.id AND dpk.status = 'aktif'
            JOIN anggota_kelompok ak
              ON ak.kelompok_id = dpk.kelompok_id AND ak.status_konfirmasi = 'disetujui'
        ";
    }

    private function searchPembagianBimbingan($search)
    {
        $like = '%' . $search . '%';
        return [" WHERE (d.nama LIKE ? OR d.nip LIKE ?)", [$like, $like]];
    }

    public function countAllPembagianBimbingan($search = '')
    {
        [$where, $params] = $this->searchPembagianBimbingan($search);
        $stmt = $this->conn->prepare(
            "SELECT COUNT(DISTINCT d.id) " . $this->fromPembagianBimbingan() . $where
        );
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getAllPembagianBimbingan($search = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->searchPembagianBimbingan($search);
        $sql = "
            SELECT
                d.id AS dosen_id,
                d.nama AS dosen,
                d.nip,
                COUNT(DISTINCT ak.mahasiswa_id) AS total_mahasiswa
        " . $this->fromPembagianBimbingan() . $where . "
            GROUP BY d.id, d.nama, d.nip
            ORDER BY d.nama ASC, d.id ASC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['kelompok'] = $this->getKelompokBimbingan($row['dosen_id']);
            $row['mahasiswa'] = [];
            foreach ($row['kelompok'] as $kelompok) {
                foreach ($kelompok['anggota'] as $mahasiswa) {
                    $mahasiswa['kelompok_id'] = $kelompok['kelompok_id'];
                    $mahasiswa['nama_kelompok'] = $kelompok['nama_kelompok'];
                    $mahasiswa['tipe'] = $kelompok['tipe'];
                    $row['mahasiswa'][] = $mahasiswa;
                }
            }
        }
        unset($row);

        return $rows;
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
            FROM (
                SELECT ak.mahasiswa_id, MAX(dpk.id) AS penugasan_id
                FROM dosen_pembimbing_kelompok dpk
                JOIN anggota_kelompok ak
                  ON ak.kelompok_id = dpk.kelompok_id
                 AND ak.status_konfirmasi = 'disetujui'
                WHERE dpk.status = 'aktif'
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
                        WHEN b.status = 'selesai' OR l.status = 'disetujui' THEN b.id
                    END) AS completed_sessions,
                    MAX(CASE WHEN b.status = 'terlambat' THEN 1 ELSE 0 END) AS explicitly_late
                FROM bimbingan b
                LEFT JOIN logbook_mahasiswa l ON l.bimbingan_id = b.id
                WHERE b.tahap = 'proposal'
                GROUP BY b.mahasiswa_id
            ) bg ON bg.mahasiswa_id = m.id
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
        $stmt = $this->conn->prepare("
            SELECT id AS dosen_id, nama AS dosen, nip
            FROM dosen
            ORDER BY nama ASC, id ASC
        ");
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPilihanPembagianBimbingan()
    {
        $sql = "
            SELECT
                kel.id AS kelompok_id,
                kel.nama_kelompok,
                kel.jenis_penelitian,
                dpk.dosen_id,
                ak.peran,
                m.id AS mahasiswa_id,
                m.nama AS mahasiswa,
                m.nim,
                ps.nama AS program_studi,
                kls.nama AS kelas,
                ketua.nama AS ketua,
                ketua.nim AS ketua_nim
            FROM pendaftaran p
            JOIN kelompok kel ON kel.id = p.kelompok_id
            JOIN anggota_kelompok ak
              ON ak.kelompok_id = kel.id AND ak.status_konfirmasi = 'disetujui'
            JOIN mahasiswa m ON m.id = ak.mahasiswa_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            LEFT JOIN dosen_pembimbing_kelompok dpk
              ON dpk.kelompok_id = kel.id AND dpk.status = 'aktif'
            LEFT JOIN anggota_kelompok ak_ketua
              ON ak_ketua.kelompok_id = kel.id
             AND ak_ketua.peran = 'ketua'
             AND ak_ketua.status_konfirmasi = 'disetujui'
            LEFT JOIN mahasiswa ketua ON ketua.id = ak_ketua.mahasiswa_id
            WHERE p.status = 'diterima'
            ORDER BY kel.nama_kelompok ASC,
                     CASE WHEN ak.peran = 'ketua' THEN 0 ELSE 1 END,
                     m.nama ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $pilihan = [];

        foreach ($rows as $row) {
            $kelompokId = (int) $row['kelompok_id'];
            if (!isset($pilihan[$kelompokId])) {
                $pilihan[$kelompokId] = [
                    'kelompok_id' => $kelompokId,
                    'nama_kelompok' => $row['nama_kelompok'],
                    'jenis_penelitian' => $row['jenis_penelitian'],
                    'dosen_id' => $row['dosen_id'] === null ? null : (int) $row['dosen_id'],
                    'ketua' => $row['ketua'] ?? '',
                    'ketua_nim' => $row['ketua_nim'] ?? '',
                    'tipe' => 'individu',
                    'anggota' => [],
                ];
            }

            if ($row['jenis_penelitian'] === 'kelompok' && $row['peran'] !== 'individu') {
                $pilihan[$kelompokId]['tipe'] = 'kelompok';
            }

            $pilihan[$kelompokId]['anggota'][] = [
                'mahasiswa_id' => (int) $row['mahasiswa_id'],
                'nama' => $row['mahasiswa'],
                'nim' => $row['nim'],
                'program_studi' => $row['program_studi'] ?? '',
                'kelas' => $row['kelas'] ?? '',
                'peran' => $row['peran'],
            ];
        }

        return array_values($pilihan);
    }

    public function createPembagianBimbingan($dosenId, array $kelompokIds)
    {
        $kelompokIds = $this->normalizeIds($kelompokIds);
        if ((int) $dosenId < 1 || !$kelompokIds) {
            return false;
        }

        $this->conn->beginTransaction();
        try {
            if (!$this->dosenAda($dosenId)) {
                $this->conn->rollBack();
                return false;
            }

            if (count($this->getKelompokTersedia($kelompokIds)) !== count($kelompokIds)) {
                $this->conn->rollBack();
                return false;
            }

            $stmt = $this->conn->prepare("
                INSERT INTO dosen_pembimbing_kelompok
                    (kelompok_id, dosen_id, tanggal_penugasan, status)
                VALUES (?, ?, CURRENT_DATE, 'aktif')
            ");
            foreach ($kelompokIds as $kelompokId) {
                $stmt->execute([$kelompokId, (int) $dosenId]);
            }

            $this->conn->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function updatePembagianBimbingan($dosenId, array $kelompokIds)
    {
        $kelompokIds = $this->normalizeIds($kelompokIds);
        if ((int) $dosenId < 1) {
            return false;
        }

        $this->conn->beginTransaction();
        try {
            if (!$this->dosenAda($dosenId)) {
                $this->conn->rollBack();
                return false;
            }

            $stmt = $this->conn->prepare("
                SELECT kelompok_id
                FROM dosen_pembimbing_kelompok
                WHERE dosen_id = ? AND status = 'aktif'
                FOR UPDATE
            ");
            $stmt->execute([(int) $dosenId]);
            $kelompokSaatIni = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            if (!$kelompokSaatIni) {
                $this->conn->rollBack();
                return false;
            }

            $kelompokBaru = array_values(array_diff($kelompokIds, $kelompokSaatIni));
            if ($kelompokBaru && count($this->getKelompokTersedia($kelompokBaru)) !== count($kelompokBaru)) {
                $this->conn->rollBack();
                return false;
            }

            $kelompokDilepas = array_values(array_diff($kelompokSaatIni, $kelompokIds));
            if ($kelompokDilepas) {
                $placeholders = implode(',', array_fill(0, count($kelompokDilepas), '?'));
                $sql = "
                    UPDATE dosen_pembimbing_kelompok
                    SET status = 'selesai', tanggal_selesai = CURRENT_DATE
                    WHERE dosen_id = ? AND status = 'aktif'
                      AND kelompok_id IN ({$placeholders})
                ";
                $stmt = $this->conn->prepare($sql);
                $stmt->execute(array_merge([(int) $dosenId], $kelompokDilepas));
            }

            if ($kelompokBaru) {
                $stmt = $this->conn->prepare("
                    INSERT INTO dosen_pembimbing_kelompok
                        (kelompok_id, dosen_id, tanggal_penugasan, status)
                    VALUES (?, ?, CURRENT_DATE, 'aktif')
                ");
                foreach ($kelompokBaru as $kelompokId) {
                    $stmt->execute([$kelompokId, (int) $dosenId]);
                }
            }

            $this->conn->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    private function getKelompokBimbingan($dosenId)
    {
        $sql = "
            SELECT
                kel.id AS kelompok_id,
                kel.nama_kelompok,
                kel.jenis_penelitian,
                ak.peran,
                m.id AS mahasiswa_id,
                m.nama AS mahasiswa,
                m.nim,
                ps.nama AS program_studi,
                kls.nama AS kelas
            FROM dosen_pembimbing_kelompok dpk
            JOIN kelompok kel ON kel.id = dpk.kelompok_id
            JOIN anggota_kelompok ak
              ON ak.kelompok_id = kel.id AND ak.status_konfirmasi = 'disetujui'
            JOIN mahasiswa m ON m.id = ak.mahasiswa_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            WHERE dpk.dosen_id = ? AND dpk.status = 'aktif'
            ORDER BY kel.nama_kelompok ASC,
                     CASE WHEN ak.peran = 'ketua' THEN 0 ELSE 1 END,
                     m.nama ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([(int) $dosenId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $kelompok = [];

        foreach ($rows as $row) {
            $kelompokId = (int) $row['kelompok_id'];
            if (!isset($kelompok[$kelompokId])) {
                $kelompok[$kelompokId] = [
                    'kelompok_id' => $kelompokId,
                    'nama_kelompok' => $row['nama_kelompok'],
                    'jenis_penelitian' => $row['jenis_penelitian'],
                    'tipe' => 'individu',
                    'anggota' => [],
                ];
            }
            if ($row['jenis_penelitian'] === 'kelompok' && $row['peran'] !== 'individu') {
                $kelompok[$kelompokId]['tipe'] = 'kelompok';
            }
            $kelompok[$kelompokId]['anggota'][] = [
                'mahasiswa_id' => (int) $row['mahasiswa_id'],
                'nama' => $row['mahasiswa'],
                'nim' => $row['nim'],
                'program_studi' => $row['program_studi'] ?? '',
                'kelas' => $row['kelas'] ?? '',
                'peran' => $row['peran'],
            ];
        }

        return array_values($kelompok);
    }

    private function dosenAda($dosenId)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM dosen WHERE id = ? LIMIT 1");
        $stmt->execute([(int) $dosenId]);

        return (bool) $stmt->fetchColumn();
    }

    private function getKelompokTersedia(array $kelompokIds)
    {
        if (!$kelompokIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($kelompokIds), '?'));
        $sql = "
            SELECT DISTINCT kel.id
            FROM kelompok kel
            JOIN pendaftaran p
              ON p.kelompok_id = kel.id AND p.status = 'diterima'
            JOIN anggota_kelompok ak
              ON ak.kelompok_id = kel.id AND ak.status_konfirmasi = 'disetujui'
            LEFT JOIN dosen_pembimbing_kelompok dpk
              ON dpk.kelompok_id = kel.id AND dpk.status = 'aktif'
            WHERE kel.id IN ({$placeholders})
              AND dpk.kelompok_id IS NULL
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($kelompokIds);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    private function normalizeIds(array $ids)
    {
        $normalized = [];
        foreach ($ids as $id) {
            if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
                continue;
            }
            $normalized[] = (int) $id;
        }

        return array_values(array_unique($normalized));
    }
}