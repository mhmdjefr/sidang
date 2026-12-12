<?php

require_once __DIR__ . '/../config/database.php';

class PengajuanSkripsiDosenModel
{
    private $db;

    public const MIN_BIMBINGAN_SKRIPSI = 10;
    public const STATUS_PENGAJUAN_SKRIPSI = 'pengajuan_skripsi';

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

    /**
     * Sinkronisasi status_mahasiswa menjadi 'pengajuan_skripsi' untuk mahasiswa yang
     * sudah lulus Seminar Proposal (beserta revisi) dan memiliki >= 10x bimbingan skripsi terlaksana.
     */
    public function syncStatusPengajuanSkripsi($dosenId = null)
    {
        $sql = "UPDATE mahasiswa m
                   SET m.status_mahasiswa = :status_target
                 WHERE m.status_mahasiswa IN ('aktif', 'pengajuan_proposal')
                   AND EXISTS (
                       SELECT 1
                         FROM peserta_sidang ps_prop
                         JOIN sidang s_prop ON s_prop.id = ps_prop.sidang_id
                        WHERE ps_prop.mahasiswa_id = m.id
                          AND s_prop.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                          AND s_prop.status <> 'dibatalkan'
                          AND (
                              (
                                  ps_prop.hasil = 'lulus'
                                  AND NOT EXISTS (
                                      SELECT 1
                                        FROM revisi rv_p
                                       WHERE rv_p.peserta_sidang_id = ps_prop.id
                                         AND TRIM(COALESCE(rv_p.catatan, '')) <> ''
                                         AND rv_p.status <> 'diterima'
                                  )
                              )
                              OR (
                                  ps_prop.hasil = 'lulus_revisi'
                                  AND EXISTS (
                                      SELECT 1
                                        FROM revisi rv_ok
                                       WHERE rv_ok.peserta_sidang_id = ps_prop.id
                                         AND TRIM(COALESCE(rv_ok.catatan, '')) <> ''
                                         AND rv_ok.status = 'diterima'
                                  )
                                  AND NOT EXISTS (
                                      SELECT 1
                                        FROM revisi rv_p2
                                       WHERE rv_p2.peserta_sidang_id = ps_prop.id
                                         AND TRIM(COALESCE(rv_p2.catatan, '')) <> ''
                                         AND rv_p2.status <> 'diterima'
                                  )
                              )
                          )
                   )
                   AND (
                       SELECT COUNT(DISTINCT l.id)
                         FROM logbook_mahasiswa l
                         JOIN bimbingan b ON b.id = l.bimbingan_id
                        WHERE b.mahasiswa_id = m.id
                          AND b.tahap = 'skripsi'
                          AND l.status = 'disetujui'
                   ) >= :min_bimbingan";
        $params = [
            ':status_target' => self::STATUS_PENGAJUAN_SKRIPSI,
            ':min_bimbingan' => self::MIN_BIMBINGAN_SKRIPSI,
        ];

        if ($dosenId !== null) {
            $sql .= " AND EXISTS (
                          SELECT 1
                            FROM bimbingan_mahasiswa bm
                           WHERE bm.mahasiswa_id = m.id
                             AND bm.dosen_id = :dosen_id
                             AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                      )";
            $params[':dosen_id'] = (int) $dosenId;
        }

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->rowCount();
    }

    private function fromWhere($dosenId = null, $search = '')
    {
        $sql = " FROM mahasiswa m
                 JOIN program_studi ps ON ps.id = m.program_studi_id
                 LEFT JOIN kelas k ON k.id = m.kelas_id
                 LEFT JOIN (
                     SELECT ak.mahasiswa_id, MAX(ak.kelompok_id) AS kelompok_id
                       FROM anggota_kelompok ak
                      WHERE ak.status_konfirmasi = 'disetujui'
                      GROUP BY ak.mahasiswa_id
                 ) ak_mhs ON ak_mhs.mahasiswa_id = m.id
                 LEFT JOIN (
                     SELECT b.mahasiswa_id, COUNT(DISTINCT l.id) AS total_bimbingan
                       FROM logbook_mahasiswa l
                       JOIN bimbingan b ON b.id = l.bimbingan_id
                      WHERE b.tahap = 'skripsi'
                        AND l.status = 'disetujui'
                      GROUP BY b.mahasiswa_id
                 ) bg ON bg.mahasiswa_id = m.id
                 LEFT JOIN pembahasan pb ON pb.id = (
                     SELECT pb_terbaru.id
                       FROM pembahasan pb_terbaru
                      WHERE pb_terbaru.mahasiswa_id = m.id
                      ORDER BY pb_terbaru.updated_at DESC, pb_terbaru.id DESC
                      LIMIT 1
                 )
                 LEFT JOIN topik t ON t.id = pb.topik_id
                 LEFT JOIN persetujuan_pembimbing pp
                   ON pp.mahasiswa_id = m.id
                  AND pp.tahap = 'skripsi'
                WHERE m.status_mahasiswa = :status_pengajuan
                  AND COALESCE(bg.total_bimbingan, 0) >= :min_bimbingan
                  AND EXISTS (
                      SELECT 1
                        FROM peserta_sidang ps_prop
                        JOIN sidang s_prop ON s_prop.id = ps_prop.sidang_id
                       WHERE ps_prop.mahasiswa_id = m.id
                         AND s_prop.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                         AND s_prop.status <> 'dibatalkan'
                         AND (
                             (
                                 ps_prop.hasil = 'lulus'
                                 AND NOT EXISTS (
                                     SELECT 1
                                       FROM revisi rv_p
                                      WHERE rv_p.peserta_sidang_id = ps_prop.id
                                        AND TRIM(COALESCE(rv_p.catatan, '')) <> ''
                                        AND rv_p.status <> 'diterima'
                                 )
                             )
                             OR (
                                 ps_prop.hasil = 'lulus_revisi'
                                 AND EXISTS (
                                     SELECT 1
                                       FROM revisi rv_ok
                                      WHERE rv_ok.peserta_sidang_id = ps_prop.id
                                        AND TRIM(COALESCE(rv_ok.catatan, '')) <> ''
                                        AND rv_ok.status = 'diterima'
                                 )
                                 AND NOT EXISTS (
                                     SELECT 1
                                       FROM revisi rv_p2
                                      WHERE rv_p2.peserta_sidang_id = ps_prop.id
                                        AND TRIM(COALESCE(rv_p2.catatan, '')) <> ''
                                        AND rv_p2.status <> 'diterima'
                                 )
                             )
                         )
                  )";
        $params = [
            ':status_pengajuan' => self::STATUS_PENGAJUAN_SKRIPSI,
            ':min_bimbingan'    => self::MIN_BIMBINGAN_SKRIPSI,
        ];

        if ($dosenId !== null) {
            $sql .= " AND EXISTS (
                          SELECT 1
                            FROM bimbingan_mahasiswa bm
                           WHERE bm.mahasiswa_id = m.id
                             AND bm.dosen_id = :dosen_id
                             AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                      )";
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
        return "SELECT m.id,
                       m.id AS mahasiswa_id,
                       ak_mhs.kelompok_id,
                       pp.id AS persetujuan_id,
                       COALESCE(pp.status, 'menunggu') AS status,
                       pp.catatan,
                       pp.waktu_keputusan,
                       m.nama,
                       m.nim,
                       m.status_mahasiswa,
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
                       COALESCE(pb.studi_kasus, '') AS studi_kasus,
                       fn_tanggal_layak_skripsi(m.id) AS tanggal_layak_skripsi,
                       CURDATE() AS tanggal_hari_ini";
    }

    public function countAll($dosenId = null, $search = '')
    {
        [$fromWhere, $params] = $this->fromWhere($dosenId, $search);

        $stmt = $this->db->prepare('SELECT COUNT(*)' . $fromWhere);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function getAll($dosenId = null, $search = '', $limit = 10, $offset = 0)
    {
        [$fromWhere, $params] = $this->fromWhere($dosenId, $search);

        $sql = $this->selectColumns()
             . $fromWhere
             . " ORDER BY (COALESCE(pp.status, 'menunggu') = 'menunggu') DESC, COALESCE(bg.total_bimbingan, 0) DESC, m.nama ASC, m.id ASC"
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
            $row = $this->normalizeRow($row);
        }
        unset($row);

        return $rows;
    }

    public function getById($mahasiswaId, $dosenId = null)
    {
        [$fromWhere, $params] = $this->fromWhere($dosenId, '');

        $stmt = $this->db->prepare($this->selectColumns() . $fromWhere . ' AND m.id = :id LIMIT 1');
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':id', (int) $mahasiswaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return $this->normalizeRow($row);
    }

    public function terima($mahasiswaId, $dosenId = null)
    {
        return $this->simpanKeputusan($mahasiswaId, 'disetujui', null, $dosenId);
    }

    public function tolak($mahasiswaId, $catatan = '', $dosenId = null)
    {
        return $this->simpanKeputusan($mahasiswaId, 'ditolak', $catatan !== '' ? $catatan : null, $dosenId);
    }

    private function simpanKeputusan($mahasiswaId, $status, $catatan = null, $dosenId = null)
    {
        $row = $this->getById($mahasiswaId, $dosenId);
        if (!$row || $row['status'] !== 'menunggu') {
            return false;
        }

        if ($status === 'disetujui' && empty($row['layak_diterima'])) {
            $tanggalBuka = $row['tanggal_layak_skripsi'];
            if ($tanggalBuka !== null) {
                throw new RuntimeException(
                    'Pengajuan sidang skripsi baru dapat diterima pada '
                    . (new DateTimeImmutable($tanggalBuka))->format('d/m/Y') . '.'
                );
            }

            throw new RuntimeException(
                'Tanggal kelayakan sidang skripsi belum tersedia. Pastikan kelulusan Seminar Proposal sudah difinalisasi.'
            );
        }

        $effectiveDosenId = $dosenId !== null ? (int) $dosenId : $this->getActivePembimbingId($mahasiswaId);
        if (!$effectiveDosenId) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO persetujuan_pembimbing
                    (mahasiswa_id, tahap, dosen_id, status, catatan, waktu_keputusan)
                 VALUES
                    (:mahasiswa_id, 'skripsi', :dosen_id, :status, :catatan, NOW())
                 ON DUPLICATE KEY UPDATE
                    dosen_id = VALUES(dosen_id),
                    status = VALUES(status),
                    catatan = VALUES(catatan),
                    waktu_keputusan = NOW()"
            );
            $stmt->execute([
                ':mahasiswa_id' => (int) $mahasiswaId,
                ':dosen_id'     => $effectiveDosenId,
                ':status'       => $status,
                ':catatan'      => $catatan,
            ]);

            if ($status === 'disetujui') {
                // Ambil pendaftaran yang sudah diterima dan mencakup mahasiswa ini.
                $stmtPend = $this->db->prepare(
                    "SELECT p.id
                       FROM pendaftaran p
                       JOIN pendaftaran_pembahasan pp
                         ON pp.pendaftaran_id = p.id
                        AND pp.mahasiswa_id = :mahasiswa_id
                      WHERE p.status = 'diterima'
                      ORDER BY p.id DESC
                      LIMIT 1"
                );
                $stmtPend->execute([':mahasiswa_id' => (int) $mahasiswaId]);
                $pendaftaran = $stmtPend->fetch(PDO::FETCH_ASSOC);
                if ($pendaftaran === false) {
                    throw new RuntimeException('Pendaftaran topik berstatus diterima untuk mahasiswa ini tidak ditemukan.');
                }
                $pendaftaranId = (int) $pendaftaran['id'];

                // Cek apakah sudah ada pendaftaran_sidang skripsi aktif
                $stmtCek = $this->db->prepare(
                    "SELECT id FROM pendaftaran_sidang
                      WHERE pendaftaran_id = :pendaftaran_id
                        AND mahasiswa_id = :mahasiswa_id
                        AND jenis_sidang = 'skripsi'
                        AND status IN ('diajukan', 'dijadwalkan', 'diterima')
                      LIMIT 1"
                );
                $stmtCek->execute([
                    ':pendaftaran_id' => $pendaftaranId,
                    ':mahasiswa_id' => (int) $mahasiswaId,
                ]);
                if ($stmtCek->fetchColumn() === false) {
                    $stmtTry = $this->db->prepare(
                        "SELECT COALESCE(MAX(percobaan_ke), 0) + 1
                           FROM pendaftaran_sidang
                          WHERE mahasiswa_id = :mahasiswa_id
                            AND jenis_sidang = 'skripsi'"
                    );
                    $stmtTry->execute([':mahasiswa_id' => (int) $mahasiswaId]);
                    $percobaanKe = max(1, (int) $stmtTry->fetchColumn());

                    $stmtInsertSidang = $this->db->prepare(
                        "INSERT INTO pendaftaran_sidang
                            (pendaftaran_id, mahasiswa_id, jenis_sidang, percobaan_ke, tanggal_pengajuan, status)
                         VALUES
                            (:pendaftaran_id, :mahasiswa_id, 'skripsi', :percobaan_ke, NOW(), 'diajukan')"
                    );
                    $stmtInsertSidang->execute([
                        ':pendaftaran_id' => $pendaftaranId,
                        ':mahasiswa_id'   => (int) $mahasiswaId,
                        ':percobaan_ke'   => $percobaanKe,
                    ]);
                }
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function getActivePembimbingId($mahasiswaId)
    {
        $stmt = $this->db->prepare(
            "SELECT dosen_id
               FROM bimbingan_mahasiswa
              WHERE mahasiswa_id = ?
                AND LOWER(TRIM(status)) NOT IN ('', 'diajukan', 'selesai')
              ORDER BY id DESC
              LIMIT 1"
        );
        $stmt->execute([(int) $mahasiswaId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    private function normalizeRow(array $row)
    {
        $tanggalLayak = $row['tanggal_layak_skripsi'] !== null
            ? (string) $row['tanggal_layak_skripsi']
            : null;
        $row['total_bimbingan'] = (int) $row['total_bimbingan'];
        $row['layak_diterima'] = $tanggalLayak !== null
            && $tanggalLayak <= (string) $row['tanggal_hari_ini'];
        $row['tanggal_layak_skripsi'] = $tanggalLayak;
        unset($row['tanggal_hari_ini']);

        return $row;
    }
}
