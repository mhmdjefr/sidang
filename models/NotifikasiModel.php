<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/AccessControl.php';

class NotifikasiModel
{
    private $db;
    private static $readTableEnsured = false;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Ambil daftar notifikasi terintegrasi untuk akun yang sedang login.
     *
     * @param int    $akunId
     * @param string $profile
     * @param int    $limit
     * @return array{items: array<int, array<string, mixed>>, unread_count: int, total_count: int}
     */
    public function getNotificationsForAccount($akunId, $profile, $limit = 25)
    {
        $akunId  = (int) $akunId;
        $profile = strtolower(trim((string) $profile));
        $limit   = max(1, min(50, (int) $limit));

        if ($akunId < 1) {
            return ['items' => [], 'unread_count' => 0, 'total_count' => 0];
        }

        $rawItems = [];

        if ($profile === 'mahasiswa') {
            $mahasiswaId = $this->getMahasiswaIdByAkunId($akunId);
            if ($mahasiswaId !== null) {
                $rawItems = array_merge($rawItems, $this->collectMahasiswaNotifications($mahasiswaId));
            }
        } elseif ($profile === 'dosen') {
            $dosenId = $this->getDosenIdByAkunId($akunId);
            if ($dosenId !== null) {
                $rawItems = array_merge($rawItems, $this->collectDosenNotifications($dosenId));
            }
            if ($this->hasAnyKomiteNotificationAccess($akunId, $profile)) {
                $rawItems = array_merge($rawItems, $this->collectKomiteNotifications());
            }
        } elseif (in_array($profile, ['komite', 'superadmin'], true)) {
            $rawItems = array_merge($rawItems, $this->collectKomiteNotifications());
        }

        // Filter sesuai izin akses modul akun agar setiap tautan notifikasi valid & tidak 403
        $filtered = [];
        $seenKeys = [];
        foreach ($rawItems as $item) {
            $key = (string) ($item['key'] ?? '');
            if ($key === '' || isset($seenKeys[$key])) {
                continue;
            }
            $module = $this->extractAccessModule($item['url'] ?? '');
            if ($module !== '' && !AccessControl::allows($akunId, $profile, $module, 'view')) {
                continue;
            }
            $seenKeys[$key] = true;
            $filtered[] = $item;
        }

        // Urutkan dari terbaru ke terlama
        usort($filtered, static function (array $a, array $b): int {
            $tsA = (int) ($a['timestamp'] ?? 0);
            $tsB = (int) ($b['timestamp'] ?? 0);
            if ($tsA === $tsB) {
                return strcmp((string) $b['key'], (string) $a['key']);
            }
            return $tsB <=> $tsA;
        });

        $filtered = array_slice($filtered, 0, $limit);
        $keys     = array_column($filtered, 'key');
        $readMap  = $this->getReadKeyMap($akunId, $keys);

        $unreadCount = 0;
        $items = [];
        foreach ($filtered as $item) {
            $isRead = isset($readMap[$item['key']]);
            if (!$isRead) {
                $unreadCount++;
            }

            $items[] = [
                'key'           => $item['key'],
                'category'      => $item['category'],
                'title'         => $item['title'],
                'message'       => $item['message'],
                'url'           => $item['url'],
                'tone'          => $item['tone'],
                'icon'          => $item['icon'],
                'time_label'    => $this->formatRelativeTime((int) $item['timestamp']),
                'time_full'     => $item['timestamp'] > 0 ? date('d M Y, H:i', (int) $item['timestamp']) : '',
                'is_read'       => $isRead,
            ];
        }

        return [
            'items'        => $items,
            'unread_count' => $unreadCount,
            'total_count'  => count($items),
        ];
    }

    public function markAsRead($akunId, $notifKey)
    {
        $akunId   = (int) $akunId;
        $notifKey = trim((string) $notifKey);
        if ($akunId < 1 || $notifKey === '' || strlen($notifKey) > 160) {
            return false;
        }

        return $this->persistReadKeys($akunId, [$notifKey]);
    }

    public function markAllAsRead($akunId, $profile)
    {
        $akunId = (int) $akunId;
        if ($akunId < 1) {
            return false;
        }

        $data = $this->getNotificationsForAccount($akunId, $profile, 50);
        $unreadKeys = [];
        foreach ($data['items'] as $item) {
            if (empty($item['is_read'])) {
                $unreadKeys[] = $item['key'];
            }
        }

        if (empty($unreadKeys)) {
            return true;
        }

        return $this->persistReadKeys($akunId, $unreadKeys);
    }

    // =========================================================================
    // MAHASISWA NOTIFICATIONS
    // =========================================================================

