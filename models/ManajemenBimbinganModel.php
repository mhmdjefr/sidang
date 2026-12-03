<?php

require_once __DIR__ . '/../config/database.php';

class ManajemenBimbinganModel
{
    private $conn;

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
    }

    private function searchPembagianBimbingan($search)
    {
        $like = '%' . $search . '%';
        return [" WHERE (d.nama LIKE ? OR d.nip LIKE ?)", [$like, $like]];
    }

    public function countAllPembagianBimbingan($search = '')
    {
        [$where, $params] = $this->searchPembagianBimbingan($search);
        $stmt = $this->conn->prepare("
            SELECT COUNT(DISTINCT d.id)
            FROM dosen d
            JOIN bimbingan_mahasiswa bm ON bm.dosen_id = d.id AND bm.status = 'aktif'
            {$where}
        ");
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getAllPembagianBimbingan($search = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->searchPembagianBimbingan($search);
        $stmt = $this->conn->prepare("
            SELECT d.id AS dosen_id, d.nama AS dosen, d.nip,
                   COUNT(DISTINCT bm.mahasiswa_id) AS total_mahasiswa
            FROM dosen d
            JOIN bimbingan_mahasiswa bm ON bm.dosen_id = d.id AND bm.status = 'aktif'
            {$where}
            GROUP BY d.id, d.nama, d.nip
            ORDER BY d.nama ASC, d.id ASC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset
        );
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
        $stmt = $this->conn->prepare("
            SELECT DISTINCT
                m.id AS mahasiswa_id,
                m.nama AS mahasiswa,
                m.nim,
                ps.nama AS program_studi,
                kls.nama AS kelas,
                kel.id AS kelompok_id,
                kel.nama_kelompok,
                bm.dosen_id
            FROM pendaftaran p
            JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
            JOIN mahasiswa m ON m.id = pp.mahasiswa_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            LEFT JOIN (
                SELECT mahasiswa_id, MAX(kelompok_id) AS kelompok_id
                FROM anggota_kelompok
                WHERE status_konfirmasi = 'disetujui'
                GROUP BY mahasiswa_id
            ) ak ON ak.mahasiswa_id = m.id
            LEFT JOIN kelompok kel ON kel.id = ak.kelompok_id
            LEFT JOIN bimbingan_mahasiswa bm
              ON bm.mahasiswa_id = m.id AND bm.status = 'aktif'
            WHERE p.status = 'diterima'
            ORDER BY kel.nama_kelompok ASC, m.nama ASC, m.id ASC
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['mahasiswa_id'] = (int) $row['mahasiswa_id'];
            $row['kelompok_id'] = $row['kelompok_id'] === null ? null : (int) $row['kelompok_id'];
            $row['dosen_id'] = $row['dosen_id'] === null ? null : (int) $row['dosen_id'];
            $row['tipe'] = $row['kelompok_id'] === null ? 'individu' : 'kelompok';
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
            if (!$this->dosenAda($dosenId)
                || count($this->getMahasiswaTersedia($mahasiswaIds)) !== count($mahasiswaIds)) {
                $this->conn->rollBack();
                return false;
            }

            $stmt = $this->conn->prepare("
                INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status)
                VALUES (?, ?, 'aktif')
            ");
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
                WHERE dosen_id = ? AND status = 'aktif'
                FOR UPDATE
            ");
            $stmt->execute([(int) $dosenId]);
            $mahasiswaSaatIni = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            if (!$mahasiswaSaatIni) {
                $this->conn->rollBack();
                return false;
            }

            if ($mahasiswaIds
                && count($this->getMahasiswaTersedia($mahasiswaIds, (int) $dosenId)) !== count($mahasiswaIds)) {
                $this->conn->rollBack();
                return false;
            }

            $mahasiswaDilepas = array_values(array_diff($mahasiswaSaatIni, $mahasiswaIds));
            if ($mahasiswaDilepas) {
                $placeholders = implode(',', array_fill(0, count($mahasiswaDilepas), '?'));
                $stmt = $this->conn->prepare("
                    UPDATE bimbingan_mahasiswa
                    SET status = 'selesai'
                    WHERE dosen_id = ? AND status = 'aktif'
                      AND mahasiswa_id IN ({$placeholders})
                ");
                $stmt->execute(array_merge([(int) $dosenId], $mahasiswaDilepas));
            }

            $mahasiswaBaru = array_values(array_diff($mahasiswaIds, $mahasiswaSaatIni));
            if ($mahasiswaBaru) {
                $stmt = $this->conn->prepare("
                    INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status)
                    VALUES (?, ?, 'aktif')
                ");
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
        $stmt = $this->conn->prepare("
            SELECT m.id AS mahasiswa_id, m.nama, m.nim,
                   ps.nama AS program_studi, kls.nama AS kelas,
                   kel.id AS kelompok_id, kel.nama_kelompok,
                   CASE WHEN kel.id IS NULL THEN 'individu' ELSE 'kelompok' END AS tipe
            FROM bimbingan_mahasiswa bm
            JOIN mahasiswa m ON m.id = bm.mahasiswa_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            LEFT JOIN (
                SELECT mahasiswa_id, MAX(kelompok_id) AS kelompok_id
                FROM anggota_kelompok
                WHERE status_konfirmasi = 'disetujui'
                GROUP BY mahasiswa_id
            ) ak ON ak.mahasiswa_id = m.id
            LEFT JOIN kelompok kel ON kel.id = ak.kelompok_id
            WHERE bm.dosen_id = ? AND bm.status = 'aktif'
            ORDER BY kel.nama_kelompok ASC, m.nama ASC, m.id ASC
        ");
        $stmt->execute([(int) $dosenId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getMahasiswaTersedia(array $mahasiswaIds, $dosenId = null)
    {
        if (!$mahasiswaIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($mahasiswaIds), '?'));
        $sql = "
            SELECT m.id
            FROM mahasiswa m
            WHERE m.id IN ({$placeholders})
              AND EXISTS (
                  SELECT 1
                  FROM pendaftaran p
                  JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
                  WHERE pp.mahasiswa_id = m.id AND p.status = 'diterima'
              )
              AND NOT EXISTS (
                  SELECT 1 FROM bimbingan_mahasiswa bm
                  WHERE bm.mahasiswa_id = m.id AND bm.status = 'aktif'
        ";
        $params = $mahasiswaIds;
        if ($dosenId !== null) {
            $sql .= " AND bm.dosen_id <> ?";
            $params[] = (int) $dosenId;
        }
        $sql .= ")";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    private function dosenAda($dosenId)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM dosen WHERE id = ? LIMIT 1");
        $stmt->execute([(int) $dosenId]);

        return (bool) $stmt->fetchColumn();
    }

    private function normalizeIds(array $ids)
    {
        $normalized = [];
        foreach ($ids as $id) {
            if (filter_var($id, FILTER_VALIDATE_INT) !== false && (int) $id > 0) {
                $normalized[] = (int) $id;
            }
        }

        return array_values(array_unique($normalized));
    }
}
