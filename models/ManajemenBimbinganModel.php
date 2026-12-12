<?php

// Deployment tracking: pembagian bimbingan dikelola per mahasiswa, bukan per kelompok.
require_once __DIR__ . '/../config/database.php';

class ManajemenBimbinganModel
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
            JOIN bimbingan_mahasiswa bm
              ON bm.dosen_id = d.id AND bm.status <> 'selesai'
            JOIN mahasiswa m ON m.id = bm.mahasiswa_id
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
                COUNT(DISTINCT bm.mahasiswa_id) AS total_mahasiswa
        " . $this->fromPembagianBimbingan() . $where . "
            GROUP BY d.id, d.nama, d.nip
            ORDER BY d.nama ASC, d.id ASC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['mahasiswa'] = $this->getMahasiswaBimbingan($row['dosen_id']);
        }
        unset($row);

        return $rows;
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
                eligible.mahasiswa_id,
                bm.dosen_id,
                m.nama AS mahasiswa,
                m.nim,
                ps.nama AS program_studi,
                kls.nama AS kelas,
                kel.id AS kelompok_id,
                kel.nama_kelompok
            FROM (
                SELECT pp.mahasiswa_id, MAX(p.kelompok_id) AS kelompok_id
                FROM pendaftaran_pembahasan pp
                JOIN pendaftaran p ON p.id = pp.pendaftaran_id
                WHERE p.status = 'diterima'
                GROUP BY pp.mahasiswa_id
            ) eligible
            JOIN mahasiswa m ON m.id = eligible.mahasiswa_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            LEFT JOIN kelompok kel ON kel.id = eligible.kelompok_id
            LEFT JOIN bimbingan_mahasiswa bm
              ON bm.mahasiswa_id = m.id AND bm.status <> 'selesai'
            ORDER BY m.nama ASC, m.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['mahasiswa_id'] = (int) $row['mahasiswa_id'];
            $row['kelompok_id'] = $row['kelompok_id'] === null ? null : (int) $row['kelompok_id'];
            $row['dosen_id'] = $row['dosen_id'] === null ? null : (int) $row['dosen_id'];
        }
        unset($row);

        return $rows;
    }

    public function createPembagianBimbingan($dosenId, array $mahasiswaIds)
    {
        $mahasiswaIds = $this->normalizeIds($mahasiswaIds);
        if ((int) $dosenId < 1 || !$mahasiswaIds) {
            return false;
        }

        $this->conn->beginTransaction();
        try {
            if (!$this->dosenAda($dosenId)) {
                $this->conn->rollBack();
                return false;
            }

            if (count($this->getMahasiswaTersedia($mahasiswaIds)) !== count($mahasiswaIds)) {
                $this->conn->rollBack();
                return false;
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status)
                 VALUES (?, ?, 'diajukan')"
            );
            foreach ($mahasiswaIds as $mahasiswaId) {
                $stmt->execute([$mahasiswaId, (int) $dosenId]);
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

    public function updatePembagianBimbingan($dosenId, array $mahasiswaIds)
    {
        $mahasiswaIds = $this->normalizeIds($mahasiswaIds);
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
                SELECT mahasiswa_id
                FROM bimbingan_mahasiswa
                WHERE dosen_id = ? AND status <> 'selesai'
                ORDER BY mahasiswa_id
            ");
            $stmt->execute([(int) $dosenId]);
            $mahasiswaSaatIni = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            if (!$mahasiswaSaatIni) {
                $this->conn->rollBack();
                return false;
            }

            $mahasiswaBaru = array_values(array_diff($mahasiswaIds, $mahasiswaSaatIni));
            if ($mahasiswaBaru && count($this->getMahasiswaTersedia($mahasiswaBaru)) !== count($mahasiswaBaru)) {
                $this->conn->rollBack();
                return false;
            }

            $mahasiswaDilepas = array_values(array_diff($mahasiswaSaatIni, $mahasiswaIds));
            if ($mahasiswaDilepas) {
                $placeholders = implode(',', array_fill(0, count($mahasiswaDilepas), '?'));
                $stmt = $this->conn->prepare("
                    UPDATE bimbingan_mahasiswa
                       SET status = 'selesai'
                     WHERE dosen_id = ? AND status <> 'selesai'
                       AND mahasiswa_id IN ({$placeholders})
                ");
                $stmt->execute(array_merge([(int) $dosenId], $mahasiswaDilepas));
            }

            if ($mahasiswaBaru) {
                $stmt = $this->conn->prepare(
                    "INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status)
                     VALUES (?, ?, 'diajukan')"
                );
                foreach ($mahasiswaBaru as $mahasiswaId) {
                    $stmt->execute([$mahasiswaId, (int) $dosenId]);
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

    private function getMahasiswaBimbingan($dosenId)
    {
        $sql = "
            SELECT
                m.id AS mahasiswa_id,
                m.nama,
                m.nim,
                ps.nama AS program_studi,
                kls.nama AS kelas,
                kel.nama_kelompok
            FROM bimbingan_mahasiswa bm
            JOIN mahasiswa m ON m.id = bm.mahasiswa_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            LEFT JOIN (
                SELECT pp.mahasiswa_id, MAX(p.kelompok_id) AS kelompok_id
                FROM pendaftaran_pembahasan pp
                JOIN pendaftaran p ON p.id = pp.pendaftaran_id
                WHERE p.status = 'diterima'
                GROUP BY pp.mahasiswa_id
            ) accepted ON accepted.mahasiswa_id = m.id
            LEFT JOIN kelompok kel ON kel.id = accepted.kelompok_id
            WHERE bm.dosen_id = ? AND bm.status <> 'selesai'
            ORDER BY m.nama ASC, m.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([(int) $dosenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function dosenAda($dosenId)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM dosen WHERE id = ? LIMIT 1");
        $stmt->execute([(int) $dosenId]);

        return (bool) $stmt->fetchColumn();
    }

    private function getMahasiswaTersedia(array $mahasiswaIds)
    {
        if (!$mahasiswaIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($mahasiswaIds), '?'));
        $sql = "
            SELECT DISTINCT pp.mahasiswa_id
            FROM pendaftaran_pembahasan pp
            JOIN pendaftaran p ON p.id = pp.pendaftaran_id
            WHERE p.status = 'diterima'
              AND pp.mahasiswa_id IN ({$placeholders})
              AND NOT EXISTS (
                  SELECT 1
                  FROM bimbingan_mahasiswa bm
                  WHERE bm.mahasiswa_id = pp.mahasiswa_id
                    AND bm.status <> 'selesai'
              )
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($mahasiswaIds);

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