<?php

require_once __DIR__ . '/../config/database.php';

class DasborModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    // =========================================================================
    // UMUM: PERIODE AKADEMIK & JADWAL KEGIATAN
    // =========================================================================

    public function getActivePeriode()
    {
        $stmt = $this->db->query(
            "SELECT id, tahun_ajaran, semester, tanggal_mulai, tanggal_selesai, status
               FROM periode_akademik
              WHERE status = 'aktif'
              ORDER BY tanggal_mulai DESC, id DESC
              LIMIT 1"
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row !== false) {
            return $row;
        }

        $fallback = $this->db->query(
            "SELECT id, tahun_ajaran, semester, tanggal_mulai, tanggal_selesai, status
               FROM periode_akademik
              ORDER BY tanggal_mulai DESC, id DESC
              LIMIT 1"
        );
        $row = $fallback->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function getCurrentKegiatan()
    {
        $stmt = $this->db->query(
            "SELECT id, nama, deskripsi, jenis_kegiatan, tanggal_mulai, tanggal_selesai, status
               FROM jadwal_kegiatan
              WHERE status = 'aktif'
              ORDER BY (CURDATE() BETWEEN DATE(tanggal_mulai) AND DATE(tanggal_selesai)) DESC,
                       (DATE(tanggal_mulai) >= CURDATE()) DESC,
                       tanggal_mulai ASC,
                       id ASC
              LIMIT 1"
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function getActiveKegiatanList($limit = 5)
    {
        $stmt = $this->db->prepare(
            "SELECT id, nama, deskripsi, jenis_kegiatan, tanggal_mulai, tanggal_selesai, status
               FROM jadwal_kegiatan
              WHERE status = 'aktif'
              ORDER BY tanggal_mulai ASC, id ASC
              LIMIT :limit"
        );
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================================================
    // MAHASISWA
    // =========================================================================

    public function getMahasiswaIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare(
            "SELECT id
               FROM mahasiswa
              WHERE akun_id = :akun_id
              LIMIT 1"
        );
        $stmt->execute([':akun_id' => (int) $akunId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function getMahasiswaDashboardProfile($mahasiswaId)
    {
        $stmt = $this->db->prepare(
            "SELECT m.id,
                    m.nim,
                    m.nama,
                    m.angkatan,
                    m.status_mahasiswa,
                    ps.nama AS prodi_nama,
                    ps.kode AS prodi_kode,
                    ps.jenjang AS prodi_jenjang,
                    COALESCE(k.nama, '') AS kelas_nama,
                    COALESCE(NULLIF(pb.judul, ''), NULLIF(pb.sub_judul, ''), t.nama, '') AS judul_skripsi,
                    ak.kelompok_id
               FROM mahasiswa m
               JOIN program_studi ps ON ps.id = m.program_studi_id
               LEFT JOIN kelas k ON k.id = m.kelas_id
               LEFT JOIN anggota_kelompok ak
                 ON ak.mahasiswa_id = m.id
                AND ak.status_konfirmasi = 'disetujui'
               LEFT JOIN pembahasan pb ON pb.id = (
                    SELECT pb2.id
                      FROM pembahasan pb2
                     WHERE pb2.mahasiswa_id = m.id
                     ORDER BY pb2.updated_at DESC, pb2.id DESC
                     LIMIT 1
               )
               LEFT JOIN topik t ON t.id = pb.topik_id
              WHERE m.id = :mahasiswa_id
              ORDER BY ak.kelompok_id DESC
              LIMIT 1"
        );
        $stmt->execute([':mahasiswa_id' => (int) $mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function getMahasiswaProposalStatus($mahasiswaId)
    {
        $mahasiswaId = (int) $mahasiswaId;

        $stmtLulus = $this->db->prepare(
            "SELECT 1
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
              WHERE ps.mahasiswa_id = :mahasiswa_id
                AND s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                AND s.status <> 'dibatalkan'
                AND (
                    (
                        ps.hasil = 'lulus'
                        AND NOT EXISTS (
                            SELECT 1
                              FROM revisi rv_p
                             WHERE rv_p.peserta_sidang_id = ps.id
                               AND TRIM(COALESCE(rv_p.catatan, '')) <> ''
                               AND rv_p.status <> 'diterima'
                        )
                    )
                    OR (
                        ps.hasil = 'lulus_revisi'
                        AND EXISTS (
                            SELECT 1
                              FROM revisi rv_ok
                             WHERE rv_ok.peserta_sidang_id = ps.id
                               AND TRIM(COALESCE(rv_ok.catatan, '')) <> ''
                               AND rv_ok.status = 'diterima'
                        )
                        AND NOT EXISTS (
                            SELECT 1
                              FROM revisi rv_p2
                             WHERE rv_p2.peserta_sidang_id = ps.id
                               AND TRIM(COALESCE(rv_p2.catatan, '')) <> ''
                               AND rv_p2.status <> 'diterima'
                        )
                    )
                )
              LIMIT 1"
        );
        $stmtLulus->execute([':mahasiswa_id' => $mahasiswaId]);
        if ($stmtLulus->fetchColumn() !== false) {
            return [
                'eligible_skripsi'    => true,
                'in_seminar_proposal' => false,
                'status_proposal'     => 'lulus',
                'block_reason'        => null,
            ];
        }

        $stmtRevisi = $this->db->prepare(
            "SELECT 1
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
              WHERE ps.mahasiswa_id = :mahasiswa_id
                AND s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                AND s.status <> 'dibatalkan'
                AND (
                    ps.hasil = 'lulus_revisi'
                    OR EXISTS (
                        SELECT 1
                          FROM revisi rv_p
                         WHERE rv_p.peserta_sidang_id = ps.id
                           AND TRIM(COALESCE(rv_p.catatan, '')) <> ''
                           AND rv_p.status <> 'diterima'
                    )
                )
              LIMIT 1"
        );
        $stmtRevisi->execute([':mahasiswa_id' => $mahasiswaId]);
        if ($stmtRevisi->fetchColumn() !== false) {
            return [
                'eligible_skripsi'    => false,
                'in_seminar_proposal' => true,
                'status_proposal'     => 'lulus_revisi',
                'block_reason'        => 'Pengajuan bimbingan skripsi belum dapat digunakan karena revisi Seminar Proposal Anda masih berjalan dan belum dinyatakan selesai.',
            ];
        }

        $stmtInSempro = $this->db->prepare(
            "SELECT (
                        EXISTS (
                            SELECT 1
                              FROM peserta_sidang ps
                              JOIN sidang s ON s.id = ps.sidang_id
                             WHERE ps.mahasiswa_id = :mhs_id_1
                               AND s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                               AND s.status <> 'dibatalkan'
                               AND s.waktu_finalisasi IS NULL
                               AND ps.hasil IS NULL
                        )
                        OR EXISTS (
                            SELECT 1
                              FROM pendaftaran_sidang pds
                             WHERE pds.mahasiswa_id = :mhs_id_2
                               AND pds.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                               AND pds.status IN ('diajukan', 'dijadwalkan', 'diterima')
                               AND NOT EXISTS (
                                   SELECT 1
                                     FROM sidang s
                                     JOIN peserta_sidang ps ON ps.sidang_id = s.id
                                    WHERE s.pendaftaran_sidang_id = pds.id
                                      AND ps.mahasiswa_id = :mhs_id_3
                                      AND (
                                          s.status = 'dibatalkan'
                                          OR ps.hasil = 'tidak_lulus'
                                          OR (s.waktu_finalisasi IS NOT NULL AND ps.hasil IS NULL)
                                      )
                               )
                        )
                    ) AS in_seminar_proposal"
        );
        $stmtInSempro->execute([
            ':mhs_id_1' => $mahasiswaId,
            ':mhs_id_2' => $mahasiswaId,
            ':mhs_id_3' => $mahasiswaId,
        ]);
        $inSeminarProposal = ((int) $stmtInSempro->fetchColumn() === 1);

        return [
            'eligible_skripsi'    => false,
            'in_seminar_proposal' => $inSeminarProposal,
            'status_proposal'     => $inSeminarProposal ? 'proses_sempro' : 'belum_lulus',
            'block_reason'        => $inSeminarProposal
                ? 'Pengajuan bimbingan skripsi baru dapat digunakan setelah Anda menyelesaikan Seminar Proposal dan dinyatakan lulus beserta revisinya.'
                : null,
        ];
    }

    public function getMahasiswaStageSummary($mahasiswaId)
    {
        // Tentukan tahap aktif mahasiswa: 'skripsi' hanya jika sudah lulus sempro beserta revisinya
        $proposalStatus = $this->getMahasiswaProposalStatus($mahasiswaId);
        $tahap = $proposalStatus['eligible_skripsi'] ? 'skripsi' : 'proposal';

        // Ambil syarat minimal bimbingan dari aturan_tahap
        $stmtMin = $this->db->prepare(
            "SELECT minimal_bimbingan
               FROM aturan_tahap
              WHERE tahap = :tahap
              LIMIT 1"
        );
        $stmtMin->execute([':tahap' => $tahap]);
        $minimal = $stmtMin->fetchColumn();
        $syaratMinimal = $minimal !== false ? (int) $minimal : ($tahap === 'skripsi' ? 10 : 3);

        // Hitung bimbingan selesai pada tahap aktif (sesuai rule: hanya status 'selesai' yang dihitung)
        $stmtBimbingan = $this->db->prepare(
            "SELECT COUNT(*)
               FROM bimbingan
              WHERE mahasiswa_id = :mahasiswa_id
                AND tahap = :tahap
                AND status = 'selesai'"
        );
        $stmtBimbingan->execute([
            ':mahasiswa_id' => (int) $mahasiswaId,
            ':tahap'        => $tahap,
        ]);
        $progresSesi = (int) $stmtBimbingan->fetchColumn();

        // Hitung logbook keseluruhan pada tahap aktif (disetujui vs total/target)
        $stmtLog = $this->db->prepare(
            "SELECT COUNT(l.id) AS total_log,
                    COALESCE(SUM(CASE WHEN l.status = 'disetujui' THEN 1 ELSE 0 END), 0) AS disetujui_log
               FROM logbook_mahasiswa l
               JOIN bimbingan b ON b.id = l.bimbingan_id
              WHERE b.mahasiswa_id = :mahasiswa_id
                AND b.tahap = :tahap"
        );
        $stmtLog->execute([
            ':mahasiswa_id' => (int) $mahasiswaId,
            ':tahap'        => $tahap,
        ]);
        $logRow = $stmtLog->fetch(PDO::FETCH_ASSOC);

        $logbookDisetujui = $logRow ? (int) $logRow['disetujui_log'] : 0;
        $logbookTotal = $logRow ? (int) $logRow['total_log'] : 0;

        return [
            'tahap'                 => $tahap,
            'eligible_skripsi'      => $proposalStatus['eligible_skripsi'],
            'in_seminar_proposal'   => $proposalStatus['in_seminar_proposal'],
            'proposal_block_reason' => $proposalStatus['block_reason'],
            'syarat_minimal'        => $syaratMinimal,
            'progres_sesi'          => $progresSesi,
            'logbook_selesai'       => $logbookDisetujui,
            'logbook_target'        => max($syaratMinimal, $logbookTotal),
        ];
    }

    public function getUpcomingBimbinganForMahasiswa($mahasiswaId)
    {
        $stmt = $this->db->prepare(
            "SELECT b.id,
                    b.tahap,
                    b.status,
                    j.tanggal,
                    TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(j.jam_selesai, '%H:%i') AS jam_selesai,
                    j.tempat,
                    d.nama AS nama_dosen
               FROM bimbingan b
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
               JOIN dosen d ON d.id = j.dosen_id
              WHERE b.mahasiswa_id = :mahasiswa_id
                AND b.status NOT IN ('ditolak', 'dibatalkan', 'selesai')
                AND (j.tanggal > CURDATE() OR (j.tanggal = CURDATE() AND j.jam_selesai >= CURTIME()))
              ORDER BY j.tanggal ASC, j.jam_mulai ASC
              LIMIT 1"
        );
        $stmt->execute([':mahasiswa_id' => (int) $mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function getCalendarEventsForMahasiswa($mahasiswaId)
    {
        $events = [];

        // 1. Jadwal kegiatan akademik aktif
        $stmtKeg = $this->db->query(
            "SELECT nama,
                    jenis_kegiatan,
                    DATE(tanggal_mulai) AS tgl_mulai,
                    DATE(tanggal_selesai) AS tgl_selesai
               FROM jadwal_kegiatan
              WHERE status = 'aktif'
              ORDER BY tanggal_mulai ASC"
        );
        foreach ($stmtKeg->fetchAll(PDO::FETCH_ASSOC) as $keg) {
            $jenis = strtolower((string) ($keg['jenis_kegiatan'] ?? ''));
            $namaLower = strtolower((string) ($keg['nama'] ?? ''));
            $type = 'deadline';
            if (strpos($jenis, 'proposal') !== false || strpos($jenis, 'sempro') !== false || strpos($namaLower, 'sempro') !== false || strpos($namaLower, 'proposal') !== false) {
                $type = 'sempro';
            } elseif (strpos($jenis, 'sidang') !== false || strpos($jenis, 'skripsi') !== false || strpos($namaLower, 'sidang') !== false) {
                $type = 'sidang';
            }

            if (!empty($keg['tgl_mulai'])) {
                $events[] = [
                    'date'  => $keg['tgl_mulai'],
                    'type'  => $type,
                    'label' => $keg['nama'],
                ];
            }
            if (!empty($keg['tgl_selesai']) && $keg['tgl_selesai'] !== $keg['tgl_mulai']) {
                $events[] = [
                    'date'  => $keg['tgl_selesai'],
                    'type'  => 'deadline',
                    'label' => 'Batas Akhir: ' . $keg['nama'],
                ];
            }
        }

        // 2. Jadwal bimbingan mahasiswa (non-ditolak/dibatalkan)
        $stmtBim = $this->db->prepare(
            "SELECT DISTINCT j.tanggal, b.tahap
               FROM bimbingan b
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
              WHERE b.mahasiswa_id = :mahasiswa_id
                AND b.status NOT IN ('ditolak', 'dibatalkan')
              ORDER BY j.tanggal ASC"
        );
        $stmtBim->execute([':mahasiswa_id' => (int) $mahasiswaId]);
        foreach ($stmtBim->fetchAll(PDO::FETCH_ASSOC) as $bim) {
            $events[] = [
                'date'  => $bim['tanggal'],
                'type'  => 'selected',
                'label' => 'Jadwal Bimbingan (' . ucfirst($bim['tahap']) . ')',
            ];
        }

        // 3. Jadwal sidang mahasiswa (proposal / skripsi)
        $stmtSid = $this->db->prepare(
            "SELECT s.tanggal, s.jenis_sidang, s.lokasi
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
              WHERE ps.mahasiswa_id = :mahasiswa_id
                AND s.status <> 'dibatalkan'
              ORDER BY s.tanggal ASC"
        );
        $stmtSid->execute([':mahasiswa_id' => (int) $mahasiswaId]);
        foreach ($stmtSid->fetchAll(PDO::FETCH_ASSOC) as $sid) {
            $isProposal = strtolower((string) $sid['jenis_sidang']) === 'proposal';
            $events[] = [
                'date'  => $sid['tanggal'],
                'type'  => $isProposal ? 'sempro' : 'sidang',
                'label' => ($isProposal ? 'Seminar Proposal' : 'Sidang Skripsi') . ($sid['lokasi'] ? ' (' . $sid['lokasi'] . ')' : ''),
            ];
        }

        return $events;
    }

    // =========================================================================
    // DOSEN PEMBIMBING
    // =========================================================================

    public function getDosenByAkunId($akunId)
    {
        $stmt = $this->db->prepare(
            "SELECT id, nip, nama
               FROM dosen
              WHERE akun_id = :akun_id
              LIMIT 1"
        );
        $stmt->execute([':akun_id' => (int) $akunId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function getDosenDashboardStats($dosenId)
    {
        $dosenId = (int) $dosenId;

        // 1. Total mahasiswa bimbingan aktif
        $stmtMhs = $this->db->prepare(
            "SELECT COUNT(DISTINCT m.id)
               FROM dosen_pembimbing_kelompok dpk
               JOIN anggota_kelompok ak
                 ON ak.kelompok_id = dpk.kelompok_id
                AND ak.status_konfirmasi = 'disetujui'
               JOIN mahasiswa m ON m.id = ak.mahasiswa_id
              WHERE dpk.dosen_id = :dosen_id
                AND dpk.status = 'aktif'
                AND m.status_mahasiswa = 'aktif'"
        );
        $stmtMhs->execute([':dosen_id' => $dosenId]);
        $totalBimbingan = (int) $stmtMhs->fetchColumn();

        // 2. Jumlah mahasiswa bimbingan yang lulus sidang skripsi (final)
        $stmtLulus = $this->db->prepare(
            "SELECT COUNT(DISTINCT ps.mahasiswa_id)
               FROM dosen_pembimbing_kelompok dpk
               JOIN anggota_kelompok ak
                 ON ak.kelompok_id = dpk.kelompok_id
                AND ak.status_konfirmasi = 'disetujui'
               JOIN peserta_sidang ps ON ps.mahasiswa_id = ak.mahasiswa_id
               JOIN sidang s ON s.id = ps.sidang_id
              WHERE dpk.dosen_id = :dosen_id
                AND dpk.status = 'aktif'
                AND s.jenis_sidang = 'skripsi'
                AND s.waktu_finalisasi IS NOT NULL
                AND ps.hasil IN ('lulus', 'lulus_revisi')"
        );
        $stmtLulus->execute([':dosen_id' => $dosenId]);
        $lulusSkripsi = (int) $stmtLulus->fetchColumn();

        // 3. Jumlah logbook menunggu persetujuan & jumlah mahasiswa unik yang menunggu
        $stmtLog = $this->db->prepare(
            "SELECT COUNT(l.id) AS total_log,
                    COUNT(DISTINCT b.mahasiswa_id) AS total_mhs
               FROM logbook_mahasiswa l
               JOIN bimbingan b ON b.id = l.bimbingan_id
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
               JOIN anggota_kelompok ak
                 ON ak.mahasiswa_id = b.mahasiswa_id
                AND ak.status_konfirmasi = 'disetujui'
               JOIN dosen_pembimbing_kelompok dpk
                 ON dpk.kelompok_id = ak.kelompok_id
                AND dpk.dosen_id = j.dosen_id
                AND dpk.status = 'aktif'
              WHERE j.dosen_id = :dosen_id
                AND l.status = 'menunggu'"
        );
        $stmtLog->execute([':dosen_id' => $dosenId]);
        $logRow = $stmtLog->fetch(PDO::FETCH_ASSOC);
        $menungguLog = $logRow ? (int) $logRow['total_log'] : 0;
        $menungguLogMhs = $logRow ? (int) $logRow['total_mhs'] : 0;

        // 4. Jadwal bimbingan minggu ini (sesi jadwal yang dibuat dosen pada minggu berjalan)
        $stmtJadwal = $this->db->prepare(
            "SELECT COUNT(*)
               FROM jadwal_bimbingan
              WHERE dosen_id = :dosen_id
                AND status <> 'dibatalkan'
                AND YEARWEEK(tanggal, 1) = YEARWEEK(CURDATE(), 1)"
        );
        $stmtJadwal->execute([':dosen_id' => $dosenId]);
        $jadwalMingguIni = (int) $stmtJadwal->fetchColumn();

        return [
            'mahasiswa_bimbingan' => $totalBimbingan,
            'lulus_skripsi'       => $lulusSkripsi,
            'menunggu_log'        => $menungguLog,
            'menunggu_log_mhs'    => $menungguLogMhs,
            'jadwal_minggu_ini'   => $jadwalMingguIni . ' Sesi',
        ];
    }

    public function getDosenProgressStats($dosenId, $totalMahasiswa)
    {
        $dosenId = (int) $dosenId;
        $total = max(0, (int) $totalMahasiswa);

        // 1. Pengajuan Topik (memiliki pembahasan atau pendaftaran diterima)
        $stmtTopik = $this->db->prepare(
            "SELECT COUNT(DISTINCT m.id)
               FROM dosen_pembimbing_kelompok dpk
               JOIN anggota_kelompok ak
                 ON ak.kelompok_id = dpk.kelompok_id
                AND ak.status_konfirmasi = 'disetujui'
               JOIN mahasiswa m ON m.id = ak.mahasiswa_id
              WHERE dpk.dosen_id = :dosen_id
                AND dpk.status = 'aktif'
                AND m.status_mahasiswa = 'aktif'
                AND (
                    EXISTS (SELECT 1 FROM pembahasan pb WHERE pb.mahasiswa_id = m.id)
                    OR EXISTS (SELECT 1 FROM pendaftaran p WHERE p.kelompok_id = dpk.kelompok_id AND p.status = 'diterima')
                )"
        );
        $stmtTopik->execute([':dosen_id' => $dosenId]);
        $countTopik = (int) $stmtTopik->fetchColumn();

        // 2. Seminar Proposal (lulus sempro)
        $stmtSempro = $this->db->prepare(
            "SELECT COUNT(DISTINCT m.id)
               FROM dosen_pembimbing_kelompok dpk
               JOIN anggota_kelompok ak
                 ON ak.kelompok_id = dpk.kelompok_id
                AND ak.status_konfirmasi = 'disetujui'
               JOIN mahasiswa m ON m.id = ak.mahasiswa_id
               JOIN peserta_sidang ps ON ps.mahasiswa_id = m.id
               JOIN sidang s ON s.id = ps.sidang_id
              WHERE dpk.dosen_id = :dosen_id
                AND dpk.status = 'aktif'
                AND m.status_mahasiswa = 'aktif'
                AND s.jenis_sidang = 'proposal'
                AND s.waktu_finalisasi IS NOT NULL
                AND ps.hasil IN ('lulus', 'lulus_revisi')"
        );
        $stmtSempro->execute([':dosen_id' => $dosenId]);
        $countSempro = (int) $stmtSempro->fetchColumn();

        // 3. Bimbingan dan Draf (aktif bimbingan skripsi)
        $stmtDraf = $this->db->prepare(
            "SELECT COUNT(DISTINCT m.id)
               FROM dosen_pembimbing_kelompok dpk
               JOIN anggota_kelompok ak
                 ON ak.kelompok_id = dpk.kelompok_id
                AND ak.status_konfirmasi = 'disetujui'
               JOIN mahasiswa m ON m.id = ak.mahasiswa_id
               JOIN bimbingan b ON b.mahasiswa_id = m.id
              WHERE dpk.dosen_id = :dosen_id
                AND dpk.status = 'aktif'
                AND m.status_mahasiswa = 'aktif'
                AND b.tahap = 'skripsi'
                AND b.status NOT IN ('ditolak', 'dibatalkan')"
        );
        $stmtDraf->execute([':dosen_id' => $dosenId]);
        $countDraf = (int) $stmtDraf->fetchColumn();

        // 4. Siap Sidang Skripsi (memenuhi syarat di v_kesiapan_sidang untuk tahap 'skripsi')
        $stmtSiap = $this->db->prepare(
            "SELECT COUNT(DISTINCT v.mahasiswa_id)
               FROM dosen_pembimbing_kelompok dpk
               JOIN v_kesiapan_sidang v
                 ON v.kelompok_id = dpk.kelompok_id
                AND v.tahap = 'skripsi'
                AND v.memenuhi_syarat = 1
               JOIN mahasiswa m ON m.id = v.mahasiswa_id
              WHERE dpk.dosen_id = :dosen_id
                AND dpk.status = 'aktif'
                AND m.status_mahasiswa = 'aktif'"
        );
        $stmtSiap->execute([':dosen_id' => $dosenId]);
        $countSiap = (int) $stmtSiap->fetchColumn();

        $pct = static fn(int $part): int => $total > 0 ? (int) round(($part / $total) * 100) : 0;

        return [
            [
                'title'       => 'Pengajuan Topik',
                'percentage'  => $pct($countTopik),
                'bar_color'   => '#00A6A6',
                'text_color'  => $pct($countTopik) >= 100 ? '#059669' : '#00A6A6',
                'description' => "{$countTopik} dari {$total} mahasiswa memiliki topik/pendaftaran",
            ],
            [
                'title'       => 'Seminar Proposal',
                'percentage'  => $pct($countSempro),
                'bar_color'   => '#00A6A6',
                'text_color'  => $pct($countSempro) >= 100 ? '#059669' : '#00A6A6',
                'description' => "{$countSempro} mahasiswa telah menyelesaikan sempro",
            ],
            [
                'title'       => 'Bimbingan dan Draf',
                'percentage'  => $pct($countDraf),
                'bar_color'   => '#00A6A6',
                'text_color'  => $pct($countDraf) >= 100 ? '#059669' : '#00A6A6',
                'description' => "{$countDraf} mahasiswa aktif bimbingan tahap skripsi",
            ],
            [
                'title'       => 'Siap Sidang Skripsi',
                'percentage'  => $pct($countSiap),
                'bar_color'   => '#00A6A6',
                'text_color'  => $pct($countSiap) >= 100 ? '#059669' : '#00A6A6',
                'description' => "{$countSiap} mahasiswa memenuhi syarat sidang skripsi",
            ],
        ];
    }

    public function getDosenSupervisedStudentsPage($dosenId, $limit = 5, $offset = 0)
    {
        $stmt = $this->db->prepare(
            "SELECT m.id,
                    m.id AS mahasiswa_id,
                    m.nama,
                    m.nim,
                    ps.kode AS kode_prodi,
                    COALESCE(k.nama, '') AS kelas,
                    COALESCE(bg.has_skripsi, 0) AS has_skripsi,
                    COALESCE(bg.total_selesai, 0) AS total_selesai
               FROM (
                    SELECT ak.mahasiswa_id, MAX(dpk.id) AS penugasan_id
                      FROM dosen_pembimbing_kelompok dpk
                      JOIN anggota_kelompok ak
                        ON ak.kelompok_id = dpk.kelompok_id
                       AND ak.status_konfirmasi = 'disetujui'
                     WHERE dpk.dosen_id = :dosen_id
                       AND dpk.status = 'aktif'
                     GROUP BY ak.mahasiswa_id
               ) penugasan
               JOIN mahasiswa m ON m.id = penugasan.mahasiswa_id
               JOIN program_studi ps ON ps.id = m.program_studi_id
               LEFT JOIN kelas k ON k.id = m.kelas_id
               LEFT JOIN (
                    SELECT mahasiswa_id,
                           MAX(tahap = 'skripsi') AS has_skripsi,
                           SUM(status = 'selesai') AS total_selesai
                      FROM bimbingan
                     GROUP BY mahasiswa_id
               ) bg ON bg.mahasiswa_id = m.id
              WHERE m.status_mahasiswa = 'aktif'
              ORDER BY m.nama ASC, m.id ASC
              LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':dosen_id', (int) $dosenId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['prodi_kelas'] = trim($row['kode_prodi'] . ' - ' . $row['kelas'], ' -');
            $row['total_bimbingan'] = ((int) $row['total_selesai']) . ' Terlaksana';
            $row['tahap'] = ((int) $row['has_skripsi'] === 1) ? 'skripsi' : 'proposal';
        }
        unset($row);

        return $rows;
    }

    // =========================================================================
    // DOSEN PENGUJI
    // =========================================================================

    /**
     * Ambil statistik utama dashboard dosen penguji.
     * Mengembalikan total_diuji, sempro_count, skripsi_count,
     * perlu_penilaian, jadwal_minggu_ini, sempro_minggu, skripsi_minggu.
     */
    public function getDosenPengujiStats($dosenId)
    {
        $dosenId = (int) $dosenId;

        // 1. Total mahasiswa yang pernah diuji (distinct per jenis sidang)
        $stmtTotal = $this->db->prepare(
            "SELECT
                COUNT(DISTINCT CASE WHEN s.jenis_sidang = 'proposal' THEN ps.mahasiswa_id END) AS sempro_count,
                COUNT(DISTINCT CASE WHEN s.jenis_sidang = 'skripsi'  THEN ps.mahasiswa_id END) AS skripsi_count,
                COUNT(DISTINCT ps.mahasiswa_id)                                                 AS total_diuji
               FROM penguji_sidang pj
               JOIN sidang s          ON s.id  = pj.sidang_id
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
              WHERE pj.dosen_id = :dosen_id
                AND s.status <> 'dibatalkan'"
        );
        $stmtTotal->execute([':dosen_id' => $dosenId]);
        $totRow = $stmtTotal->fetch(PDO::FETCH_ASSOC);
        $totalDiuji   = $totRow ? (int) $totRow['total_diuji']   : 0;
        $semproCount  = $totRow ? (int) $totRow['sempro_count']  : 0;
        $skripsiCount = $totRow ? (int) $totRow['skripsi_count'] : 0;

        // 2. Perlu penilaian/revisi:
        //    (a) penguji belum input penilaian SAMA SEKALI untuk peserta, ATAU
        //    (b) peserta punya hasil 'lulus_revisi' dan sidang sudah difinalisasi (revisi masih berjalan)
        $stmtPerlu = $this->db->prepare(
            "SELECT COUNT(DISTINCT ps.mahasiswa_id)
               FROM penguji_sidang pj
               JOIN sidang s          ON s.id  = pj.sidang_id
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
              WHERE pj.dosen_id = :dosen_id
                AND s.status <> 'dibatalkan'
                AND (
                    -- belum input nilai sama sekali
                    NOT EXISTS (
                        SELECT 1
                          FROM penilaian_sidang pn
                         WHERE pn.penguji_sidang_id = pj.id
                           AND pn.peserta_sidang_id = ps.id
                    )
                    OR
                    -- hasil lulus revisi dan sidang sudah final (revisi sedang berjalan)
                    (ps.hasil = 'lulus_revisi' AND s.waktu_finalisasi IS NOT NULL)
                )"
        );
        $stmtPerlu->execute([':dosen_id' => $dosenId]);
        $perluPenilaian = (int) $stmtPerlu->fetchColumn();

        // 3. Jadwal sidang minggu ini sebagai penguji (dipecah per jenis)
        $stmtJadwal = $this->db->prepare(
            "SELECT
                COUNT(DISTINCT CASE WHEN s.jenis_sidang = 'proposal' THEN s.id END) AS sempro_minggu,
                COUNT(DISTINCT CASE WHEN s.jenis_sidang = 'skripsi'  THEN s.id END) AS skripsi_minggu,
                COUNT(DISTINCT s.id)                                                 AS total_minggu
               FROM penguji_sidang pj
               JOIN sidang s ON s.id = pj.sidang_id
              WHERE pj.dosen_id = :dosen_id
                AND s.status <> 'dibatalkan'
                AND YEARWEEK(s.tanggal, 1) = YEARWEEK(CURDATE(), 1)"
        );
        $stmtJadwal->execute([':dosen_id' => $dosenId]);
        $jadRow       = $stmtJadwal->fetch(PDO::FETCH_ASSOC);
        $totalMinggu  = $jadRow ? (int) $jadRow['total_minggu']  : 0;
        $semproMinggu = $jadRow ? (int) $jadRow['sempro_minggu'] : 0;
        $skripsiMinggu = $jadRow ? (int) $jadRow['skripsi_minggu'] : 0;

        return [
            'total_diuji'    => $totalDiuji,
            'sempro_count'   => $semproCount,
            'skripsi_count'  => $skripsiCount,
            'perlu_penilaian' => $perluPenilaian,
            'jadwal_minggu_ini' => $totalMinggu . ' Sesi',
            'sempro_minggu'  => $semproMinggu,
            'skripsi_minggu' => $skripsiMinggu,
        ];
    }

    /**
     * Hitung progress kelulusan mahasiswa untuk dosen penguji.
     *
     * Mapping status sesuai skema database pbl_sidang:
     *   Belum Dinilai    = peserta_sidang.hasil IS NULL atau sidang belum difinalisasi
     *   Menunggu Revisi  = peserta_sidang.hasil = 'lulus_revisi' + sidang sudah difinalisasi
     *   Revisi Perlu ACC = 0 (tabel pengajuan revisi belum tersedia di skema DB)
     *   Selesai & Lulus  = peserta_sidang.hasil = 'lulus' + sidang sudah difinalisasi
     */
    public function getDosenPengujiProgressStats($dosenId)
    {
        $dosenId = (int) $dosenId;

        $stmt = $this->db->prepare(
            "SELECT
                COUNT(DISTINCT CASE
                    WHEN ps.hasil IS NULL OR s.waktu_finalisasi IS NULL THEN ps.mahasiswa_id
                END) AS belum_dinilai,
                COUNT(DISTINCT CASE
                    WHEN ps.hasil = 'lulus_revisi'
                     AND s.waktu_finalisasi IS NOT NULL THEN ps.mahasiswa_id
                END) AS menunggu_revisi,
                COUNT(DISTINCT CASE
                    WHEN ps.hasil = 'lulus'
                     AND s.waktu_finalisasi IS NOT NULL THEN ps.mahasiswa_id
                END) AS selesai_lulus
               FROM penguji_sidang pj
               JOIN sidang s          ON s.id  = pj.sidang_id
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
              WHERE pj.dosen_id = :dosen_id
                AND s.status <> 'dibatalkan'"
        );
        $stmt->execute([':dosen_id' => $dosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $belumDinilai   = $row ? (int) $row['belum_dinilai']   : 0;
        $menungguRevisi = $row ? (int) $row['menunggu_revisi'] : 0;
        $revisiPerluAcc = 0;
        $selesaiLulus   = $row ? (int) $row['selesai_lulus']   : 0;

        $total = $belumDinilai + $menungguRevisi + $revisiPerluAcc + $selesaiLulus;
        $pct = static fn(int $part): int => $total > 0 ? (int) round(($part / $total) * 100) : 0;

        return [
            [
                'title'       => 'Belum Dinilai',
                'count'       => $belumDinilai,
                'percentage'  => $pct($belumDinilai),
                'bar_color'   => '#EF4444',
                'description' => "{$belumDinilai} Mahasiswa",
            ],
            [
                'title'       => 'Menunggu Revisi',
                'count'       => $menungguRevisi,
                'percentage'  => $pct($menungguRevisi),
                'bar_color'   => '#F59E0B',
                'description' => "{$menungguRevisi} Mahasiswa",
            ],
            [
                'title'       => 'Revisi Perlu ACC',
                'count'       => $revisiPerluAcc,
                'percentage'  => $pct($revisiPerluAcc),
                'bar_color'   => '#3B82F6',
                'description' => "{$revisiPerluAcc} Mahasiswa",
            ],
            [
                'title'       => 'Selesai & Lulus',
                'count'       => $selesaiLulus,
                'percentage'  => $pct($selesaiLulus),
                'bar_color'   => '#10B981',
                'description' => "{$selesaiLulus} Mahasiswa",
            ],
        ];
    }

    /**
     * Ambil daftar mahasiswa yang diuji oleh dosen penguji ini,
     * lengkap dengan info sidang dan status penilaian.
     */
    public function getSidangListForPenguji($dosenId, $limit = 5, $offset = 0)
    {
        $stmt = $this->db->prepare(
            "SELECT
                m.id              AS mahasiswa_id,
                m.nama            AS nama,
                m.nim             AS nim,
                p.kode            AS prodi_kode,
                COALESCE(k.nama, '') AS kelas,
                s.id              AS sidang_id,
                s.jenis_sidang,
                s.tanggal,
                TIME_FORMAT(s.jam_mulai,  '%H:%i') AS jam_mulai,
                TIME_FORMAT(s.jam_selesai,'%H:%i') AS jam_selesai,
                s.lokasi,
                s.status          AS status_sidang,
                s.waktu_finalisasi,
                ps.hasil,
                ps.nilai_akhir,
                ps.id             AS peserta_sidang_id,
                pj.id             AS penguji_sidang_id,
                (SELECT COUNT(*) FROM penilaian_sidang pn
                  WHERE pn.penguji_sidang_id = pj.id
                    AND pn.peserta_sidang_id = ps.id) AS sudah_dinilai
               FROM penguji_sidang pj
               JOIN sidang s          ON s.id  = pj.sidang_id
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
               JOIN mahasiswa m       ON m.id  = ps.mahasiswa_id
               JOIN kelompok kl       ON kl.id = s.kelompok_id
               JOIN program_studi p   ON p.id  = m.program_studi_id
               LEFT JOIN kelas k      ON k.id  = m.kelas_id
              WHERE pj.dosen_id = :dosen_id
                AND s.status <> 'dibatalkan'
              ORDER BY s.tanggal DESC, s.jam_mulai DESC, m.nama ASC
              LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':dosen_id', (int) $dosenId, PDO::PARAM_INT);
        $stmt->bindValue(':limit',    max(1, (int) $limit),   PDO::PARAM_INT);
        $stmt->bindValue(':offset',   max(0, (int) $offset),  PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['mahasiswa_id']       = (int) $row['mahasiswa_id'];
            $row['sidang_id']          = (int) $row['sidang_id'];
            $row['peserta_sidang_id']  = (int) $row['peserta_sidang_id'];
            $row['penguji_sidang_id']  = (int) $row['penguji_sidang_id'];
            $row['sudah_dinilai']      = (int) $row['sudah_dinilai'];
            $row['prodi_kelas']        = trim($row['prodi_kode'] . ' - ' . $row['kelas'], ' -');

            $isProposal = strtolower((string) $row['jenis_sidang']) === 'proposal';
            $nimQuery = '?q=' . urlencode((string) $row['nim']);

            // Tentukan label status dan rute aksi sesuai menu.php
            if ($row['sudah_dinilai'] === 0 || $row['waktu_finalisasi'] === null) {
                $row['status_label'] = 'Belum Dinilai';
                $row['status_class'] = 'warning';
                $row['aksi_label']   = 'Input Nilai';
                $row['aksi_route']   = ($isProposal ? 'dosen/penilaian-proposal' : 'dosen/penilaian-skripsi-penguji') . $nimQuery;
            } elseif ($row['hasil'] === 'lulus_revisi') {
                $row['status_label'] = 'Menunggu Revisi';
                $row['status_class'] = 'secondary';
                $row['aksi_label']   = 'Cek Revisi';
                $row['aksi_route']   = ($isProposal ? 'dosen/revisi-proposal-penguji' : 'dosen/revisi-skripsi-penguji') . $nimQuery;
            } elseif ($row['hasil'] === 'lulus') {
                $row['status_label'] = 'Selesai & Lulus';
                $row['status_class'] = 'success';
                $row['aksi_label']   = 'Lihat Berkas';
                $row['aksi_route']   = ($isProposal ? 'dosen/rekap-seminar-proposal' : 'dosen/rekap-sidang-skripsi') . $nimQuery;
            } else {
                $row['status_label'] = 'Tidak Lulus';
                $row['status_class'] = 'danger';
                $row['aksi_label']   = 'Lihat Berkas';
                $row['aksi_route']   = ($isProposal ? 'dosen/rekap-seminar-proposal' : 'dosen/rekap-sidang-skripsi') . $nimQuery;
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Hitung total mahasiswa yang diuji dosen ini (untuk pagination).
     */
    public function countSidangListForPenguji($dosenId)
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT ps.mahasiswa_id)
               FROM penguji_sidang pj
               JOIN sidang s          ON s.id  = pj.sidang_id
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
              WHERE pj.dosen_id = :dosen_id
                AND s.status <> 'dibatalkan'"
        );
        $stmt->execute([':dosen_id' => (int) $dosenId]);
        return (int) $stmt->fetchColumn();
    }

    // =========================================================================
    // KOMITE
    // =========================================================================

    public function getKomiteDashboardStats()
    {
        $totalDosenAktif = (int) $this->db->query(
            "SELECT COUNT(*) FROM dosen d JOIN akun a ON a.id = d.akun_id WHERE a.status = 'aktif'"
        )->fetchColumn();

        $totalMahasiswaAktif = (int) $this->db->query(
            "SELECT COUNT(*) FROM mahasiswa WHERE status_mahasiswa = 'aktif'"
        )->fetchColumn();

        $totalKelompok = (int) $this->db->query(
            "SELECT COUNT(*) FROM kelompok"
        )->fetchColumn();

        $pengajuanMenunggu = (int) $this->db->query(
            "SELECT COUNT(*) FROM pendaftaran_sidang WHERE status = 'diajukan'"
        )->fetchColumn();

        $sidangTerjadwal = (int) $this->db->query(
            "SELECT COUNT(*) FROM sidang WHERE status = 'terjadwal'"
        )->fetchColumn();

        return [
            'total_dosen_aktif'     => $totalDosenAktif,
            'total_mahasiswa_aktif' => $totalMahasiswaAktif,
            'total_kelompok'        => $totalKelompok,
            'pengajuan_menunggu'    => $pengajuanMenunggu,
            'sidang_terjadwal'      => $sidangTerjadwal,
        ];
    }

    public function getRecentSidangList($limit = 5)
    {
        $stmt = $this->db->prepare(
            "SELECT s.id,
                    s.jenis_sidang,
                    s.tanggal,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                    s.lokasi,
                    s.status,
                    k.nama_kelompok,
                    GROUP_CONCAT(m.nama ORDER BY m.nama SEPARATOR ', ') AS peserta,
                    GROUP_CONCAT(m.nim ORDER BY m.nama SEPARATOR ', ') AS nim
               FROM sidang s
               JOIN kelompok k ON k.id = s.kelompok_id
               LEFT JOIN peserta_sidang ps ON ps.sidang_id = s.id
               LEFT JOIN mahasiswa m ON m.id = ps.mahasiswa_id
              GROUP BY s.id, s.jenis_sidang, s.tanggal, s.jam_mulai, s.jam_selesai, s.lokasi, s.status, k.nama_kelompok
              ORDER BY (s.tanggal >= CURDATE()) DESC, s.tanggal ASC, s.jam_mulai ASC
              LIMIT :limit"
        );
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