    private function collectMahasiswaNotifications($mahasiswaId)
    {
        $mahasiswaId = (int) $mahasiswaId;
        $items = [];

        // 1. Undangan bergabung kelompok yang masih menunggu konfirmasi
        $this->safeCollect($items, function () use ($mahasiswaId) {
            $stmt = $this->db->prepare(
                "SELECT ak.id,
                        k.nama_kelompok,
                        k.created_at
                   FROM anggota_kelompok ak
                   JOIN kelompok k ON k.id = ak.kelompok_id
                  WHERE ak.mahasiswa_id = :mahasiswa_id
                    AND ak.status_konfirmasi = 'menunggu'
                  ORDER BY ak.id DESC
                  LIMIT 5"
            );
            $stmt->execute([':mahasiswa_id' => $mahasiswaId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result[] = [
                    'key'       => 'mhs_undangan:' . (int) $row['id'],
                    'category'  => 'Kelompok',
                    'title'     => 'Undangan Kelompok Skripsi',
                    'message'   => 'Anda diundang bergabung ke kelompok ' . $row['nama_kelompok'] . '. Segera konfirmasi undangan Anda.',
                    'url'       => 'mahasiswa/pengajuan-materi',
                    'tone'      => 'info',
                    'icon'      => 'bi-people',
                    'timestamp' => $this->toTimestamp($row['created_at']),
                ];
            }
            return $result;
        });

        // 2. Hasil verifikasi pengajuan materi oleh Komite
        $this->safeCollect($items, function () use ($mahasiswaId) {
            $stmt = $this->db->prepare(
                "SELECT DISTINCT p.id,
                        p.status,
                        p.catatan_admin,
                        COALESCE(p.updated_at, p.tanggal_pengajuan, p.created_at) AS event_time
                   FROM pendaftaran p
                   JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
                  WHERE pp.mahasiswa_id = :mahasiswa_id
                    AND p.status IN ('diterima', 'ditolak')
                  ORDER BY event_time DESC
                  LIMIT 5"
            );
            $stmt->execute([':mahasiswa_id' => $mahasiswaId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $accepted = $row['status'] === 'diterima';
                $catatan  = $this->snippet($row['catatan_admin'] ?? '', 90);
                $message  = $accepted
                    ? 'Pengajuan materi skripsi Anda telah diverifikasi dan diterima oleh Komite.'
                    : 'Pengajuan materi skripsi Anda ditolak oleh Komite.' . ($catatan !== '' ? ' Catatan: ' . $catatan : '');

                $result[] = [
                    'key'       => 'mhs_pendaftaran:' . (int) $row['id'] . ':' . $row['status'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => 'Pengajuan Materi',
                    'title'     => $accepted ? 'Pengajuan Materi Diterima' : 'Pengajuan Materi Ditolak',
                    'message'   => $message,
                    'url'       => 'mahasiswa/pengajuan-materi',
                    'tone'      => $accepted ? 'success' : 'danger',
                    'icon'      => $accepted ? 'bi-check-circle' : 'bi-x-circle',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 3. Penetapan dosen pembimbing oleh Komite
        $this->safeCollect($items, function () use ($mahasiswaId) {
            $stmt = $this->db->prepare(
                "SELECT bm.id,
                        bm.dosen_id,
                        d.nama AS nama_dosen,
                        COALESCE(bm.updated_at, bm.created_at) AS event_time
                   FROM bimbingan_mahasiswa bm
                   JOIN dosen d ON d.id = bm.dosen_id
                  WHERE bm.mahasiswa_id = :mahasiswa_id
                    AND bm.status = 'aktif'
                  ORDER BY bm.id DESC
                  LIMIT 3"
            );
            $stmt->execute([':mahasiswa_id' => $mahasiswaId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result[] = [
                    'key'       => 'mhs_pembimbing:' . (int) $row['id'] . ':' . (int) $row['dosen_id'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => 'Bimbingan',
                    'title'     => 'Dosen Pembimbing Ditetapkan',
                    'message'   => $row['nama_dosen'] . ' telah ditetapkan sebagai dosen pembimbing aktif Anda.',
                    'url'       => 'mahasiswa/bimbingan-proposal',
                    'tone'      => 'primary',
                    'icon'      => 'bi-person-check',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 4. Review logbook bimbingan oleh dosen pembimbing (disetujui / revisi)
        $this->safeCollect($items, function () use ($mahasiswaId) {
            $stmt = $this->db->prepare(
                "SELECT l.id,
                        l.status,
                        l.catatan_dosen,
                        COALESCE(l.waktu_verifikasi, l.waktu_pembuatan) AS event_time,
                        b.tahap,
                        j.tanggal,
                        d.nama AS nama_dosen
                   FROM logbook_mahasiswa l
                   JOIN bimbingan b ON b.id = l.bimbingan_id
                   JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                   JOIN dosen d ON d.id = j.dosen_id
                  WHERE b.mahasiswa_id = :mahasiswa_id
                    AND l.status IN ('disetujui', 'revisi')
                  ORDER BY event_time DESC, l.id DESC
                  LIMIT 8"
            );
            $stmt->execute([':mahasiswa_id' => $mahasiswaId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $isSkripsi  = $row['tahap'] === 'skripsi';
                $tahapLabel = $isSkripsi ? 'Skripsi' : 'Proposal';
                $approved   = $row['status'] === 'disetujui';
                $catatan    = $this->snippet($row['catatan_dosen'] ?? '', 90);
                $tglLabel   = $this->formatShortDate($row['tanggal']);

                $message = $approved
                    ? $row['nama_dosen'] . ' menyetujui logbook bimbingan ' . strtolower($tahapLabel) . ' tanggal ' . $tglLabel . '.'
                    : $row['nama_dosen'] . ' meminta perbaikan logbook tanggal ' . $tglLabel . ($catatan !== '' ? ': "' . $catatan . '"' : '.');

                $result[] = [
                    'key'       => 'mhs_logbook:' . (int) $row['id'] . ':' . $row['status'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => 'Logbook ' . $tahapLabel,
                    'title'     => $approved
                        ? 'Logbook Bimbingan ' . $tahapLabel . ' Disetujui'
                        : 'Logbook Bimbingan ' . $tahapLabel . ' Perlu Perbaikan',
                    'message'   => $message,
                    'url'       => $isSkripsi ? 'mahasiswa/bimbingan-skripsi' : 'mahasiswa/bimbingan-proposal',
                    'tone'      => $approved ? 'success' : 'warning',
                    'icon'      => $approved ? 'bi-journal-check' : 'bi-pencil-square',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 5. Status pengajuan slot bimbingan (dijadwalkan / ditolak / dibatalkan)
        $this->safeCollect($items, function () use ($mahasiswaId) {
            $stmt = $this->db->prepare(
                "SELECT b.id,
                        b.tahap,
                        b.status,
                        b.created_at AS event_time,
                        j.tanggal,
                        TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam_mulai,
                        TIME_FORMAT(j.jam_selesai, '%H:%i') AS jam_selesai,
                        d.nama AS nama_dosen
                   FROM bimbingan b
                   JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                   JOIN dosen d ON d.id = j.dosen_id
                  WHERE b.mahasiswa_id = :mahasiswa_id
                    AND b.status IN ('dijadwalkan', 'ditolak', 'dibatalkan')
                  ORDER BY b.created_at DESC, b.id DESC
                  LIMIT 6"
            );
            $stmt->execute([':mahasiswa_id' => $mahasiswaId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $isSkripsi  = $row['tahap'] === 'skripsi';
                $tahapLabel = $isSkripsi ? 'Skripsi' : 'Proposal';
                $tglLabel   = $this->formatShortDate($row['tanggal']);
                $jamLabel   = $row['jam_mulai'] . ' - ' . $row['jam_selesai'] . ' WIB';
                $isOk       = $row['status'] === 'dijadwalkan';
                $statusWord = $row['status'] === 'ditolak' ? 'ditolak' : 'dibatalkan';

                $result[] = [
                    'key'       => 'mhs_bimbingan:' . (int) $row['id'] . ':' . $row['status'],
                    'category'  => 'Jadwal Bimbingan',
                    'title'     => $isOk
                        ? 'Jadwal Bimbingan ' . $tahapLabel . ' Dikonfirmasi'
                        : 'Pengajuan Bimbingan ' . $tahapLabel . ' ' . ucfirst($statusWord),
                    'message'   => $isOk
                        ? 'Bimbingan bersama ' . $row['nama_dosen'] . ' pada ' . $tglLabel . ' (' . $jamLabel . ') telah dijadwalkan.'
                        : 'Slot bimbingan tanggal ' . $tglLabel . ' bersama ' . $row['nama_dosen'] . ' ' . $statusWord . '.',
                    'url'       => $isSkripsi ? 'mahasiswa/bimbingan-skripsi' : 'mahasiswa/bimbingan-proposal',
                    'tone'      => $isOk ? 'info' : 'danger',
                    'icon'      => $isOk ? 'bi-calendar-check' : 'bi-calendar-x',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 6. Keputusan persetujuan seminar proposal / sidang skripsi oleh pembimbing
        $this->safeCollect($items, function () use ($mahasiswaId) {
            $stmt = $this->db->prepare(
                "SELECT pp.id,
                        pp.tahap,
                        pp.status,
                        pp.catatan,
                        COALESCE(pp.waktu_keputusan, pp.updated_at, pp.created_at) AS event_time,
                        d.nama AS nama_dosen
                   FROM persetujuan_pembimbing pp
                   JOIN dosen d ON d.id = pp.dosen_id
                  WHERE pp.mahasiswa_id = :mahasiswa_id
                    AND pp.status IN ('disetujui', 'ditolak')
                  ORDER BY event_time DESC, pp.id DESC
                  LIMIT 5"
            );
            $stmt->execute([':mahasiswa_id' => $mahasiswaId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $isSkripsi   = $row['tahap'] === 'skripsi';
                $sidangLabel = $isSkripsi ? 'Sidang Skripsi' : 'Seminar Proposal';
                $approved    = $row['status'] === 'disetujui';
                $catatan     = $this->snippet($row['catatan'] ?? '', 90);

                $result[] = [
                    'key'       => 'mhs_persetujuan:' . (int) $row['id'] . ':' . $row['status'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => $sidangLabel,
                    'title'     => $approved
                        ? 'Pengajuan ' . $sidangLabel . ' Disetujui'
                        : 'Pengajuan ' . $sidangLabel . ' Ditolak',
                    'message'   => $approved
                        ? $row['nama_dosen'] . ' menyetujui pengajuan ' . $sidangLabel . ' Anda untuk dijadwalkan Komite.'
                        : $row['nama_dosen'] . ' menolak pengajuan ' . $sidangLabel . ' Anda.' . ($catatan !== '' ? ' Catatan: ' . $catatan : ''),
                    'url'       => $isSkripsi ? 'mahasiswa/bimbingan-skripsi' : 'mahasiswa/bimbingan-proposal',
                    'tone'      => $approved ? 'success' : 'danger',
                    'icon'      => $approved ? 'bi-patch-check' : 'bi-exclamation-octagon',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 7. Jadwal & hasil Seminar Proposal / Sidang Skripsi
        $this->safeCollect($items, function () use ($mahasiswaId) {
            $stmt = $this->db->prepare(
                "SELECT ps.id AS peserta_id,
                        ps.hasil,
                        s.id AS sidang_id,
                        s.jenis_sidang,
                        s.tanggal,
                        TIME_FORMAT(s.jam_mulai, '%H:%i') AS jam_mulai,
                        TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                        s.lokasi,
                        s.waktu_finalisasi,
                        COALESCE(s.updated_at, s.created_at) AS jadwal_time
                   FROM peserta_sidang ps
                   JOIN sidang s ON s.id = ps.sidang_id
                  WHERE ps.mahasiswa_id = :mahasiswa_id
                    AND s.status <> 'dibatalkan'
                  ORDER BY COALESCE(s.waktu_finalisasi, s.updated_at, s.created_at) DESC
                  LIMIT 6"
            );
            $stmt->execute([':mahasiswa_id' => $mahasiswaId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $isProposal  = strtolower((string) $row['jenis_sidang']) === 'proposal';
                $sidangLabel = $isProposal ? 'Seminar Proposal' : 'Sidang Skripsi';
                $tglLabel    = $this->formatShortDate($row['tanggal']);
                $jamLabel    = $row['jam_mulai'] . ' - ' . $row['jam_selesai'] . ' WIB';

                if (!empty($row['hasil'])) {
                    $hasil = strtolower((string) $row['hasil']);
                    if ($hasil === 'lulus') {
                        $title = 'Hasil ' . $sidangLabel . ': Lulus';
                        $msg   = 'Selamat! Anda dinyatakan lulus ' . $sidangLabel . '. Cek rekap hasil dan berita acara Anda.';
                        $tone  = 'success';
                        $icon  = 'bi-award';
                    } elseif ($hasil === 'lulus_revisi') {
                        $title = 'Hasil ' . $sidangLabel . ': Lulus dengan Revisi';
                        $msg   = 'Anda dinyatakan lulus dengan revisi pada ' . $sidangLabel . '. Periksa catatan revisi dari penguji.';
                        $tone  = 'warning';
                        $icon  = 'bi-clipboard-check';
                    } else {
                        $title = 'Hasil ' . $sidangLabel . ': Tidak Lulus';
                        $msg   = 'Hasil ' . $sidangLabel . ' Anda telah keluar. Periksa detail evaluasi pada rekap hasil.';
                        $tone  = 'danger';
                        $icon  = 'bi-exclamation-triangle';
                    }

                    $eventTime = $row['waktu_finalisasi'] ?: $row['jadwal_time'];
                    $result[] = [
                        'key'       => 'mhs_sidang_hasil:' . (int) $row['peserta_id'] . ':' . $hasil . ':' . $this->keyTime($eventTime),
                        'category'  => $sidangLabel,
                        'title'     => $title,
                        'message'   => $msg,
                        'url'       => $isProposal ? 'mahasiswa/rekap-hasil-proposal' : 'mahasiswa/rekap-hasil-skripsi',
                        'tone'      => $tone,
                        'icon'      => $icon,
                        'timestamp' => $this->toTimestamp($eventTime),
                    ];
                } else {
                    $result[] = [
                        'key'       => 'mhs_sidang_jadwal:' . (int) $row['sidang_id'] . ':' . $row['tanggal'] . ':' . $row['jam_mulai'],
                        'category'  => $sidangLabel,
                        'title'     => 'Jadwal ' . $sidangLabel . ' Ditetapkan',
                        'message'   => 'Dilaksanakan pada ' . $tglLabel . ' pukul ' . $jamLabel . ' di ' . ($row['lokasi'] ?: 'Lokasi belum ditentukan') . '.',
                        'url'       => 'mahasiswa/jadwal',
                        'tone'      => 'primary',
                        'icon'      => 'bi-calendar-event',
                        'timestamp' => $this->toTimestamp($row['jadwal_time']),
                    ];
                }
            }
            return $result;
        });

        // 8. Catatan revisi & persetujuan revisi sidang oleh dosen
        $this->safeCollect($items, function () use ($mahasiswaId) {
            $stmt = $this->db->prepare(
                "SELECT r.id,
                        r.tipe,
                        r.catatan,
                        r.status,
                        COALESCE(r.updated_at, r.created_at) AS event_time,
                        s.jenis_sidang,
                        d.nama AS nama_dosen
                   FROM revisi r
                   JOIN peserta_sidang ps ON ps.id = r.peserta_sidang_id
                   JOIN sidang s ON s.id = r.sidang_id
                   JOIN penguji_sidang pj ON pj.id = r.penguji_sidang_id
                   JOIN dosen d ON d.id = pj.dosen_id
                  WHERE ps.mahasiswa_id = :mahasiswa_id
                    AND s.status <> 'dibatalkan'
                    AND TRIM(COALESCE(r.catatan, '')) <> ''
                  ORDER BY event_time DESC, r.id DESC
                  LIMIT 6"
            );
            $stmt->execute([':mahasiswa_id' => $mahasiswaId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $isProposal  = strtolower((string) $row['jenis_sidang']) === 'proposal';
                $tahapLabel  = $isProposal ? 'Proposal' : 'Skripsi';
                $accepted    = strtolower((string) $row['status']) === 'diterima';
                $tipeLabel   = ucfirst(strtolower(trim((string) $row['tipe'])));
                $catatan     = $this->snippet($row['catatan'] ?? '', 85);

                $result[] = [
                    'key'       => 'mhs_revisi:' . (int) $row['id'] . ':' . $row['status'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => 'Revisi ' . $tahapLabel,
                    'title'     => $accepted
                        ? 'Revisi ' . $tahapLabel . ' Disetujui'
                        : 'Catatan Revisi ' . $tahapLabel . ' (' . $tipeLabel . ')',
                    'message'   => $accepted
                        ? 'Revisi ' . strtolower($tipeLabel) . ' dari ' . $row['nama_dosen'] . ' telah dinyatakan selesai/diterima.'
                        : $row['nama_dosen'] . ' memberikan catatan revisi: "' . $catatan . '"',
                    'url'       => $isProposal ? 'mahasiswa/revisi-proposal' : 'mahasiswa/revisi-skripsi',
                    'tone'      => $accepted ? 'success' : 'warning',
                    'icon'      => $accepted ? 'bi-check2-all' : 'bi-card-text',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        return $items;
    }

    // =========================================================================
    // DOSEN NOTIFICATIONS (PEMBIMBING & PENGUJI)
    // =========================================================================

    private function collectDosenNotifications($dosenId)
    {
        $dosenId = (int) $dosenId;
        $items = [];

        // 1. Pengajuan slot bimbingan baru dari mahasiswa
        $this->safeCollect($items, function () use ($dosenId) {
            $stmt = $this->db->prepare(
                "SELECT b.id,
                        b.tahap,
                        b.created_at AS event_time,
                        j.tanggal,
                        TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam_mulai,
                        TIME_FORMAT(j.jam_selesai, '%H:%i') AS jam_selesai,
                        m.nama AS nama_mhs,
                        m.nim
                   FROM bimbingan b
                   JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                   JOIN mahasiswa m ON m.id = b.mahasiswa_id
                  WHERE j.dosen_id = :dosen_id
                    AND b.status = 'menunggu'
                  ORDER BY b.created_at DESC, b.id DESC
                  LIMIT 8"
            );
            $stmt->execute([':dosen_id' => $dosenId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $tahapLabel = $row['tahap'] === 'skripsi' ? 'Skripsi' : 'Proposal';
                $tglLabel   = $this->formatShortDate($row['tanggal']);
                $result[] = [
                    'key'       => 'dsn_booking:' . (int) $row['id'],
                    'category'  => 'Bimbingan ' . $tahapLabel,
                    'title'     => 'Permintaan Bimbingan ' . $tahapLabel,
                    'message'   => $row['nama_mhs'] . ' (' . $row['nim'] . ') mengajukan jadwal bimbingan pada ' . $tglLabel . ' (' . $row['jam_mulai'] . ' - ' . $row['jam_selesai'] . ' WIB).',
                    'url'       => 'dosen/jadwal-pembimbing',
                    'tone'      => 'info',
                    'icon'      => 'bi-calendar-plus',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 2. Logbook bimbingan menunggu review (termasuk pengajuan ulang revisi logbook)
        $this->safeCollect($items, function () use ($dosenId) {
            try {
                $stmt = $this->db->prepare(
                    "SELECT l.id,
                            l.materi_pembahasan,
                            l.waktu_pembuatan,
                            b.tahap,
                            m.id AS mahasiswa_id,
                            m.nama AS nama_mhs,
                            m.nim,
                            (
                                SELECT COUNT(*)
                                  FROM riwayat_logbook_mahasiswa rl
                                 WHERE rl.logbook_id = l.id
                            ) AS jumlah_revisi,
                            (
                                SELECT MAX(rl2.waktu_diarsipkan)
                                  FROM riwayat_logbook_mahasiswa rl2
                                 WHERE rl2.logbook_id = l.id
                            ) AS waktu_resubmit
                       FROM logbook_mahasiswa l
                       JOIN bimbingan b ON b.id = l.bimbingan_id
                       JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                       JOIN mahasiswa m ON m.id = b.mahasiswa_id
                       JOIN bimbingan_mahasiswa bm
                         ON bm.mahasiswa_id = m.id
                        AND bm.dosen_id = j.dosen_id
                        AND bm.status = 'aktif'
                      WHERE j.dosen_id = :dosen_id
                        AND l.status = 'menunggu'
                      ORDER BY COALESCE(waktu_resubmit, l.waktu_pembuatan) DESC, l.id DESC
                      LIMIT 8"
                );
                $stmt->execute([':dosen_id' => $dosenId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                if (!$this->isMissingTableError($e)) {
                    throw $e;
                }
                $stmt = $this->db->prepare(
                    "SELECT l.id,
                            l.materi_pembahasan,
                            l.waktu_pembuatan,
                            b.tahap,
                            m.id AS mahasiswa_id,
                            m.nama AS nama_mhs,
                            m.nim,
                            0 AS jumlah_revisi,
                            NULL AS waktu_resubmit
                       FROM logbook_mahasiswa l
                       JOIN bimbingan b ON b.id = l.bimbingan_id
                       JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                       JOIN mahasiswa m ON m.id = b.mahasiswa_id
                       JOIN bimbingan_mahasiswa bm
                         ON bm.mahasiswa_id = m.id
                        AND bm.dosen_id = j.dosen_id
                        AND bm.status = 'aktif'
                      WHERE j.dosen_id = :dosen_id
                        AND l.status = 'menunggu'
                      ORDER BY l.waktu_pembuatan DESC, l.id DESC
                      LIMIT 8"
                );
                $stmt->execute([':dosen_id' => $dosenId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            $result = [];
            foreach ($rows as $row) {
                $isSkripsi    = $row['tahap'] === 'skripsi';
                $tahapLabel   = $isSkripsi ? 'Skripsi' : 'Proposal';
                $jumlahRevisi = (int) ($row['jumlah_revisi'] ?? 0);
                $eventTime    = $row['waktu_resubmit'] ?: $row['waktu_pembuatan'];
                $materi       = $this->snippet($row['materi_pembahasan'] ?? '', 80);

                $result[] = [
                    'key'       => 'dsn_logbook:' . (int) $row['id'] . ':v' . $jumlahRevisi . ':' . $this->keyTime($eventTime),
                    'category'  => 'Logbook ' . $tahapLabel,
                    'title'     => $jumlahRevisi > 0
                        ? 'Perbaikan Logbook ' . $tahapLabel . ' Diajukan Ulang'
                        : 'Logbook Bimbingan ' . $tahapLabel . ' Menunggu Review',
                    'message'   => $row['nama_mhs'] . ' (' . $row['nim'] . '): "' . $materi . '"',
                    'url'       => ($isSkripsi ? 'dosen/bimbingan-skripsi/' : 'dosen/bimbingan-proposal/') . (int) $row['mahasiswa_id'],
                    'tone'      => 'warning',
                    'icon'      => 'bi-journal-text',
                    'timestamp' => $this->toTimestamp($eventTime),
                ];
            }
            return $result;
        });

        // 3. Pengajuan Seminar Proposal / Sidang Skripsi menunggu persetujuan pembimbing
        $this->safeCollect($items, function () use ($dosenId) {
            $stmt = $this->db->prepare(
                "SELECT pp.id,
                        pp.tahap,
                        COALESCE(pp.updated_at, pp.created_at) AS event_time,
                        m.nama AS nama_mhs,
                        m.nim
                   FROM persetujuan_pembimbing pp
                   JOIN mahasiswa m ON m.id = pp.mahasiswa_id
                  WHERE pp.dosen_id = :dosen_id
                    AND pp.status = 'menunggu'
                  ORDER BY event_time DESC, pp.id DESC
                  LIMIT 6"
            );
            $stmt->execute([':dosen_id' => $dosenId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $isSkripsi   = $row['tahap'] === 'skripsi';
                $sidangLabel = $isSkripsi ? 'Sidang Skripsi' : 'Seminar Proposal';

                $result[] = [
                    'key'       => 'dsn_persetujuan:' . (int) $row['id'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => $sidangLabel,
                    'title'     => 'Pengajuan ' . $sidangLabel . ' Menunggu ACC',
                    'message'   => $row['nama_mhs'] . ' (' . $row['nim'] . ') telah memenuhi syarat bimbingan dan menunggu persetujuan Anda.',
                    'url'       => $isSkripsi ? 'dosen/pengajuan-sidang-skripsi' : 'dosen/pengajuan-seminar-proposal',
                    'tone'      => 'primary',
                    'icon'      => 'bi-clipboard2-check',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 4. Penugasan mahasiswa bimbingan baru dari Komite
        $this->safeCollect($items, function () use ($dosenId) {
            $stmt = $this->db->prepare(
                "SELECT bm.id,
                        COALESCE(bm.updated_at, bm.created_at) AS event_time,
                        m.nama AS nama_mhs,
                        m.nim
                   FROM bimbingan_mahasiswa bm
                   JOIN mahasiswa m ON m.id = bm.mahasiswa_id
                  WHERE bm.dosen_id = :dosen_id
                    AND bm.status = 'aktif'
                  ORDER BY event_time DESC, bm.id DESC
                  LIMIT 5"
            );
            $stmt->execute([':dosen_id' => $dosenId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result[] = [
                    'key'       => 'dsn_bimbingan_mhs:' . (int) $row['id'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => 'Pembagian Bimbingan',
                    'title'     => 'Mahasiswa Bimbingan Ditugaskan',
                    'message'   => $row['nama_mhs'] . ' (' . $row['nim'] . ') ditetapkan sebagai mahasiswa bimbingan Anda oleh Komite.',
                    'url'       => 'dosen/mahasiswa-bimbingan',
                    'tone'      => 'info',
                    'icon'      => 'bi-person-plus',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 5. Hasil approval usulan topik dosen oleh Komite
        $this->safeCollect($items, function () use ($dosenId) {
            $stmt = $this->db->prepare(
                "SELECT u.id,
                        u.nama_topik,
                        u.status,
                        COALESCE(u.updated_at, u.created_at) AS event_time
                   FROM usulan_topik_dosen u
                  WHERE u.dosen_id = :dosen_id
                    AND u.status IN ('disetujui', 'ditolak')
                  ORDER BY event_time DESC, u.id DESC
                  LIMIT 5"
            );
            $stmt->execute([':dosen_id' => $dosenId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $approved = $row['status'] === 'disetujui';
                $result[] = [
                    'key'       => 'dsn_topik:' . (int) $row['id'] . ':' . $row['status'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => 'Topik Dosen',
                    'title'     => $approved ? 'Usulan Topik Disetujui Komite' : 'Usulan Topik Ditolak Komite',
                    'message'   => 'Usulan topik "' . $this->snippet($row['nama_topik'], 80) . '" ' . ($approved ? 'telah disetujui Komite.' : 'ditolak oleh Komite.'),
                    'url'       => 'dosen/topik-dosen',
                    'tone'      => $approved ? 'success' : 'danger',
                    'icon'      => $approved ? 'bi-lightbulb' : 'bi-x-circle',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 6. Penugasan menguji sidang & kebutuhan penilaian (Dosen Penguji)
        $this->safeCollect($items, function () use ($dosenId) {
            $stmt = $this->db->prepare(
                "SELECT pj.id AS penguji_sidang_id,
                        pj.peran_penguji,
                        ps.id AS peserta_sidang_id,
                        s.id AS sidang_id,
                        s.jenis_sidang,
                        s.tanggal,
                        TIME_FORMAT(s.jam_mulai, '%H:%i') AS jam_mulai,
                        TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                        s.lokasi,
                        COALESCE(s.updated_at, s.created_at) AS event_time,
                        m.nama AS nama_mhs,
                        m.nim,
                        (
                            SELECT COUNT(*)
                              FROM penilaian_sidang pn
                             WHERE pn.penguji_sidang_id = pj.id
                               AND pn.peserta_sidang_id = ps.id
                        ) AS jumlah_nilai
                   FROM penguji_sidang pj
                   JOIN sidang s ON s.id = pj.sidang_id
                   JOIN peserta_sidang ps ON ps.sidang_id = s.id
                   JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                  WHERE pj.dosen_id = :dosen_id
                    AND s.status <> 'dibatalkan'
                    AND s.waktu_finalisasi IS NULL
                  ORDER BY s.tanggal ASC, s.jam_mulai ASC
                  LIMIT 8"
            );
            $stmt->execute([':dosen_id' => $dosenId]);

            $today = date('Y-m-d');
            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $isProposal   = strtolower((string) $row['jenis_sidang']) === 'proposal';
                $sidangLabel  = $isProposal ? 'Seminar Proposal' : 'Sidang Skripsi';
                $peranLabel   = ucwords(str_replace('_', ' ', (string) $row['peran_penguji']));
                $tglLabel     = $this->formatShortDate($row['tanggal']);
                $needsScoring = ($row['tanggal'] <= $today) && ((int) $row['jumlah_nilai'] === 0);

                if ($needsScoring) {
                    $result[] = [
                        'key'       => 'dsn_perlu_nilai:' . (int) $row['penguji_sidang_id'] . ':' . (int) $row['peserta_sidang_id'],
                        'category'  => 'Penilaian Penguji',
                        'title'     => 'Penilaian ' . $sidangLabel . ' Belum Diisi',
                        'message'   => 'Lengkapi penilaian untuk ' . $row['nama_mhs'] . ' (' . $row['nim'] . ') sebagai ' . $peranLabel . '.',
                        'url'       => $isProposal ? 'dosen/penilaian-proposal' : 'dosen/penilaian-skripsi-penguji',
                        'tone'      => 'warning',
                        'icon'      => 'bi-pencil-square',
                        'timestamp' => $this->toTimestamp($row['tanggal'] . ' ' . $row['jam_mulai'] . ':00'),
                    ];
                } else {
                    $result[] = [
                        'key'       => 'dsn_penguji_jadwal:' . (int) $row['penguji_sidang_id'] . ':' . $row['tanggal'] . ':' . $row['jam_mulai'],
                        'category'  => 'Jadwal Penguji',
                        'title'     => 'Penugasan Penguji ' . $sidangLabel,
                        'message'   => 'Bertugas sebagai ' . $peranLabel . ' untuk ' . $row['nama_mhs'] . ' pada ' . $tglLabel . ' (' . $row['jam_mulai'] . ' - ' . $row['jam_selesai'] . ' WIB).',
                        'url'       => 'dosen/jadwal-penguji',
                        'tone'      => 'primary',
                        'icon'      => 'bi-calendar-event',
                        'timestamp' => $this->toTimestamp($row['event_time']),
                    ];
                }
            }
            return $result;
        });

        // 7. Revisi sidang menunggu persetujuan penguji
        $this->safeCollect($items, function () use ($dosenId) {
            $stmt = $this->db->prepare(
                "SELECT r.id,
                        r.tipe,
                        COALESCE(r.updated_at, r.created_at) AS event_time,
                        s.jenis_sidang,
                        m.nama AS nama_mhs,
                        m.nim
                   FROM revisi r
                   JOIN penguji_sidang pj ON pj.id = r.penguji_sidang_id
                   JOIN sidang s ON s.id = r.sidang_id
                   JOIN peserta_sidang ps ON ps.id = r.peserta_sidang_id
                   JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                  WHERE pj.dosen_id = :dosen_id
                    AND s.status <> 'dibatalkan'
                    AND TRIM(COALESCE(r.catatan, '')) <> ''
                    AND r.status <> 'diterima'
                  ORDER BY event_time DESC, r.id DESC
                  LIMIT 6"
            );
            $stmt->execute([':dosen_id' => $dosenId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $isProposal = strtolower((string) $row['jenis_sidang']) === 'proposal';
                $tahapLabel = $isProposal ? 'Proposal' : 'Skripsi';
                $tipeLabel  = ucfirst(strtolower(trim((string) $row['tipe'])));

                $result[] = [
                    'key'       => 'dsn_revisi_penguji:' . (int) $row['id'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => 'Revisi ' . $tahapLabel,
                    'title'     => 'Revisi ' . $tahapLabel . ' Menunggu ACC',
                    'message'   => 'Revisi ' . strtolower($tipeLabel) . ' milik ' . $row['nama_mhs'] . ' (' . $row['nim'] . ') menunggu verifikasi Anda.',
                    'url'       => $isProposal ? 'dosen/revisi-proposal-penguji' : 'dosen/revisi-skripsi-penguji',
                    'tone'      => 'warning',
                    'icon'      => 'bi-card-checklist',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 8. Revisi sidang mahasiswa bimbingan yang masih berjalan (Dosen Pembimbing)
        $this->safeCollect($items, function () use ($dosenId) {
            $stmt = $this->db->prepare(
                "SELECT ps.id AS peserta_id,
                        s.jenis_sidang,
                        MAX(COALESCE(r.updated_at, r.created_at)) AS event_time,
                        m.nama AS nama_mhs,
                        m.nim
                   FROM revisi r
                   JOIN peserta_sidang ps ON ps.id = r.peserta_sidang_id
                   JOIN sidang s ON s.id = r.sidang_id
                   JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                   JOIN bimbingan_mahasiswa bm
                     ON bm.mahasiswa_id = m.id
                    AND bm.dosen_id = :dosen_id
                    AND bm.status = 'aktif'
                  WHERE s.status <> 'dibatalkan'
                    AND TRIM(COALESCE(r.catatan, '')) <> ''
                    AND r.status <> 'diterima'
                  GROUP BY ps.id, s.jenis_sidang, m.nama, m.nim
                  ORDER BY event_time DESC, ps.id DESC
                  LIMIT 6"
            );
            $stmt->execute([':dosen_id' => $dosenId]);

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $isProposal = strtolower((string) $row['jenis_sidang']) === 'proposal';
                $tahapLabel = $isProposal ? 'Proposal' : 'Skripsi';

                $result[] = [
                    'key'       => 'dsn_revisi_pembimbing:' . (int) $row['peserta_id'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => 'Revisi Bimbingan',
                    'title'     => 'Revisi ' . $tahapLabel . ' Mahasiswa Bimbingan',
                    'message'   => $row['nama_mhs'] . ' (' . $row['nim'] . ') memiliki catatan revisi ' . strtolower($tahapLabel) . ' yang menunggu persetujuan.',
                    'url'       => $isProposal ? 'dosen/revisi-proposal-pembimbing' : 'dosen/revisi-skripsi-pembimbing',
                    'tone'      => 'info',
                    'icon'      => 'bi-clipboard-pulse',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        return $items;
    }

    // =========================================================================
    // KOMITE / SUPERADMIN NOTIFICATIONS
    // =========================================================================

    private function collectKomiteNotifications()
    {
        $items = [];

        // 1. Pengajuan materi / proposal skripsi baru menunggu verifikasi Komite
        $this->safeCollect($items, function () {
            $stmt = $this->db->query(
                "SELECT p.id,
                        COALESCE(k.nama_kelompok, '') AS nama_kelompok,
                        COALESCE(p.tanggal_pengajuan, p.updated_at, p.created_at) AS event_time,
                        GROUP_CONCAT(DISTINCT m.nama ORDER BY m.nama SEPARATOR ', ') AS daftar_mhs
                   FROM pendaftaran p
                   LEFT JOIN kelompok k ON k.id = p.kelompok_id
                   LEFT JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
                   LEFT JOIN mahasiswa m ON m.id = pp.mahasiswa_id
                  WHERE p.status = 'diajukan'
                  GROUP BY p.id, k.nama_kelompok, event_time
                  ORDER BY event_time DESC, p.id DESC
                  LIMIT 6"
            );

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $pemohon = trim((string) ($row['daftar_mhs'] ?? ''));
                if ($pemohon === '') {
                    $pemohon = $row['nama_kelompok'] !== '' ? 'Kelompok ' . $row['nama_kelompok'] : 'Mahasiswa';
                }

                $result[] = [
                    'key'       => 'kmt_pendaftaran:' . (int) $row['id'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => 'Pengajuan Proposal',
                    'title'     => 'Pengajuan Materi Menunggu Verifikasi',
                    'message'   => $this->snippet($pemohon, 70) . ' mengajukan usulan materi skripsi untuk diverifikasi Komite.',
                    'url'       => 'komite/pendaftaran-pembahasan',
                    'tone'      => 'primary',
                    'icon'      => 'bi-file-earmark-text',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 2. Usulan topik baru dari dosen menunggu approval Komite
        $this->safeCollect($items, function () {
            $stmt = $this->db->query(
                "SELECT u.id,
                        u.nama_topik,
                        COALESCE(u.updated_at, u.created_at) AS event_time,
                        d.nama AS nama_dosen
                   FROM usulan_topik_dosen u
                   JOIN dosen d ON d.id = u.dosen_id
                  WHERE u.status = 'diajukan'
                  ORDER BY event_time DESC, u.id DESC
                  LIMIT 6"
            );

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result[] = [
                    'key'       => 'kmt_topik:' . (int) $row['id'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => 'Topik Dosen',
                    'title'     => 'Usulan Topik Dosen Baru',
                    'message'   => $row['nama_dosen'] . ' mengusulkan topik "' . $this->snippet($row['nama_topik'], 75) . '" menunggu persetujuan.',
                    'url'       => 'komite/topik-dosen',
                    'tone'      => 'info',
                    'icon'      => 'bi-lightbulb',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 3. Pengajuan Seminar Proposal & Sidang Skripsi menunggu penjadwalan Komite
        $this->safeCollect($items, function () {
            $stmt = $this->db->query(
                "SELECT pds.id,
                        pds.jenis_sidang,
                        pds.tanggal_pengajuan AS event_time,
                        m.nama AS nama_mhs,
                        m.nim
                   FROM pendaftaran_sidang pds
                   JOIN mahasiswa m ON m.id = pds.mahasiswa_id
                  WHERE pds.status = 'diajukan'
                    AND NOT EXISTS (
                        SELECT 1
                          FROM sidang s
                         WHERE s.pendaftaran_sidang_id = pds.id
                    )
                  ORDER BY pds.tanggal_pengajuan DESC, pds.id DESC
                  LIMIT 8"
            );

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $isProposal  = strtolower((string) $row['jenis_sidang']) === 'proposal';
                $sidangLabel = $isProposal ? 'Seminar Proposal' : 'Sidang Skripsi';

                $result[] = [
                    'key'       => 'kmt_pengajuan_sidang:' . (int) $row['id'],
                    'category'  => $sidangLabel,
                    'title'     => 'Pengajuan ' . $sidangLabel . ' Siap Dijadwalkan',
                    'message'   => $row['nama_mhs'] . ' (' . $row['nim'] . ') telah disetujui pembimbing dan menunggu jadwal ' . strtolower($sidangLabel) . '.',
                    'url'       => $isProposal ? 'komite/pengajuan-seminar' : 'komite/pengajuan-sidang',
                    'tone'      => 'warning',
                    'icon'      => 'bi-calendar2-plus',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        // 4. Sidang / Seminar yang selesai difinalisasi oleh penguji
        $this->safeCollect($items, function () {
            $stmt = $this->db->query(
                "SELECT ps.id AS peserta_id,
                        ps.hasil,
                        s.jenis_sidang,
                        s.waktu_finalisasi AS event_time,
                        m.nama AS nama_mhs,
                        m.nim
                   FROM peserta_sidang ps
                   JOIN sidang s ON s.id = ps.sidang_id
                   JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                  WHERE s.waktu_finalisasi IS NOT NULL
                    AND s.status <> 'dibatalkan'
                  ORDER BY s.waktu_finalisasi DESC, ps.id DESC
                  LIMIT 6"
            );

            $result = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $isProposal  = strtolower((string) $row['jenis_sidang']) === 'proposal';
                $sidangLabel = $isProposal ? 'Seminar Proposal' : 'Sidang Skripsi';
                $hasilMap    = [
                    'lulus'        => 'Lulus',
                    'lulus_revisi' => 'Lulus dengan Revisi',
                    'tidak_lulus'  => 'Tidak Lulus',
                ];
                $hasilLabel  = $hasilMap[strtolower((string) ($row['hasil'] ?? ''))] ?? 'Selesai';

                $result[] = [
                    'key'       => 'kmt_sidang_final:' . (int) $row['peserta_id'] . ':' . $this->keyTime($row['event_time']),
                    'category'  => $sidangLabel,
                    'title'     => 'Penilaian ' . $sidangLabel . ' Difinalisasi',
                    'message'   => $row['nama_mhs'] . ' (' . $row['nim'] . ') telah difinalisasi dengan hasil ' . $hasilLabel . '.',
                    'url'       => $isProposal ? 'komite/seminar' : 'komite/sidang',
                    'tone'      => 'success',
                    'icon'      => 'bi-patch-check',
                    'timestamp' => $this->toTimestamp($row['event_time']),
                ];
            }
            return $result;
        });

        return $items;
    }

    // =========================================================================
    // READ STATE PERSISTENCE (notifikasi_baca)
    // =========================================================================

    private function getReadKeyMap($akunId, array $keys)
    {
        if (empty($keys)) {
            return [];
        }

        $readMap = [];
        try {
            $placeholders = implode(', ', array_fill(0, count($keys), '?'));
            $stmt = $this->db->prepare(
                "SELECT notif_key
                   FROM notifikasi_baca
                  WHERE akun_id = ?
                    AND notif_key IN ({$placeholders})"
            );
            $stmt->execute(array_merge([(int) $akunId], array_values($keys)));
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $key) {
                $readMap[(string) $key] = true;
            }
        } catch (PDOException $e) {
            if ($this->isMissingTableError($e) && $this->ensureReadTable()) {
                return $this->getReadKeyMap($akunId, $keys);
            }
            foreach ((array) ($_SESSION['notifikasi_baca_fallback'] ?? []) as $key => $flag) {
                if ($flag) {
                    $readMap[(string) $key] = true;
                }
            }
        }

        return $readMap;
    }

    private function persistReadKeys($akunId, array $keys)
    {
        $cleanKeys = [];
        foreach ($keys as $key) {
            $key = trim((string) $key);
            if ($key !== '' && strlen($key) <= 160) {
                $cleanKeys[$key] = true;
            }
        }
        $cleanKeys = array_keys($cleanKeys);
        if (empty($cleanKeys)) {
            return true;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT IGNORE INTO notifikasi_baca (akun_id, notif_key) VALUES (:akun_id, :notif_key)'
            );
            foreach ($cleanKeys as $key) {
                $stmt->execute([
                    ':akun_id'   => (int) $akunId,
                    ':notif_key' => $key,
                ]);
            }
            return true;
        } catch (PDOException $e) {
            if ($this->isMissingTableError($e) && $this->ensureReadTable()) {
                return $this->persistReadKeys($akunId, $cleanKeys);
            }
            if (!isset($_SESSION['notifikasi_baca_fallback']) || !is_array($_SESSION['notifikasi_baca_fallback'])) {
                $_SESSION['notifikasi_baca_fallback'] = [];
            }
            foreach ($cleanKeys as $key) {
                $_SESSION['notifikasi_baca_fallback'][$key] = true;
            }
            return true;
        }
    }

    private function ensureReadTable()
    {
        if (self::$readTableEnsured) {
            return false;
        }
        self::$readTableEnsured = true;

        try {
            $this->db->exec(
                "CREATE TABLE IF NOT EXISTS `notifikasi_baca` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `akun_id` BIGINT UNSIGNED NOT NULL,
                    `notif_key` VARCHAR(160) COLLATE utf8mb4_unicode_ci NOT NULL,
                    `read_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_notifikasi_baca_akun_key` (`akun_id`, `notif_key`),
                    KEY `idx_notifikasi_baca_akun` (`akun_id`),
                    CONSTRAINT `fk_notifikasi_baca_akun` FOREIGN KEY (`akun_id`) REFERENCES `akun` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            return true;
        } catch (Throwable $ignored) {
            return false;
        }
    }

    private function isMissingTableError(PDOException $e)
    {
        $sqlState = (string) $e->getCode();
        $driverCode = isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : 0;

        return $sqlState === '42S02' || $driverCode === 1146;
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function getMahasiswaIdByAkunId($akunId)
    {
        try {
            $stmt = $this->db->prepare('SELECT id FROM mahasiswa WHERE akun_id = :akun_id LIMIT 1');
            $stmt->execute([':akun_id' => (int) $akunId]);
            $id = $stmt->fetchColumn();

            return $id === false ? null : (int) $id;
        } catch (Throwable $ignored) {
            return null;
        }
    }

    private function getDosenIdByAkunId($akunId)
    {
        try {
            $stmt = $this->db->prepare('SELECT id FROM dosen WHERE akun_id = :akun_id LIMIT 1');
            $stmt->execute([':akun_id' => (int) $akunId]);
            $id = $stmt->fetchColumn();

            return $id === false ? null : (int) $id;
        } catch (Throwable $ignored) {
            return null;
        }
    }

    private function safeCollect(array &$items, callable $collector)
    {
        try {
            $collected = $collector();
            if (is_array($collected) && !empty($collected)) {
                $items = array_merge($items, $collected);
            }
        } catch (Throwable $ignored) {
            // Jangan gagalkan render header jika salah satu sumber notifikasi belum tersedia
        }
    }

    private function hasAnyKomiteNotificationAccess($akunId, $profile)
    {
        $modules = [
            'komite/pendaftaran-pembahasan',
            'komite/topik-dosen',
            'komite/pengajuan-seminar',
            'komite/pengajuan-sidang',
            'komite/seminar',
            'komite/sidang',
        ];
        foreach ($modules as $module) {
            if (AccessControl::allows($akunId, $profile, $module, 'view')) {
                return true;
            }
        }
        return false;
    }

    private function extractAccessModule($url)
    {
        $parts = array_values(array_filter(explode('/', trim((string) $url, '/')), 'strlen'));
        if (count($parts) >= 2 && in_array($parts[0], ['komite', 'dosen', 'mahasiswa'], true)) {
            return $parts[0] . '/' . $parts[1];
        }
        return '';
    }

    private function toTimestamp($datetime)
    {
        if (empty($datetime)) {
            return 0;
        }
        $ts = strtotime((string) $datetime);
        return $ts === false ? 0 : $ts;
    }

    private function keyTime($datetime)
    {
        $ts = $this->toTimestamp($datetime);
        return $ts > 0 ? date('YmdHis', $ts) : '0';
    }

    private function formatShortDate($dateStr)
    {
        $ts = strtotime((string) $dateStr);
        if ($ts === false) {
            return (string) $dateStr;
        }
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        return date('j', $ts) . ' ' . ($months[(int) date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
    }

    private function formatRelativeTime($timestamp)
    {
        if ($timestamp <= 0) {
            return '';
        }

        $diff = time() - $timestamp;
        if ($diff < 60 && $diff >= 0) {
            return 'Baru saja';
        }
        if ($diff > 0 && $diff < 3600) {
            return (int) floor($diff / 60) . ' menit lalu';
        }
        if ($diff > 0 && $diff < 86400) {
            return (int) floor($diff / 3600) . ' jam lalu';
        }
        if ($diff > 0 && $diff < 604800) {
            return (int) floor($diff / 86400) . ' hari lalu';
        }

        return $this->formatShortDate(date('Y-m-d', $timestamp)) . ', ' . date('H:i', $timestamp);
    }

    private function snippet($text, $limit = 90)
    {
        $text = preg_replace('/\s+/', ' ', trim((string) $text));
        if ($text === '') {
            return '';
        }
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $limit)) . '...';
    }
}
