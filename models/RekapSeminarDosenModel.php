<?php

require_once __DIR__ . '/../config/database.php';

class RekapSeminarDosenModel
{
    private $db;

    private $hariIndo = [
        'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu',
    ];

    private $bulanSingkat = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    private $bulanLengkap = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    private $pengujiSorts = [
        'status_revisi'  => "(status_rekap = 'revisi') DESC, s.tanggal DESC, s.jam_mulai DESC, m.nama ASC, ps.id DESC",
        'status_selesai' => "(status_rekap = 'selesai') DESC, s.tanggal DESC, s.jam_mulai DESC, m.nama ASC, ps.id DESC",
        'nama_asc'       => "m.nama ASC, ps.id DESC",
        'nama_desc'      => "m.nama DESC, ps.id DESC",
        'tanggal_desc'   => "s.tanggal DESC, s.jam_mulai DESC, m.nama ASC, ps.id DESC",
        'tanggal_asc'    => "s.tanggal ASC, s.jam_mulai ASC, m.nama ASC, ps.id DESC",
    ];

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

        return $id !== false ? (int) $id : null;
    }

    private function fromWhere($dosenId = null, $search = '')
    {
        $sql = " FROM peserta_sidang ps
                 JOIN sidang s ON s.id = ps.sidang_id
                 JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                 JOIN program_studi pr ON pr.id = m.program_studi_id
                 LEFT JOIN kelas k ON k.id = m.kelas_id
                 LEFT JOIN pembahasan pb ON pb.id = (
                     SELECT pb_terbaru.id
                       FROM pembahasan pb_terbaru
                      WHERE pb_terbaru.mahasiswa_id = m.id
                      ORDER BY pb_terbaru.updated_at DESC, pb_terbaru.id DESC
                      LIMIT 1
                 )
                 LEFT JOIN topik t ON t.id = pb.topik_id
                WHERE s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                  AND s.status <> 'dibatalkan'
                  AND (
                      ps.hasil IN ('lulus_revisi', 'lulus', 'tidak_lulus')
                      OR s.status IN ('berlangsung', 'selesai')
                      OR EXISTS (
                          SELECT 1
                            FROM penilaian_sidang pn
                           WHERE pn.peserta_sidang_id = ps.id
                      )
                  )";
        $params = [];

        if ($dosenId !== null) {
            $sql .= " AND EXISTS (
                          SELECT 1
                            FROM bimbingan_mahasiswa bm
                           WHERE bm.mahasiswa_id = ps.mahasiswa_id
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
                          OR pr.kode LIKE :q3
                          OR pr.nama LIKE :q4
                          OR k.nama LIKE :q5
                          OR pb.judul LIKE :q6
                          OR pb.sub_judul LIKE :q7
                          OR t.nama LIKE :q8
                      )";
            $params += [
                ':q1' => $like,
                ':q2' => $like,
                ':q3' => $like,
                ':q4' => $like,
                ':q5' => $like,
                ':q6' => $like,
                ':q7' => $like,
                ':q8' => $like,
            ];
        }

        return [$sql, $params];
    }

    private function selectColumns()
    {
        return "SELECT ps.id,
                       ps.sidang_id,
                       ps.kelompok_id,
                       ps.mahasiswa_id,
                       ps.hasil,
                       ps.nilai_akhir,
                       ps.status_kehadiran,
                       s.tanggal AS tanggal_seminar,
                       s.jam_mulai,
                       s.jam_selesai,
                       s.lokasi,
                       s.status AS status_sidang,
                       m.nama,
                       m.nim,
                       pr.kode AS kode_prodi,
                       CONCAT(pr.nama, ' (', pr.kode, ')') AS prodi,
                       COALESCE(k.nama, '-') AS kelas,
                       CASE
                           WHEN k.nama IS NOT NULL AND k.nama <> '' THEN CONCAT(pr.kode, ' - ', UPPER(k.nama))
                           ELSE pr.kode
                       END AS prodi_kelas,
                       COALESCE(NULLIF(pb.judul, ''), t.nama, '') AS judul,
                       CASE
                           WHEN ps.hasil = 'tidak_lulus' THEN 'tidak_lulus'
                           WHEN EXISTS (
                               SELECT 1
                                 FROM revisi rv_pending
                                WHERE rv_pending.peserta_sidang_id = ps.id
                                  AND TRIM(COALESCE(rv_pending.catatan, '')) <> ''
                                  AND rv_pending.status <> 'diterima'
                           ) THEN 'revisi'
                           WHEN EXISTS (
                               SELECT 1
                                 FROM revisi rv_done
                                WHERE rv_done.peserta_sidang_id = ps.id
                                  AND TRIM(COALESCE(rv_done.catatan, '')) <> ''
                                  AND rv_done.status = 'diterima'
                           ) THEN 'selesai'
                           WHEN ps.hasil = 'lulus_revisi' THEN 'revisi'
                           WHEN ps.hasil = 'lulus' THEN 'selesai'
                           WHEN s.status = 'selesai' THEN 'selesai'
                           ELSE 'revisi'
                       END AS status_rekap";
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
             . " ORDER BY (status_rekap = 'revisi') DESC,
                          s.tanggal DESC,
                          s.jam_mulai DESC,
                          m.nama ASC,
                          ps.id DESC"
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
            $row['tanggal_singkat'] = $this->formatTanggalIndonesia($row['tanggal_seminar'] ?? null, true);
            $row['tanggal_lengkap'] = $this->formatTanggalIndonesia($row['tanggal_seminar'] ?? null, false);
            $row['jam_display']     = $this->formatJamWib($row['jam_mulai'] ?? null);
        }
        unset($row);

        return $rows;
    }

    public function getById($pesertaSidangId, $dosenId = null)
    {
        [$fromWhere, $params] = $this->fromWhere($dosenId, '');

        $stmt = $this->db->prepare($this->selectColumns() . $fromWhere . ' AND ps.id = :id LIMIT 1');
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':id', (int) $pesertaSidangId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $row['tanggal_singkat'] = $this->formatTanggalIndonesia($row['tanggal_seminar'] ?? null, true);
        $row['tanggal_lengkap'] = $this->formatTanggalIndonesia($row['tanggal_seminar'] ?? null, false);
        $row['jam_display']     = $this->formatJamWib($row['jam_mulai'] ?? null);

        return $row;
    }

    // =========================================================================
    // BAGIAN PENGUJI: REKAP HASIL SEMINAR PROPOSAL
    // =========================================================================

    private function fromWherePenguji($dosenId = null, $search = '')
    {
        $sql = " FROM peserta_sidang ps
                 JOIN sidang s ON s.id = ps.sidang_id
                 JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                 JOIN program_studi pr ON pr.id = m.program_studi_id
                 LEFT JOIN kelas k ON k.id = m.kelas_id
                 LEFT JOIN pembahasan pb ON pb.id = (
                     SELECT pb_terbaru.id
                       FROM pembahasan pb_terbaru
                      WHERE pb_terbaru.mahasiswa_id = m.id
                      ORDER BY pb_terbaru.updated_at DESC, pb_terbaru.id DESC
                      LIMIT 1
                 )
                 LEFT JOIN topik t ON t.id = pb.topik_id
                WHERE s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                  AND s.status <> 'dibatalkan'
                  AND (
                      ps.hasil IN ('lulus_revisi', 'lulus', 'tidak_lulus')
                      OR s.status IN ('berlangsung', 'selesai')
                      OR EXISTS (
                          SELECT 1
                            FROM penilaian_sidang pn
                           WHERE pn.peserta_sidang_id = ps.id
                      )
                  )";
        $params = [];

        if ($dosenId !== null) {
            $sql .= " AND EXISTS (
                          SELECT 1
                            FROM penguji_sidang pj
                           WHERE pj.sidang_id = ps.sidang_id
                             AND pj.dosen_id = :dosen_id
                      )";
            $params[':dosen_id'] = (int) $dosenId;
        }

        if ($search !== null && $search !== '') {
            $like = '%' . $search . '%';
            $sql .= " AND (
                          m.nama LIKE :q1
                          OR m.nim LIKE :q2
                          OR pr.kode LIKE :q3
                          OR pr.nama LIKE :q4
                          OR k.nama LIKE :q5
                          OR pb.judul LIKE :q6
                          OR pb.sub_judul LIKE :q7
                          OR t.nama LIKE :q8
                      )";
            $params += [
                ':q1' => $like,
                ':q2' => $like,
                ':q3' => $like,
                ':q4' => $like,
                ':q5' => $like,
                ':q6' => $like,
                ':q7' => $like,
                ':q8' => $like,
            ];
        }

        return [$sql, $params];
    }

    public function countAllPenguji($dosenId = null, $search = '')
    {
        [$fromWhere, $params] = $this->fromWherePenguji($dosenId, $search);

        $stmt = $this->db->prepare('SELECT COUNT(*)' . $fromWhere);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function getAllPenguji($dosenId = null, $search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$fromWhere, $params] = $this->fromWherePenguji($dosenId, $search);
        $orderBy = $this->pengujiSorts[$sort] ?? $this->pengujiSorts['status_revisi'];

        $sql = $this->selectColumns()
             . $fromWhere
             . " ORDER BY {$orderBy}"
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
            $row['tanggal_singkat'] = $this->formatTanggalIndonesia($row['tanggal_seminar'] ?? null, true);
            $row['tanggal_lengkap'] = $this->formatTanggalIndonesia($row['tanggal_seminar'] ?? null, false);
            $row['jam_display']     = $this->formatJamWib($row['jam_mulai'] ?? null);
        }
        unset($row);

        return $rows;
    }

    public function getByIdPenguji($pesertaSidangId, $dosenId = null)
    {
        [$fromWhere, $params] = $this->fromWherePenguji($dosenId, '');

        $stmt = $this->db->prepare($this->selectColumns() . $fromWhere . ' AND ps.id = :id LIMIT 1');
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':id', (int) $pesertaSidangId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $row['tanggal_singkat'] = $this->formatTanggalIndonesia($row['tanggal_seminar'] ?? null, true);
        $row['tanggal_lengkap'] = $this->formatTanggalIndonesia($row['tanggal_seminar'] ?? null, false);
        $row['jam_display']     = $this->formatJamWib($row['jam_mulai'] ?? null);

        return $row;
    }

    public function formatTanggalIndonesia($tanggal, $singkat = false)
    {
        if (!$tanggal) {
            return '-';
        }

        $timestamp = strtotime((string) $tanggal);
        if ($timestamp === false) {
            return '-';
        }

        $hari  = $this->hariIndo[(int) date('w', $timestamp)] ?? '';
        $tgl   = date('j', $timestamp);
        $bulan = $singkat
            ? ($this->bulanSingkat[(int) date('n', $timestamp)] ?? '')
            : ($this->bulanLengkap[(int) date('n', $timestamp)] ?? '');
        $tahun = date('Y', $timestamp);

        return trim("{$hari}, {$tgl} {$bulan} {$tahun}");
    }

    public function formatJamWib($jam)
    {
        if (!$jam) {
            return '-';
        }

        $timestamp = strtotime((string) $jam);
        if ($timestamp === false) {
            return '-';
        }

        return date('H:i', $timestamp) . ' WIB';
    }
}
