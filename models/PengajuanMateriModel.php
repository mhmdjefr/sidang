<?php

require_once __DIR__ . '/../config/database.php';

class PengajuanMateriModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getMahasiswaByAkunId($akunId)
    {
        $stmt = $this->db->prepare(
            "SELECT id, nim, nama, program_studi_id
               FROM mahasiswa
              WHERE akun_id = :akun_id
              LIMIT 1"
        );
        $stmt->execute([':akun_id' => (int) $akunId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function getDosenList()
    {
        $stmt = $this->db->query(
            "SELECT d.id, d.nama, d.nip
               FROM dosen d
               JOIN akun a ON a.id = d.akun_id
              WHERE a.status = 'aktif'
              ORDER BY d.nama ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopikList()
    {
        $stmt = $this->db->query(
            "SELECT id, nama, deskripsi
               FROM topik
              WHERE status = 'aktif'
              ORDER BY nama ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAvailableMahasiswa($excludeMahasiswaId)
    {
        $periodeId = $this->getActivePeriodeId();
        $stmt = $this->db->prepare(
            "SELECT m.id, m.nim, m.nama
               FROM mahasiswa m
              WHERE m.status_mahasiswa = 'aktif'
                AND m.id <> :exclude_id
                AND NOT EXISTS (
                    SELECT 1
                      FROM anggota_kelompok ak
                      LEFT JOIN pendaftaran p ON p.kelompok_id = ak.kelompok_id
                     WHERE ak.mahasiswa_id = m.id
                       AND (:periode_id_filter = 0 OR ak.periode_akademik_id = :periode_id_match)
                       AND ak.status_konfirmasi IN ('menunggu', 'disetujui')
                       AND (p.status IS NULL OR p.status NOT IN ('ditolak', 'dibatalkan'))
                )
              ORDER BY m.nama ASC"
        );
        $stmt->execute([
            ':exclude_id'       => (int) $excludeMahasiswaId,
            ':periode_id_filter'=> $periodeId,
            ':periode_id_match' => $periodeId,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getActivePeriodeId()
    {
        $periodeId = (int) $this->db->query(
            "SELECT id FROM periode_akademik WHERE status = 'aktif' ORDER BY tanggal_mulai DESC, id DESC LIMIT 1"
        )->fetchColumn();
        if ($periodeId < 1) {
            $periodeId = (int) $this->db->query(
                "SELECT id FROM periode_akademik ORDER BY tanggal_mulai DESC, id DESC LIMIT 1"
            )->fetchColumn();
        }
        return $periodeId;
    }

    /**
     * Ambil pengajuan materi terbaru milik mahasiswa (jika sudah pernah mengajukan).
     * Mengembalikan array terstruktur untuk tampilan status/ACC, atau null jika belum ada.
     */
    public function getExistingPengajuan($mahasiswaId)
    {
        $mahasiswaId = (int) $mahasiswaId;

        $stmt = $this->db->prepare(
            "SELECT p.id AS pendaftaran_id,
                    p.kelompok_id,
                    p.status AS status_pendaftaran,
                    p.catatan_admin,
                    p.tanggal_pengajuan,
                    kl.nama_kelompok
               FROM pendaftaran_pembahasan pp
               JOIN pendaftaran p ON p.id = pp.pendaftaran_id
               LEFT JOIN kelompok kl ON kl.id = p.kelompok_id
              WHERE pp.mahasiswa_id = :mahasiswa_id
                AND p.status <> 'dibatalkan'
              ORDER BY p.id DESC
              LIMIT 1"
        );
        $stmt->execute([':mahasiswa_id' => $mahasiswaId]);
        $header = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($header === false) {
            return null;
        }

        $kelompokId = $header['kelompok_id'] !== null ? (int) $header['kelompok_id'] : null;
        $pendaftaranId = (int) $header['pendaftaran_id'];

        // Ambil pilihan dosen milik mahasiswa ini dari tabel pilihan_dosen
        $stmtDosen = $this->db->prepare(
            "SELECT d.id, d.nama, d.nip
               FROM pilihan_dosen pd
               JOIN dosen d ON d.id = pd.dosen_id
              WHERE pd.pendaftaran_id = :pendaftaran_id
                AND pd.mahasiswa_id = :mahasiswa_id
              ORDER BY pd.id ASC"
        );
        $stmtDosen->execute([
            ':pendaftaran_id' => $pendaftaranId,
            ':mahasiswa_id'   => $mahasiswaId,
        ]);
        $dosenPilihan = $stmtDosen->fetchAll(PDO::FETCH_ASSOC);

        if (empty($dosenPilihan)) {
            $stmtDosenFallback = $this->db->prepare(
                "SELECT d.id, d.nama, d.nip
                   FROM pilihan_dosen pd
                   JOIN dosen d ON d.id = pd.dosen_id
                  WHERE pd.pendaftaran_id = :pendaftaran_id
                    AND pd.mahasiswa_id IS NULL
                  ORDER BY pd.id ASC"
            );
            $stmtDosenFallback->execute([':pendaftaran_id' => $pendaftaranId]);
            $dosenPilihan = $stmtDosenFallback->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($kelompokId !== null) {
            $stmtAnggota = $this->db->prepare(
                "SELECT m.id, m.nim, m.nama, ak.status_konfirmasi, pb.sub_judul
                   FROM anggota_kelompok ak
                   JOIN mahasiswa m ON m.id = ak.mahasiswa_id
                   LEFT JOIN pendaftaran_pembahasan pp
                     ON pp.pendaftaran_id = :pendaftaran_id
                    AND pp.mahasiswa_id = ak.mahasiswa_id
                   LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
                  WHERE ak.kelompok_id = :kelompok_id
                  ORDER BY ak.id ASC, m.nama ASC"
            );
            $stmtAnggota->execute([
                ':pendaftaran_id' => $pendaftaranId,
                ':kelompok_id'    => $kelompokId,
            ]);
        } else {
            $stmtAnggota = $this->db->prepare(
                "SELECT m.id, m.nim, m.nama, NULL AS status_konfirmasi, pb.sub_judul
                   FROM pendaftaran_pembahasan pp
                   JOIN mahasiswa m ON m.id = pp.mahasiswa_id
                   LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
                  WHERE pp.pendaftaran_id = :pendaftaran_id
                    AND pp.mahasiswa_id = :mahasiswa_id"
            );
            $stmtAnggota->execute([
                ':pendaftaran_id' => $pendaftaranId,
                ':mahasiswa_id'   => $mahasiswaId,
            ]);
        }
        $anggota = $stmtAnggota->fetchAll(PDO::FETCH_ASSOC);

        // Ambil pembahasan
        $stmtPmb = $this->db->prepare(
            "SELECT pb.id, pb.topik_id, t.nama AS topik_nama,
                    pb.judul, pb.sub_judul, pb.abstrak, pb.studi_kasus
               FROM pendaftaran_pembahasan pp
               JOIN pembahasan pb ON pb.id = pp.pembahasan_id
               LEFT JOIN topik t ON t.id = pb.topik_id
              WHERE pp.pendaftaran_id = :pendaftaran_id
                AND pp.mahasiswa_id = :mahasiswa_id
              ORDER BY pb.id DESC
              LIMIT 1"
        );
        $stmtPmb->execute([
            ':pendaftaran_id' => $pendaftaranId,
            ':mahasiswa_id' => $mahasiswaId,
        ]);
        $pembahasan = $stmtPmb->fetch(PDO::FETCH_ASSOC);

        $referensiNasional      = [];
        $referensiInternasional = [];

        if ($pembahasan !== false) {
            $stmtRef = $this->db->prepare(
                "SELECT referensi, link, jenis
                   FROM referensi_pembahasan
                  WHERE pembahasan_id = :pembahasan_id
                  ORDER BY id ASC"
            );
            $stmtRef->execute([':pembahasan_id' => (int) $pembahasan['id']]);
            foreach ($stmtRef->fetchAll(PDO::FETCH_ASSOC) as $refRow) {
                $link  = trim((string) ($refRow['link'] ?? ''));
                $jenis = strtolower(trim((string) ($refRow['jenis'] ?? '')));
                $raw   = (string) ($refRow['referensi'] ?? '');

                if ($link !== '' || strpos($raw, '|') === false) {
                    $parsed = [
                        'kategori' => ($jenis === 'internasional') ? 'internasional' : 'nasional',
                        'judul'    => trim($raw),
                        'url'      => $link,
                    ];
                } else {
                    $parsed = $this->parseReferensiString($raw);
                }

                if ($parsed['kategori'] === 'internasional') {
                    $referensiInternasional[] = $parsed;
                } else {
                    $referensiNasional[] = $parsed;
                }
            }
        }

        // Cek dosen pembimbing aktif milik mahasiswa ini (step 2 ACC)
        $stmtPembimbing = $this->db->prepare(
            "SELECT d.id, d.nama, bm.status
               FROM bimbingan_mahasiswa bm
               JOIN dosen d ON d.id = bm.dosen_id
              WHERE bm.mahasiswa_id = :mahasiswa_id
                AND bm.status = 'aktif'
              ORDER BY bm.id ASC"
        );
        $stmtPembimbing->execute([':mahasiswa_id' => $mahasiswaId]);
        $pembimbingAktif = $stmtPembimbing->fetchAll(PDO::FETCH_ASSOC);

        return [
            'pendaftaran_id'         => (int) $header['pendaftaran_id'],
            'kelompok_id'            => $kelompokId,
            'status_pendaftaran'     => (string) $header['status_pendaftaran'],
            'catatan_admin'          => $header['catatan_admin'],
            'tanggal_pengajuan'      => $header['tanggal_pengajuan'],
            'dosen_pilihan'          => $dosenPilihan,
            'anggota'                => $anggota,
            'pembahasan'             => $pembahasan ?: [],
            'referensi_nasional'     => $referensiNasional,
            'referensi_internasional'=> $referensiInternasional,
            'pembimbing_aktif'       => $pembimbingAktif,
        ];
    }

    /**
     * Ambil daftar undangan bergabung kelompok yang masih menunggu konfirmasi mahasiswa ini.
     */
    public function getPendingInvitations($mahasiswaId)
    {
        $stmt = $this->db->prepare(
            "SELECT ak.id AS anggota_kelompok_id,
                    ak.kelompok_id,
                    kl.nama_kelompok,
                    pengaju.nama AS ketua_nama,
                    pengaju.nim AS ketua_nim,
                    pb.judul AS judul_usulan,
                    t.nama AS topik_nama
               FROM anggota_kelompok ak
               JOIN kelompok kl ON kl.id = ak.kelompok_id
               JOIN pendaftaran p ON p.kelompok_id = kl.id
                AND p.status NOT IN ('ditolak', 'dibatalkan')
               JOIN pendaftaran_pembahasan pp ON pp.id = (
                   SELECT MIN(pp2.id) FROM pendaftaran_pembahasan pp2
                    WHERE pp2.pendaftaran_id = p.id
               )
               JOIN mahasiswa pengaju ON pengaju.id = pp.mahasiswa_id
               LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
               LEFT JOIN topik t ON t.id = pb.topik_id
              WHERE ak.mahasiswa_id = :mahasiswa_id
                AND ak.status_konfirmasi = 'menunggu'
              ORDER BY ak.id DESC"
        );
        $stmt->execute([':mahasiswa_id' => (int) $mahasiswaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getInvitationById($anggotaKelompokId)
    {
        $stmt = $this->db->prepare(
            "SELECT ak.id, ak.kelompok_id, ak.mahasiswa_id, ak.status_konfirmasi,
                    kl.nama_kelompok,
                    pengaju.nama AS ketua_nama,
                    pengaju.nim AS ketua_nim,
                    pb.judul AS judul_usulan,
                    t.nama AS topik_nama
               FROM anggota_kelompok ak
               JOIN kelompok kl ON kl.id = ak.kelompok_id
               JOIN pendaftaran p ON p.kelompok_id = kl.id
                AND p.status NOT IN ('ditolak', 'dibatalkan')
               JOIN pendaftaran_pembahasan pp ON pp.id = (
                   SELECT MIN(pp2.id) FROM pendaftaran_pembahasan pp2
                    WHERE pp2.pendaftaran_id = p.id
               )
               JOIN mahasiswa pengaju ON pengaju.id = pp.mahasiswa_id
               LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
               LEFT JOIN topik t ON t.id = pb.topik_id
              WHERE ak.id = :id
              LIMIT 1"
        );
        $stmt->execute([':id' => (int) $anggotaKelompokId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /**
     * Proses respon undangan anggota ('terima' atau 'tolak').
     * Jika diterima, anggota wajib mengisi sub_judul dan 3 pilihan dosen pembimbing sendiri.
     * Jika tidak ada lagi anggota yang 'menunggu', pendaftaran kelompok otomatis diajukan ke komite.
     */
    public function respondInvitation($anggotaKelompokId, $mahasiswaId, $aksi, array $memberData = [])
    {
        $anggotaKelompokId = (int) $anggotaKelompokId;
        $mahasiswaId = (int) $mahasiswaId;
        $statusBaru = ($aksi === 'terima') ? 'disetujui' : 'ditolak';

        $subJudul = trim((string) ($memberData['sub_judul'] ?? ''));
        $dosenIds = array_values(array_unique(array_filter(array_map('intval', $memberData['dosen_ids'] ?? []))));

        if ($statusBaru === 'disetujui') {
            if ($subJudul === '') {
                throw new RuntimeException('Sub judul wajib diisi sebelum menerima undangan kelompok.');
            }
            if (count($dosenIds) !== 3) {
                throw new RuntimeException('Wajib memilih 3 dosen pembimbing yang berbeda.');
            }
        }

        $this->db->beginTransaction();
        try {
            $stmtGet = $this->db->prepare(
                "SELECT id, kelompok_id, mahasiswa_id, status_konfirmasi
                   FROM anggota_kelompok
                  WHERE id = :id AND mahasiswa_id = :mahasiswa_id
                  LIMIT 1"
            );
            $stmtGet->execute([
                ':id'           => $anggotaKelompokId,
                ':mahasiswa_id' => $mahasiswaId,
            ]);
            $inv = $stmtGet->fetch(PDO::FETCH_ASSOC);
            if ($inv === false) {
                throw new RuntimeException('Undangan kelompok tidak ditemukan.');
            }
            if ($inv['status_konfirmasi'] !== 'menunggu') {
                $this->db->commit();
                return $inv['status_konfirmasi'];
            }

            $kelompokId = (int) $inv['kelompok_id'];

            $stmtUpd = $this->db->prepare(
                "UPDATE anggota_kelompok
                    SET status_konfirmasi = :status,
                        waktu_konfirmasi = NOW()
                  WHERE id = :id"
            );
            $stmtUpd->execute([
                ':status' => $statusBaru,
                ':id'     => $anggotaKelompokId,
            ]);

            if ($statusBaru === 'disetujui') {
                // Ambil pembahasan pendaftar pertama sebagai template untuk anggota yang menerima undangan.
                $stmtSrc = $this->db->prepare(
                    "SELECT pb.id, pb.topik_id, pb.judul, pb.sub_judul, pb.abstrak, pb.studi_kasus
                       FROM pendaftaran p
                       JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
                       JOIN pembahasan pb ON pb.id = pp.pembahasan_id
                      WHERE p.kelompok_id = :kelompok_id
                        AND p.status NOT IN ('ditolak', 'dibatalkan')
                      ORDER BY p.id DESC, pp.id ASC
                      LIMIT 1"
                );
                $stmtSrc->execute([':kelompok_id' => $kelompokId]);
                $srcPmb = $stmtSrc->fetch(PDO::FETCH_ASSOC);
                if ($srcPmb === false) {
                    throw new RuntimeException('Data pembahasan pengundang tidak ditemukan.');
                }

                if ($srcPmb !== false) {
                    $stmtPmb = $this->db->prepare(
                        "INSERT INTO pembahasan (mahasiswa_id, topik_id, judul, sub_judul, abstrak, studi_kasus, status)
                         VALUES (:mahasiswa_id, :topik_id, :judul, :sub_judul, :abstrak, :studi_kasus, 'diajukan')"
                    );
                    $stmtPmb->execute([
                        ':mahasiswa_id' => $mahasiswaId,
                        ':topik_id'     => $srcPmb['topik_id'] !== null ? (int) $srcPmb['topik_id'] : null,
                        ':judul'        => $srcPmb['judul'],
                        ':sub_judul'    => $subJudul,
                        ':abstrak'      => $srcPmb['abstrak'],
                        ':studi_kasus'  => $srcPmb['studi_kasus'],
                    ]);
                    $newPmbId = (int) $this->db->lastInsertId();

                    // Salin referensi ke pembahasan milik mahasiswa ini
                    $stmtCopyRef = $this->db->prepare(
                        "INSERT INTO referensi_pembahasan (pembahasan_id, referensi, link, jenis)
                         SELECT :new_pmb_id, referensi, link, jenis
                           FROM referensi_pembahasan
                          WHERE pembahasan_id = :src_pmb_id"
                    );
                    $stmtCopyRef->execute([
                        ':new_pmb_id' => $newPmbId,
                        ':src_pmb_id' => (int) $srcPmb['id'],
                    ]);

                    // Tautkan pembahasan dan pilihan dosen mahasiswa pada pendaftaran kelompok.
                    $stmtPends = $this->db->prepare(
                        "SELECT id FROM pendaftaran
                          WHERE kelompok_id = :kelompok_id
                            AND status NOT IN ('ditolak', 'dibatalkan')"
                    );
                    $stmtPends->execute([':kelompok_id' => $kelompokId]);
                    $stmtPP = $this->db->prepare(
                        "INSERT INTO pendaftaran_pembahasan (pendaftaran_id, mahasiswa_id, pembahasan_id)
                         VALUES (:pendaftaran_id, :mahasiswa_id, :pembahasan_id)"
                    );
                    $stmtPD = $this->db->prepare(
                        "INSERT INTO pilihan_dosen (pendaftaran_id, mahasiswa_id, dosen_id)
                         VALUES (:pendaftaran_id, :mahasiswa_id, :dosen_id)"
                    );
                    foreach ($stmtPends->fetchAll(PDO::FETCH_COLUMN) as $pendId) {
                        $stmtPP->execute([
                            ':pendaftaran_id' => (int) $pendId,
                            ':mahasiswa_id'   => $mahasiswaId,
                            ':pembahasan_id'  => $newPmbId,
                        ]);
                        foreach ($dosenIds as $dosenId) {
                            $stmtPD->execute([
                                ':pendaftaran_id' => (int) $pendId,
                                ':mahasiswa_id'   => $mahasiswaId,
                                ':dosen_id'       => $dosenId,
                            ]);
                        }
                    }
                }
            }

            // Cek apakah masih ada anggota yang statusnya 'menunggu'
            $stmtWait = $this->db->prepare(
                "SELECT COUNT(*) FROM anggota_kelompok WHERE kelompok_id = :kelompok_id AND status_konfirmasi = 'menunggu'"
            );
            $stmtWait->execute([':kelompok_id' => $kelompokId]);
            $masihMenunggu = (int) $stmtWait->fetchColumn();

            if ($masihMenunggu === 0) {
                $this->db->prepare(
                    "UPDATE kelompok SET status = 'lengkap' WHERE id = :id"
                )->execute([':id' => $kelompokId]);

                // Ajukan pendaftaran ke komite
                $this->db->prepare(
                    "UPDATE pendaftaran
                        SET status = 'diajukan',
                            tanggal_pengajuan = COALESCE(tanggal_pengajuan, NOW())
                      WHERE kelompok_id = :kelompok_id
                        AND status IN ('draft', 'menunggu_konfirmasi')"
                )->execute([':kelompok_id' => $kelompokId]);
            }

            $this->db->commit();
            return $statusBaru;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Simpan pengajuan materi baru ke database (kelompok, anggota_kelompok,
     * pembahasan, referensi_pembahasan, pendaftaran, pendaftaran_pembahasan).
     * Mengembalikan daftar undangan anggota (email, nama, anggota_kelompok_id) untuk dikirim notifikasi email.
     */
    public function submitPengajuan($mahasiswaId, array $data)
    {
        $mahasiswaId = (int) $mahasiswaId;

        // Ambil periode akademik aktif
        $periodeId = $this->getActivePeriodeId();
        if ($periodeId < 1) {
            throw new RuntimeException('Periode akademik belum tersedia di database.');
        }

        $invitedIds = array_values(array_diff(
            array_unique(array_map('intval', $data['anggota_ids'] ?? [])),
            [$mahasiswaId]
        ));
        $isKelompok = count($invitedIds) > 0;

        $topikId = (int) ($data['topik_id'] ?? 0);
        $judul   = trim((string) ($data['judul'] ?? ''));

        if ($topikId < 1 && $judul === '') {
            throw new RuntimeException('Topik dari dosen atau Topik / Judul Usulan wajib diisi salah satu.');
        }

        // topik_id nullable pada skema aktif, sehingga usulan mandiri tidak perlu topik placeholder.
        $resolvedTopikId = $topikId > 0 ? $topikId : null;

        // Jika judul usulan dikosongkan dan mahasiswa memilih topik dosen, gunakan nama topik sebagai judul
        $resolvedJudul = $judul;
        if ($resolvedJudul === '' && $topikId > 0) {
            $stmtTopikNama = $this->db->prepare("SELECT nama FROM topik WHERE id = :id LIMIT 1");
            $stmtTopikNama->execute([':id' => $topikId]);
            $resolvedJudul = (string) ($stmtTopikNama->fetchColumn() ?: 'Topik Pilihan');
        }

        $this->db->beginTransaction();
        try {
            // Lepaskan keanggotaan lama pada periode yang sama jika pendaftarannya berstatus ditolak/dibatalkan (Ajukan Ulang)
            $allMemberIds = array_merge([$mahasiswaId], $invitedIds);
            $phMembers = implode(',', array_fill(0, count($allMemberIds), '?'));
            $stmtRelease = $this->db->prepare(
                "UPDATE anggota_kelompok ak
                   JOIN pendaftaran p ON p.kelompok_id = ak.kelompok_id
                    SET ak.status_konfirmasi = 'dibatalkan'
                  WHERE ak.periode_akademik_id = ?
                    AND ak.mahasiswa_id IN ({$phMembers})
                    AND ak.status_konfirmasi IN ('menunggu', 'disetujui')
                    AND p.status IN ('ditolak', 'dibatalkan')"
            );
            $stmtRelease->execute(array_merge([$periodeId], $allMemberIds));

            // Pendaftaran individu tidak memiliki kelompok atau anggota_kelompok.
            $kelompokId = null;
            $invitedRows = [];
            if ($isKelompok) {
                // Kelompok mulai menunggu konfirmasi anggota.
                $namaKelompok = 'KLP-' . $mahasiswaId . '-' . date('YmdHis');
                $stmtKlp = $this->db->prepare(
                    "INSERT INTO kelompok (periode_akademik_id, nama_kelompok, tanggal_pembentukan, status)
                     VALUES (:periode_id, :nama_kelompok, CURDATE(), 'menunggu_anggota')"
                );
                $stmtKlp->execute([
                    ':periode_id'    => $periodeId,
                    ':nama_kelompok' => $namaKelompok,
                ]);
                $kelompokId = (int) $this->db->lastInsertId();

                // Pendaftar menjadi anggota awal yang sudah menyetujui.
                $stmtKetua = $this->db->prepare(
                    "INSERT INTO anggota_kelompok
                        (kelompok_id, periode_akademik_id, mahasiswa_id, status_konfirmasi, waktu_konfirmasi)
                     VALUES (:kelompok_id, :periode_id, :mahasiswa_id, 'disetujui', NOW())"
                );
                $stmtKetua->execute([
                    ':kelompok_id'  => $kelompokId,
                    ':periode_id'   => $periodeId,
                    ':mahasiswa_id' => $mahasiswaId,
                ]);

                // Masukkan anggota yang diundang dengan status 'menunggu'.
                $stmtInvite = $this->db->prepare(
                    "INSERT INTO anggota_kelompok (kelompok_id, periode_akademik_id, mahasiswa_id, status_konfirmasi)
                     VALUES (:kelompok_id, :periode_id, :mahasiswa_id, 'menunggu')"
                );
                $stmtMhsInfo = $this->db->prepare(
                    "SELECT m.id, m.nama, m.nim, a.email
                       FROM mahasiswa m
                       JOIN akun a ON a.id = m.akun_id
                      WHERE m.id = :id
                      LIMIT 1"
                );
                foreach ($invitedIds as $invId) {
                    $stmtInvite->execute([
                        ':kelompok_id'  => $kelompokId,
                        ':periode_id'   => $periodeId,
                        ':mahasiswa_id' => $invId,
                    ]);
                    $akId = (int) $this->db->lastInsertId();
                    $stmtMhsInfo->execute([':id' => $invId]);
                    $info = $stmtMhsInfo->fetch(PDO::FETCH_ASSOC);
                    if ($info !== false) {
                        $invitedRows[] = [
                            'anggota_kelompok_id' => $akId,
                            'kelompok_id'         => $kelompokId,
                            'mahasiswa_id'        => $invId,
                            'nama'                => $info['nama'],
                            'nim'                 => $info['nim'],
                            'email'               => $info['email'],
                        ];
                    }
                }
            }

            // 3. Buat pembahasan untuk pengaju (anggota lain akan dibuatkan saat mereka menerima undangan)
            $stmtPmb = $this->db->prepare(
                "INSERT INTO pembahasan (mahasiswa_id, topik_id, judul, sub_judul, abstrak, studi_kasus, status)
                 VALUES (:mahasiswa_id, :topik_id, :judul, :sub_judul, :abstrak, :studi_kasus, 'diajukan')"
            );
            $stmtPmb->execute([
                ':mahasiswa_id' => $mahasiswaId,
                ':topik_id'     => $resolvedTopikId,
                ':judul'        => $resolvedJudul,
                ':sub_judul'    => $data['sub_judul'] !== '' ? $data['sub_judul'] : null,
                ':abstrak'      => $data['abstrak'],
                ':studi_kasus'  => $data['studi_kasus'] !== '' ? $data['studi_kasus'] : null,
            ]);
            $pmbId = (int) $this->db->lastInsertId();

            $stmtRef = $this->db->prepare(
                "INSERT INTO referensi_pembahasan (pembahasan_id, referensi, link, jenis)
                 VALUES (:pembahasan_id, :referensi, :link, :jenis)"
            );
            foreach ($data['referensi_nasional'] as $ref) {
                $stmtRef->execute([
                    ':pembahasan_id' => $pmbId,
                    ':referensi'     => $ref['judul'],
                    ':link'          => $ref['url'],
                    ':jenis'         => 'nasional',
                ]);
            }
            foreach ($data['referensi_internasional'] as $ref) {
                $stmtRef->execute([
                    ':pembahasan_id' => $pmbId,
                    ':referensi'     => $ref['judul'],
                    ':link'          => $ref['url'],
                    ':jenis'         => 'internasional',
                ]);
            }

            // Buat pendaftaran dan hubungkan pembahasan milik pendaftar.
            $initialStatus = $isKelompok ? 'menunggu_konfirmasi' : 'draft';
            $stmtPend = $this->db->prepare(
                "INSERT INTO pendaftaran (kelompok_id, status)
                 VALUES (:kelompok_id, :status)"
            );
            $stmtPend->execute([
                ':kelompok_id' => $kelompokId,
                ':status'      => $initialStatus,
            ]);
            $pendaftaranId = (int) $this->db->lastInsertId();

            $stmtPP = $this->db->prepare(
                "INSERT INTO pendaftaran_pembahasan (pendaftaran_id, mahasiswa_id, pembahasan_id)
                 VALUES (:pendaftaran_id, :mahasiswa_id, :pembahasan_id)"
            );
            $stmtPP->execute([
                ':pendaftaran_id' => $pendaftaranId,
                ':mahasiswa_id'   => $mahasiswaId,
                ':pembahasan_id'  => $pmbId,
            ]);

            $dosenIds = array_values(array_unique(array_filter(array_map('intval', $data['dosen_ids'] ?? []))));
            $stmtPilihanDosen = $this->db->prepare(
                "INSERT INTO pilihan_dosen (pendaftaran_id, mahasiswa_id, dosen_id)
                 VALUES (:pendaftaran_id, :mahasiswa_id, :dosen_id)"
            );
            foreach ($dosenIds as $dosenId) {
                $stmtPilihanDosen->execute([
                    ':pendaftaran_id' => $pendaftaranId,
                    ':mahasiswa_id'   => $mahasiswaId,
                    ':dosen_id'       => $dosenId,
                ]);
            }

            if (!$isKelompok) {
                $this->db->prepare(
                    "UPDATE pendaftaran SET status = 'diajukan', tanggal_pengajuan = NOW() WHERE id = :id"
                )->execute([':id' => $pendaftaranId]);
            }

            $this->db->commit();
            return $invitedRows;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function parseReferensiString($raw)
    {
        $kategori = 'nasional';
        $text = trim($raw);
        if (stripos($text, '[Internasional]') === 0) {
            $kategori = 'internasional';
            $text = trim(substr($text, strlen('[Internasional]')));
        } elseif (stripos($text, '[Nasional]') === 0) {
            $kategori = 'nasional';
            $text = trim(substr($text, strlen('[Nasional]')));
        }

        $parts = explode('|', $text, 2);
        return [
            'kategori' => $kategori,
            'judul'    => trim($parts[0] ?? ''),
            'url'      => trim($parts[1] ?? ''),
        ];
    }
}
