<?php

require_once __DIR__ . '/../config/database.php';

class MahasiswaBimbinganModel
{
    private $db;

    private $sorts = [
        'nama_asc' => 'm.nama ASC, m.id ASC',
        'nama_desc' => 'm.nama DESC, m.id DESC',
        'proposal_first' => 'has_skripsi ASC, m.nama ASC, m.id ASC',
        'skripsi_first' => 'has_skripsi DESC, m.nama ASC, m.id ASC',
    ];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getDosenIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE akun_id = :akun_id LIMIT 1');
        $stmt->execute([':akun_id' => (int) $akunId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function countStudents($dosenId, $search = '')
    {
        [$fromWhere, $params] = $this->fromWhere($dosenId, $search);
        $stmt = $this->db->prepare('SELECT COUNT(*)' . $fromWhere);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getStudents($dosenId, $search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$fromWhere, $params] = $this->fromWhere($dosenId, $search);
        $orderBy = $this->sorts[$sort] ?? $this->sorts['nama_asc'];
        $stmt = $this->db->prepare(
            "SELECT m.id AS mahasiswa_id,
                    assignment.kelompok_id,
                    m.nim,
                    m.nama,
                    COALESCE(a.email, '') AS email,
                    COALESCE(dp.nomor_telepon, '') AS telepon,
                    ps.kode AS kode_prodi,
                    ps.nama AS nama_prodi,
                    COALESCE(k.nama, '') AS kelas,
                    COALESCE(pb.judul, '') AS judul_skripsi,
                    COALESCE(t.nama, '') AS topik,
                    COALESCE(bg.has_skripsi, 0) AS has_skripsi,
                    COALESCE(bg.proposal_selesai, 0) AS proposal_selesai,
                    COALESCE(bg.skripsi_selesai, 0) AS skripsi_selesai,
                    aturan.minimal_bimbingan
               {$fromWhere}
              ORDER BY {$orderBy}
              LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGroupMembersByGroupIds(array $groupIds)
    {
        $groupIds = array_values(array_unique(array_filter(
            array_map('intval', $groupIds),
            static fn($id) => $id > 0
        )));
        if ($groupIds === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($groupIds as $index => $groupId) {
            $placeholder = ':group_' . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = $groupId;
        }

        $stmt = $this->db->prepare(
            "SELECT ak.kelompok_id,
                    m.id AS mahasiswa_id,
                    m.nama,
                    m.nim
               FROM anggota_kelompok ak
               JOIN mahasiswa m ON m.id = ak.mahasiswa_id
              WHERE ak.kelompok_id IN (" . implode(', ', $placeholders) . ")
                AND ak.status_konfirmasi = 'disetujui'
              ORDER BY ak.kelompok_id, (ak.peran = 'ketua') DESC, m.nama ASC, m.id ASC"
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fromWhere($dosenId, $search)
    {
        $fromWhere = " FROM (
                            SELECT ak.mahasiswa_id, MAX(dpk.id) AS penugasan_id
                              FROM dosen_pembimbing_kelompok dpk
                              JOIN anggota_kelompok ak
                                ON ak.kelompok_id = dpk.kelompok_id
                               AND ak.status_konfirmasi = 'disetujui'
                             WHERE dpk.dosen_id = :dosen_id
                               AND dpk.status = 'aktif'
                             GROUP BY ak.mahasiswa_id
                       ) penugasan
                       JOIN dosen_pembimbing_kelompok assignment
                         ON assignment.id = penugasan.penugasan_id
                       JOIN mahasiswa m ON m.id = penugasan.mahasiswa_id
                       JOIN akun a ON a.id = m.akun_id
                       JOIN program_studi ps ON ps.id = m.program_studi_id
                       LEFT JOIN kelas k ON k.id = m.kelas_id
                       LEFT JOIN data_pribadi_mahasiswa dp ON dp.mahasiswa_id = m.id
                       LEFT JOIN (
                            SELECT mahasiswa_id,
                                   MAX(tahap = 'skripsi') AS has_skripsi,
                                   SUM(tahap = 'proposal' AND status = 'selesai') AS proposal_selesai,
                                   SUM(tahap = 'skripsi' AND status = 'selesai') AS skripsi_selesai
                              FROM bimbingan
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
                       LEFT JOIN aturan_tahap aturan
                         ON aturan.tahap = CASE
                                WHEN COALESCE(bg.has_skripsi, 0) = 1 THEN 'skripsi'
                                ELSE 'proposal'
                            END
                      WHERE 1 = 1";
        $params = [':dosen_id' => (int) $dosenId];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $fromWhere .= " AND (
                                m.nama LIKE :q_nama
                                OR m.nim LIKE :q_nim
                                OR pb.judul LIKE :q_judul
                                OR t.nama LIKE :q_topik
                                OR ps.kode LIKE :q_kode
                                OR ps.nama LIKE :q_prodi
                                OR k.nama LIKE :q_kelas
                            )";
            $params += [
                ':q_nama' => $like,
                ':q_nim' => $like,
                ':q_judul' => $like,
                ':q_topik' => $like,
                ':q_kode' => $like,
                ':q_prodi' => $like,
                ':q_kelas' => $like,
            ];
        }

        return [$fromWhere, $params];
    }
}
