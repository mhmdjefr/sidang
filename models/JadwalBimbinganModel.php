<?php

require_once __DIR__ . '/../config/database.php';

class JadwalBimbinganModel
{
    private $db;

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

    public function getActiveAcademicPeriod()
    {
        $stmt = $this->db->query(
            "SELECT tahun_ajaran, semester
               FROM periode_akademik
              WHERE status = 'aktif'
              ORDER BY tanggal_mulai DESC, id DESC
              LIMIT 1"
        );

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getSummary($dosenId, $tanggalMulai, $tanggalSelesai)
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total_slot,
                    COALESCE(SUM(
                        j.status = 'tersedia'
                        AND COALESCE(p.jumlah_peserta, 0) < j.kuota_bimbingan
                    ), 0) AS slot_tersedia,
                    COALESCE(SUM(COALESCE(p.jumlah_peserta, 0)), 0) AS total_pemesanan
               FROM jadwal_bimbingan j
               LEFT JOIN (
                    SELECT jadwal_bimbingan_id, COUNT(*) AS jumlah_peserta
                      FROM bimbingan
                     WHERE status NOT IN ('ditolak', 'dibatalkan')
                     GROUP BY jadwal_bimbingan_id
               ) p ON p.jadwal_bimbingan_id = j.id
              WHERE j.dosen_id = :dosen_id
                AND j.tanggal BETWEEN :tanggal_mulai AND :tanggal_selesai
                AND j.status <> 'dibatalkan'"
        );
        $stmt->execute([
            ':dosen_id' => (int) $dosenId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_slot' => (int) $summary['total_slot'],
            'slot_tersedia' => (int) $summary['slot_tersedia'],
            'total_pemesanan' => (int) $summary['total_pemesanan'],
        ];
    }

    public function getSlotsByRange($dosenId, $tanggalMulai, $tanggalSelesai)
    {
        return $this->fetchSlots(
            $dosenId,
            'j.tanggal BETWEEN :tanggal_mulai AND :tanggal_selesai',
            [
                ':tanggal_mulai' => $tanggalMulai,
                ':tanggal_selesai' => $tanggalSelesai,
            ]
        );
    }

    public function getUpcomingSlots($dosenId, $tanggalMulai, $limit = 5)
    {
        $slots = $this->fetchSlots(
            $dosenId,
            'j.tanggal >= :tanggal_mulai',
            [':tanggal_mulai' => $tanggalMulai],
            null,
            true
        );

        return array_slice($slots, 0, max(0, (int) $limit));
    }

    public function getBookedSlotsByStage($dosenId, $tahap, $tanggalMulai, $tanggalSelesai)
    {
        if (!in_array($tahap, ['proposal', 'skripsi'], true)) {
            throw new InvalidArgumentException('Tahap bimbingan tidak valid.');
        }

        return $this->fetchSlots(
            $dosenId,
            'j.tanggal BETWEEN :tanggal_mulai AND :tanggal_selesai',
            [
                ':tanggal_mulai' => $tanggalMulai,
                ':tanggal_selesai' => $tanggalSelesai,
            ],
            $tahap,
            true
        );
    }

    public function getUpcomingBookedSlotsByStage($dosenId, $tahap, $tanggalMulai, $limit = 5)
    {
        if (!in_array($tahap, ['proposal', 'skripsi'], true)) {
            throw new InvalidArgumentException('Tahap bimbingan tidak valid.');
        }

        $slots = $this->fetchSlots(
            $dosenId,
            'j.tanggal >= :tanggal_mulai',
            [':tanggal_mulai' => $tanggalMulai],
            $tahap,
            true
        );

        return array_slice($slots, 0, max(0, (int) $limit));
    }

