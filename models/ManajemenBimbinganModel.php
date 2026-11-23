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