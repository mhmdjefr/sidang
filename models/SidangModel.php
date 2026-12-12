<?php

// DEPLOY TRACK: validasi tanggal periode sidang dinonaktifkan sementara.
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
                    s.status,
                    s.waktu_finalisasi,
                    m.nama AS mahasiswa,
                    m.nim,
                    pr.nama AS prodi,
                    kls.nama AS kelas,
                    COALESCE(CONCAT(r.nama, ' (Gd. ', g.kode, ')'), s.lokasi) AS tempat,
                    r.id AS ruangan_id,
                    s.tanggal,
                    s.jam_mulai AS waktu,
                    s.jam_selesai,
                    pb.sub_judul,
                    bm.dosen_id AS pembimbing_id,
                    dp.nama AS pembimbing,
                    dp.nip AS pembimbing_nip,
                    d1.id AS penguji1_id,
                    d1.nama AS penguji1,
                    d2.id AS penguji2_id,
                    d2.nama AS penguji2,
                    d3.id AS penguji3_id,
                    d3.nama AS penguji3
            " . $this->scheduleFrom() . "
              LEFT JOIN program_studi pr ON pr.id = m.program_studi_id
              LEFT JOIN kelas kls ON kls.id = m.kelas_id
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

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $this->addParticipants($rows);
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
                    s.waktu_finalisasi,
                    COALESCE(CONCAT(r.nama, ' (Gd. ', g.kode, ')'), s.lokasi) AS tempat,
                    r.id AS ruangan_id,
                    s.jam_mulai AS waktu,
                    m.nama AS mahasiswa,
                    m.nim,
                    pr.nama AS prodi,
                    kls.nama AS kelas,
                    pb.sub_judul,
                    bm.dosen_id AS pembimbing_id,
                    dp.nama AS pembimbing,
                    dp.nip AS pembimbing_nip,
                    d1.id AS penguji1_id,
                    d1.nama AS penguji1,
                    d2.id AS penguji2_id,
                    d2.nama AS penguji2,
                    d3.id AS penguji3_id,
                    d3.nama AS penguji3
            " . $this->scheduleFrom() . "
              LEFT JOIN program_studi pr ON pr.id = m.program_studi_id
              LEFT JOIN kelas kls ON kls.id = m.kelas_id
              WHERE s.id = ?
                AND s.jenis_sidang = 'skripsi'
              LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $participants = $this->getParticipantsBySidangIds([(int) $id]);
        $row['peserta'] = $participants[(int) $id] ?? [];
        return $row;
    }

    /**
     * Tambah jadwal sidang baru sesuai skema relasional pbl_sidang
     */
    public function create($data)
    {
        $pesertaIds = array_values(array_unique(array_filter(
            array_map('intval', $data['mahasiswa_ids'] ?? []),
            static fn($mid) => $mid > 0
        )));
        if ($pesertaIds === []) {
            throw new RuntimeException('Pilih minimal satu peserta sidang.');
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
            "SELECT id
               FROM periode_akademik
              WHERE tanggal_mulai <= ? AND tanggal_selesai >= ?
           ORDER BY (status = 'aktif') DESC, tanggal_mulai DESC, id DESC
              LIMIT 1"
        );
        $stmt->execute([$data['tanggal'], $data['tanggal']]);
        $periodeId = $stmt->fetchColumn();
        if ($periodeId === false) {
            throw new RuntimeException('Tidak ada periode akademik yang mencakup tanggal sidang.');
        }

        $stmt = $this->db->prepare(
            "SELECT id FROM versi_kriteria
              WHERE periode_akademik_id = ? AND jenis_sidang = 'skripsi' AND status = 'aktif'
              LIMIT 1"
        );
        $stmt->execute([$periodeId]);
        $versiId = $stmt->fetchColumn();
        if ($versiId === false) {
            throw new RuntimeException('Rubrik aktif untuk jenis sidang dan periode ini belum tersedia.');
        }

        $stmt = $this->db->prepare(
            "SELECT id FROM ruangan WHERE id = ? AND status = 'aktif' LIMIT 1"
        );
        $stmt->execute([(int) ($data['lokasi'] ?? 0)]);
        if ($stmt->fetchColumn() === false) {
            throw new RuntimeException('Ruangan yang dipilih tidak ditemukan atau tidak aktif.');
        }

        $this->db->beginTransaction();
        try {
            $this->assertPesertaMemilikiPengajuanAktif($pesertaIds, 'skripsi');
            $this->assertPengujiBukanPembimbingPeserta($pesertaIds, $pengujiIds);

            $application = $this->resolvePendaftaranSidang($pesertaIds, 'skripsi');
            $pendaftaranSidangId = (int) $application['id'];
            $kelompokId          = $application['kelompok_id'] !== null ? (int) $application['kelompok_id'] : null;
            $mainMahasiswaId     = (int) $application['mahasiswa_id'];
            $sidangMahasiswaId   = count($pesertaIds) === 1 ? $mainMahasiswaId : null;

            $stmt = $this->db->prepare(
                "INSERT INTO sidang
                 (pendaftaran_sidang_id, kelompok_id, mahasiswa_id, jenis_sidang, versi_kriteria_id, periode_akademik_id, tanggal, jam_mulai, jam_selesai, lokasi)
                 VALUES (?, ?, ?, 'skripsi', ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $pendaftaranSidangId,
                $kelompokId,
                $sidangMahasiswaId,
                $versiId,
                $periodeId,
                $data['tanggal'],
                $data['jam_mulai'],
                $data['jam_selesai'],
                $data['lokasi'],
            ]);

            $sidangId = (int) $this->db->lastInsertId();
            $stmtPeserta = $this->db->prepare(
                'INSERT INTO peserta_sidang (sidang_id, kelompok_id, mahasiswa_id) VALUES (?, ?, ?)'
            );
            foreach ($pesertaIds as $pesertaMahasiswaId) {
                $stmtPeserta->execute([
                    $sidangId,
                    $pesertaMahasiswaId === $mainMahasiswaId ? $kelompokId : null,
                    $pesertaMahasiswaId,
                ]);
            }

            $stmtPenguji = $this->db->prepare(
                "INSERT INTO penguji_sidang (sidang_id, dosen_id, peran_penguji) VALUES (?, ?, ?)"
            );
            $peranPenguji = ['ketua_penguji', 'anggota_1', 'anggota_2'];
            foreach ($pengujiIds as $index => $dosenId) {
                $stmtPenguji->execute([$sidangId, $dosenId, $peranPenguji[$index]]);
            }

            $this->syncPembimbingAssignments($sidangId);

            $stmtUpdatePendaftaran = $this->db->prepare(
                "UPDATE pendaftaran_sidang SET status = 'dijadwalkan' WHERE id = ?"
            );
            $stmtUpdatePendaftaran->execute([$pendaftaranSidangId]);

            $this->db->commit();
            return [
                'id'                    => $sidangId,
                'pendaftaran_sidang_id' => $pendaftaranSidangId,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function resolvePendaftaranSidang(array $pesertaIds, string $jenisSidang): array
    {
        $in = implode(',', array_fill(0, count($pesertaIds), '?'));
        $params = array_merge([$jenisSidang], $pesertaIds);

        $stmt = $this->db->prepare(
            "SELECT ps.id, p.kelompok_id, ps.mahasiswa_id
               FROM pendaftaran_sidang ps
               JOIN pendaftaran p ON p.id = ps.pendaftaran_id
              WHERE ps.jenis_sidang = ?
                AND ps.mahasiswa_id IN ($in)
                AND ps.status = 'diajukan'
                AND p.status = 'diterima'
                AND NOT EXISTS (SELECT 1 FROM sidang s WHERE s.pendaftaran_sidang_id = ps.id)
              ORDER BY ps.id ASC
              LIMIT 1"
        );
        $stmt->execute($params);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            return $existing;
        }

        $stmtPendaftaran = $this->db->prepare(
            "SELECT p.id AS pendaftaran_id, p.kelompok_id, ak.mahasiswa_id
               FROM pendaftaran p
               JOIN anggota_kelompok ak ON ak.kelompok_id = p.kelompok_id AND ak.status_konfirmasi = 'disetujui'
              WHERE p.status = 'diterima'
                AND ak.mahasiswa_id IN ($in)
              ORDER BY p.id DESC
              LIMIT 1"
        );
        $stmtPendaftaran->execute($pesertaIds);
        $pendaftaran = $stmtPendaftaran->fetch(PDO::FETCH_ASSOC);
        if (!$pendaftaran) {
            throw new RuntimeException('Minimal satu peserta harus memiliki pendaftaran topik yang sudah diterima.');
        }

        $stmtAttempt = $this->db->prepare(
            "SELECT COALESCE(MAX(percobaan_ke), 0) + 1
               FROM pendaftaran_sidang
              WHERE pendaftaran_id = ? AND mahasiswa_id = ? AND jenis_sidang = ?"
        );
        $stmtAttempt->execute([
            (int) $pendaftaran['pendaftaran_id'],
            (int) $pendaftaran['mahasiswa_id'],
            $jenisSidang,
        ]);
        $percobaan = (int) $stmtAttempt->fetchColumn();

        $stmtInsertPds = $this->db->prepare(
            "INSERT INTO pendaftaran_sidang (pendaftaran_id, kelompok_id, mahasiswa_id, jenis_sidang, percobaan_ke, status)
             VALUES (?, ?, ?, ?, ?, 'dijadwalkan')"
        );
        $stmtInsertPds->execute([
            (int) $pendaftaran['pendaftaran_id'],
            (int) $pendaftaran['kelompok_id'],
            (int) $pendaftaran['mahasiswa_id'],
            $jenisSidang,
            $percobaan,
        ]);

        return [
            'id'           => (int) $this->db->lastInsertId(),
            'kelompok_id'  => (int) $pendaftaran['kelompok_id'],
            'mahasiswa_id' => (int) $pendaftaran['mahasiswa_id'],
        ];
    }

    public function getApplicationsForScheduling()
    {
        $stmt = $this->db->query(
            "SELECT pds.id, p.kelompok_id, pds.mahasiswa_id, pds.jenis_sidang, pds.tanggal_pengajuan,
                    m.nama AS mahasiswa, m.nim,
                    pr.nama AS prodi, kls.nama AS kelas,
                    (SELECT bm.dosen_id FROM bimbingan_mahasiswa bm
                      WHERE bm.mahasiswa_id = pds.mahasiswa_id
                        AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                      ORDER BY bm.id DESC LIMIT 1) AS pembimbing_id
               FROM pendaftaran_sidang pds
               JOIN pendaftaran p ON p.id = pds.pendaftaran_id
               JOIN mahasiswa m ON m.id = pds.mahasiswa_id
               LEFT JOIN program_studi pr ON pr.id = m.program_studi_id
               LEFT JOIN kelas kls ON kls.id = m.kelas_id
              WHERE pds.jenis_sidang = 'skripsi'
                AND pds.status = 'diajukan' AND p.status = 'diterima'
                AND NOT EXISTS (SELECT 1 FROM sidang s WHERE s.pendaftaran_sidang_id = pds.id)
           ORDER BY pds.tanggal_pengajuan, pds.id"
        );

        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($applications as &$application) {
            $application['peserta'] = [[
                'mahasiswa_id' => (int) $application['mahasiswa_id'],
                'nama' => $application['mahasiswa'],
                'nim' => $application['nim'],
                'program_studi' => $application['prodi'] ?? '',
                'kelas' => $application['kelas'] ?? '',
                'pembimbing_id' => (int) ($application['pembimbing_id'] ?? 0),
            ]];
        }
        unset($application);

        return $applications;
    }

    public function getDosenList()
    {
        return $this->db->query('SELECT id, nama, nip FROM dosen ORDER BY nama')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRuanganList()
    {
        return $this->db->query(
            "SELECT r.id, r.nama, r.kapasitas, g.kode AS gedung_kode, g.nama AS gedung_nama
               FROM ruangan r
               JOIN gedung g ON g.id = r.gedung_id
              WHERE r.status = 'aktif' AND g.status = 'aktif'
              ORDER BY g.kode ASC, r.nama ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMahasiswaList()
    {
        return $this->db->query(
            "SELECT DISTINCT m.id AS mahasiswa_id, m.nama, m.nim,
                    COALESCE(pr.nama, '') AS program_studi,
                    COALESCE(kls.nama, '') AS kelas,
                    (SELECT bm.dosen_id
                       FROM bimbingan_mahasiswa bm
                      WHERE bm.mahasiswa_id = m.id
                        AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                   ORDER BY bm.id DESC LIMIT 1) AS pembimbing_id
               FROM pendaftaran_sidang pds
               JOIN pendaftaran p ON p.id = pds.pendaftaran_id AND p.status = 'diterima'
               JOIN mahasiswa m ON m.id = pds.mahasiswa_id
               JOIN akun a ON a.id = m.akun_id AND a.status = 'aktif'
               LEFT JOIN program_studi pr ON pr.id = m.program_studi_id
               LEFT JOIN kelas kls ON kls.id = m.kelas_id
              WHERE pds.jenis_sidang = 'skripsi'
                AND pds.status = 'diajukan'
                AND NOT EXISTS (
                    SELECT 1 FROM sidang s WHERE s.pendaftaran_sidang_id = pds.id
                )
              ORDER BY m.nama ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function assertPesertaMemilikiPengajuanAktif(array $mahasiswaIds, string $jenisSidang): void
    {
        $mahasiswaIds = array_values(array_unique(array_filter(array_map('intval', $mahasiswaIds))));
        if ($mahasiswaIds === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($mahasiswaIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT DISTINCT pds.mahasiswa_id
               FROM pendaftaran_sidang pds
               JOIN pendaftaran p ON p.id = pds.pendaftaran_id
              WHERE pds.jenis_sidang = ?
                AND pds.status = 'diajukan'
                AND p.status = 'diterima'
                AND pds.mahasiswa_id IN ($placeholders)
                AND NOT EXISTS (
                    SELECT 1 FROM sidang s WHERE s.pendaftaran_sidang_id = pds.id
                )"
        );
        $stmt->execute(array_merge([$jenisSidang], $mahasiswaIds));
        $eligibleIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if (count($eligibleIds) !== count($mahasiswaIds)) {
            throw new RuntimeException('Pilih hanya mahasiswa dengan pengajuan sidang yang diterima dan belum dijadwalkan.');
        }
    }

    private function assertPengujiBukanPembimbingPeserta(array $mahasiswaIds, array $pengujiIds): void
    {
        $mahasiswaIds = array_values(array_unique(array_filter(array_map('intval', $mahasiswaIds))));
        $pengujiIds = array_values(array_unique(array_filter(array_map('intval', $pengujiIds))));
        if ($mahasiswaIds === [] || $pengujiIds === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($mahasiswaIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT DISTINCT bm.dosen_id
               FROM bimbingan_mahasiswa bm
              WHERE LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                AND bm.id = (
                    SELECT bm2.id
                      FROM bimbingan_mahasiswa bm2
                     WHERE bm2.mahasiswa_id = bm.mahasiswa_id
                       AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                     ORDER BY bm2.id DESC
                     LIMIT 1
                )
                AND bm.mahasiswa_id IN ($placeholders)"
        );
        $stmt->execute($mahasiswaIds);
        $pembimbingIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if (array_intersect($pembimbingIds, $pengujiIds)) {
            throw new RuntimeException('Dosen pembimbing peserta sidang tidak dapat menjadi dosen penguji.');
        }
    }

    private function syncPembimbingAssignments(int $sidangId): void
    {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT bm.dosen_id
               FROM peserta_sidang ps
               JOIN bimbingan_mahasiswa bm ON bm.mahasiswa_id = ps.mahasiswa_id
              WHERE ps.sidang_id = ?
                AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                AND bm.id = (
                    SELECT bm2.id
                      FROM bimbingan_mahasiswa bm2
                     WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                       AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                     ORDER BY bm2.id DESC
                     LIMIT 1
                )"
        );
        $stmt->execute([$sidangId]);
        $pembimbingIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        $stmtExisting = $this->db->prepare(
            'SELECT id, peran_penguji
               FROM penguji_sidang
              WHERE sidang_id = ? AND dosen_id = ?
              LIMIT 1'
        );
        $stmtInsert = $this->db->prepare(
            "INSERT INTO penguji_sidang (sidang_id, dosen_id, peran_penguji)
             VALUES (?, ?, 'pembimbing')"
        );
        foreach ($pembimbingIds as $pembimbingId) {
            $stmtExisting->execute([$sidangId, $pembimbingId]);
            $existing = $stmtExisting->fetch(PDO::FETCH_ASSOC);
            if ($existing === false) {
                $stmtInsert->execute([$sidangId, $pembimbingId]);
            } elseif ($existing['peran_penguji'] !== 'pembimbing') {
                throw new RuntimeException('Dosen pembimbing peserta sidang tidak dapat menjadi dosen penguji.');
            }
        }
    }

    /**
     * Update jadwal sidang
     */
    public function update($id, $data)
    {
        $stmt = $this->db->prepare(
            "SELECT id FROM ruangan WHERE id = ? AND status = 'aktif' LIMIT 1"
        );
        $stmt->execute([(int) ($data['lokasi'] ?? 0)]);
        if ($stmt->fetchColumn() === false) {
            throw new RuntimeException('Ruangan yang dipilih tidak ditemukan atau tidak aktif.');
        }

        $this->db->beginTransaction();
        try {
            $stmtExists = $this->db->prepare(
                "SELECT id, pendaftaran_sidang_id, waktu_finalisasi FROM {$this->table}
                  WHERE id = ? AND jenis_sidang = 'skripsi'
                  FOR UPDATE"
            );
            $stmtExists->execute([$id]);
            $existing = $stmtExists->fetch(PDO::FETCH_ASSOC);
            if ($existing === false) {
                throw new RuntimeException('Jadwal sidang skripsi tidak ditemukan.');
            }
            if ($existing['waktu_finalisasi'] !== null) {
                throw new RuntimeException('Sidang sudah difinalisasi dan tidak dapat diubah.');
            }

            if (array_key_exists('mahasiswa_ids', $data)) {
                $desiredIds = array_values(array_unique(array_filter(
                    array_map('intval', $data['mahasiswa_ids']),
                    static fn($mid) => $mid > 0
                )));

                if ($desiredIds === []) {
                    $this->db->rollBack();
                    $this->delete($id);
                    return 'deleted';
                }
            }

            $jamMulai = $data['jam_mulai'] ?? $data['waktu'];
            $jamSelesai = $data['jam_selesai'] ?? date('H:i:s', strtotime($jamMulai . ' +1 hour'));
            $lokasi = $data['lokasi'] ?? $data['tempat'];

            $stmtRuangan = $this->db->prepare(
                "SELECT id FROM ruangan WHERE id = ? AND status = 'aktif' LIMIT 1"
            );
            $stmtRuangan->execute([(int) $lokasi]);
            if ($stmtRuangan->fetchColumn() === false) {
                throw new RuntimeException('Ruangan yang dipilih tidak ditemukan atau tidak aktif.');
            }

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

            $pengujiMap = [
                'ketua_penguji' => (int) ($data['penguji1'] ?? 0),
                'anggota_1' => (int) ($data['penguji2'] ?? 0),
                'anggota_2' => (int) ($data['penguji3'] ?? 0),
            ];
            if (in_array(0, $pengujiMap, true) || count(array_unique($pengujiMap)) !== 3) {
                throw new RuntimeException('Pilih tiga dosen penguji yang berbeda.');
            }

            $stmtPenguji = $this->db->prepare(
                "SELECT id, dosen_id, peran_penguji FROM penguji_sidang WHERE sidang_id = ? FOR UPDATE"
            );
            $stmtPenguji->execute([$id]);
            $existingPenguji = [];
            foreach ($stmtPenguji->fetchAll(PDO::FETCH_ASSOC) as $pengujiRow) {
                $existingPenguji[$pengujiRow['peran_penguji']] = [
                    'id' => (int) $pengujiRow['id'],
                    'dosen_id' => (int) $pengujiRow['dosen_id'],
                ];
            }

            $stmtUpdatePenguji = $this->db->prepare(
                "UPDATE penguji_sidang SET dosen_id = ? WHERE id = ?"
            );
            $stmtInsertPenguji = $this->db->prepare(
                "INSERT INTO penguji_sidang (sidang_id, dosen_id, peran_penguji) VALUES (?, ?, ?)"
            );
            $roleAliases = [
                'ketua_penguji' => ['ketua_penguji', 'penguji_1'],
                'anggota_1' => ['anggota_1', 'penguji_2'],
                'anggota_2' => ['anggota_2', 'penguji_3'],
            ];
            foreach ($pengujiMap as $peran => $dosenId) {
                $existingId = null;
                foreach ($roleAliases[$peran] as $alias) {
                    if (isset($existingPenguji[$alias])) {
                        $existingId = $existingPenguji[$alias]['id'];
                        break;
                    }
                }
                if ($existingId !== null) {
                    $stmtUpdatePenguji->execute([$dosenId, $existingId]);
                } else {
                    $stmtInsertPenguji->execute([$id, $dosenId, $peran]);
                }
            }

            if (array_key_exists('mahasiswa_ids', $data)) {
                $desiredIds = array_values(array_unique(array_filter(
                    array_map('intval', $data['mahasiswa_ids']),
                    static fn($mid) => $mid > 0
                )));

                $stmtExistingPeserta = $this->db->prepare(
                    "SELECT id, mahasiswa_id FROM peserta_sidang WHERE sidang_id = ?"
                );
                $stmtExistingPeserta->execute([$id]);
                $existingPeserta = [];
                foreach ($stmtExistingPeserta->fetchAll(PDO::FETCH_ASSOC) as $pr) {
                    $existingPeserta[(int) $pr['mahasiswa_id']] = (int) $pr['id'];
                }
                $pesertaBaru = array_values(array_diff($desiredIds, array_keys($existingPeserta)));
                $this->assertPesertaMemilikiPengajuanAktif($pesertaBaru, 'skripsi');
                $this->assertPengujiBukanPembimbingPeserta($desiredIds, array_values($pengujiMap));

                $stmtDelPeserta = $this->db->prepare(
                    "DELETE FROM peserta_sidang
                      WHERE id = ?
                        AND id NOT IN (SELECT peserta_sidang_id FROM penilaian_sidang WHERE sidang_id = ?)"
                );
                foreach ($existingPeserta as $mhsId => $psId) {
                    if (!in_array($mhsId, $desiredIds, true)) {
                        $stmtDelPeserta->execute([$psId, $id]);
                    }
                }

                $stmtInsPeserta = $this->db->prepare(
                    "INSERT INTO peserta_sidang (sidang_id, kelompok_id, mahasiswa_id) VALUES (?, NULL, ?)"
                );
                foreach ($desiredIds as $mhsId) {
                    if (!isset($existingPeserta[$mhsId])) {
                        $stmtInsPeserta->execute([$id, $mhsId]);
                    }
                }
            }

            $this->syncPembimbingAssignments((int) $id);

            $this->db->commit();
            return 'updated';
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
        $stmt = $this->db->prepare(
            "SELECT id FROM ruangan WHERE id = ? AND status = 'aktif' LIMIT 1"
        );
        $stmt->execute([(int) ($data['lokasi'] ?? 0)]);
        if ($stmt->fetchColumn() === false) {
            throw new RuntimeException('Ruangan yang dipilih tidak ditemukan atau tidak aktif.');
        }

        $this->db->beginTransaction();
        try {
            $stmtExists = $this->db->prepare(
                "SELECT id, pendaftaran_sidang_id, waktu_finalisasi FROM {$this->table}
                  WHERE id = ? AND jenis_sidang = 'skripsi'
                  FOR UPDATE"
            );
            $stmtExists->execute([$id]);
            $existing = $stmtExists->fetch(PDO::FETCH_ASSOC);
            if ($existing === false) {
                throw new RuntimeException('Jadwal sidang skripsi tidak ditemukan.');
            }
            if ($existing['waktu_finalisasi'] !== null) {
                throw new RuntimeException('Sidang sudah difinalisasi dan tidak dapat dihapus.');
            }

            $this->db->prepare("DELETE FROM penguji_sidang WHERE sidang_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM peserta_sidang WHERE sidang_id = ?")->execute([$id]);
            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $res = $stmt->execute([$id]);
            $this->db->prepare(
                "UPDATE pendaftaran_sidang SET status = 'diajukan' WHERE id = ?"
            )->execute([$existing['pendaftaran_sidang_id']]);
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
                    s.pendaftaran_sidang_id,
                    s.tanggal,
                    CONCAT(TIME_FORMAT(s.jam_mulai, '%H:%i'), ' - ',
                           TIME_FORMAT(s.jam_selesai, '%H:%i')) AS jam,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS waktu,
                    TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                    s.jenis_sidang AS jenis,
                    s.jenis_sidang,
                    m.nama,
                    m.nama AS mahasiswa,
                    m.nim,
                    pr.nama AS prodi,
                    kls.nama AS kelas,
                    pb.sub_judul,
                    pb.sub_judul AS judul,
                    COALESCE(CONCAT(r.nama, ' (Gd. ', g.kode, ')'), s.lokasi) AS ruang,
                    COALESCE(CONCAT(r.nama, ' (Gd. ', g.kode, ')'), s.lokasi) AS tempat,
                    r.id AS ruangan_id,
                    bm.dosen_id AS pembimbing_id,
                    dp.nama AS pembimbing,
                    dp.nip AS pembimbing_nip,
                    d1.id AS penguji1_id,
                    d2.id AS penguji2_id,
                    d3.id AS penguji3_id
            " . $this->scheduleFrom() . "
               JOIN program_studi pr ON pr.id = m.program_studi_id
               LEFT JOIN kelas kls ON kls.id = m.kelas_id
              WHERE s.jenis_sidang = 'skripsi'
                AND s.tanggal = (
                    SELECT MIN(tanggal)
                      FROM {$this->table}
                     WHERE jenis_sidang = 'skripsi'
                )
           ORDER BY s.jam_mulai"
        );

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $this->addParticipants($rows);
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
                 JOIN pendaftaran_sidang pds
                   ON pds.id = s.pendaftaran_sidang_id
                  AND pds.jenis_sidang = s.jenis_sidang
                 JOIN pendaftaran p
                   ON p.id = pds.pendaftaran_id
                  AND p.status = 'diterima'
                 JOIN peserta_sidang ps ON ps.id = (
                        SELECT ps2.id FROM peserta_sidang ps2
                         WHERE ps2.sidang_id = s.id
                         ORDER BY ps2.id ASC
                         LIMIT 1)
                 JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                 LEFT JOIN pendaftaran_pembahasan pp
                   ON pp.pendaftaran_id = pds.pendaftaran_id AND pp.mahasiswa_id = m.id
                 LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
                 LEFT JOIN bimbingan_mahasiswa bm ON bm.id = (
                    SELECT bm2.id
                      FROM bimbingan_mahasiswa bm2
                     WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                       AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                     ORDER BY bm2.id DESC
                     LIMIT 1
                 )
                 LEFT JOIN dosen dp ON dp.id = bm.dosen_id
                 LEFT JOIN penguji_sidang pj1 ON pj1.sidang_id = s.id AND pj1.peran_penguji = 'ketua_penguji'
                 LEFT JOIN dosen d1 ON d1.id = pj1.dosen_id
                 LEFT JOIN penguji_sidang pj2 ON pj2.sidang_id = s.id AND pj2.peran_penguji = 'anggota_1'
                 LEFT JOIN dosen d2 ON d2.id = pj2.dosen_id
                 LEFT JOIN penguji_sidang pj3 ON pj3.sidang_id = s.id AND pj3.peran_penguji = 'anggota_2'
                 LEFT JOIN dosen d3 ON d3.id = pj3.dosen_id
                 LEFT JOIN ruangan r ON r.id = CASE WHEN s.lokasi REGEXP '^[0-9]+$' THEN CAST(s.lokasi AS UNSIGNED) ELSE NULL END
                 LEFT JOIN gedung g ON g.id = r.gedung_id";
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

    private function addParticipants(array $rows)
    {
        $participants = $this->getParticipantsBySidangIds(array_column($rows, 'id'));
        foreach ($rows as &$row) {
            $row['peserta'] = $participants[(int) $row['id']] ?? [];
        }
        unset($row);

        return $rows;
    }

    private function getParticipantsBySidangIds(array $sidangIds)
    {
        $sidangIds = array_values(array_unique(array_filter(array_map('intval', $sidangIds))));
        if (!$sidangIds) {
            return [];
        }

        $in = implode(',', array_fill(0, count($sidangIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT ps.sidang_id, m.id AS mahasiswa_id, m.nama, m.nim,
                    pr.nama AS program_studi, kls.nama AS kelas,
                    (SELECT bm.dosen_id
                       FROM bimbingan_mahasiswa bm
                      WHERE bm.mahasiswa_id = m.id
                        AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                   ORDER BY bm.id DESC LIMIT 1) AS pembimbing_id
               FROM peserta_sidang ps
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               LEFT JOIN program_studi pr ON pr.id = m.program_studi_id
               LEFT JOIN kelas kls ON kls.id = m.kelas_id
              WHERE ps.sidang_id IN ($in)
           ORDER BY ps.sidang_id, m.nama, ps.id"
        );
        $stmt->execute($sidangIds);

        $participants = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $participant) {
            $participants[(int) $participant['sidang_id']][] = [
                'mahasiswa_id' => (int) $participant['mahasiswa_id'],
                'nama' => $participant['nama'],
                'nim' => $participant['nim'],
                'program_studi' => $participant['program_studi'] ?? '',
                'kelas' => $participant['kelas'] ?? '',
                'pembimbing_id' => (int) ($participant['pembimbing_id'] ?? 0),
            ];
        }

        return $participants;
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