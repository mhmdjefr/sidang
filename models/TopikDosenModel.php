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

        $stmt = $this->db->prepare(
            "INSERT INTO usulan_topik_dosen (dosen_id, nama_topik)
             VALUES (:dosen_id, :nama_topik)"
        );
        $stmt->execute([
            ':dosen_id' => (int) $dosenId,
            ':nama_topik' => $namaTopik,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getForDosen($dosenId)
    {
        return $this->getProposals('u.dosen_id = :dosen_id', [':dosen_id' => (int) $dosenId]);
    }

    public function getForKomite()
    {
        return $this->getProposals('1 = 1', []);
    }

    public function getApprovedTopicProposals()
    {
        return $this->getProposals(
            "u.status = 'disetujui' AND t.status = 'aktif'",
            []
        );
    }

    public function getApprovedSelection($proposalId, $forUpdate = false)
    {
        $stmt = $this->db->prepare(
            "SELECT u.id,
                    u.topik_id,
                    t.nama AS nama_topik,
                    d.nama AS dosen_nama
               FROM usulan_topik_dosen u
               JOIN topik t ON t.id = u.topik_id
               JOIN dosen d ON d.id = u.dosen_id
              WHERE u.id = :proposal_id
                AND u.status = 'disetujui'
                AND t.status = 'aktif'
              LIMIT 1" . ($forUpdate ? ' FOR UPDATE' : '')
        );
        $stmt->execute([':proposal_id' => (int) $proposalId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function decideTopic($proposalId, $decision)
    {
        if (!in_array($decision, ['disetujui', 'ditolak'], true)) {
            throw new InvalidArgumentException('Keputusan topik tidak valid.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT id, dosen_id, nama_topik, status
                   FROM usulan_topik_dosen
                  WHERE id = :id
                  FOR UPDATE"
            );
            $stmt->execute([':id' => (int) $proposalId]);
            $proposal = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($proposal === false || $proposal['status'] !== 'diajukan') {
                $this->db->commit();
                return false;
            }

            $topikId = null;
            if ($decision === 'disetujui') {
                $stmtTopic = $this->db->prepare(
                    'SELECT id, status FROM topik WHERE nama = :nama LIMIT 1 FOR UPDATE'
                );
                $stmtTopic->execute([':nama' => $proposal['nama_topik']]);
                $existingTopic = $stmtTopic->fetch(PDO::FETCH_ASSOC);

                if ($existingTopic !== false) {
                    if ($existingTopic['status'] !== 'aktif') {
                        throw new RuntimeException('Topik dengan nama yang sama sudah ada tetapi tidak aktif.');
                    }
                    $topikId = (int) $existingTopic['id'];
                } else {
                    $stmtInsertTopic = $this->db->prepare(
                        "INSERT INTO topik (nama, status) VALUES (:nama, 'aktif')"
                    );
                    $stmtInsertTopic->execute([':nama' => $proposal['nama_topik']]);
                    $topikId = (int) $this->db->lastInsertId();
                }

                $stmtLink = $this->db->prepare(
                    'INSERT INTO topik_dosen (topik_id, dosen_id)
                     VALUES (:topik_id, :dosen_id)
                     ON DUPLICATE KEY UPDATE topik_id = VALUES(topik_id)'
                );
                $stmtLink->execute([
                    ':topik_id' => $topikId,
                    ':dosen_id' => (int) $proposal['dosen_id'],
                ]);
            }

            $stmtUpdate = $this->db->prepare(
                'UPDATE usulan_topik_dosen
                    SET status = :status, topik_id = :topik_id, updated_at = NOW()
                  WHERE id = :id AND status = \'diajukan\''
            );
            $stmtUpdate->execute([
                ':status' => $decision,
                ':topik_id' => $topikId,
                ':id' => (int) $proposalId,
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

    private function getProposals($where, array $params)
    {
        $stmt = $this->db->prepare(
            "SELECT u.id,
                    u.dosen_id,
                    u.topik_id,
                    u.nama_topik,
                    u.status AS topik_status,
                    u.created_at,
                    d.nama AS dosen_nama
               FROM usulan_topik_dosen u
               JOIN dosen d ON d.id = u.dosen_id
               LEFT JOIN topik t ON t.id = u.topik_id
              WHERE {$where}
              ORDER BY u.created_at DESC, u.id DESC"
        );
        $stmt->execute($params);

        return array_map(static function ($row) {
            $row['id'] = (int) $row['id'];
            $row['dosen_id'] = (int) $row['dosen_id'];
            $row['topik_id'] = $row['topik_id'] !== null ? (int) $row['topik_id'] : null;

            return $row;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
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
