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

    public function createProposal($dosenId, $namaTopik, array $judulList)
    {
        $namaTopik = trim((string) $namaTopik);
        if ($namaTopik === '' || $this->characterLength($namaTopik) > 120) {
            throw new InvalidArgumentException('Topik wajib diisi dan maksimal 120 karakter.');
        }

        $judulList = array_values(array_unique(array_filter(array_map(
            static function ($judul) {
                return is_string($judul) ? trim($judul) : '';
            },
            $judulList
        ), static function ($judul) {
            return $judul !== '';
        })));

        if ($judulList === []) {
            throw new InvalidArgumentException('Masukkan minimal satu judul usulan.');
        }
        foreach ($judulList as $judul) {
            if ($this->characterLength($judul) > 255) {
                throw new InvalidArgumentException('Setiap judul maksimal 255 karakter.');
            }
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO usulan_topik_dosen (dosen_id, nama_topik)
                 VALUES (:dosen_id, :nama_topik)"
            );
            $stmt->execute([
                ':dosen_id' => (int) $dosenId,
                ':nama_topik' => $namaTopik,
            ]);
            $proposalId = (int) $this->db->lastInsertId();

            $stmtTitle = $this->db->prepare(
                "INSERT INTO usulan_judul_dosen (usulan_topik_dosen_id, judul)
                 VALUES (:proposal_id, :judul)"
            );
            foreach ($judulList as $judul) {
                $stmtTitle->execute([
                    ':proposal_id' => $proposalId,
                    ':judul' => $judul,
                ]);
            }

            $this->db->commit();
            return $proposalId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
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
        $rows = $this->getProposals(
            "u.status = 'disetujui' AND j.status = 'disetujui' AND t.status = 'aktif'",
            []
        );

        return array_values(array_filter($rows, static function ($row) {
            return !empty($row['titles']);
        }));
    }

    public function getApprovedSelection($proposalId, $titleId, $forUpdate = false)
    {
        $stmt = $this->db->prepare(
            "SELECT u.id AS usulan_topik_id,
                    u.topik_id,
                    t.nama AS nama_topik,
                    j.id AS usulan_judul_id,
                    j.judul,
                    d.nama AS dosen_nama
               FROM usulan_topik_dosen u
               JOIN topik t ON t.id = u.topik_id
               JOIN usulan_judul_dosen j ON j.usulan_topik_dosen_id = u.id
               JOIN dosen d ON d.id = u.dosen_id
              WHERE u.id = :proposal_id
                AND j.id = :title_id
                AND u.status = 'disetujui'
                AND j.status = 'disetujui'
                AND t.status = 'aktif'
              LIMIT 1" . ($forUpdate ? ' FOR UPDATE' : '')
        );
        $stmt->execute([
            ':proposal_id' => (int) $proposalId,
            ':title_id' => (int) $titleId,
        ]);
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

    public function decideTitle($titleId, $decision)
    {
        if (!in_array($decision, ['disetujui', 'ditolak'], true)) {
            throw new InvalidArgumentException('Keputusan judul tidak valid.');
        }

        return $this->updateTitleStatus((int) $titleId, $decision, false);
    }

    public function hideTitle($titleId)
    {
        return $this->updateTitleStatus((int) $titleId, 'dihilangkan', true);
    }

    private function updateTitleStatus($titleId, $status, $allowDecidedTitle)
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT j.id, j.status AS judul_status, u.status AS topik_status
                   FROM usulan_judul_dosen j
                   JOIN usulan_topik_dosen u ON u.id = j.usulan_topik_dosen_id
                  WHERE j.id = :id
                  FOR UPDATE'
            );
            $stmt->execute([':id' => $titleId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            $validParent = $row !== false && $row['topik_status'] === 'disetujui';
            $validTitle = $row !== false && ($allowDecidedTitle
                ? $row['judul_status'] !== 'dihilangkan'
                : $row['judul_status'] === 'diajukan');
            if (!$validParent || !$validTitle) {
                $this->db->commit();
                return false;
            }

            $stmtUpdate = $this->db->prepare(
                'UPDATE usulan_judul_dosen SET status = :status, updated_at = NOW() WHERE id = :id'
            );
            $stmtUpdate->execute([':status' => $status, ':id' => $titleId]);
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
            "SELECT u.id AS usulan_topik_id,
                    u.dosen_id,
                    u.topik_id,
                    u.nama_topik,
                    u.status AS topik_status,
                    u.created_at,
                    d.nama AS dosen_nama,
                    j.id AS usulan_judul_id,
                    j.judul,
                    j.status AS judul_status
               FROM usulan_topik_dosen u
               JOIN dosen d ON d.id = u.dosen_id
               LEFT JOIN topik t ON t.id = u.topik_id
               LEFT JOIN usulan_judul_dosen j ON j.usulan_topik_dosen_id = u.id
              WHERE {$where}
              ORDER BY u.created_at DESC, u.id DESC, j.id ASC"
        );
        $stmt->execute($params);

        $proposals = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $proposalId = (int) $row['usulan_topik_id'];
            if (!isset($proposals[$proposalId])) {
                $proposals[$proposalId] = [
                    'id' => $proposalId,
                    'dosen_id' => (int) $row['dosen_id'],
                    'topik_id' => $row['topik_id'] !== null ? (int) $row['topik_id'] : null,
                    'nama_topik' => $row['nama_topik'],
                    'topik_status' => $row['topik_status'],
                    'created_at' => $row['created_at'],
                    'dosen_nama' => $row['dosen_nama'],
                    'titles' => [],
                ];
            }
            if ($row['usulan_judul_id'] !== null) {
                $proposals[$proposalId]['titles'][] = [
                    'id' => (int) $row['usulan_judul_id'],
                    'judul' => $row['judul'],
                    'status' => $row['judul_status'],
                ];
            }
        }

        return array_values($proposals);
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
