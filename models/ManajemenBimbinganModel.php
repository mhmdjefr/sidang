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

    private function fromPembagianBimbingan()
    {
        return "
            FROM dosen d
            JOIN bimbingan_mahasiswa bm
              ON bm.dosen_id = d.id AND bm.status = 'aktif'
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
        $sql = "
            SELECT
                d.id AS dosen_id,
                d.nama AS dosen,
                d.nip,
                COUNT(DISTINCT bm.mahasiswa_id) AS total_mahasiswa
        " . $this->fromPembagianBimbingan() . $where . "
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
        $sql = "
            SELECT
                kel.id AS kelompok_id,
                kel.nama_kelompok,
                bm.dosen_id,
                m.id AS mahasiswa_id,
                m.nama AS mahasiswa,
                m.nim,
                ps.nama AS program_studi,
                kls.nama AS kelas
            FROM pendaftaran p
            JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
            JOIN mahasiswa m ON m.id = pp.mahasiswa_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            LEFT JOIN bimbingan_mahasiswa bm
              ON bm.mahasiswa_id = m.id AND bm.status = 'aktif'
            WHERE p.status = 'diterima'
            ORDER BY kel.nama_kelompok ASC, m.nama ASC, m.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $kelompokId = (int) $row['kelompok_id'];
            if (!isset($pilihan[$kelompokId])) {
                $pilihan[$kelompokId] = [
                    'kelompok_id' => $kelompokId,
                    'nama_kelompok' => $row['nama_kelompok'],
                    'dosen_id' => $row['dosen_id'] === null ? null : (int) $row['dosen_id'],
                    'jenis_penelitian' => 'kelompok',
                    'ketua' => '',
                    'ketua_nim' => '',
                    'tipe' => 'kelompok',
                    'anggota' => [],
                ];
            }

            $pilihan[$kelompokId]['anggota'][] = [
                'mahasiswa_id' => (int) $row['mahasiswa_id'],
                'nama' => $row['mahasiswa'],
                'nim' => $row['nim'],
                'program_studi' => $row['program_studi'] ?? '',
                'kelas' => $row['kelas'] ?? '',
                'peran' => 'anggota',
            ];
        }

        return array_values($pilihan);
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

            $mahasiswaIds = $this->getMahasiswaIdsForKelompok($kelompokIds);
            if (!$mahasiswaIds) {
                $this->conn->rollBack();
                return false;
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status)
                 VALUES (?, ?, 'aktif')"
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
                SELECT DISTINCT ak.kelompok_id
                  FROM bimbingan_mahasiswa bm
                  JOIN anggota_kelompok ak
                    ON ak.mahasiswa_id = bm.mahasiswa_id
                   AND ak.status_konfirmasi = 'disetujui'
                 WHERE bm.dosen_id = ? AND bm.status = 'aktif'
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

            $kelompokDilepas = array_values(array_diff($kelompokSaatIni, $kelompokIds));
            if ($kelompokDilepas) {
                $placeholders = implode(',', array_fill(0, count($kelompokDilepas), '?'));
                $stmt = $this->conn->prepare("
                    UPDATE bimbingan_mahasiswa bm
                    JOIN anggota_kelompok ak
                      ON ak.mahasiswa_id = bm.mahasiswa_id
                     AND ak.status_konfirmasi = 'disetujui'
                       SET bm.status = 'selesai'
                     WHERE bm.dosen_id = ? AND bm.status = 'aktif'
                       AND ak.kelompok_id IN ({$placeholders})
                ");
                $stmt->execute(array_merge([(int) $dosenId], $kelompokDilepas));
            }

            if ($kelompokBaru) {
                $mahasiswaIds = $this->getMahasiswaIdsForKelompok($kelompokBaru);
                $stmt = $this->conn->prepare(
                    "INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status)
                     VALUES (?, ?, 'aktif')"
                );
                foreach ($mahasiswaIds as $mahasiswaId) {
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
                kel.id AS kelompok_id,
                kel.nama_kelompok,
                m.id AS mahasiswa_id,
                m.nama AS mahasiswa,
                m.nim,
                ps.nama AS program_studi,
                kls.nama AS kelas
            FROM bimbingan_mahasiswa bm
            JOIN mahasiswa m ON m.id = bm.mahasiswa_id
            JOIN anggota_kelompok ak
              ON ak.mahasiswa_id = m.id AND ak.status_konfirmasi = 'disetujui'
            JOIN kelompok kel ON kel.id = ak.kelompok_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            WHERE bm.dosen_id = ? AND bm.status = 'aktif'
            ORDER BY kel.nama_kelompok ASC, m.nama ASC, m.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([(int) $dosenId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

        foreach ($rows as $row) {
            $kelompokId = (int) $row['kelompok_id'];
            if (!isset($kelompok[$kelompokId])) {
                $kelompok[$kelompokId] = [
                    'kelompok_id' => $kelompokId,
                    'nama_kelompok' => $row['nama_kelompok'],
                    'jenis_penelitian' => 'kelompok',
                    'tipe' => 'kelompok',
                    'anggota' => [],
                ];
            }
            $kelompok[$kelompokId]['anggota'][] = [
                'mahasiswa_id' => (int) $row['mahasiswa_id'],
                'nama' => $row['mahasiswa'],
                'nim' => $row['nim'],
                'program_studi' => $row['program_studi'] ?? '',
                'kelas' => $row['kelas'] ?? '',
                'peran' => 'anggota',
            ];
        }

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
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
            WHERE kel.id IN ({$placeholders})
              AND NOT EXISTS (
                  SELECT 1
                    FROM anggota_kelompok assigned_member
                    JOIN bimbingan_mahasiswa bm
                      ON bm.mahasiswa_id = assigned_member.mahasiswa_id
                     AND bm.status = 'aktif'
                   WHERE assigned_member.kelompok_id = kel.id
                     AND assigned_member.status_konfirmasi = 'disetujui'
              )
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($kelompokIds);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    private function getMahasiswaIdsForKelompok(array $kelompokIds)
    {
        if (!$kelompokIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($kelompokIds), '?'));
        $stmt = $this->conn->prepare("
            SELECT DISTINCT ak.mahasiswa_id
              FROM anggota_kelompok ak
              JOIN pendaftaran p
                ON p.kelompok_id = ak.kelompok_id
               AND p.status = 'diterima'
             WHERE ak.kelompok_id IN ({$placeholders})
               AND ak.status_konfirmasi = 'disetujui'
             ORDER BY ak.mahasiswa_id
        ");
        $stmt->execute($kelompokIds);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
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
