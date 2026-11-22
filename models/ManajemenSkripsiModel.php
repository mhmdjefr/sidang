<?php
// models/ManajemenSkripsiModel.php
// ================================================================
// Model untuk Manajemen Skripsi (Komite):
// - Pendaftaran Pembahasan (Pengajuan Topik Skripsi & Pembimbing)
// - Pembahasan Skripsi (Data Skripsi Mahasiswa yang sudah diterima)
//
// Struktur Database Baru:
// 1. Pendaftaran: 1 kelompok/mahasiswa memiliki 3 baris di tabel pendaftaran (3 dosen pilihan).
// 2. Mahasiswa individu juga masuk ke tabel kelompok (anggota_kelompok.peran = 'individu').
//    Kelompok hanya didaftarkan oleh ketua (anggota_kelompok.peran = 'ketua').
// 3. Semua pembimbingan (individu maupun kelompok) dicatat di dosen_pembimbing_kelompok.
// 4. Tanggal pengajuan diambil dari pendaftaran.tanggal_pengajuan.
// ================================================================

require_once __DIR__ . '/../config/database.php';

class ManajemenSkripsiModel
{
    private $conn;

    private $sorts = [
        'tanggal_desc'  => 'tanggal DESC',
        'tanggal_asc'   => 'tanggal ASC',
        'individu'      => 'CASE WHEN ak.peran = \'individu\' OR kel.jenis_penelitian = \'perorangan\' THEN 0 ELSE 1 END ASC, tanggal DESC',
        'kelompok'      => 'CASE WHEN ak.peran = \'individu\' OR kel.jenis_penelitian = \'perorangan\' THEN 1 ELSE 0 END ASC, tanggal DESC',
    ];
    private $defaultSort = 'tanggal_desc';

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
    }

    // ----------------------------------------------------------------
    // Kolom yang diambil (1 baris mewakili 1 pengajuan kelompok/individu)
    // ----------------------------------------------------------------
    private function selectColumns()
    {
        return "
            SELECT
                p.id,
                p.kelompok_id,
                p.pilihan_dosen_id,
                p.status AS status_pendaftaran,
                p.catatan_admin,

                CASE 
                    WHEN ak.peran = 'individu' OR kel.jenis_penelitian = 'perorangan' THEN 'individu' 
                    ELSE 'kelompok' 
                END AS tipe,
                kel.nama_kelompok,

                -- pendaftar: mahasiswa individu, atau ketua kelompok
                m.id     AS mahasiswa_id,
                m.nama   AS mahasiswa,
                m.nim,
                ps.nama  AS program_studi,
                ps.kode  AS kode_prodi,
                kls.nama AS kelas,

                p.tanggal_pengajuan AS tanggal,

                -- topik / judul
                t.id   AS topik_id,
                t.nama AS judul,
                CASE WHEN EXISTS (SELECT 1 FROM topik_dosen td WHERE td.topik_id = t.id)
                     THEN t.nama ELSE NULL END AS topik_dosen,
                CASE WHEN NOT EXISTS (SELECT 1 FROM topik_dosen td WHERE td.topik_id = t.id)
                     THEN t.nama ELSE NULL END AS topik_usulan,
                CASE WHEN EXISTS (SELECT 1 FROM topik_dosen td WHERE td.topik_id = t.id)
                     THEN 0 ELSE 1 END AS topik_sendiri,

                pmb.id AS pembahasan_id,
                pmb.sub_judul,
                pmb.abstrak,
                pmb.studi_kasus
        ";
    }

    // ----------------------------------------------------------------
    // FROM + JOIN: menghubungkan pendaftaran, kelompok, anggota (ketua/individu),
    // mahasiswa, pembahasan, dan topik
    // ----------------------------------------------------------------
    private function fromClause()
    {
        return "
            FROM pendaftaran p
            JOIN kelompok kel              ON kel.id = p.kelompok_id
            JOIN anggota_kelompok ak       ON ak.kelompok_id = kel.id AND ak.peran IN ('ketua', 'individu')
            JOIN mahasiswa m               ON m.id = ak.mahasiswa_id
            LEFT JOIN program_studi ps     ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls            ON kls.id = m.kelas_id
            LEFT JOIN pendaftaran_pembahasan pp ON pp.id = (
                SELECT MIN(pp2.id) 
                FROM pendaftaran_pembahasan pp2 
                WHERE pp2.kelompok_id = kel.id AND pp2.mahasiswa_id = m.id
            )
            LEFT JOIN pembahasan pmb       ON pmb.id = COALESCE(pp.pembahasan_id, (
                SELECT MAX(pmb2.id) FROM pembahasan pmb2 WHERE pmb2.mahasiswa_id = m.id
            ))
            LEFT JOIN topik t              ON t.id = pmb.topik_id
        ";
    }

    // ----------------------------------------------------------------
    // WHERE untuk Pendaftaran Pembahasan: status 'diajukan' atau 'draft'.
    // Menggunakan representasi baris pertama (MIN p.id) agar 1 kelompok
    // yang memiliki 3 baris pendaftaran hanya tampil 1 kali di daftar.
    // ----------------------------------------------------------------
    private function searchWhere($search)
    {
        $where  = " WHERE p.status IN ('diajukan', 'draft')
                      AND p.id = (
                          SELECT MIN(p2.id) 
                          FROM pendaftaran p2 
                          WHERE p2.kelompok_id = p.kelompok_id 
                            AND p2.status = p.status
                      )";
        $params = [];

        if ($search !== null && $search !== '') {
            $where .= " AND (m.nama LIKE ? OR m.nim LIKE ? OR kel.nama_kelompok LIKE ? OR t.nama LIKE ? OR pmb.sub_judul LIKE ?)";
            $like   = '%' . $search . '%';
            $params = [$like, $like, $like, $like, $like];
        }

        return [$where, $params];
    }

    // ================================================================
    // COUNT (Pendaftaran Pembahasan)
    // ================================================================
    public function countAll($search = '')
    {
        [$where, $params] = $this->searchWhere($search);

        $stmt = $this->conn->prepare("SELECT COUNT(*) " . $this->fromClause() . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    // ================================================================
    // GET ALL (Pendaftaran Pembahasan - Paginated)
    // ================================================================
    public function getAll($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->searchWhere($search);
        $orderBy = $this->sorts[$sort] ?? $this->sorts[$this->defaultSort];

        $sql = $this->selectColumns() . $this->fromClause() . $where
             . " ORDER BY {$orderBy}, p.id DESC"
             . " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['anggota']   = $this->getAnggota($row);
            $row['dosen']     = $this->getDosenPilihan($row['kelompok_id']);
            $row['referensi'] = $this->getReferensi($row['pembahasan_id']);
        }
        unset($row);

        return $rows;
    }

    // ================================================================
    // GET BY ID (Pendaftaran Pembahasan - untuk terima/tolak/detail)
    // ================================================================
    public function getById($id)
    {
        $stmt = $this->conn->prepare($this->selectColumns() . $this->fromClause() . " WHERE p.id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) return null;

        $row['anggota']   = $this->getAnggota($row);
        $row['dosen']     = $this->getDosenPilihan($row['kelompok_id']);
        $row['referensi'] = $this->getReferensi($row['pembahasan_id']);

        return $row;
    }

    // ================================================================
    // REFERENSI PEMBAHASAN
    // ================================================================
    private function getReferensi($pembahasanId)
    {
        if (!$pembahasanId) return [];

        $stmt = $this->conn->prepare("
            SELECT rp.id, rp.referensi, rp.link AS url, rp.jenis AS tipe
            FROM referensi_pembahasan rp
            WHERE rp.pembahasan_id = ?
            ORDER BY rp.jenis, rp.id
        ");
        $stmt->execute([$pembahasanId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // ANGGOTA KELOMPOK (Hanya untuk tipe 'kelompok', anggota selain ketua)
    // ================================================================
    private function getAnggota($row)
    {
        if (($row['tipe'] ?? '') !== 'kelompok' || empty($row['kelompok_id'])) {
            return [];
        }

        $sql = "
            SELECT m.nama, m.nim, ps.nama AS program_studi, ps.kode AS kode_prodi, kls.nama AS kelas
            FROM anggota_kelompok ak
            JOIN mahasiswa m ON m.id = ak.mahasiswa_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            WHERE ak.kelompok_id = ? AND ak.peran = 'anggota'
            ORDER BY ak.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$row['kelompok_id']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // DOSEN PILIHAN: Diambil langsung dari tabel pendaftaran
    // (1 mahasiswa/kelompok memiliki 3 baris pendaftaran untuk 3 dosen pilihan)
    // ================================================================
    private function getDosenPilihan($kelompokId)
    {
        if (!$kelompokId) return [];

        $sql = "
            SELECT d.id, d.nama, d.nip
            FROM pendaftaran p
            JOIN dosen d ON d.id = p.pilihan_dosen_id
            WHERE p.kelompok_id = ? AND p.pilihan_dosen_id IS NOT NULL
            ORDER BY p.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$kelompokId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // ID Dosen Pilihan dari tabel pendaftaran
    // ================================================================
    private function getDosenIds($kelompokId)
    {
        if (!$kelompokId) return [];

        $stmt = $this->conn->prepare("
            SELECT DISTINCT pilihan_dosen_id
            FROM pendaftaran
            WHERE kelompok_id = ? AND pilihan_dosen_id IS NOT NULL
            ORDER BY id ASC
        ");
        $stmt->execute([$kelompokId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // ================================================================
    // DOSEN PEMBIMBING: Semua hubungan pembimbing (individu maupun kelompok)
    // tercatat di tabel dosen_pembimbing_kelompok
    // ================================================================
    private function getDosenPembimbing($row)
    {
        if (empty($row['kelompok_id'])) return [];

        $stmt = $this->conn->prepare("
            SELECT d.id, d.nama, d.nip
            FROM dosen_pembimbing_kelompok dpk
            JOIN dosen d ON d.id = dpk.dosen_id
            WHERE dpk.kelompok_id = ? AND dpk.status = 'aktif'
            ORDER BY dpk.id ASC
        ");
        $stmt->execute([$row['kelompok_id']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // TERIMA PENDAFTARAN
    // - Status seluruh baris pendaftaran untuk kelompok ini -> 'diterima'
    // - Kelompok -> 'aktif'
    // - Anggota kelompok -> 'disetujui'
    // - Dosen pembimbing dicatat di dosen_pembimbing_kelompok (individu & kelompok)
    // - Pembahasan -> 'aktif'
    // - Jika mengajukan ulang, pembahasan lama mahasiswa dibersihkan
    // ================================================================
    public function terima($pendaftaranId)
    {
        $row = $this->getById($pendaftaranId);
        if (!$row) return false;
        if (!in_array($row['status_pendaftaran'], ['draft', 'diajukan'])) return false;

        $kelompokId = $row['kelompok_id'];
        $dosenIds   = $this->getDosenIds($kelompokId);
        $now        = date('Y-m-d H:i:s');
        $today      = date('Y-m-d');

        $this->conn->beginTransaction();
        try {
            // 1. Status pendaftaran -> diterima (update seluruh 3 baris pendaftaran kelompok ini)
            $stmt = $this->conn->prepare("
                UPDATE pendaftaran SET status = 'diterima', updated_at = ?
                WHERE kelompok_id = ? AND status IN ('draft', 'diajukan')
            ");
            $stmt->execute([$now, $kelompokId]);

            if ($stmt->rowCount() === 0) {
                $this->conn->rollBack();
                return false;
            }

            // 2. Kelompok -> aktif
            $stmt = $this->conn->prepare("UPDATE kelompok SET status = 'aktif', updated_at = ? WHERE id = ?");
            $stmt->execute([$now, $kelompokId]);

            // 3. Semua anggota kelompok (ketua, individu, anggota) -> disetujui
            $stmt = $this->conn->prepare("
                UPDATE anggota_kelompok SET status_konfirmasi = 'disetujui', waktu_konfirmasi = ?
                WHERE kelompok_id = ?
            ");
            $stmt->execute([$now, $kelompokId]);

            // 4. Semua pembimbing (individu & kelompok) dicatat di dosen_pembimbing_kelompok
            $cek = $this->conn->prepare("SELECT id FROM dosen_pembimbing_kelompok WHERE kelompok_id = ? AND dosen_id = ?");
            $ins = $this->conn->prepare("
                INSERT INTO dosen_pembimbing_kelompok (kelompok_id, dosen_id, tanggal_penugasan, status)
                VALUES (?, ?, ?, 'aktif')
            ");
            foreach ($dosenIds as $dosenId) {
                $cek->execute([$kelompokId, $dosenId]);
                if (!$cek->fetchColumn()) {
                    $ins->execute([$kelompokId, $dosenId, $today]);
                }
            }

            // 5. Pembahasan -> aktif
            $stmt = $this->conn->prepare("
                UPDATE pembahasan SET status = 'aktif', updated_at = ?
                WHERE id IN (
                    SELECT DISTINCT pembahasan_id FROM pendaftaran_pembahasan WHERE kelompok_id = ?
                )
            ");
            $stmt->execute([$now, $kelompokId]);

            // 6. Aturan: Jika mahasiswa mengajukan ulang dan diterima,
            // id_mahasiswa yang sama di pembahasan lama dihapus dan yang baru ditambahkan
            // (tidak boleh ada 2 id_mahasiswa yang sama di pembahasan skripsi)
            $stmtMhs = $this->conn->prepare("SELECT mahasiswa_id FROM anggota_kelompok WHERE kelompok_id = ?");
            $stmtMhs->execute([$kelompokId]);
            $mahasiswaIds = $stmtMhs->fetchAll(PDO::FETCH_COLUMN);

            $stmtCurrPmb = $this->conn->prepare("SELECT DISTINCT pembahasan_id FROM pendaftaran_pembahasan WHERE kelompok_id = ?");
            $stmtCurrPmb->execute([$kelompokId]);
            $currentPmbIds = $stmtCurrPmb->fetchAll(PDO::FETCH_COLUMN);

            foreach ($mahasiswaIds as $mId) {
                if (!empty($currentPmbIds)) {
                    $inClause = implode(',', array_fill(0, count($currentPmbIds), '?'));
                    $stmtOld = $this->conn->prepare("SELECT id FROM pembahasan WHERE mahasiswa_id = ? AND id NOT IN ($inClause)");
                    $stmtOld->execute(array_merge([$mId], $currentPmbIds));
                } else {
                    $stmtOld = $this->conn->prepare("SELECT id FROM pembahasan WHERE mahasiswa_id = ?");
                    $stmtOld->execute([$mId]);
                }
                $oldPmbIds = $stmtOld->fetchAll(PDO::FETCH_COLUMN);

                if (!empty($oldPmbIds)) {
                    foreach ($oldPmbIds as $oldPmbId) {
                        $delPP = $this->conn->prepare("DELETE FROM pendaftaran_pembahasan WHERE pembahasan_id = ?");
                        $delPP->execute([$oldPmbId]);

                        $delRP = $this->conn->prepare("DELETE FROM referensi_pembahasan WHERE pembahasan_id = ?");
                        $delRP->execute([$oldPmbId]);

                        $delPmb = $this->conn->prepare("DELETE FROM pembahasan WHERE id = ?");
                        $delPmb->execute([$oldPmbId]);
                    }
                }

                // Ubah pendaftaran lama berstatus 'diterima' yang melibatkan mahasiswa ini agar tidak duplikat
                $stmtOldP = $this->conn->prepare("
                    UPDATE pendaftaran p
                    JOIN anggota_kelompok ak ON ak.kelompok_id = p.kelompok_id
                    SET p.status = 'ditolak', p.catatan_admin = 'Digantikan oleh pengajuan baru yang diterima', p.updated_at = ?
                    WHERE ak.mahasiswa_id = ? AND p.kelompok_id != ? AND p.status = 'diterima'
                ");
                $stmtOldP->execute([$now, $mId, $kelompokId]);
            }

            $this->conn->commit();
            return true;

        } catch (\Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    // ================================================================
    // TOLAK PENDAFTARAN
    // Update pendaftaran.status -> 'ditolak' + catatan_admin untuk semua
    // baris pendaftaran kelompok ini
    // ================================================================
    public function tolak($pendaftaranId, $alasan = '')
    {
        $row = $this->getById($pendaftaranId);
        if (!$row) return false;
        if (!in_array($row['status_pendaftaran'], ['draft', 'diajukan'])) return false;

        $kelompokId = $row['kelompok_id'];
        $now = date('Y-m-d H:i:s');

        $stmt = $this->conn->prepare("
            UPDATE pendaftaran 
            SET status = 'ditolak', catatan_admin = ?, updated_at = ? 
            WHERE kelompok_id = ? AND status IN ('draft', 'diajukan')
        ");
        $stmt->execute([$alasan, $now, $kelompokId]);

        return true;
    }

    // ================================================================
    // WHERE untuk Pembahasan Skripsi (Pendaftaran diterima)
    // ================================================================
    private function pembahasanWhere($search, $filter)
    {
        $where  = " WHERE p.status = 'diterima'
                      AND p.id = (
                          SELECT MIN(p2.id) 
                          FROM pendaftaran p2 
                          WHERE p2.kelompok_id = p.kelompok_id 
                            AND p2.status = 'diterima'
                      )";
        $params = [];

        if ($filter === 'individu') {
            $where .= " AND (ak.peran = 'individu' OR kel.jenis_penelitian = 'perorangan')";
        } elseif ($filter === 'kelompok') {
            $where .= " AND ak.peran <> 'individu' AND kel.jenis_penelitian <> 'perorangan'";
        }

        if ($search !== null && $search !== '') {
            $where .= " AND (m.nama LIKE ? OR m.nim LIKE ? OR kel.nama_kelompok LIKE ? OR t.nama LIKE ? OR pmb.sub_judul LIKE ?)";
            $like   = '%' . $search . '%';
            $params = [$like, $like, $like, $like, $like];
        }

        return [$where, $params];
    }

    // ================================================================
    // COUNT (Pembahasan Skripsi)
    // ================================================================
    public function countPembahasan($search = '', $filter = '')
    {
        [$where, $params] = $this->pembahasanWhere($search, $filter);
        $stmt = $this->conn->prepare("SELECT COUNT(*) " . $this->fromClause() . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // ================================================================
    // GET ALL (Pembahasan Skripsi - Paginated)
    // ================================================================
    public function getAllPembahasan($search = '', $filter = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->pembahasanWhere($search, $filter);

        $sql = $this->selectColumns() . ", pmb.status AS status_pembahasan "
             . $this->fromClause() . $where
             . " ORDER BY p.tanggal_pengajuan DESC, p.id DESC"
             . " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['anggota']   = $this->getAnggota($row);
            $row['dosen']     = $this->getDosenPembimbing($row);
            $row['referensi'] = $this->getReferensi($row['pembahasan_id']);

            $st = strtolower($row['status_pembahasan'] ?? '');
            if (in_array($st, ['selesai', 'lulus'])) {
                $row['status_label'] = 'Selesai';
                $row['status_badge'] = 'badge-selesai';
            } elseif (in_array($st, ['terlambat', 'kompen'])) {
                $row['status_label'] = 'Terlambat';
                $row['status_badge'] = 'badge-nonaktif';
            } else {
                $row['status_label'] = 'Berjalan';
                $row['status_badge'] = 'badge-berlangsung';
            }
        }
        unset($row);

        return $rows;
    }

    // ================================================================
    // GET BY ID (Pembahasan Skripsi)
    // ================================================================
    public function getPembahasanById($id)
    {
        $stmt = $this->conn->prepare($this->selectColumns() . ", pmb.status AS status_pembahasan " . $this->fromClause() . " WHERE p.id = ? AND p.status = 'diterima' LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) return null;

        $row['anggota']   = $this->getAnggota($row);
        $row['dosen']     = $this->getDosenPembimbing($row);
        $row['referensi'] = $this->getReferensi($row['pembahasan_id']);

        $st = strtolower($row['status_pembahasan'] ?? '');
        if (in_array($st, ['selesai', 'lulus'])) {
            $row['status_label'] = 'Selesai';
            $row['status_badge'] = 'badge-selesai';
        } elseif (in_array($st, ['terlambat', 'kompen'])) {
            $row['status_label'] = 'Terlambat';
            $row['status_badge'] = 'badge-nonaktif';
        } else {
            $row['status_label'] = 'Berjalan';
            $row['status_badge'] = 'badge-berlangsung';
        }

        return $row;
    }

    // ================================================================
    // UPDATE (Pembahasan Skripsi - Rincian Topik & Judul Penelitian)
    // ================================================================
    public function updatePembahasan($pendaftaranId, $data)
    {
        $row = $this->getPembahasanById($pendaftaranId);
        if (!$row) return false;

        $kelompokId = $row['kelompok_id'];

        $this->conn->beginTransaction();
        try {
            $topikId = !empty($data['topik_id']) ? (int) $data['topik_id'] : null;
            $usulan  = trim($data['topik_usulan'] ?? $data['judul'] ?? '');

            if (!$topikId && $usulan !== '') {
                $stmt = $this->conn->prepare("SELECT id FROM topik WHERE nama = ? LIMIT 1");
                $stmt->execute([$usulan]);
                $existingId = $stmt->fetchColumn();

                if ($existingId) {
                    $topikId = (int) $existingId;
                } else {
                    $stmtIns = $this->conn->prepare("INSERT INTO topik (nama, status) VALUES (?, 'aktif')");
                    $stmtIns->execute([$usulan]);
                    $topikId = (int) $this->conn->lastInsertId();
                }
            }

            if (!$topikId) {
                $topikId = (int) $row['topik_id'];
            }

            $now        = date('Y-m-d H:i:s');
            $subJudul   = $data['sub_judul'] ?? '';
            $abstrak    = $data['abstrak'] ?? '';
            $studiKasus = $data['studi_kasus'] ?? '';

            $stmt = $this->conn->prepare("
                UPDATE pembahasan
                SET topik_id = ?, sub_judul = ?, abstrak = ?, studi_kasus = ?, updated_at = ?
                WHERE id IN (
                    SELECT DISTINCT pembahasan_id FROM pendaftaran_pembahasan WHERE kelompok_id = ?
                ) OR id = ?
            ");
            $stmt->execute([$topikId, $subJudul, $abstrak, $studiKasus, $now, $kelompokId, $row['pembahasan_id']]);

            $this->conn->commit();
            return true;
        } catch (\Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    // ================================================================
    // DAFTAR TOPIK DOSEN (Combobox pilihan topik dari dosen)
    // ================================================================
    public function getAllTopikDosen()
    {
        $sql = "
            SELECT t.id, t.nama, d.nama AS dosen_nama, d.nip
            FROM topik_dosen td
            JOIN topik t ON t.id = td.topik_id
            JOIN dosen d ON d.id = td.dosen_id
            WHERE t.status = 'aktif'
            ORDER BY t.nama ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
