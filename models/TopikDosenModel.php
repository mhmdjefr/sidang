<?php

require_once __DIR__ . '/../config/database.php';

class TopikDosenModel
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

        return $id === false ? false : (int) $id;
    }

    public function createProposal($dosenId, $namaTopik)
    {
        $namaTopik = trim((string) $namaTopik);
        if ($namaTopik === '' || $this->characterLength($namaTopik) > 120) {
            throw new InvalidArgumentException('Topik wajib diisi dan maksimal 120 karakter.');
        }

        $this->db->beginTransaction();
        try {
            $stmtTopic = $this->db->prepare(
                'SELECT id, status FROM topik WHERE nama = :nama LIMIT 1 FOR UPDATE'
            );
            $stmtTopic->execute([':nama' => $namaTopik]);
            $topic = $stmtTopic->fetch(PDO::FETCH_ASSOC);

            if ($topic === false) {
                $stmtTopic = $this->db->prepare(
                    "INSERT INTO topik (nama, status) VALUES (:nama, 'diajukan')"
                );
                $stmtTopic->execute([':nama' => $namaTopik]);
                $topikId = (int) $this->db->lastInsertId();
            } else {
                if ($topic['status'] === 'aktif') {
                    throw new RuntimeException('Topik dengan nama tersebut sudah terdaftar dan disetujui.');
                }
                if ($topic['status'] === 'diajukan') {
                    throw new RuntimeException('Topik dengan nama tersebut sedang menunggu persetujuan komite.');
                }
                if ($topic['status'] !== 'ditolak') {
                    throw new RuntimeException('Topik dengan nama tersebut tidak dapat diajukan.');
                }

                $topikId = (int) $topic['id'];
                $this->db->prepare(
                    "UPDATE topik SET status = 'diajukan' WHERE id = :id AND status = 'ditolak'"
                )->execute([':id' => $topikId]);
            }

            $stmtLink = $this->db->prepare(
                'SELECT id FROM topik_dosen WHERE topik_id = :topik_id AND dosen_id = :dosen_id LIMIT 1'
            );
            $stmtLink->execute([
                ':topik_id' => $topikId,
                ':dosen_id' => (int) $dosenId,
            ]);
            $topikDosenId = $stmtLink->fetchColumn();

            if ($topikDosenId === false) {
                $stmtLink = $this->db->prepare(
                    'INSERT INTO topik_dosen (topik_id, dosen_id) VALUES (:topik_id, :dosen_id)'
                );
                $stmtLink->execute([
                    ':topik_id' => $topikId,
                    ':dosen_id' => (int) $dosenId,
                ]);
                $topikDosenId = $this->db->lastInsertId();
            }

            $this->db->commit();
            return (int) $topikDosenId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getForDosen($dosenId)
    {
        $stmt = $this->db->prepare(
            "SELECT td.id,
                    td.dosen_id,
                    td.topik_id,
                    t.nama AS nama_topik,
                    t.status AS topik_status,
                    td.created_at,
                    d.nama AS dosen_nama
               FROM topik_dosen td
               JOIN topik t ON t.id = td.topik_id
               JOIN dosen d ON d.id = td.dosen_id
              WHERE td.dosen_id = :dosen_id
              ORDER BY td.created_at DESC, td.id DESC"
        );
        $stmt->execute([':dosen_id' => (int) $dosenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getForKomite()
    {
        $stmt = $this->db->query(
            "SELECT MIN(td.id) AS id,
                    t.id AS topik_id,
                    t.nama AS nama_topik,
                    t.status AS topik_status,
                    MIN(td.created_at) AS created_at,
                    GROUP_CONCAT(DISTINCT d.nama ORDER BY d.nama SEPARATOR ', ') AS dosen_nama
               FROM topik_dosen td
               JOIN topik t ON t.id = td.topik_id
               JOIN dosen d ON d.id = td.dosen_id
              GROUP BY t.id, t.nama, t.status
              ORDER BY MIN(td.created_at) DESC, t.id DESC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getApprovedTopicProposals()
    {
        $stmt = $this->db->query(
            "SELECT td.id,
                    td.dosen_id,
                    td.topik_id,
                    t.nama AS nama_topik,
                    t.status AS topik_status,
                    td.created_at,
                    d.nama AS dosen_nama
               FROM topik_dosen td
               JOIN topik t ON t.id = td.topik_id
               JOIN dosen d ON d.id = td.dosen_id
              WHERE t.status = 'aktif'
              ORDER BY t.nama ASC, d.nama ASC, td.id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getApprovedSelection($topikDosenId, $forUpdate = false)
    {
        $stmt = $this->db->prepare(
            "SELECT td.id,
                    td.topik_id,
                    t.nama AS nama_topik,
                    d.nama AS dosen_nama
               FROM topik_dosen td
               JOIN topik t ON t.id = td.topik_id
               JOIN dosen d ON d.id = td.dosen_id
              WHERE td.id = :topik_dosen_id
                AND t.status = 'aktif'
              LIMIT 1" . ($forUpdate ? ' FOR UPDATE' : '')
        );
        $stmt->execute([':topik_dosen_id' => (int) $topikDosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function decideTopic($topikDosenId, $decision)
    {
        if (!in_array($decision, ['disetujui', 'ditolak'], true)) {
            throw new InvalidArgumentException('Keputusan topik tidak valid.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT td.topik_id, t.status
                   FROM topik_dosen td
                   JOIN topik t ON t.id = td.topik_id
                  WHERE td.id = :id
                  FOR UPDATE"
            );
            $stmt->execute([':id' => (int) $topikDosenId]);
            $topic = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($topic === false || $topic['status'] !== 'diajukan') {
                $this->db->commit();
                return false;
            }

            $stmtUpdate = $this->db->prepare(
                "UPDATE topik
                    SET status = :status
                  WHERE id = :id AND status = 'diajukan'"
            );
            $stmtUpdate->execute([
                ':status' => $decision === 'disetujui' ? 'aktif' : 'ditolak',
                ':id' => (int) $topic['topik_id'],
            ]);

            $this->db->commit();
            return $stmtUpdate->rowCount() === 1;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function characterLength($value)
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }
        $count = preg_match_all('/./us', $value, $matches);
        if ($count === false) {
            throw new InvalidArgumentException('Teks berisi karakter yang tidak valid.');
        }

        return $count;
    }
}
