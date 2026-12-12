<?php

require_once __DIR__ . '/../config/database.php';

class RevisiProposalDosenModel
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
        'status_menunggu' => "(status_revisi = 'menunggu') DESC, s.tanggal DESC, m.nama ASC, ps.id DESC",
        'status_selesai'  => "(status_revisi = 'selesai') DESC, s.tanggal DESC, m.nama ASC, ps.id DESC",
        'nama_asc'        => "m.nama ASC, ps.id DESC",
        'nama_desc'       => "m.nama DESC, ps.id DESC",
        'tanggal_desc'    => "s.tanggal DESC, m.nama ASC, ps.id DESC",
        'tanggal_asc'     => "s.tanggal ASC, m.nama ASC, ps.id DESC",
    ];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getDosenIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare("SELECT id FROM dosen WHERE akun_id = ? LIMIT 1");
        $stmt->execute([(int) $akunId]);
        $id = $stmt->fetchColumn();

        return $id !== false ? (int) $id : null;
    }

    private function statusRevisiCase($pendingLabel)
    {
        return "CASE
                    WHEN EXISTS (
                        SELECT 1
                          FROM revisi rv_pending
                         WHERE rv_pending.peserta_sidang_id = ps.id
                           AND TRIM(COALESCE(rv_pending.catatan, '')) <> ''
                           AND rv_pending.status <> 'diterima'
                    ) THEN '{$pendingLabel}'
                    WHEN EXISTS (
                        SELECT 1
                          FROM revisi rv_done
                         WHERE rv_done.peserta_sidang_id = ps.id
                           AND TRIM(COALESCE(rv_done.catatan, '')) <> ''
                           AND rv_done.status = 'diterima'
                    ) THEN 'selesai'
                    WHEN ps.hasil = 'lulus_revisi' THEN '{$pendingLabel}'
                    WHEN ps.hasil = 'lulus' THEN 'selesai'
                    WHEN s.status = 'selesai' THEN 'selesai'
                    ELSE '{$pendingLabel}'
                END AS status_revisi";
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
                      ps.hasil IN ('lulus_revisi', 'lulus')
                      OR s.status IN ('berlangsung', 'selesai')
                      OR EXISTS (
                          SELECT 1
                            FROM revisi rv
                           WHERE rv.peserta_sidang_id = ps.id
                             AND TRIM(COALESCE(rv.catatan, '')) <> ''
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
                          OR pb.studi_kasus LIKE :q8
                          OR t.nama LIKE :q9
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
                ':q9' => $like,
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
                       COALESCE(NULLIF(pb.sub_judul, ''), '') AS sub_judul,
                       COALESCE(NULLIF(pb.studi_kasus, ''), '-') AS studi_kasus,
                       " . $this->statusRevisiCase('berjalan');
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
             . " ORDER BY (status_revisi = 'berjalan') DESC,
                          s.tanggal DESC,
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

        $catatan = $this->getCatatanRevisi((int) $row['id']);
        $row['revisi_alat']    = $catatan['alat'];
        $row['revisi_laporan'] = $catatan['laporan'];

        return $row;
    }

    // =========================================================================
    // BAGIAN PENGUJI: REVISI SEMINAR PROPOSAL (DAPAT MELAKUKAN TERIMA)
    // =========================================================================

    private function fromWherePenguji($dosenId = null, $search = '')
    {
        $sql = " FROM peserta_sidang ps
                 JOIN sidang s ON s.id = ps.sidang_id
                 JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                 LEFT JOIN akun a ON a.id = m.akun_id
                 LEFT JOIN data_pribadi_mahasiswa dp ON dp.mahasiswa_id = m.id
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
                      ps.hasil IN ('lulus_revisi', 'lulus')
                      OR s.status IN ('berlangsung', 'selesai')
                      OR EXISTS (
                          SELECT 1
                            FROM revisi rv
                           WHERE rv.peserta_sidang_id = ps.id
                             AND TRIM(COALESCE(rv.catatan, '')) <> ''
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
                          OR pb.studi_kasus LIKE :q8
                          OR t.nama LIKE :q9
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
                ':q9' => $like,
            ];
        }

        return [$sql, $params];
    }

    private function selectColumnsPenguji()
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
                       s.waktu_finalisasi,
                       m.nama,
                       m.nim,
                       COALESCE(a.email, '') AS email,
                       COALESCE(dp.nomor_telepon, '') AS telepon,
                       pr.kode AS kode_prodi,
                       CONCAT(pr.nama, ' (', pr.kode, ')') AS prodi,
                       COALESCE(k.nama, '-') AS kelas,
                       CASE
                           WHEN k.nama IS NOT NULL AND k.nama <> '' THEN CONCAT(pr.kode, ' - ', UPPER(k.nama))
                           ELSE pr.kode
                       END AS prodi_kelas,
                       COALESCE(NULLIF(pb.judul, ''), t.nama, '') AS judul,
                       COALESCE(NULLIF(pb.sub_judul, ''), '') AS sub_judul,
                       COALESCE(NULLIF(pb.abstrak, ''), '') AS abstrak,
                       COALESCE(NULLIF(pb.studi_kasus, ''), '') AS studi_kasus,
                       " . $this->statusRevisiCase('menunggu');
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
        $orderBy = $this->pengujiSorts[$sort] ?? $this->pengujiSorts['status_menunggu'];

        $sql = $this->selectColumnsPenguji()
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
            $catatan                = $this->getCatatanRevisi((int) $row['id']);
            $row['revisi_alat']     = $catatan['alat'];
            $row['revisi_laporan']  = $catatan['laporan'];
        }
        unset($row);

        return $rows;
    }

    public function getByIdPenguji($pesertaSidangId, $dosenId = null)
    {
        [$fromWhere, $params] = $this->fromWherePenguji($dosenId, '');

        $stmt = $this->db->prepare($this->selectColumnsPenguji() . $fromWhere . ' AND ps.id = :id LIMIT 1');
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

        $catatan               = $this->getCatatanRevisi((int) $row['id']);
        $row['revisi_alat']    = $catatan['alat'];
        $row['revisi_laporan'] = $catatan['laporan'];

        return $row;
    }

    public function terimaRevisiPenguji($pesertaSidangId, $dosenId = null)
    {
        $row = $this->getByIdPenguji($pesertaSidangId, $dosenId);
        if ($row === null || ($row['status_revisi'] ?? '') === 'selesai') {
            return false;
        }

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        try {
            $updated = false;

            // 1. Terima seluruh catatan revisi peserta pada tabel revisi
            $stmtRevisi = $this->db->prepare(
                "UPDATE revisi
                    SET status = 'diterima'
                  WHERE peserta_sidang_id = :peserta_id
                    AND sidang_id = :sidang_id
                    AND status <> 'diterima'"
            );
            $stmtRevisi->execute([
                ':peserta_id' => (int) $row['id'],
                ':sidang_id'  => (int) $row['sidang_id'],
            ]);
            if ($stmtRevisi->rowCount() > 0) {
                $updated = true;
            }

            // 2. Jika sidang belum difinalisasi, perbarui juga hasil peserta_sidang & status sidang
            if (empty($row['waktu_finalisasi'])) {
                $stmtPeserta = $this->db->prepare(
                    "UPDATE peserta_sidang
                        SET hasil = 'lulus'
                      WHERE id = :id
                        AND (hasil IS NULL OR hasil <> 'lulus')"
                );
                $stmtPeserta->bindValue(':id', (int) $row['id'], PDO::PARAM_INT);
                $stmtPeserta->execute();
                if ($stmtPeserta->rowCount() > 0) {
                    $updated = true;
                }

                if (($row['status_sidang'] ?? '') === 'berlangsung') {
                    $stmtSidang = $this->db->prepare(
                        "UPDATE sidang
                            SET status = 'selesai'
                          WHERE id = :sidang_id
                            AND status = 'berlangsung'
                            AND waktu_finalisasi IS NULL"
                    );
                    $stmtSidang->bindValue(':sidang_id', (int) $row['sidang_id'], PDO::PARAM_INT);
                    $stmtSidang->execute();
                }
            } elseif (!$updated) {
                throw new RuntimeException('Sidang seminar proposal sudah difinalisasi dan tidak ada catatan revisi yang menunggu persetujuan.');
            }

            if (!$updated) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return false;
            }

            if ($startedTx) {
                $this->db->commit();
            }

            return true;
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getCatatanRevisi($pesertaSidangId)
    {
        $stmt = $this->db->prepare(
            "SELECT r.id,
                    r.catatan,
                    r.tipe,
                    r.status,
                    pj.peran_penguji,
                    d.nama AS penguji_nama
               FROM revisi r
               JOIN penguji_sidang pj ON pj.id = r.penguji_sidang_id
               JOIN dosen d ON d.id = pj.dosen_id
              WHERE r.peserta_sidang_id = :peserta_id
                AND TRIM(COALESCE(r.catatan, '')) <> ''
              ORDER BY r.id ASC"
        );
        $stmt->bindValue(':peserta_id', (int) $pesertaSidangId, PDO::PARAM_INT);
        $stmt->execute();

        $alat    = [];
        $laporan = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rawCatatan  = trim((string) ($row['catatan'] ?? ''));
            $tipeClean   = trim((string) ($row['tipe'] ?? ''));
            $pengujiNama = trim((string) ($row['penguji_nama'] ?? ''));
            if ($rawCatatan === '') {
                continue;
            }

            $fallbackJudul = $pengujiNama !== '' ? 'Catatan Revisi - ' . $pengujiNama : 'Catatan Revisi';
            $tipeKategori  = $this->detectKategoriFromTipe($tipeClean);

            $decoded = $this->decodeJsonCatatan($rawCatatan);
            if ($decoded !== null) {
                $this->collectStructuredCatatan($decoded, $fallbackJudul, $tipeKategori, $alat, $laporan);
                continue;
            }

            $parsed   = $this->parseTextCatatan($rawCatatan, $fallbackJudul);
            $kategori = $parsed['kategori']
                ?? $tipeKategori
                ?? $this->detectKategori($tipeClean . ' ' . $parsed['judul'] . ' ' . $parsed['deskripsi']);

            $item = [
                'judul'           => $parsed['judul'],
                'deskripsi'       => $parsed['deskripsi'],
                'hasil_perbaikan' => $parsed['hasil_perbaikan'],
            ];

            if ($kategori === 'alat') {
                $alat[] = $item;
            } else {
                $laporan[] = $item;
            }
        }

        return [
            'alat'    => $alat,
            'laporan' => $laporan,
        ];
    }

    private function detectKategoriFromTipe($tipe)
    {
        $clean = trim((string) $tipe);
        if ($clean === '') {
            return null;
        }
        if (preg_match('/\b(alat|program|aplikasi)\b/i', $clean)) {
            return 'alat';
        }
        if (preg_match('/\blaporan\b/i', $clean)) {
            return 'laporan';
        }

        return null;
    }

    private function decodeJsonCatatan($raw)
    {
        $first = $raw[0] ?? '';
        if ($first !== '{' && $first !== '[') {
            return null;
        }

        $decoded = json_decode($raw, true);
        return (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : null;
    }

    private function collectStructuredCatatan(array $decoded, $fallbackJudul, $defaultKategori, array &$alat, array &$laporan)
    {
        if (isset($decoded['alat']) || isset($decoded['laporan'])) {
            foreach ((array) ($decoded['alat'] ?? []) as $entry) {
                if (is_array($entry)) {
                    $item = $this->normalizeItem($entry, $fallbackJudul);
                    if ($item !== null) {
                        $alat[] = $item;
                    }
                }
            }
            foreach ((array) ($decoded['laporan'] ?? []) as $entry) {
                if (is_array($entry)) {
                    $item = $this->normalizeItem($entry, $fallbackJudul);
                    if ($item !== null) {
                        $laporan[] = $item;
                    }
                }
            }
            return;
        }

        $entries = isset($decoded[0]) && is_array($decoded[0]) ? $decoded : [$decoded];
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $item = $this->normalizeItem($entry, $fallbackJudul);
            if ($item === null) {
                continue;
            }

            $katRaw = strtolower(trim((string) ($entry['kategori'] ?? $entry['bagian'] ?? '')));
            if ($katRaw === 'alat' || preg_match('/\b(alat|program|aplikasi)\b/i', $katRaw)) {
                $alat[] = $item;
            } elseif ($katRaw === 'laporan' || preg_match('/\blaporan\b/i', $katRaw)) {
                $laporan[] = $item;
            } elseif ($defaultKategori === 'alat') {
                $alat[] = $item;
            } elseif ($defaultKategori === 'laporan') {
                $laporan[] = $item;
            } elseif ($this->detectKategori($fallbackJudul . ' ' . $item['judul']) === 'alat') {
                $alat[] = $item;
            } else {
                $laporan[] = $item;
            }
        }
    }

    private function normalizeItem(array $entry, $fallbackJudul)
    {
        $judul     = trim((string) ($entry['judul'] ?? $entry['poin'] ?? $entry['topik'] ?? $fallbackJudul));
        $deskripsi = trim((string) ($entry['deskripsi'] ?? $entry['deskripsi_revisi'] ?? $entry['catatan'] ?? ''));
        $hasil     = trim((string) ($entry['hasil_perbaikan'] ?? $entry['perbaikan'] ?? $entry['hasil'] ?? ''));

        if ($judul === '' && $deskripsi === '') {
            return null;
        }
        if ($judul === '') {
            $judul = 'Catatan Revisi';
        }

        return [
            'judul'           => $judul,
            'deskripsi'       => $deskripsi,
            'hasil_perbaikan' => $hasil,
        ];
    }

    private function parseTextCatatan($raw, $fallbackJudul)
    {
        $kategori = null;
        if (preg_match('/^\s*\[(alat|program|aplikasi)\]\s*/i', $raw, $m)) {
            $kategori = 'alat';
            $raw = trim(substr($raw, strlen($m[0])));
        } elseif (preg_match('/^\s*\[laporan\]\s*/i', $raw, $m)) {
            $kategori = 'laporan';
            $raw = trim(substr($raw, strlen($m[0])));
        }

        $judul     = $fallbackJudul !== '' ? $fallbackJudul : 'Catatan Revisi';
        $deskripsi = $raw;
        $hasil     = '';

        if (preg_match('/(?:^|\R)\s*-?\s*Deskripsi\s+Revisi\s*:\s*/i', $raw)) {
            $lines = preg_split('/\R/', $raw);
            $section = 'judul';
            $judulLines = [];
            $deskLines  = [];
            $hasilLines = [];

            foreach ($lines as $line) {
                $trimmed = trim($line);
                if (preg_match('/^-?\s*Deskripsi\s+Revisi\s*:\s*(.*)$/i', $trimmed, $m)) {
                    $section = 'deskripsi';
                    if ($m[1] !== '') {
                        $deskLines[] = trim($m[1]);
                    }
                } elseif (preg_match('/^-?\s*Hasil\s+Perbaikan\s*:\s*(.*)$/i', $trimmed, $m)) {
                    $section = 'hasil';
                    if ($m[1] !== '') {
                        $hasilLines[] = trim($m[1]);
                    }
                } else {
                    if ($section === 'judul' && $trimmed !== '') {
                        $judulLines[] = $trimmed;
                    } elseif ($section === 'deskripsi' && $trimmed !== '') {
                        $deskLines[] = $trimmed;
                    } elseif ($section === 'hasil' && $trimmed !== '') {
                        $hasilLines[] = $trimmed;
                    }
                }
            }

            if (!empty($judulLines)) {
                $judul = implode(' ', $judulLines);
            }
            $deskripsi = implode(' ', $deskLines);
            $hasil     = implode(' ', $hasilLines);
        }

        return [
            'kategori'        => $kategori,
            'judul'           => $judul,
            'deskripsi'       => $deskripsi,
            'hasil_perbaikan' => $hasil,
        ];
    }

    private function detectKategori($text)
    {
        if (preg_match('/\b(alat|program|aplikasi|sistem|implementasi|prototipe|demo|produk|sensor|perangkat|pengujian|fitur|teknis)\b/i', (string) $text)) {
            return 'alat';
        }

        return 'laporan';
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
}
