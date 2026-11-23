<?php

require_once __DIR__ . '/../config/database.php';

class PengajuanSeminarModel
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

    private function fromWhere($dosenId = null, $search = '')
    {
        $sql = " FROM persetujuan_pembimbing pp
                 JOIN mahasiswa m ON m.id = pp.mahasiswa_id
                 JOIN program_studi ps ON ps.id = m.program_studi_id
                 LEFT JOIN kelas k ON k.id = m.kelas_id
                 LEFT JOIN (
                     SELECT mahasiswa_id, COUNT(*) AS total_bimbingan
                       FROM bimbingan
                      WHERE tahap = 'proposal' AND status = 'selesai'
                      GROUP BY mahasiswa_id
                 ) bg ON bg.mahasiswa_id = m.id
                 LEFT JOIN pembahasan pb ON pb.id = (
                     SELECT pb_terbaru.id
                       FROM pembahasan pb_terbaru
                      WHERE pb_terbaru.mahasiswa_id = m.id
                      ORDER BY pb_terbaru.updated_at DESC, pb_terbaru.id DESC
                      LIMIT 1
                 )
                 LEFT JOIN topik t ON t.id = pb.topik_id
                WHERE pp.tahap = 'proposal'";
        $params = [];

        if ($dosenId !== null) {
            $sql .= " AND pp.dosen_id = :dosen_id";
            $params[':dosen_id'] = (int) $dosenId;
        }

        if ($search !== null && $search !== '') {
            $like = '%' . $search . '%';
            $sql .= " AND (
                          m.nama LIKE :q1
                          OR m.nim LIKE :q2
                          OR ps.kode LIKE :q3
                          OR k.nama LIKE :q4
                          OR t.nama LIKE :q5
                          OR pb.judul LIKE :q6
                          OR pb.sub_judul LIKE :q7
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

    private function selectColumns()
    {
        return "SELECT pp.id,
                       pp.kelompok_id,
                       pp.mahasiswa_id,
                       pp.dosen_id,
                       pp.status,
                       pp.catatan,
                       pp.waktu_keputusan,
                       m.nama,
                       m.nim,
                       ps.kode AS kode_prodi,
                       CONCAT(ps.nama, ' (', ps.kode, ')') AS prodi,
                       COALESCE(k.nama, '-') AS kelas,
                       CASE
                           WHEN k.nama IS NOT NULL AND k.nama <> '' THEN CONCAT(ps.kode, ' - ', UPPER(k.nama))
                           ELSE ps.kode
                       END AS prodi_kelas,
                       COALESCE(bg.total_bimbingan, 0) AS total_bimbingan,
                       COALESCE(NULLIF(pb.judul, ''), t.nama, '') AS judul,
                       COALESCE(pb.sub_judul, '') AS sub_judul,
                       COALESCE(pb.abstrak, '') AS abstrak,
                       COALESCE(pb.studi_kasus, '') AS studi_kasus";
    }

    public function countAll($dosenId = null, $search = '')
    {
        [$fromWhere, $params] = $this->fromWhere($dosenId, $search);

        $stmt = $this->db->prepare('SELECT COUNT(*)' . $fromWhere);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getAll($dosenId = null, $search = '', $limit = 10, $offset = 0)
    {
        [$fromWhere, $params] = $this->fromWhere($dosenId, $search);

        $sql = $this->selectColumns()
             . $fromWhere
             . " ORDER BY (pp.status = 'menunggu') DESC, pp.created_at DESC, m.nama ASC, pp.id DESC"
             . " LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['total_bimbingan'] = (int) $row['total_bimbingan'];
        }
        unset($row);

        return $rows;
    }

    public function getById($id, $dosenId = null)
    {
        [$fromWhere, $params] = $this->fromWhere($dosenId, '');

        $stmt = $this->db->prepare($this->selectColumns() . $fromWhere . ' AND pp.id = :id LIMIT 1');
        $stmt->execute($params + [':id' => (int) $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        $row['total_bimbingan'] = (int) $row['total_bimbingan'];
        return $row;
    }

    public function terima($id, $dosenId = null)
    {
        $row = $this->getById($id, $dosenId);
        if (!$row || $row['status'] !== 'menunggu') {
            return false;
        }

        $sql = "UPDATE persetujuan_pembimbing
                   SET status = 'disetujui',
                       catatan = NULL,
                       waktu_keputusan = NOW()
                 WHERE id = :id
                   AND tahap = 'proposal'
                   AND status = 'menunggu'";
        $params = [':id' => (int) $id];

        if ($dosenId !== null) {
            $sql .= " AND dosen_id = :dosen_id";
            $params[':dosen_id'] = (int) $dosenId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount() > 0;
    }

    public function tolak($id, $catatan = '', $dosenId = null)
    {
        $row = $this->getById($id, $dosenId);
        if (!$row || $row['status'] !== 'menunggu') {
            return false;
        }

        $sql = "UPDATE persetujuan_pembimbing
                   SET status = 'ditolak',
                       catatan = :catatan,
                       waktu_keputusan = NOW()
                 WHERE id = :id
                   AND tahap = 'proposal'
                   AND status = 'menunggu'";
        $params = [
            ':catatan' => $catatan !== '' ? $catatan : null,
            ':id'      => (int) $id,
        ];

        if ($dosenId !== null) {
            $sql .= " AND dosen_id = :dosen_id";
            $params[':dosen_id'] = (int) $dosenId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount() > 0;
    }
}
