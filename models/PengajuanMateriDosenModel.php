<?php

require_once __DIR__ . '/../config/database.php';

class PengajuanMateriDosenModel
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

        return $id === false ? null : (int) $id;
    }

    private function fromWhere($dosenId, $search)
    {
        $dosenId = (int) $dosenId;
        if ($dosenId < 1) {
            throw new InvalidArgumentException('Profil dosen tidak valid.');
        }

        $sql = " FROM pilihan_dosen pd
                 JOIN pendaftaran p
                   ON p.id = pd.pendaftaran_id
                  AND p.status = 'diterima'
                 JOIN mahasiswa m ON m.id = pd.mahasiswa_id
                 LEFT JOIN pendaftaran_pembahasan pp
                   ON pp.pendaftaran_id = pd.pendaftaran_id
                  AND pp.mahasiswa_id = pd.mahasiswa_id
                 LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
                 LEFT JOIN topik t ON t.id = pb.topik_id
                 LEFT JOIN program_studi prodi ON prodi.id = m.program_studi_id
                 LEFT JOIN kelas kls ON kls.id = m.kelas_id
                WHERE pd.dosen_id = :dosen_id
                  AND NOT EXISTS (
                      SELECT 1
                        FROM bimbingan_mahasiswa bm
                       WHERE bm.mahasiswa_id = pd.mahasiswa_id
                         AND bm.status = 'aktif'
                  )";
        $sql .= " AND NOT EXISTS (
                      SELECT 1
                        FROM bimbingan_mahasiswa bm
                       WHERE bm.mahasiswa_id = pd.mahasiswa_id
                         AND bm.dosen_id = pd.dosen_id
                         AND bm.status = 'ditolak'
                  )";
        $params = [':dosen_id' => $dosenId];

        if ($search !== null && $search !== '') {
            $like = '%' . $search . '%';
            $sql .= " AND (
                          m.nama LIKE :q1
                          OR m.nim LIKE :q2
                          OR prodi.nama LIKE :q3
                          OR kls.nama LIKE :q4
                          OR pb.judul LIKE :q5
                          OR pb.sub_judul LIKE :q6
                          OR t.nama LIKE :q7
                      )";
            $params += [
                ':q1' => $like,
                ':q2' => $like,
                ':q3' => $like,
                ':q4' => $like,
                ':q5' => $like,
                ':q6' => $like,
                ':q7' => $like,
            ];
        }

        return [$sql, $params];
    }

    public function countAll($dosenId, $search = '')
    {
        [$from, $params] = $this->fromWhere($dosenId, $search);
        $stmt = $this->db->prepare('SELECT COUNT(DISTINCT pd.id)' . $from);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getAll($dosenId, $search = '', $limit = 10, $offset = 0)
    {
        [$from, $params] = $this->fromWhere($dosenId, $search);
        $stmt = $this->db->prepare(
            "SELECT pd.id AS pilihan_dosen_id,
                    pd.pendaftaran_id,
                    pd.mahasiswa_id,
                    m.nama AS mahasiswa,
                    m.nim,
                    prodi.nama AS program_studi,
                    kls.nama AS kelas,
                    COALESCE(NULLIF(pb.judul, ''), t.nama, '-') AS judul,
                    COALESCE(pb.sub_judul, '') AS sub_judul,
                    p.tanggal_pengajuan,
                    (
                        SELECT COUNT(*)
                          FROM pilihan_dosen pd2
                         WHERE pd2.pendaftaran_id = pd.pendaftaran_id
                           AND pd2.mahasiswa_id = pd.mahasiswa_id
                           AND pd2.id <= pd.id
                    ) AS urutan_pilihan"
            . $from
            . " ORDER BY p.tanggal_pengajuan DESC, m.nama ASC, pd.id ASC
               LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($pilihanDosenId, $dosenId)
    {
        [$from, $params] = $this->fromWhere($dosenId, '');
        $stmt = $this->db->prepare(
            "SELECT pd.id AS pilihan_dosen_id,
                    pd.pendaftaran_id,
                    pd.mahasiswa_id,
                    m.nama AS mahasiswa,
                    m.nim,
                    prodi.nama AS program_studi,
                    kls.nama AS kelas,
                    COALESCE(NULLIF(pb.judul, ''), t.nama, '-') AS judul,
                    COALESCE(pb.sub_judul, '') AS sub_judul,
                    COALESCE(pb.abstrak, '') AS abstrak,
                    COALESCE(pb.studi_kasus, '') AS studi_kasus,
                    t.nama AS topik,
                    pb.id AS pembahasan_id,
                    p.tanggal_pengajuan,
                    (
                        SELECT COUNT(*)
                          FROM pilihan_dosen pd2
                         WHERE pd2.pendaftaran_id = pd.pendaftaran_id
                           AND pd2.mahasiswa_id = pd.mahasiswa_id
                           AND pd2.id <= pd.id
                    ) AS urutan_pilihan"
            . $from
            . " AND pd.id = :pilihan_id
                LIMIT 1"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':pilihan_id', (int) $pilihanDosenId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $row['referensi'] = [];
        if (!empty($row['pembahasan_id'])) {
            $stmtReferensi = $this->db->prepare(
                "SELECT referensi, link, jenis
                   FROM referensi_pembahasan
                  WHERE pembahasan_id = :pembahasan_id
                  ORDER BY id ASC"
            );
            $stmtReferensi->execute([':pembahasan_id' => (int) $row['pembahasan_id']]);
            $row['referensi'] = $stmtReferensi->fetchAll(PDO::FETCH_ASSOC);
        }

        return $row;
    }

    public function approve($pilihanDosenId, $dosenId)
    {
        return $this->decide($pilihanDosenId, $dosenId, 'aktif');
    }

    public function reject($pilihanDosenId, $dosenId)
    {
        return $this->decide($pilihanDosenId, $dosenId, 'ditolak');
    }

    private function decide($pilihanDosenId, $dosenId, $status)
    {
        $pilihanDosenId = (int) $pilihanDosenId;
        $dosenId = (int) $dosenId;
        if ($pilihanDosenId < 1 || $dosenId < 1) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT pd.mahasiswa_id
                   FROM pilihan_dosen pd
                   JOIN pendaftaran p
                     ON p.id = pd.pendaftaran_id
                    AND p.status = 'diterima'
                  WHERE pd.id = :pilihan_id
                    AND pd.dosen_id = :dosen_id
                  FOR UPDATE"
            );
            $stmt->execute([
                ':pilihan_id' => $pilihanDosenId,
                ':dosen_id' => $dosenId,
            ]);
            $mahasiswaId = $stmt->fetchColumn();
            if ($mahasiswaId === false) {
                $this->db->commit();
                return false;
            }

            $stmtDecision = $this->db->prepare(
                "SELECT id
                   FROM bimbingan_mahasiswa
                  WHERE mahasiswa_id = :mahasiswa_id
                    AND dosen_id = :dosen_id
                    AND status = 'ditolak'
                  LIMIT 1
                  FOR UPDATE"
            );
            $stmtDecision->execute([
                ':mahasiswa_id' => (int) $mahasiswaId,
                ':dosen_id' => $dosenId,
            ]);
            if ($stmtDecision->fetchColumn() !== false) {
                $this->db->commit();
                return false;
            }

            $stmtActive = $this->db->prepare(
                "SELECT id
                   FROM bimbingan_mahasiswa
                  WHERE mahasiswa_id = :mahasiswa_id
                    AND status = 'aktif'
                  LIMIT 1
                  FOR UPDATE"
            );
            $stmtActive->execute([':mahasiswa_id' => (int) $mahasiswaId]);
            if ($stmtActive->fetchColumn() !== false) {
                $this->db->commit();
                return false;
            }

            $stmtInsert = $this->db->prepare(
                "INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status)
                 VALUES (:mahasiswa_id, :dosen_id, :status)"
            );
            $stmtInsert->execute([
                ':mahasiswa_id' => (int) $mahasiswaId,
                ':dosen_id' => $dosenId,
                ':status' => $status,
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
