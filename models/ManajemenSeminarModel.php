<?php

// DEPLOY TRACK: validasi tanggal periode seminar dinonaktifkan sementara.
require_once __DIR__ . '/../config/database.php';

class ManajemenSeminarModel
{
    private $db;

    private $pengajuanOrderMap = [
        'tanggal_asc'  => 'pds.tanggal_pengajuan ASC, pds.id ASC',
        'tanggal_desc' => 'pds.tanggal_pengajuan DESC, pds.id DESC',
        'nama_asc'     => 'm.nama ASC, pds.id ASC',
        'nama_desc'    => 'm.nama DESC, pds.id DESC',
    ];

    private $seminarOrderMap = [
        'tanggal_asc'  => 's.tanggal ASC, s.jam_mulai ASC, s.id ASC',
        'tanggal_desc' => 's.tanggal DESC, s.jam_mulai DESC, s.id DESC',
        'nama_asc'     => 'm.nama ASC, s.id ASC',
        'nama_desc'    => 'm.nama DESC, s.id DESC',
    ];

    private $bulanNama = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function countPengajuanSeminar($search = '')
    {
        [$from, $where, $params] = $this->pengajuanQuery($search);
        $stmt = $this->db->prepare('SELECT COUNT(DISTINCT pds.id)' . $from . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getAllPengajuanSeminar($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$from, $where, $params] = $this->pengajuanQuery($search);
        $order = $this->pengajuanOrderMap[$sort] ?? $this->pengajuanOrderMap['tanggal_asc'];

        $stmt = $this->db->prepare(
            $this->selectApplicationColumns('pds.id AS id', 'pds.tanggal_pengajuan AS tanggal')
            . $from . $where . " ORDER BY $order LIMIT :limit OFFSET :offset"
        );
        $this->executeListQuery($stmt, $params, $limit, $offset);
        return $this->addDetails($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function getPengajuanSeminarById($id)
    {
        [$from, $where, $params] = $this->pengajuanQuery('');
        $stmt = $this->db->prepare(
            $this->selectApplicationColumns(
                'pds.id AS id',
                'pds.tanggal_pengajuan AS tanggal',
                'pds.tanggal_pengajuan AS tanggal_pengajuan'
            )
            . $from . $where . ' AND pds.id = :id LIMIT 1'
        );
        $params[':id'] = (int) $id;
        $stmt->execute($params);
        $rows = $this->addDetails([$stmt->fetch(PDO::FETCH_ASSOC)]);

        return $rows[0] ?? null;
    }

    public function countSeminar($search = '')
    {
        [$from, $where, $params] = $this->seminarQuery($search);
        $stmt = $this->db->prepare('SELECT COUNT(DISTINCT s.id)' . $from . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getAllSeminar($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$from, $where, $params] = $this->seminarQuery($search);
        $order = $this->seminarOrderMap[$sort] ?? $this->seminarOrderMap['tanggal_asc'];

        $stmt = $this->db->prepare(
            $this->selectApplicationColumns(
                's.id AS id',
                's.tanggal AS tanggal',
                'pds.tanggal_pengajuan AS tanggal_pengajuan',
                "s.lokasi AS tempat,
                 TIME_FORMAT(s.jam_mulai, '%H:%i') AS waktu,
                 TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                 d1.nama AS penguji1,
                 d1.id AS penguji1_id,
                 d2.nama AS penguji2,
                 d2.id AS penguji2_id,
                 d3.nama AS penguji3,
                 d3.id AS penguji3_id"
            )
            . $from . $where . " ORDER BY $order LIMIT :limit OFFSET :offset"
        );
        $this->executeListQuery($stmt, $params, $limit, $offset);
        return $this->addDetails($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function getSeminarById($id)
    {
        [$from, $where, $params] = $this->seminarQuery('');
        $stmt = $this->db->prepare(
            $this->selectApplicationColumns(
                's.id AS id',
                's.tanggal AS tanggal',
                'pds.tanggal_pengajuan AS tanggal_pengajuan',
                "s.lokasi AS tempat,
                 TIME_FORMAT(s.jam_mulai, '%H:%i') AS waktu,
                 TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                 d1.nama AS penguji1,
                 d1.id AS penguji1_id,
                 d2.nama AS penguji2,
                 d2.id AS penguji2_id,
                 d3.nama AS penguji3,
                 d3.id AS penguji3_id"
            )
            . $from . $where . ' AND s.id = :id LIMIT 1'
        );
        $params[':id'] = (int) $id;
        $stmt->execute($params);
        $rows = $this->addDetails([$stmt->fetch(PDO::FETCH_ASSOC)]);

        return $rows[0] ?? null;
    }

    public function createSeminar(array $data)
    {
        $pesertaIds = array_values(array_unique(array_filter(
            array_map('intval', $data['mahasiswa_ids'] ?? []),
            static fn($mid) => $mid > 0
        )));
        if ($pesertaIds === []) {
            throw new RuntimeException('Pilih minimal satu peserta seminar.');
        }

        $pengujiIds = [
            (int) $data['penguji1'],
            (int) $data['penguji2'],
            (int) $data['penguji3'],
        ];

        $this->db->beginTransaction();
        try {
            $this->assertPesertaMemilikiPengajuanAktif($pesertaIds, 'proposal');
            $this->assertPengujiBukanPembimbingPeserta($pesertaIds, $pengujiIds);

            $app = $this->resolvePendaftaranSidang($pesertaIds, 'proposal');
            $pendaftaranSidangId = (int) $app['id'];
            $kelompokId          = $app['kelompok_id'] !== null ? (int) $app['kelompok_id'] : null;
            $mainMahasiswaId     = (int) $app['mahasiswa_id'];
            $sidangMahasiswaId   = count($pesertaIds) === 1 ? $mainMahasiswaId : null;

            $stmtPeriode = $this->db->prepare(
                "SELECT id FROM periode_akademik
                  WHERE tanggal_mulai <= ? AND tanggal_selesai >= ?
               ORDER BY (status = 'aktif') DESC, tanggal_mulai DESC, id DESC
                  LIMIT 1"
            );
            $stmtPeriode->execute([$data['tanggal'], $data['tanggal']]);
            $periodeId = $stmtPeriode->fetchColumn();
            if (!$periodeId) {
                throw new RuntimeException('Tidak ada periode akademik yang mencakup tanggal seminar.');
            }

            $stmtVersi = $this->db->prepare(
                "SELECT id FROM versi_kriteria
                  WHERE periode_akademik_id = ? AND jenis_sidang = 'proposal'
                    AND status = 'aktif'
                  LIMIT 1"
            );
            $stmtVersi->execute([$periodeId]);
            $versiId = $stmtVersi->fetchColumn();
            if (!$versiId) {
                throw new RuntimeException('Rubrik proposal aktif tidak ditemukan untuk periode tanggal seminar.');
            }

            $stmtSidang = $this->db->prepare(
                "INSERT INTO sidang (
                    pendaftaran_sidang_id, kelompok_id, mahasiswa_id, jenis_sidang,
                    versi_kriteria_id, periode_akademik_id,
                    tanggal, jam_mulai, jam_selesai, lokasi, status
                 ) VALUES (
                    :pendaftaran_sidang_id, :kelompok_id, :mahasiswa_id, 'proposal',
                    :versi_kriteria_id, :periode_akademik_id,
                    :tanggal, :jam_mulai, :jam_selesai, :lokasi, 'dijadwalkan'
                 )"
            );
            $stmtSidang->execute([
                ':pendaftaran_sidang_id' => $pendaftaranSidangId,
                ':kelompok_id'           => $kelompokId,
                ':mahasiswa_id'          => $sidangMahasiswaId,
                ':versi_kriteria_id'     => (int) $versiId,
                ':periode_akademik_id'   => (int) $periodeId,
                ':tanggal'               => $data['tanggal'],
                ':jam_mulai'             => $data['jam_mulai'] . ':00',
                ':jam_selesai'           => $data['jam_selesai'] . ':00',
                ':lokasi'                => $data['lokasi'],
            ]);
            $sidangId = (int) $this->db->lastInsertId();

            $peranPenguji = ['ketua_penguji', 'anggota_1', 'anggota_2'];
            $stmtPenguji = $this->db->prepare(
                "INSERT INTO penguji_sidang (sidang_id, dosen_id, peran_penguji) VALUES (:sidang_id, :dosen_id, :peran)"
            );
            foreach ($pengujiIds as $idx => $dosenId) {
                $stmtPenguji->execute([
                    ':sidang_id' => $sidangId,
                    ':dosen_id'  => $dosenId,
                    ':peran'     => $peranPenguji[$idx],
                ]);
            }

            $stmtPeserta = $this->db->prepare(
                "INSERT INTO peserta_sidang (sidang_id, kelompok_id, mahasiswa_id)
                 VALUES (:sidang_id, :kelompok_id, :mahasiswa_id)"
            );
            foreach ($pesertaIds as $pesertaMahasiswaId) {
                $stmtPeserta->execute([
                    ':sidang_id'    => $sidangId,
                    ':kelompok_id'  => $pesertaMahasiswaId === $mainMahasiswaId ? $kelompokId : null,
                    ':mahasiswa_id' => $pesertaMahasiswaId,
                ]);
            }

            $stmtUpdatePds = $this->db->prepare(
                "UPDATE pendaftaran_sidang SET status = 'dijadwalkan' WHERE id = :id"
            );
            $stmtUpdatePds->execute([':id' => $pendaftaranSidangId]);

            $this->db->commit();
            return $sidangId;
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
            "SELECT pds.id, p.kelompok_id, pds.mahasiswa_id
               FROM pendaftaran_sidang pds
               JOIN pendaftaran p ON p.id = pds.pendaftaran_id
              WHERE pds.jenis_sidang = ?
                AND pds.mahasiswa_id IN ($in)
                AND pds.status = 'diajukan'
                AND p.status = 'diterima'
                AND NOT EXISTS (SELECT 1 FROM sidang s WHERE s.pendaftaran_sidang_id = pds.id)
              ORDER BY pds.id ASC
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

    public function updateSeminar($id, array $data)
    {
        $sidangId = (int) $id;
        $pengujiMap = [
            'ketua_penguji' => (int) $data['penguji1'],
            'anggota_1'     => (int) $data['penguji2'],
            'anggota_2'     => (int) $data['penguji3'],
        ];

        $this->db->beginTransaction();
        try {
            $stmtUpdate = $this->db->prepare(
                "UPDATE sidang
                    SET tanggal = :tanggal,
                        jam_mulai = :jam_mulai,
                        jam_selesai = :jam_selesai,
                        lokasi = :lokasi
                  WHERE id = :id
                    AND jenis_sidang = 'proposal'"
            );
            $stmtUpdate->execute([
                ':tanggal'     => $data['tanggal'],
                ':jam_mulai'   => $data['jam_mulai'] . ':00',
                ':jam_selesai' => $data['jam_selesai'] . ':00',
                ':lokasi'      => $data['lokasi'],
                ':id'          => $sidangId,
            ]);

            $stmtClean = $this->db->prepare(
                "DELETE FROM penguji_sidang
                  WHERE sidang_id = :sidang_id
                    AND id NOT IN (
                        SELECT penguji_sidang_id FROM penilaian_sidang WHERE sidang_id = :sidang_id2
                    )"
            );
            $stmtClean->execute([
                ':sidang_id'  => $sidangId,
                ':sidang_id2' => $sidangId,
            ]);

            $stmtRows = $this->db->prepare(
                "SELECT id, peran_penguji FROM penguji_sidang WHERE sidang_id = :sidang_id"
            );
            $stmtRows->execute([':sidang_id' => $sidangId]);
            $existingByPeran = [];
            foreach ($stmtRows->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $existingByPeran[$r['peran_penguji']] = (int) $r['id'];
            }

            $stmtUpdPenguji = $this->db->prepare("UPDATE penguji_sidang SET dosen_id = :dosen_id WHERE id = :id");
            $stmtInsPenguji = $this->db->prepare(
                "INSERT INTO penguji_sidang (sidang_id, dosen_id, peran_penguji) VALUES (:sidang_id, :dosen_id, :peran)"
            );

            foreach ($pengujiMap as $peran => $dosenId) {
                if (isset($existingByPeran[$peran])) {
                    $stmtUpdPenguji->execute([
                        ':dosen_id' => $dosenId,
                        ':id'       => $existingByPeran[$peran],
                    ]);
                } else {
                    $stmtInsPenguji->execute([
                        ':sidang_id' => $sidangId,
                        ':dosen_id'  => $dosenId,
                        ':peran'     => $peran,
                    ]);
                }
            }

            if (array_key_exists('mahasiswa_ids', $data)) {
                $desiredIds = array_values(array_unique(array_filter(
                    array_map('intval', $data['mahasiswa_ids']),
                    static fn($mid) => $mid > 0
                )));

                if ($desiredIds === []) {
                    $this->db->rollBack();
                    $this->deleteSeminar($sidangId);
                    return 'deleted';
                }

                $stmtExistingPeserta = $this->db->prepare(
                    "SELECT id, mahasiswa_id FROM peserta_sidang WHERE sidang_id = :sidang_id"
                );
                $stmtExistingPeserta->execute([':sidang_id' => $sidangId]);
                $existingPeserta = [];
                foreach ($stmtExistingPeserta->fetchAll(PDO::FETCH_ASSOC) as $pr) {
                    $existingPeserta[(int) $pr['mahasiswa_id']] = (int) $pr['id'];
                }
                if ($desiredIds !== []) {
                    $pesertaBaru = array_values(array_diff($desiredIds, array_keys($existingPeserta)));
                    $this->assertPesertaMemilikiPengajuanAktif($pesertaBaru, 'proposal');
                    $this->assertPengujiBukanPembimbingPeserta($desiredIds, array_values($pengujiMap));
                }

                $stmtDelPeserta = $this->db->prepare(
                    "DELETE FROM peserta_sidang
                      WHERE id = :id
                        AND id NOT IN (SELECT peserta_sidang_id FROM penilaian_sidang WHERE sidang_id = :sidang_id)"
                );
                foreach ($existingPeserta as $mhsId => $psId) {
                    if (!in_array($mhsId, $desiredIds, true)) {
                        $stmtDelPeserta->execute([':id' => $psId, ':sidang_id' => $sidangId]);
                    }
                }

                $stmtInsPeserta = $this->db->prepare(
                    "INSERT INTO peserta_sidang (sidang_id, kelompok_id, mahasiswa_id)
                     VALUES (:sidang_id, NULL, :mahasiswa_id)"
                );
                foreach ($desiredIds as $mhsId) {
                    if (!isset($existingPeserta[$mhsId])) {
                        $stmtInsPeserta->execute([':sidang_id' => $sidangId, ':mahasiswa_id' => $mhsId]);
                    }
                }
            }

            $this->db->commit();
            return 'updated';
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteSeminar($id)
    {
        $sidangId = (int) $id;
        $this->db->beginTransaction();
        try {
            $stmtExists = $this->db->prepare(
                "SELECT id, pendaftaran_sidang_id, waktu_finalisasi
                   FROM sidang
                  WHERE id = ? AND jenis_sidang = 'proposal'
                  FOR UPDATE"
            );
            $stmtExists->execute([$sidangId]);
            $existing = $stmtExists->fetch(PDO::FETCH_ASSOC);
            if ($existing === false) {
                throw new RuntimeException('Jadwal seminar proposal tidak ditemukan.');
            }
            if ($existing['waktu_finalisasi'] !== null) {
                throw new RuntimeException('Seminar sudah difinalisasi dan tidak dapat dihapus.');
            }

            $this->db->prepare("DELETE FROM penguji_sidang WHERE sidang_id = ?")->execute([$sidangId]);
            $this->db->prepare("DELETE FROM peserta_sidang WHERE sidang_id = ?")->execute([$sidangId]);
            $this->db->prepare("DELETE FROM sidang WHERE id = ?")->execute([$sidangId]);
            $this->db->prepare("UPDATE pendaftaran_sidang SET status = 'diajukan' WHERE id = ?")
                ->execute([(int) $existing['pendaftaran_sidang_id']]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getDosenList()
    {
        $stmt = $this->db->query("SELECT id, nama, nip FROM dosen ORDER BY nama ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMahasiswaList()
    {
        $stmt = $this->db->query(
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
              WHERE pds.jenis_sidang = 'proposal'
                AND pds.status = 'diajukan'
                AND NOT EXISTS (
                    SELECT 1 FROM sidang s WHERE s.pendaftaran_sidang_id = pds.id
                )
              ORDER BY m.nama ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
            throw new RuntimeException('Pilih hanya mahasiswa dengan pengajuan seminar yang diterima dan belum dijadwalkan.');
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
            "SELECT DISTINCT dosen_id
               FROM bimbingan_mahasiswa
              WHERE LOWER(TRIM(status)) NOT IN ('', 'diajukan', 'selesai')
                AND mahasiswa_id IN ($placeholders)"
        );
        $stmt->execute($mahasiswaIds);
        $pembimbingIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if (array_intersect($pembimbingIds, $pengujiIds)) {
            throw new RuntimeException('Dosen pembimbing peserta seminar tidak dapat menjadi dosen penguji.');
        }
    }

    public function getEventsByMonth($bulan)
    {
        $awal  = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));

        $stmt = $this->db->prepare(
            "SELECT s.tanggal,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS jam,
                    (SELECT GROUP_CONCAT(
                                SUBSTRING_INDEX(m.nama, ' ', 1)
                                ORDER BY m.nama SEPARATOR ', '
                            )
                       FROM peserta_sidang ps
                       JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                      WHERE ps.sidang_id = s.id) AS nama,
                    s.jenis_sidang AS jenis
               FROM sidang s
              WHERE s.jenis_sidang = 'proposal'
                AND s.tanggal BETWEEN ? AND ?
           ORDER BY s.tanggal, s.jam_mulai"
        );
        $stmt->execute([$awal, $akhir]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUpcoming()
    {
        $stmt = $this->db->query(
            "SELECT s.id,
                    pds.id AS pendaftaran_sidang_id,
                    s.tanggal,
                    CONCAT(TIME_FORMAT(s.jam_mulai, '%H:%i'), ' - ',
                           TIME_FORMAT(s.jam_selesai, '%H:%i')) AS jam,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS waktu,
                    TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                    s.jenis_sidang AS jenis,
                    s.jenis_sidang,
                    m.nama,
                    m.nama AS mahasiswa,
                    m.nim,
                    pr.nama AS prodi,
                    kls.nama AS kelas,
                    COALESCE(NULLIF(pb.sub_judul, ''), NULLIF(pb.judul, ''), '') AS sub_judul,
                    COALESCE(NULLIF(pb.sub_judul, ''), NULLIF(pb.judul, ''), '') AS judul,
                    s.lokasi AS ruang,
                    s.lokasi,
                    s.lokasi AS tempat,
                    bm.dosen_id AS pembimbing_id,
                    dp.nama AS pembimbing,
                    dp.nip AS pembimbing_nip,
                    d1.id AS penguji1,
                    d1.id AS penguji1_id,
                    d2.id AS penguji2,
                    d2.id AS penguji2_id,
                    d3.id AS penguji3,
                    d3.id AS penguji3_id
               FROM sidang s
               JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
               LEFT JOIN peserta_sidang ps ON ps.id = (
                    SELECT ps2.id
                      FROM peserta_sidang ps2
                     WHERE ps2.sidang_id = s.id
                     ORDER BY ps2.id
                     LIMIT 1
               )
               JOIN mahasiswa m ON m.id = COALESCE(s.mahasiswa_id, ps.mahasiswa_id)
               JOIN program_studi pr ON pr.id = m.program_studi_id
               LEFT JOIN kelas kls ON kls.id = m.kelas_id
               LEFT JOIN pendaftaran_pembahasan pp
                 ON pp.pendaftaran_id = pds.pendaftaran_id
                AND pp.mahasiswa_id = COALESCE(s.mahasiswa_id, ps.mahasiswa_id)
               LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
               LEFT JOIN bimbingan_mahasiswa bm ON bm.id = (
                    SELECT bm2.id FROM bimbingan_mahasiswa bm2
                     WHERE bm2.mahasiswa_id = COALESCE(s.mahasiswa_id, ps.mahasiswa_id)
                       AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                     ORDER BY bm2.id DESC LIMIT 1
               )
               LEFT JOIN dosen dp ON dp.id = bm.dosen_id
               LEFT JOIN penguji_sidang pj1 ON pj1.sidang_id = s.id AND pj1.peran_penguji = 'ketua_penguji'
               LEFT JOIN dosen d1 ON d1.id = pj1.dosen_id
               LEFT JOIN penguji_sidang pj2 ON pj2.sidang_id = s.id AND pj2.peran_penguji = 'anggota_1'
               LEFT JOIN dosen d2 ON d2.id = pj2.dosen_id
               LEFT JOIN penguji_sidang pj3 ON pj3.sidang_id = s.id AND pj3.peran_penguji = 'anggota_2'
               LEFT JOIN dosen d3 ON d3.id = pj3.dosen_id
              WHERE s.jenis_sidang = 'proposal'
                AND s.tanggal = (
                    SELECT MIN(tanggal) FROM sidang WHERE jenis_sidang = 'proposal' AND tanggal >= CURDATE()
                )
           ORDER BY s.jam_mulai"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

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

    private function formatRentang($mulai, $selesai)
    {
        $a = strtotime($mulai);
        $b = strtotime($selesai);

        return date('j', $a) . ' ' . $this->bulanNama[(int) date('n', $a) - 1]
            . ' - '
            . date('j', $b) . ' ' . $this->bulanNama[(int) date('n', $b) - 1]
            . ' ' . date('Y', $b);
    }

    private function pengajuanQuery($search)
    {
        $from = $this->applicationFrom('pds');
        $where = " WHERE pds.jenis_sidang = 'proposal'
                     AND pds.status = 'diajukan'
                     AND p.status = 'diterima'
                     AND NOT EXISTS (
                         SELECT 1 FROM sidang s WHERE s.pendaftaran_sidang_id = pds.id
                     )";

        return [$from, $this->appendSearch($where, $search), $this->searchParams($search)];
    }

    private function seminarQuery($search)
    {
        $from = " FROM sidang s
                  JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
                  " . $this->applicationJoins('pds') . "
                  LEFT JOIN penguji_sidang pj1 ON pj1.sidang_id = s.id AND pj1.peran_penguji = 'ketua_penguji'
                  LEFT JOIN dosen d1 ON d1.id = pj1.dosen_id
                  LEFT JOIN penguji_sidang pj2 ON pj2.sidang_id = s.id AND pj2.peran_penguji = 'anggota_1'
                  LEFT JOIN dosen d2 ON d2.id = pj2.dosen_id
                  LEFT JOIN penguji_sidang pj3 ON pj3.sidang_id = s.id AND pj3.peran_penguji = 'anggota_2'
                  LEFT JOIN dosen d3 ON d3.id = pj3.dosen_id";
        $where = " WHERE s.jenis_sidang = 'proposal'
                     AND pds.jenis_sidang = 'proposal'
                     AND p.status = 'diterima'";

        return [$from, $this->appendSearch($where, $search), $this->searchParams($search)];
    }

    private function applicationFrom($applicationAlias)
    {
        return " FROM pendaftaran_sidang $applicationAlias
                 " . $this->applicationJoins($applicationAlias);
    }

    private function applicationJoins($applicationAlias)
    {
        return " JOIN pendaftaran p
                    ON p.id = $applicationAlias.pendaftaran_id
        JOIN mahasiswa m ON m.id = $applicationAlias.mahasiswa_id
                 LEFT JOIN program_studi prodi ON prodi.id = m.program_studi_id
                 LEFT JOIN kelas kls ON kls.id = m.kelas_id
                 LEFT JOIN pendaftaran_pembahasan pp
                    ON pp.pendaftaran_id = $applicationAlias.pendaftaran_id
                   AND pp.mahasiswa_id = m.id
                 LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
                 LEFT JOIN topik t ON t.id = pb.topik_id
                 LEFT JOIN bimbingan_mahasiswa bm ON bm.id = (
                        SELECT bm2.id
                          FROM bimbingan_mahasiswa bm2
                         WHERE bm2.mahasiswa_id = $applicationAlias.mahasiswa_id
                           AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                         ORDER BY bm2.id DESC
                         LIMIT 1
                    )
                 LEFT JOIN dosen d ON d.id = bm.dosen_id";
    }

    private function selectApplicationColumns($idColumn, $dateColumn, $applicationDateColumn = null, $additionalColumns = '')
    {
        $applicationDateColumn = $applicationDateColumn ? "$applicationDateColumn," : '';
        $additionalColumns = $additionalColumns !== '' ? ", $additionalColumns" : '';

        return "SELECT $idColumn,
                       pds.id AS pendaftaran_sidang_id,
                       pds.pendaftaran_id,
                       p.kelompok_id,
                       pds.jenis_sidang,
                       pds.status,
                       $dateColumn,
                       $applicationDateColumn
                       m.id AS mahasiswa_id,
                       m.nama AS mahasiswa,
                       m.nim,
                       prodi.nama AS prodi,
                       kls.nama AS kelas,
                       bm.dosen_id AS pembimbing_id,
                       d.nama AS dosen_nama,
                       d.nip AS dosen_nip,
                       pb.id AS pembahasan_id,
                       COALESCE(pb.judul, '') AS judul,
                       COALESCE(pb.sub_judul, '') AS sub_judul,
                       COALESCE(pb.abstrak, '') AS abstrak,
                       COALESCE(pb.studi_kasus, '') AS studi_kasus,
                       COALESCE(t.nama, '') AS bidang
                       $additionalColumns";
    }

    private function appendSearch($where, $search)
    {
        if ($search === null || $search === '') {
            return $where;
        }

        return $where . " AND (m.nama LIKE :q1
                               OR m.nim LIKE :q2
                               OR d.nama LIKE :q3
                               OR pb.judul LIKE :q4
                               OR pb.sub_judul LIKE :q5
                               OR t.nama LIKE :q6)";
    }

    private function searchParams($search)
    {
        if ($search === null || $search === '') {
            return [];
        }

        $like = '%' . $search . '%';
        return [
            ':q1' => $like,
            ':q2' => $like,
            ':q3' => $like,
            ':q4' => $like,
            ':q5' => $like,
            ':q6' => $like,
        ];
    }

    private function executeListQuery($stmt, array $params, $limit, $offset)
    {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $stmt->execute();
    }

    private function addDetails(array $rows)
    {
        if (!$rows) {
            return [];
        }

        $rows = array_values(array_filter($rows, function ($row) {
            return is_array($row);
        }));
        if (!$rows) {
            return [];
        }

        $groupIds = array_values(array_filter(array_column($rows, 'kelompok_id'), function ($id) {
            return $id !== null && $id !== '';
        }));
        $pembahasanIds = array_filter(array_column($rows, 'pembahasan_id'));
        $anggotaByGroup = $this->getAnggotaByGroups($groupIds);
        $referensiByPembahasan = $this->getReferensiByPembahasan($pembahasanIds);
        $pesertaBySidang = $this->getParticipantsBySidangIds(array_column($rows, 'id'));

        foreach ($rows as &$row) {
            $row['topik_dosen'] = $row['bidang'];
            $row['dosen'] = $row['dosen_nama'] !== null
                ? [['nama' => $row['dosen_nama'], 'nip' => $row['dosen_nip']]]
                : [];
            $row['anggota'] = array_values(array_filter(
                $anggotaByGroup[$row['kelompok_id']] ?? [],
                function ($member) use ($row) {
                    return (int) $member['mahasiswa_id'] !== (int) $row['mahasiswa_id'];
                }
            ));
            $row['referensi'] = $referensiByPembahasan[$row['pembahasan_id']] ?? [];
            $row['peserta'] = $pesertaBySidang[(int) $row['id']] ?? [];
            unset($row['dosen_nama'], $row['dosen_nip']);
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
                    COALESCE(pr.nama, '') AS program_studi,
                    COALESCE(kls.nama, '') AS kelas,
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
           ORDER BY ps.id ASC, m.nama ASC"
        );
        $stmt->execute($sidangIds);

        $participants = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $participant) {
            $participants[(int) $participant['sidang_id']][] = [
                'mahasiswa_id' => (int) $participant['mahasiswa_id'],
                'nama' => $participant['nama'],
                'nim' => $participant['nim'],
                'program_studi' => $participant['program_studi'],
                'kelas' => $participant['kelas'],
                'pembimbing_id' => (int) ($participant['pembimbing_id'] ?? 0),
            ];
        }

        return $participants;
    }

    private function getAnggotaByGroups(array $groupIds)
    {
        $groupIds = array_values(array_unique(array_map('intval', $groupIds)));
        if (!$groupIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT ak.kelompok_id, m.id AS mahasiswa_id, m.nama, m.nim,
                    prodi.nama AS program_studi, kls.nama AS kelas
               FROM anggota_kelompok ak
               JOIN mahasiswa m ON m.id = ak.mahasiswa_id
               LEFT JOIN program_studi prodi ON prodi.id = m.program_studi_id
               LEFT JOIN kelas kls ON kls.id = m.kelas_id
              WHERE ak.kelompok_id IN ($placeholders)
                AND ak.status_konfirmasi = 'disetujui'
           ORDER BY ak.id ASC"
        );
        $stmt->execute($groupIds);

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $member) {
            $result[$member['kelompok_id']][] = $member;
        }

        return $result;
    }

    private function getReferensiByPembahasan(array $pembahasanIds)
    {
        $pembahasanIds = array_values(array_unique(array_map('intval', $pembahasanIds)));
        if (!$pembahasanIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($pembahasanIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT pembahasan_id, referensi, link AS url, jenis AS tipe
               FROM referensi_pembahasan
              WHERE pembahasan_id IN ($placeholders)
           ORDER BY id ASC"
        );
        $stmt->execute($pembahasanIds);

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $reference) {
            $result[$reference['pembahasan_id']][] = $reference;
        }

        return $result;
    }
}