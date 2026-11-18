<?php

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

    private function selectColumns()
    {
        return "
            SELECT
                p.id,
                p.kelompok_id,
                p.pilihan_dosen_id,
                p.status AS status_pendaftaran,
                p.catatan_admin,

                CASE WHEN p.kelompok_id IS NULL THEN 'individu' ELSE 'kelompok' END AS tipe,
                kel.nama_kelompok,

                -- pendaftar: mahasiswa individu, atau ketua kelompok
                m.id     AS mahasiswa_id,
                m.nama   AS mahasiswa,
                m.nim,
                ps.nama  AS program_studi,
                ps.kode  AS kode_prodi,
                kls.nama AS kelas,

                pp.tanggal_pengajuan AS tanggal,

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




    private function fromClause()
    {
        return "
            FROM pendaftaran p
            JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
            JOIN mahasiswa m               ON m.id = pp.mahasiswa_id
            LEFT JOIN kelompok kel         ON kel.id = p.kelompok_id
            LEFT JOIN program_studi ps     ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls            ON kls.id = m.kelas_id
            LEFT JOIN pembahasan pmb       ON pmb.id = pp.pembahasan_id
            LEFT JOIN topik t              ON t.id = pmb.topik_id
        ";
    }

    private function searchWhere($search)
    {
        $where  = " WHERE p.status = 'diajukan'";
        $params = [];

        if ($search !== null && $search !== '') {
            $where .= " AND (m.nama LIKE ? OR m.nim LIKE ? OR kel.nama_kelompok LIKE ? OR t.nama LIKE ?)";
            $like   = '%' . $search . '%';
            $params = [$like, $like, $like, $like];
        }

        return [$where, $params];
    }

    public function countAll($search = '')
    {
        [$where, $params] = $this->searchWhere($search);

        $stmt = $this->conn->prepare("SELECT COUNT(*) " . $this->fromClause() . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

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
            $row['dosen']     = $this->getDosenPilihan($row['pilihan_dosen_id']);
            $row['referensi'] = $this->getReferensi($row['pembahasan_id']);
        }
        unset($row);

        return $rows;
    }

    public function getById($id)
    {
        $stmt = $this->conn->prepare($this->selectColumns() . $this->fromClause() . " WHERE p.id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) return null;

        $row['anggota']   = $this->getAnggota($row);
        $row['dosen']     = $this->getDosenPilihan($row['pilihan_dosen_id']);
        $row['referensi'] = $this->getReferensi($row['pembahasan_id']);

        return $row;
    }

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

    private function getAnggota($row)
    {
        if ($row['tipe'] !== 'kelompok' || empty($row['kelompok_id'])) {
            return [];
        }

        $sql = "
            SELECT m.nama, m.nim, ps.nama AS program_studi, ps.kode AS kode_prodi, kls.nama AS kelas
            FROM anggota_kelompok ak
            JOIN mahasiswa m ON m.id = ak.mahasiswa_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            WHERE ak.kelompok_id = ? AND ak.peran = 'anggota'
            ORDER BY ak.id
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$row['kelompok_id']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getDosenPilihan($pilihanDosenId)
    {
        if (!$pilihanDosenId) return [];

        $sql = "
            SELECT pd.id_dosen_pertama, pd.id_dosen_kedua, pd.id_dosen_ketiga
            FROM pilihan_dosen pd
            WHERE pd.id = ?
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$pilihanDosenId]);
        $pilihan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pilihan) return [];

        $dosen = [];
        foreach (['id_dosen_pertama', 'id_dosen_kedua', 'id_dosen_ketiga'] as $col) {
            if (!empty($pilihan[$col])) {
                $stmtD = $this->conn->prepare("SELECT nama, nip FROM dosen WHERE id = ?");
                $stmtD->execute([$pilihan[$col]]);
                $d = $stmtD->fetch(PDO::FETCH_ASSOC);
                if ($d) $dosen[] = $d;
            }
        }

        return $dosen;
    }

    private function getDosenIds($pilihanDosenId)
    {
        if (!$pilihanDosenId) return [];

        $stmt = $this->conn->prepare("
            SELECT id_dosen_pertama, id_dosen_kedua, id_dosen_ketiga
            FROM pilihan_dosen
            WHERE id = ?
        ");
        $stmt->execute([$pilihanDosenId]);
        $pilihan = $stmt->fetch(PDO::FETCH_ASSOC);

        return $pilihan ? array_values(array_filter($pilihan)) : [];
    }




    public function terima($pendaftaranId)
    {
        $row = $this->getById($pendaftaranId);
        if (!$row) return false;
        if ($row['status_pendaftaran'] !== 'diajukan') return false;

        $this->conn->beginTransaction();
        try {
            $now      = date('Y-m-d H:i:s');
            $today    = date('Y-m-d');
            $dosenIds = $this->getDosenIds($row['pilihan_dosen_id']);

        
        
            $stmt = $this->conn->prepare("
                UPDATE pendaftaran SET status = 'diterima', updated_at = ?
                WHERE id = ? AND status = 'diajukan'
            ");
            $stmt->execute([$now, $pendaftaranId]);

            if ($stmt->rowCount() === 0) {
                $this->conn->rollBack();
                return false;
            }

        
            if ($row['tipe'] === 'kelompok') {
                $kelompokId = $row['kelompok_id'];

            
                $stmt = $this->conn->prepare("UPDATE kelompok SET status = 'aktif', updated_at = ? WHERE id = ?");
                $stmt->execute([$now, $kelompokId]);

            
                $stmt = $this->conn->prepare("
                    UPDATE anggota_kelompok SET status_konfirmasi = 'disetujui', waktu_konfirmasi = ?
                    WHERE kelompok_id = ?
                ");
                $stmt->execute([$now, $kelompokId]);

            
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

            
                $stmt = $this->conn->prepare("SELECT mahasiswa_id FROM anggota_kelompok WHERE kelompok_id = ?");
                $stmt->execute([$kelompokId]);
                $mahasiswaIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } else {
            
                $mahasiswaIds = [$row['mahasiswa_id']];
            }

        
            $stmt = $this->conn->prepare("INSERT IGNORE INTO bimbingan_mahasiswa (id_mahasiswa, id_dosen) VALUES (?, ?)");
            foreach ($mahasiswaIds as $mahasiswaId) {
                foreach ($dosenIds as $dosenId) {
                    $stmt->execute([$mahasiswaId, $dosenId]);
                }
            }

        
            $stmt = $this->conn->prepare("
                UPDATE pembahasan SET status = 'aktif', updated_at = ?
                WHERE id IN (SELECT pembahasan_id FROM pendaftaran_pembahasan WHERE pendaftaran_id = ?)
            ");
            $stmt->execute([$now, $pendaftaranId]);
    
            $stmtCurrPmb = $this->conn->prepare("SELECT pembahasan_id FROM pendaftaran_pembahasan WHERE pendaftaran_id = ?");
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

                $stmtOldP = $this->conn->prepare("
                    UPDATE pendaftaran p
                    JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
                    SET p.status = 'ditolak', p.catatan_admin = 'Digantikan oleh pengajuan baru yang diterima', p.updated_at = ?
                    WHERE pp.mahasiswa_id = ? AND p.id != ? AND p.status = 'diterima'
                ");
                $stmtOldP->execute([$now, $mId, $pendaftaranId]);
            }

            $this->conn->commit();
            return true;

        } catch (\Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    public function tolak($pendaftaranId, $alasan = '')
    {
        $row = $this->getById($pendaftaranId);
        if (!$row) return false;
        if ($row['status_pendaftaran'] !== 'diajukan') return false;

        $now = date('Y-m-d H:i:s');
        $stmt = $this->conn->prepare("UPDATE pendaftaran SET status = 'ditolak', catatan_admin = ?, updated_at = ? WHERE id = ?");
        $stmt->execute([$alasan, $now, $pendaftaranId]);

        return true;
    }

    private function pembahasanWhere($search, $filter)
    {
        $where  = " WHERE p.status = 'diterima'";
        $params = [];

        if ($filter === 'individu') {
            $where .= " AND p.kelompok_id IS NULL";
        } elseif ($filter === 'kelompok') {
            $where .= " AND p.kelompok_id IS NOT NULL";
        }

        if ($search !== null && $search !== '') {
            $where .= " AND (m.nama LIKE ? OR m.nim LIKE ? OR kel.nama_kelompok LIKE ? OR t.nama LIKE ? OR pmb.sub_judul LIKE ?)";
            $like   = '%' . $search . '%';
            $params = [$like, $like, $like, $like, $like];
        }

        return [$where, $params];
    }

    public function countPembahasan($search = '', $filter = '')
    {
        [$where, $params] = $this->pembahasanWhere($search, $filter);
        $stmt = $this->conn->prepare("SELECT COUNT(*) " . $this->fromClause() . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getAllPembahasan($search = '', $filter = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->pembahasanWhere($search, $filter);

        $sql = $this->selectColumns() . ", pmb.status AS status_pembahasan "
             . $this->fromClause() . $where
             . " ORDER BY pp.tanggal_pengajuan DESC, p.id DESC"
             . " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['anggota']   = $this->getAnggota($row);
            $row['dosen']     = $this->getDosenPilihan($row['pilihan_dosen_id']);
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

    public function getPembahasanById($id)
    {
        $stmt = $this->conn->prepare($this->selectColumns() . ", pmb.status AS status_pembahasan " . $this->fromClause() . " WHERE p.id = ? AND p.status = 'diterima' LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) return null;

        $row['anggota']   = $this->getAnggota($row);
        $row['dosen']     = $this->getDosenPilihan($row['pilihan_dosen_id']);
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

    public function updatePembahasan($pendaftaranId, $data)
    {
        $row = $this->getPembahasanById($pendaftaranId);
        if (!$row) return false;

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
                WHERE id IN (SELECT pembahasan_id FROM pendaftaran_pembahasan WHERE pendaftaran_id = ?)
            ");
            $stmt->execute([$topikId, $subJudul, $abstrak, $studiKasus, $now, $pendaftaranId]);

            $this->conn->commit();
            return true;
        } catch (\Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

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