<?php
// models/ManajemenSkripsiModel.php
// ================================================================
// Model untuk Manajemen Skripsi (Komite):
// - Pendaftaran Pembahasan (Pengajuan Topik Skripsi & Pembimbing)
// - Pembahasan Skripsi (Data Skripsi Mahasiswa yang sudah diterima)
//
// Pendaftaran individu memiliki kelompok_id NULL. Setelah diterima, tipe
// pembahasan ditentukan dari relasi mahasiswa pada anggota_kelompok.
// ================================================================

require_once __DIR__ . '/../config/database.php';

class ManajemenSkripsiModel
{
    private $conn;

    private $sorts = [
        'tanggal_desc'  => 'tanggal DESC',
        'tanggal_asc'   => 'tanggal ASC',
        'individu'      => 'CASE WHEN p.kelompok_id IS NULL THEN 0 ELSE 1 END ASC, tanggal DESC',
        'kelompok'      => 'CASE WHEN p.kelompok_id IS NULL THEN 1 ELSE 0 END ASC, tanggal DESC',
    ];
    private $defaultSort = 'tanggal_desc';

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
    }

    // ----------------------------------------------------------------
    // Kolom yang diambil (1 baris mewakili 1 pendaftaran)
    // ----------------------------------------------------------------
    private function selectColumns($tipeDariKeanggotaan = false)
    {
        $kondisiKelompok = $tipeDariKeanggotaan
            ? $this->kelompokDariKeanggotaanSql()
            : 'p.kelompok_id IS NOT NULL';

        return "
            SELECT
                p.id,
                p.kelompok_id,
                p.status AS status_pendaftaran,
                p.catatan_admin,

                CASE WHEN {$kondisiKelompok} THEN 'kelompok' ELSE 'individu' END AS tipe,
                kel.nama_kelompok,

                -- Satu mahasiswa representatif untuk kolom tabel; anggota lengkap diambil terpisah.
                m.id     AS mahasiswa_id,
                m.nama   AS mahasiswa,
                m.nim,
                ps.nama  AS program_studi,
                ps.kode  AS kode_prodi,
                kls.nama AS kelas,

                p.tanggal_pengajuan AS tanggal,

                t.id   AS topik_id,
                t.nama AS judul,
                CASE WHEN EXISTS (SELECT 1 FROM topik_dosen td WHERE td.topik_id = pmb.topik_id)
                     THEN t.nama ELSE NULL END AS topik_dosen,
                CASE WHEN NOT EXISTS (SELECT 1 FROM topik_dosen td WHERE td.topik_id = pmb.topik_id)
                     THEN t.nama ELSE NULL END AS topik_usulan,
                CASE WHEN EXISTS (SELECT 1 FROM topik_dosen td WHERE td.topik_id = pmb.topik_id)
                     THEN 0 ELSE 1 END AS topik_sendiri,

                pp.pembahasan_id,
                pmb.sub_judul,
                pmb.abstrak,
                pmb.studi_kasus
        ";
    }

    // ----------------------------------------------------------------
    // FROM + JOIN: mahasiswa dan pembahasan mengikuti pendaftaran_pembahasan.
    // ----------------------------------------------------------------
    private function fromClause()
    {
        return "
            FROM pendaftaran p
            LEFT JOIN kelompok kel         ON kel.id = p.kelompok_id
            LEFT JOIN pendaftaran_pembahasan pp ON pp.id = (
                SELECT MIN(pp2.id)
                FROM pendaftaran_pembahasan pp2
                WHERE pp2.pendaftaran_id = p.id
            )
            LEFT JOIN mahasiswa m          ON m.id = pp.mahasiswa_id
            LEFT JOIN program_studi ps     ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls            ON kls.id = m.kelas_id
            LEFT JOIN pembahasan pmb       ON pmb.id = pp.pembahasan_id
            LEFT JOIN topik t              ON t.id = pmb.topik_id
        ";
    }

    private function kelompokDariKeanggotaanSql()
    {
        return "EXISTS (
            SELECT 1
            FROM pendaftaran_pembahasan pp_tipe
            JOIN anggota_kelompok ak_tipe ON ak_tipe.mahasiswa_id = pp_tipe.mahasiswa_id
            WHERE pp_tipe.pendaftaran_id = p.id
        )";
    }

    // ----------------------------------------------------------------
    // WHERE untuk pendaftaran yang diajukan.
    // ----------------------------------------------------------------
    private function searchWhere($search)
    {
        $where  = " WHERE p.status = 'diajukan'";
        $params = [];

        if ($search !== null && $search !== '') {
            $where .= " AND (
                m.nama LIKE ? OR m.nim LIKE ? OR kel.nama_kelompok LIKE ?
                OR t.nama LIKE ? OR pmb.sub_judul LIKE ?
                OR EXISTS (
                    SELECT 1
                    FROM pendaftaran_pembahasan pp_cari
                    JOIN mahasiswa m_cari ON m_cari.id = pp_cari.mahasiswa_id
                    LEFT JOIN pembahasan pmb_cari ON pmb_cari.id = pp_cari.pembahasan_id
                    LEFT JOIN topik t_cari ON t_cari.id = pmb_cari.topik_id
                    WHERE pp_cari.pendaftaran_id = p.id
                      AND (m_cari.nama LIKE ? OR m_cari.nim LIKE ?
                           OR pmb_cari.sub_judul LIKE ? OR t_cari.nama LIKE ?)
                )
            )";
            $like   = '%' . $search . '%';
            $params = array_fill(0, 9, $like);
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
            $row['dosen']     = $this->getDosenPilihan($row['id']);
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
        $row['dosen']     = $this->getDosenPilihan($row['id']);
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
        if (($row['tipe'] ?? '') !== 'kelompok') {
            return [];
        }

        $sql = "
            SELECT m.id AS mahasiswa_id, m.nama, m.nim,
                   ps.nama AS program_studi, ps.kode AS kode_prodi, kls.nama AS kelas,
                   pmb.sub_judul
            FROM pendaftaran_pembahasan pp
            JOIN mahasiswa m ON m.id = pp.mahasiswa_id
            LEFT JOIN pembahasan pmb ON pmb.id = pp.pembahasan_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            WHERE pp.pendaftaran_id = ?
            ORDER BY m.nama ASC, m.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$row['id']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // DOSEN PILIHAN: Diambil dari tabel pilihan_dosen per mahasiswa
    // (1 mahasiswa memiliki 3 baris di tabel pilihan_dosen)
    // ================================================================
    private function getDosenPilihan($pendaftaranId)
    {
        if (!$pendaftaranId) return [];

        $sql = "
            SELECT d.id, d.nama, d.nip, pd.mahasiswa_id, m.nama AS mahasiswa_nama
            FROM pilihan_dosen pd
            JOIN dosen d ON d.id = pd.dosen_id
            LEFT JOIN mahasiswa m ON m.id = pd.mahasiswa_id
            WHERE pd.pendaftaran_id = ?
            ORDER BY pd.mahasiswa_id ASC, pd.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$pendaftaranId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    // ================================================================
    // DOSEN PEMBIMBING: penugasan aktif dicatat per mahasiswa.
    // ================================================================
    private function getDosenPembimbing($row)
    {
        $stmt = $this->conn->prepare("
            SELECT DISTINCT d.id, d.nama, d.nip
            FROM pendaftaran_pembahasan pp
            JOIN bimbingan_mahasiswa bm
              ON bm.mahasiswa_id = pp.mahasiswa_id AND bm.status = 'aktif'
            JOIN dosen d ON d.id = bm.dosen_id
            WHERE pp.pendaftaran_id = ?
            ORDER BY d.nama ASC, d.id ASC
        ");
        $stmt->execute([$row['id']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // TERIMA PENDAFTARAN
    // ================================================================
    public function terima($pendaftaranId)
    {
        $row = $this->getById($pendaftaranId);
        if (!$row) return false;
        if ($row['status_pendaftaran'] !== 'diajukan') return false;

        $pendaftaranId = (int) $row['id'];
        $kelompokId    = $row['kelompok_id'];
        $now           = date('Y-m-d H:i:s');

        $this->conn->beginTransaction();
        try {
            $stmtMhs = $this->conn->prepare("
                SELECT DISTINCT mahasiswa_id
                FROM pendaftaran_pembahasan
                WHERE pendaftaran_id = ?
                ORDER BY mahasiswa_id
            ");
            $stmtMhs->execute([$pendaftaranId]);
            $mahasiswaIds = $stmtMhs->fetchAll(PDO::FETCH_COLUMN);
            if (!$mahasiswaIds) {
                $this->conn->rollBack();
                return false;
            }

            $stmt = $this->conn->prepare("
                UPDATE pendaftaran
                SET status = 'diterima', updated_at = ?
                WHERE id = ? AND status = 'diajukan'
            ");
            $stmt->execute([$now, $pendaftaranId]);
            if ($stmt->rowCount() === 0) {
                $this->conn->rollBack();
                return false;
            }

            if ($kelompokId !== null) {
                $stmt = $this->conn->prepare("UPDATE kelompok SET status = 'aktif', updated_at = ? WHERE id = ?");
                $stmt->execute([$now, $kelompokId]);

                $stmt = $this->conn->prepare("
                    UPDATE anggota_kelompok
                    SET status_konfirmasi = 'disetujui', waktu_konfirmasi = ?
                    WHERE kelompok_id = ?
                ");
                $stmt->execute([$now, $kelompokId]);
            }

            $stmt = $this->conn->prepare("
                UPDATE pembahasan SET status = 'aktif', updated_at = ?
                WHERE id IN (
                    SELECT pp.pembahasan_id
                    FROM pendaftaran_pembahasan pp
                    WHERE pp.pendaftaran_id = ?
                )
            ");
            $stmt->execute([$now, $pendaftaranId]);

            $stmtOldPendaftaran = $this->conn->prepare("
                UPDATE pendaftaran p_lama
                JOIN pendaftaran_pembahasan pp_lama ON pp_lama.pendaftaran_id = p_lama.id
                JOIN pendaftaran_pembahasan pp_baru
                  ON pp_baru.mahasiswa_id = pp_lama.mahasiswa_id
                 AND pp_baru.pendaftaran_id = ?
                SET p_lama.status = 'ditolak',
                    p_lama.catatan_admin = 'Digantikan oleh pengajuan baru yang diterima',
                    p_lama.updated_at = ?
                WHERE p_lama.id <> ? AND p_lama.status = 'diterima'
            ");
            $stmtOldPendaftaran->execute([$pendaftaranId, $now, $pendaftaranId]);

            $stmtCurrPmb = $this->conn->prepare("
                SELECT DISTINCT pembahasan_id
                FROM pendaftaran_pembahasan
                WHERE pendaftaran_id = ?
            ");
            $stmtCurrPmb->execute([$pendaftaranId]);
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
    // ================================================================
    public function tolak($pendaftaranId, $alasan = '')
    {
        $row = $this->getById($pendaftaranId);
        if (!$row) return false;
        if ($row['status_pendaftaran'] !== 'diajukan') return false;

        $now = date('Y-m-d H:i:s');

        $stmt = $this->conn->prepare("
            UPDATE pendaftaran 
            SET status = 'ditolak', catatan_admin = ?, updated_at = ? 
            WHERE id = ? AND status = 'diajukan'
        ");
        $stmt->execute([$alasan, $now, $row['id']]);

        return $stmt->rowCount() > 0;
    }

    // ================================================================
    // WHERE untuk Pembahasan Skripsi (Pendaftaran diterima)
    // ================================================================
    private function pembahasanWhere($search, $filter)
    {
        $where  = " WHERE p.status = 'diterima'";
        $params = [];

        $kelompokSql = $this->kelompokDariKeanggotaanSql();
        if ($filter === 'individu') {
            $where .= " AND NOT {$kelompokSql}";
        } elseif ($filter === 'kelompok') {
            $where .= " AND {$kelompokSql}";
        }

        if ($search !== null && $search !== '') {
            $where .= " AND (
                m.nama LIKE ? OR m.nim LIKE ? OR kel.nama_kelompok LIKE ?
                OR t.nama LIKE ? OR pmb.sub_judul LIKE ?
                OR EXISTS (
                    SELECT 1
                    FROM pendaftaran_pembahasan pp_cari
                    JOIN mahasiswa m_cari ON m_cari.id = pp_cari.mahasiswa_id
                    LEFT JOIN pembahasan pmb_cari ON pmb_cari.id = pp_cari.pembahasan_id
                    LEFT JOIN topik t_cari ON t_cari.id = pmb_cari.topik_id
                    WHERE pp_cari.pendaftaran_id = p.id
                      AND (m_cari.nama LIKE ? OR m_cari.nim LIKE ?
                           OR pmb_cari.sub_judul LIKE ? OR t_cari.nama LIKE ?)
                )
            )";
            $like   = '%' . $search . '%';
            $params = array_fill(0, 9, $like);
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

        $sql = $this->selectColumns(true) . ", pmb.status AS status_pembahasan "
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
        $stmt = $this->conn->prepare($this->selectColumns(true) . ", pmb.status AS status_pembahasan " . $this->fromClause() . " WHERE p.id = ? AND p.status = 'diterima' LIMIT 1");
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

        $isKelompok = $row['tipe'] === 'kelompok';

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

            if ($isKelompok) {
                $stmt = $this->conn->prepare("
                    UPDATE pembahasan pmb
                    JOIN pendaftaran_pembahasan pp ON pp.pembahasan_id = pmb.id
                    SET pmb.topik_id = ?, pmb.abstrak = ?, pmb.studi_kasus = ?, pmb.updated_at = ?
                    WHERE pp.pendaftaran_id = ?
                ");
                $stmt->execute([$topikId, $abstrak, $studiKasus, $now, $pendaftaranId]);
            } else {
                $stmt = $this->conn->prepare("
                    UPDATE pembahasan
                    SET topik_id = ?, sub_judul = ?, abstrak = ?, studi_kasus = ?, updated_at = ?
                    WHERE id = ?
                ");
                $stmt->execute([$topikId, $subJudul, $abstrak, $studiKasus, $now, $row['pembahasan_id']]);
            }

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
