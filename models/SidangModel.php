<?php

require_once __DIR__ . '/../config/database.php';

class SidangModel
{
    private $db;
    private $table = 'sidang';

    // kunci sort harus sama dengan sortOptions di view & SORT_ALLOW di controller
    private $orderMap = [
        'tanggal_asc'  => 's.tanggal ASC, s.jam_mulai ASC',
        'tanggal_desc' => 's.tanggal DESC, s.jam_mulai DESC',
        'nama_asc'     => 'm.nama ASC',
        'nama_desc'    => 'm.nama DESC',
    ];

    private $bulan = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil satu baris untuk setiap jadwal proposal atau skripsi.
     */
    public function getAll($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        $params = [];
        $where  = $this->buildWhere($search, $params);
        $order  = $this->orderMap[$sort] ?? $this->orderMap['tanggal_asc'];

        $stmt = $this->db->prepare(
            "SELECT s.id,
                    s.pendaftaran_sidang_id,
                    s.jenis_sidang,
                    m.nama AS mahasiswa,
                    m.nim,
                    s.lokasi AS tempat,
                    s.tanggal,
                    s.jam_mulai AS waktu,
                    s.jam_selesai,
                    pb.sub_judul,
                    d1.id AS penguji1_id,
                    d1.nama AS penguji1,
                    d2.id AS penguji2_id,
                    d2.nama AS penguji2,
                    d3.id AS penguji3_id,
                    d3.nama AS penguji3
            " . $this->scheduleFrom() . "
              WHERE $where
           ORDER BY $order
              LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung total sidang skripsi untuk pagination
     */
    public function countAll($search = '')
    {
        $params = [];
        $where  = $this->buildWhere($search, $params);

        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT s.id)"
            . $this->scheduleFrom() . "
              WHERE $where"
        );
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Ambil detail sidang berdasarkan ID
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT s.*,
                    s.pendaftaran_sidang_id,
                    s.jenis_sidang,
                    s.lokasi AS tempat,
                    s.jam_mulai AS waktu,
                    m.nama AS mahasiswa,
                    m.nim,
                    pb.sub_judul,
                    d1.id AS penguji1_id,
                    d1.nama AS penguji1,
                    d2.id AS penguji2_id,
                    d2.nama AS penguji2,
                    d3.id AS penguji3_id,
                    d3.nama AS penguji3
            " . $this->scheduleFrom() . "
              WHERE s.id = ?
                AND s.jenis_sidang = 'skripsi'
              LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /**
     * Tambah jadwal sidang baru sesuai skema relasional pbl_sidang
     */
    public function create($data)
    {
        $pendaftaranSidangId = (int) ($data['pendaftaran_sidang_id'] ?? 0);
        $stmt = $this->db->prepare(
            "SELECT ps.id, ps.kelompok_id, ps.jenis_sidang, kel.periode_akademik_id
               FROM pendaftaran_sidang ps
               JOIN pendaftaran p ON p.id = ps.pendaftaran_id AND p.kelompok_id = ps.kelompok_id
               JOIN kelompok kel ON kel.id = ps.kelompok_id
              WHERE ps.id = ? AND ps.jenis_sidang = 'skripsi'
                AND ps.status = 'diajukan' AND p.status = 'diterima'
                AND NOT EXISTS (SELECT 1 FROM sidang s WHERE s.pendaftaran_sidang_id = ps.id)
              LIMIT 1"
        );
        $stmt->execute([$pendaftaranSidangId]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$application) {
            throw new RuntimeException('Pengajuan sidang skripsi tidak ditemukan, belum diterima, atau sudah dijadwalkan.');
        }

        $pengujiIds = array_map('intval', [
            $data['penguji1'] ?? 0,
            $data['penguji2'] ?? 0,
            $data['penguji3'] ?? 0,
        ]);
        if (in_array(0, $pengujiIds, true) || count(array_unique($pengujiIds)) !== 3) {
            throw new RuntimeException('Pilih tiga dosen penguji yang berbeda.');
        }

        $stmt = $this->db->prepare(
            "SELECT id FROM versi_kriteria
              WHERE periode_akademik_id = ? AND jenis_sidang = ? AND status = 'aktif'
              LIMIT 1"
        );
        $stmt->execute([$application['periode_akademik_id'], $application['jenis_sidang']]);
        $versiId = $stmt->fetchColumn();
        if ($versiId === false) {
            throw new RuntimeException('Rubrik aktif untuk jenis sidang dan periode ini belum tersedia.');
        }

        $stmt = $this->db->prepare(
            "SELECT mahasiswa_id FROM anggota_kelompok
              WHERE kelompok_id = ? AND status_konfirmasi = 'disetujui'
              ORDER BY (peran = 'ketua') DESC, id ASC"
        );
        $stmt->execute([$application['kelompok_id']]);
        $mahasiswaIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!$mahasiswaIds) {
            throw new RuntimeException('Pengajuan tidak memiliki peserta yang sudah disetujui.');
        }

        
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO sidang
                 (pendaftaran_sidang_id, kelompok_id, jenis_sidang, versi_kriteria_id, periode_akademik_id, tanggal, jam_mulai, jam_selesai, lokasi)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $application['id'],
                $application['kelompok_id'],
                $application['jenis_sidang'],
                $versiId,
                $application['periode_akademik_id'],
                $data['tanggal'],
                $data['jam_mulai'],
                $data['jam_selesai'],
                $data['lokasi'],
            ]);

            $sidangId = $this->db->lastInsertId();
            $stmtPeserta = $this->db->prepare(
                'INSERT INTO peserta_sidang (sidang_id, kelompok_id, mahasiswa_id) VALUES (?, ?, ?)'
            );
            foreach ($mahasiswaIds as $mahasiswaId) {
                $stmtPeserta->execute([$sidangId, $application['kelompok_id'], $mahasiswaId]);
            }

            $stmtPenguji = $this->db->prepare(
                "INSERT INTO penguji_sidang (sidang_id, dosen_id, peran_penguji) VALUES (?, ?, ?)"
            );
            foreach ($pengujiIds as $index => $dosenId) {
                $stmtPenguji->execute([$sidangId, $dosenId, 'penguji_' . ($index + 1)]);
            }

            $this->db->commit();
            return $sidangId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getApplicationsForScheduling()
    {
        $stmt = $this->db->query(
            "SELECT pds.id, pds.jenis_sidang, pds.tanggal_pengajuan,
                    m.nama AS mahasiswa, m.nim,
                    (SELECT dpk.dosen_id FROM dosen_pembimbing_kelompok dpk
                      WHERE dpk.kelompok_id = pds.kelompok_id AND dpk.status = 'aktif'
                      ORDER BY dpk.id ASC LIMIT 1) AS pembimbing_id
               FROM pendaftaran_sidang pds
               JOIN pendaftaran p ON p.id = pds.pendaftaran_id AND p.kelompok_id = pds.kelompok_id
               JOIN anggota_kelompok ak ON ak.id = (
                      SELECT ak2.id FROM anggota_kelompok ak2
                       WHERE ak2.kelompok_id = pds.kelompok_id
                         AND ak2.status_konfirmasi = 'disetujui'
                       ORDER BY (ak2.peran = 'ketua') DESC, ak2.id ASC
                       LIMIT 1)
               JOIN mahasiswa m ON m.id = ak.mahasiswa_id
              WHERE pds.jenis_sidang = 'skripsi'
                AND pds.status = 'diajukan' AND p.status = 'diterima'
                AND NOT EXISTS (SELECT 1 FROM sidang s WHERE s.pendaftaran_sidang_id = pds.id)
           ORDER BY pds.tanggal_pengajuan, pds.id"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDosenList()
    {
        return $this->db->query('SELECT id, nama, nip FROM dosen ORDER BY nama')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update jadwal sidang
     */
    public function update($id, $data)
    {
        $this->db->beginTransaction();
        try {
            $stmtExists = $this->db->prepare(
                "SELECT id FROM {$this->table}
                  WHERE id = ? AND jenis_sidang = 'skripsi'
                  FOR UPDATE"
            );
            $stmtExists->execute([$id]);
            if ($stmtExists->fetchColumn() === false) {
                throw new RuntimeException('Jadwal sidang skripsi tidak ditemukan.');
            }

            $jamMulai = $data['jam_mulai'] ?? $data['waktu'];
            $jamSelesai = $data['jam_selesai'] ?? date('H:i:s', strtotime($jamMulai . ' +1 hour'));
            $lokasi = $data['lokasi'] ?? $data['tempat'];

            $stmt = $this->db->prepare(
                "UPDATE {$this->table}
                    SET tanggal = ?, jam_mulai = ?, jam_selesai = ?, lokasi = ?
                  WHERE id = ?"
            );
            $stmt->execute([
                $data['tanggal'],
                $jamMulai,
                $jamSelesai,
                $lokasi,
                $id,
            ]);

            // Update daftar penguji jika dikirim
            $pengujiList = [
                'penguji_1' => $data['penguji1'] ?? null,
                'penguji_2' => $data['penguji2'] ?? null,
                'penguji_3' => $data['penguji3'] ?? null,
            ];
            if (array_filter($pengujiList)) {
                $this->db->prepare("DELETE FROM penguji_sidang WHERE sidang_id = ?")->execute([$id]);
                $stmtPenguji = $this->db->prepare(
                    "INSERT INTO penguji_sidang (sidang_id, dosen_id, peran_penguji) VALUES (?, ?, ?)"
                );
                foreach ($pengujiList as $peran => $dosenVal) {
                    if (!empty($dosenVal)) {
                        $dosenId = is_numeric($dosenVal) ? $dosenVal : $this->findDosenIdByName($dosenVal);
                        if ($dosenId) {
                            $stmtPenguji->execute([$id, $dosenId, $peran]);
                        }
                    }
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

    /**
     * Hapus jadwal sidang
     */
    public function delete($id)
    {
        $this->db->beginTransaction();
        try {
            $stmtExists = $this->db->prepare(
                "SELECT id FROM {$this->table}
                  WHERE id = ? AND jenis_sidang = 'skripsi'
                  FOR UPDATE"
            );
            $stmtExists->execute([$id]);
            if ($stmtExists->fetchColumn() === false) {
                throw new RuntimeException('Jadwal sidang skripsi tidak ditemukan.');
            }

            $this->db->prepare("DELETE FROM penguji_sidang WHERE sidang_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM peserta_sidang WHERE sidang_id = ?")->execute([$id]);
            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $res = $stmt->execute([$id]);
            $this->db->commit();
            return $res;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    // KALENDER AKADEMIK
    // ------------------------------------------------------------------

    /**
     * Semua agenda (proposal & skripsi) dalam satu bulan, format 'YYYY-MM'
     */
    public function getEventsByMonth($bulan)
    {
        $awal  = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));

        $stmt = $this->db->prepare(
            "SELECT s.tanggal,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS jam,
                    SUBSTRING_INDEX(m.nama, ' ', 1) AS nama,
                    s.jenis_sidang AS jenis
            " . $this->scheduleFrom() . "
              WHERE s.jenis_sidang = 'skripsi'
                AND s.tanggal BETWEEN ? AND ?
           ORDER BY s.tanggal, s.jam_mulai"
        );
        $stmt->execute([$awal, $akhir]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    /**
     * Semua agenda pada tanggal terdekat (hari ini atau setelahnya)
     */
   public function getUpcoming()
    {
        $stmt = $this->db->query(
            "SELECT s.id,
                    s.tanggal,
                    CONCAT(TIME_FORMAT(s.jam_mulai, '%H:%i'), ' - ',
                           TIME_FORMAT(s.jam_selesai, '%H:%i')) AS jam,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS waktu,
                    s.jenis_sidang AS jenis,
                    s.jenis_sidang,
                    m.nama,
                    m.nama AS mahasiswa,
                    m.nim,
                    pr.nama AS prodi,
                    pb.sub_judul,
                    pb.sub_judul AS judul,
                    s.lokasi AS ruang,
                    s.lokasi AS tempat,
                    dp.nama AS pembimbing,
                    dp.nip AS pembimbing_nip,
                    d1.id AS penguji1_id,
                    d2.id AS penguji2_id,
                    d3.id AS penguji3_id
            " . $this->scheduleFrom() . "
               JOIN program_studi pr ON pr.id = m.program_studi_id
              WHERE s.jenis_sidang = 'skripsi'
                AND s.tanggal = (
                    SELECT MIN(tanggal)
                      FROM {$this->table}
                     WHERE jenis_sidang = 'skripsi'
                       AND tanggal >= CURDATE()
                )
           ORDER BY s.jam_mulai"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Rentang periode untuk legenda kalender, diambil dari tabel jadwal_kegiatan
     */
    public function getPeriode()
    {
        $map    = ['proposal' => 'seminar_proposal', 'skripsi' => 'sidang_skripsi'];
        $result = ['proposal' => '', 'skripsi' => ''];

        $stmt = $this->db->prepare(
            "SELECT tanggal_mulai, tanggal_selesai
               FROM jadwal_kegiatan
              WHERE jenis_kegiatan = ? AND status = 'aktif'
           ORDER BY tanggal_mulai DESC
              LIMIT 1"
        );

        foreach ($map as $key => $jenis) {
            $stmt->execute([$jenis]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $result[$key] = $this->formatRentang($row['tanggal_mulai'], $row['tanggal_selesai']);
            }
        }

        return $result;
    }

    // ------------------------------------------------------------------
    // helper
    // ------------------------------------------------------------------

    private function scheduleFrom()
    {
        return " FROM {$this->table} s
                 JOIN peserta_sidang ps ON ps.id = (
                        SELECT ps2.id FROM peserta_sidang ps2
                        JOIN anggota_kelompok ak
                          ON ak.kelompok_id = ps2.kelompok_id
                         AND ak.mahasiswa_id = ps2.mahasiswa_id
                         WHERE ps2.sidang_id = s.id
                         ORDER BY (ak.peran = 'ketua') DESC, ak.id ASC
                         LIMIT 1)
                 JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                 LEFT JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
                 LEFT JOIN pendaftaran_pembahasan pp
                   ON pp.pendaftaran_id = pds.pendaftaran_id AND pp.mahasiswa_id = m.id
                 LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
                 LEFT JOIN dosen_pembimbing_kelompok dpk
                   ON dpk.id = (SELECT dpk2.id FROM dosen_pembimbing_kelompok dpk2 WHERE dpk2.kelompok_id = s.kelompok_id AND dpk2.status = 'aktif' ORDER BY dpk2.id ASC LIMIT 1)
                 LEFT JOIN dosen dp ON dp.id = dpk.dosen_id
                 LEFT JOIN penguji_sidang pj1 ON pj1.sidang_id = s.id AND pj1.peran_penguji = 'penguji_1'
                 LEFT JOIN dosen d1 ON d1.id = pj1.dosen_id
                 LEFT JOIN penguji_sidang pj2 ON pj2.sidang_id = s.id AND pj2.peran_penguji = 'penguji_2'
                 LEFT JOIN dosen d2 ON d2.id = pj2.dosen_id
                 LEFT JOIN penguji_sidang pj3 ON pj3.sidang_id = s.id AND pj3.peran_penguji = 'penguji_3'
                 LEFT JOIN dosen d3 ON d3.id = pj3.dosen_id";
    }

    /** Filter daftar sidang berdasarkan jenis, mahasiswa, NIM, atau penguji. */
    private function buildWhere($search, array &$params)
    {
        $where = "s.jenis_sidang = 'skripsi'";

        if ($search !== null && $search !== '') {
            $where .= ' AND (m.nama LIKE :q1 OR m.nim LIKE :q2
                        OR d1.nama LIKE :q3 OR d2.nama LIKE :q4 OR d3.nama LIKE :q5)';
            $like = '%' . $search . '%';
            foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $k) {
                $params[':' . $k] = $like;
            }
        }

        return $where;
    }

    private function findDosenIdByName($nama)
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE nama = ? LIMIT 1');
        $stmt->execute([$nama]);
        return $stmt->fetchColumn() ?: null;
    }

    /**
     * '2026-01-20', '2026-01-27' -> '20 Januari - 27 Januari 2026'
     */
    private function formatRentang($mulai, $selesai)
    {
        $a = strtotime($mulai);
        $b = strtotime($selesai);

        return date('j', $a) . ' ' . $this->bulan[(int) date('n', $a) - 1]
            . ' - '
            . date('j', $b) . ' ' . $this->bulan[(int) date('n', $b) - 1]
            . ' ' . date('Y', $b);
    }
}