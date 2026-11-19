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
     * Mengambil data sidang skripsi dengan pencarian, sort, dan pagination
     */
    public function getAll($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        $params = [];
        $where  = $this->buildWhere($search, $params);
        $order  = $this->orderMap[$sort] ?? $this->orderMap['tanggal_asc'];

        $stmt = $this->db->prepare(
            "SELECT s.id,
                    m.nama AS mahasiswa,
                    m.nim,
                    s.lokasi AS tempat,
                    s.tanggal,
                    s.jam_mulai AS waktu,
                    pb.sub_judul,
                    d1.nama AS penguji1,
                    d2.nama AS penguji2,
                    d3.nama AS penguji3
               FROM {$this->table} s
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               LEFT JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
               LEFT JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = pds.pendaftaran_id AND pp.mahasiswa_id = m.id
               LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
               LEFT JOIN penguji_sidang pj1 ON pj1.sidang_id = s.id AND pj1.peran_penguji = 'penguji_1'
               LEFT JOIN dosen d1 ON d1.id = pj1.dosen_id
               LEFT JOIN penguji_sidang pj2 ON pj2.sidang_id = s.id AND pj2.peran_penguji = 'penguji_2'
               LEFT JOIN dosen d2 ON d2.id = pj2.dosen_id
               LEFT JOIN penguji_sidang pj3 ON pj3.sidang_id = s.id AND pj3.peran_penguji = 'penguji_3'
               LEFT JOIN dosen d3 ON d3.id = pj3.dosen_id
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
            "SELECT COUNT(*)
               FROM {$this->table} s
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               LEFT JOIN penguji_sidang pj1 ON pj1.sidang_id = s.id AND pj1.peran_penguji = 'penguji_1'
               LEFT JOIN dosen d1 ON d1.id = pj1.dosen_id
               LEFT JOIN penguji_sidang pj2 ON pj2.sidang_id = s.id AND pj2.peran_penguji = 'penguji_2'
               LEFT JOIN dosen d2 ON d2.id = pj2.dosen_id
               LEFT JOIN penguji_sidang pj3 ON pj3.sidang_id = s.id AND pj3.peran_penguji = 'penguji_3'
               LEFT JOIN dosen d3 ON d3.id = pj3.dosen_id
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
                    s.lokasi AS tempat,
                    s.jam_mulai AS waktu,
                    m.nama AS mahasiswa,
                    m.nim,
                    pb.sub_judul,
                    d1.nama AS penguji1,
                    d2.nama AS penguji2,
                    d3.nama AS penguji3
               FROM {$this->table} s
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               LEFT JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
               LEFT JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = pds.pendaftaran_id AND pp.mahasiswa_id = m.id
               LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
               LEFT JOIN penguji_sidang pj1 ON pj1.sidang_id = s.id AND pj1.peran_penguji = 'penguji_1'
               LEFT JOIN dosen d1 ON d1.id = pj1.dosen_id
               LEFT JOIN penguji_sidang pj2 ON pj2.sidang_id = s.id AND pj2.peran_penguji = 'penguji_2'
               LEFT JOIN dosen d2 ON d2.id = pj2.dosen_id
               LEFT JOIN penguji_sidang pj3 ON pj3.sidang_id = s.id AND pj3.peran_penguji = 'penguji_3'
               LEFT JOIN dosen d3 ON d3.id = pj3.dosen_id
              WHERE s.id = ?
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
        $this->db->beginTransaction();
        try {
            $jenis = $data['jenis_sidang'] ?? ($data['jenis'] ?? 'skripsi');
            $jamMulai = $data['jam_mulai'] ?? $data['waktu'];
            $jamSelesai = $data['jam_selesai'] ?? date('H:i:s', strtotime($jamMulai . ' +1 hour'));
            $lokasi = $data['lokasi'] ?? $data['tempat'];

            // Cari periode akademik aktif jika tidak dikirim dari form
            $periodeId = $data['periode_akademik_id'] ?? null;
            if (!$periodeId) {
                $qPeriode = $this->db->query("SELECT id FROM periode_akademik WHERE status = 'aktif' ORDER BY id DESC LIMIT 1");
                $periodeId = $qPeriode->fetchColumn();
            }

            // Cari versi kriteria aktif jika tidak dikirim dari form
            $versiId = $data['versi_kriteria_id'] ?? null;
            if (!$versiId) {
                $qVersi = $this->db->prepare("SELECT id FROM versi_kriteria WHERE periode_akademik_id = ? AND jenis_sidang = ? AND status = 'aktif' LIMIT 1");
                $qVersi->execute([$periodeId, $jenis]);
                $versiId = $qVersi->fetchColumn();
            }

            // Cari mahasiswa & pendaftaran_sidang berdasarkan NIM jika ID belum tersedia
            $mahasiswaId = $data['mahasiswa_id'] ?? null;
            $kelompokId = $data['kelompok_id'] ?? null;
            $pendaftaranSidangId = $data['pendaftaran_sidang_id'] ?? null;

            if (!$mahasiswaId && !empty($data['nim'])) {
                $qMhs = $this->db->prepare(
                    "SELECT m.id AS mahasiswa_id, ak.kelompok_id, pds.id AS pendaftaran_sidang_id
                       FROM mahasiswa m
                       JOIN anggota_kelompok ak ON ak.mahasiswa_id = m.id AND ak.status_konfirmasi = 'disetujui'
                       JOIN pendaftaran_sidang pds ON pds.kelompok_id = ak.kelompok_id AND pds.jenis_sidang = ?
                      WHERE m.nim = ?
                   ORDER BY pds.id DESC LIMIT 1"
                );
                $qMhs->execute([$jenis, $data['nim']]);
                $info = $qMhs->fetch(PDO::FETCH_ASSOC);
                if ($info) {
                    $mahasiswaId = $info['mahasiswa_id'];
                    $kelompokId = $kelompokId ?? $info['kelompok_id'];
                    $pendaftaranSidangId = $pendaftaranSidangId ?? $info['pendaftaran_sidang_id'];
                }
            }

            $stmt = $this->db->prepare(
                "INSERT INTO {$this->table}
                 (pendaftaran_sidang_id, kelompok_id, jenis_sidang, versi_kriteria_id, periode_akademik_id, tanggal, jam_mulai, jam_selesai, lokasi)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $pendaftaranSidangId,
                $kelompokId,
                $jenis,
                $versiId,
                $periodeId,
                $data['tanggal'],
                $jamMulai,
                $jamSelesai,
                $lokasi,
            ]);

            $sidangId = $this->db->lastInsertId();

            if ($mahasiswaId && $kelompokId) {
                $stmtPeserta = $this->db->prepare(
                    "INSERT INTO peserta_sidang (sidang_id, kelompok_id, mahasiswa_id) VALUES (?, ?, ?)"
                );
                $stmtPeserta->execute([$sidangId, $kelompokId, $mahasiswaId]);
            }

            $pengujiList = [
                'penguji_1' => $data['penguji1'] ?? null,
                'penguji_2' => $data['penguji2'] ?? null,
                'penguji_3' => $data['penguji3'] ?? null,
            ];
            $stmtPenguji = $this->db->prepare(
                "INSERT INTO penguji_sidang (sidang_id, dosen_id, peran_penguji) VALUES (?, ?, ?)"
            );
            foreach ($pengujiList as $peran => $dosenVal) {
                if (!empty($dosenVal)) {
                    $dosenId = is_numeric($dosenVal) ? $dosenVal : $this->findDosenIdByName($dosenVal);
                    if ($dosenId) {
                        $stmtPenguji->execute([$sidangId, $dosenId, $peran]);
                    }
                }
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Update jadwal sidang
     */
    public function update($id, $data)
    {
        $this->db->beginTransaction();
        try {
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
        } catch (Exception $e) {
            $this->db->rollBack();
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
            $this->db->prepare("DELETE FROM penguji_sidang WHERE sidang_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM peserta_sidang WHERE sidang_id = ?")->execute([$id]);
            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $res = $stmt->execute([$id]);
            $this->db->commit();
            return $res;
        } catch (Exception $e) {
            $this->db->rollBack();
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
               FROM {$this->table} s
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
              WHERE s.tanggal BETWEEN ? AND ?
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
                    s.jenis_sidang AS jenis,
                    m.nama,
                    m.nim,
                    pr.nama AS prodi,
                    pb.sub_judul,
                    s.lokasi AS ruang
               FROM {$this->table} s
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               JOIN program_studi pr ON pr.id = m.program_studi_id
               LEFT JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
               LEFT JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = pds.pendaftaran_id AND pp.mahasiswa_id = m.id
               LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
              WHERE s.tanggal = (SELECT MIN(tanggal) FROM {$this->table} WHERE tanggal >= CURDATE())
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

    /**
     * Kondisi WHERE: hanya sidang skripsi + pencarian nama mahasiswa / NIM / dosen penguji
     */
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
        $stmt = $this->db->prepare("SELECT id FROM dosen WHERE nama = ? LIMIT 1");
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