    public function createSlots($dosenId, array $slots)
    {
        $insert = $this->db->prepare(
            "INSERT INTO jadwal_bimbingan
                (dosen_id, tanggal, jam_mulai, jam_selesai, tempat, kuota_bimbingan, status)
             VALUES
                (:dosen_id, :tanggal, :jam_mulai, :jam_selesai, :tempat, :kuota, 'tersedia')"
        );

        $this->db->beginTransaction();
        try {
            $ids = [];
            foreach ($slots as $slot) {
                $insert->execute([
                    ':dosen_id' => (int) $dosenId,
                    ':tanggal' => $slot['tanggal'],
                    ':jam_mulai' => $slot['jam_mulai'],
                    ':jam_selesai' => $slot['jam_selesai'],
                    ':tempat' => $slot['tempat'],
                    ':kuota' => (int) $slot['kuota_bimbingan'],
                ]);
                $ids[] = (int) $this->db->lastInsertId();
            }

            $this->db->commit();
            return $ids;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function fetchSlots($dosenId, $dateCondition, array $dateParams, $tahap = null, $excludeCancelled = false)
    {
        $bookingJoin = 'LEFT JOIN bimbingan b ON b.jadwal_bimbingan_id = j.id';
        if ($tahap !== null) {
            $bookingJoin .= " AND b.tahap = :tahap
                              AND b.status NOT IN ('ditolak', 'dibatalkan')";
        }

        $sql = "SELECT j.id AS jadwal_id,
                       j.tanggal,
                       TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam_mulai,
                       TIME_FORMAT(j.jam_selesai, '%H:%i') AS jam_selesai,
                       j.tempat,
                       j.kuota_bimbingan,
                       j.status AS status_jadwal,
                       b.id AS bimbingan_id,
                       b.tahap,
                       b.status AS status_bimbingan,
                       m.id AS mahasiswa_id,
                       m.nama AS nama_mahasiswa,
                       m.nim,
                       COALESCE(a.email, '') AS email,
                       COALESCE(dp.nomor_telepon, '') AS telepon,
                       prodi.nama AS program_studi,
                       kelas.nama AS nama_kelas
                  FROM jadwal_bimbingan j
                  {$bookingJoin}
                  LEFT JOIN mahasiswa m ON m.id = b.mahasiswa_id
                  LEFT JOIN akun a ON a.id = m.akun_id
                  LEFT JOIN data_pribadi_mahasiswa dp ON dp.mahasiswa_id = m.id
                  LEFT JOIN program_studi prodi ON prodi.id = m.program_studi_id
                  LEFT JOIN kelas ON kelas.id = m.kelas_id
                 WHERE j.dosen_id = :dosen_id
                   AND {$dateCondition}";
        if ($tahap !== null) {
            $sql .= ' AND b.id IS NOT NULL';
        }
        if ($excludeCancelled) {
            $sql .= " AND j.status <> 'dibatalkan'";
        }
        $sql .= ' ORDER BY j.tanggal, j.jam_mulai, j.id, m.nama';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':dosen_id', (int) $dosenId, PDO::PARAM_INT);
        foreach ($dateParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        if ($tahap !== null) {
            $stmt->bindValue(':tahap', $tahap);
        }
        $stmt->execute();

        $slots = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $slotId = (int) $row['jadwal_id'];
            if (!isset($slots[$slotId])) {
                $slots[$slotId] = [
                    'id' => $slotId,
                    'tanggal' => $row['tanggal'],
                    'jam_mulai' => $row['jam_mulai'],
                    'jam_selesai' => $row['jam_selesai'],
                    'tempat' => $row['tempat'] ?? '',
                    'kuota' => (int) $row['kuota_bimbingan'],
                    'status' => $row['status_jadwal'],
                    'pemesanan' => [],
                ];
            }

            if ($row['bimbingan_id'] !== null) {
                $bookingId = (int) $row['bimbingan_id'];
                $slots[$slotId]['pemesanan'][$bookingId] = [
                    'id' => $bookingId,
                    'mahasiswa_id' => (int) $row['mahasiswa_id'],
                    'nama' => $row['nama_mahasiswa'],
                    'nim' => $row['nim'],
                    'email' => $row['email'],
                    'telepon' => $row['telepon'],
                    'program_studi' => $row['program_studi'],
                    'kelas' => $row['nama_kelas'] ?? '',
                    'tahap' => $row['tahap'],
                    'tahap_label' => $this->stageLabel($row['tahap']),
                    'status' => $row['status_bimbingan'],
                    'status_label' => $this->statusLabel($row['status_bimbingan']),
                ];
            }
        }

        foreach ($slots as &$slot) {
            $slot['pemesanan'] = array_values($slot['pemesanan']);
            $slot['jumlah_terisi'] = count(array_filter(
                $slot['pemesanan'],
                fn($booking) => !in_array($booking['status'], ['ditolak', 'dibatalkan'], true)
            ));
            $slot['jumlah_proposal'] = count(array_filter(
                $slot['pemesanan'],
                fn($booking) => $booking['tahap'] === 'proposal'
                    && !in_array($booking['status'], ['ditolak', 'dibatalkan'], true)
            ));
            $slot['jumlah_skripsi'] = count(array_filter(
                $slot['pemesanan'],
                fn($booking) => $booking['tahap'] === 'skripsi'
                    && !in_array($booking['status'], ['ditolak', 'dibatalkan'], true)
            ));
            $slot['sisa_kuota'] = max(0, $slot['kuota'] - $slot['jumlah_terisi']);
            $slot['status_label'] = $this->slotStatusLabel($slot['status'], $slot['sisa_kuota']);
            $slot['status_class'] = $slot['status'] === 'dibatalkan'
                ? 'dibatalkan'
                : ($slot['sisa_kuota'] === 0 ? 'penuh' : 'tersedia');
        }
        unset($slot);

        return array_values($slots);
    }

    private function stageLabel($tahap)
    {
        return $tahap === 'proposal' ? 'Bimbingan Proposal' : 'Bimbingan Skripsi';
    }

    private function statusLabel($status)
    {
        $labels = [
            'menunggu' => 'Terjadwal',
            'dijadwalkan' => 'Dijadwalkan',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
        ];
        $status = strtolower((string) $status);

        return $labels[$status] ?? ucwords(str_replace('_', ' ', $status));
    }

    private function slotStatusLabel($status, $sisaKuota)
    {
        if ($status === 'dibatalkan') {
            return 'Dibatalkan';
        }
        if ($status === 'tersedia' && $sisaKuota === 0) {
            return 'Kuota Penuh';
        }

        return ucwords(str_replace('_', ' ', (string) $status));
    }
}
