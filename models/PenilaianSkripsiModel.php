<?php

require_once __DIR__ . '/../config/database.php';

class PenilaianSkripsiModel
{
    private $db;
    private $revisiTypes = [
        'alat' => 'Revisi Alat/Program Aplikasi Skripsi',
        'laporan' => 'Revisi Laporan Skripsi',
    ];

    private $sorts = [
        'tanggal_asc' => 's.tanggal ASC, s.jam_mulai ASC, s.id ASC',
        'tanggal_desc' => 's.tanggal DESC, s.jam_mulai DESC, s.id DESC',
    ];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getAssessment($sidangId, $dosenId, $pesertaSidangId = null, $role = 'penguji')
    {
        $peranSql = $role === 'pembimbing'
            ? "pj.peran_penguji = 'pembimbing'"
            : "pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2')";
        $pembimbingSql = $role === 'pembimbing'
            ? "AND EXISTS (
                    SELECT 1
                      FROM peserta_sidang ps
                      JOIN bimbingan_mahasiswa bm ON bm.mahasiswa_id = ps.mahasiswa_id
                     WHERE ps.sidang_id = s.id
                       AND bm.dosen_id = pj.dosen_id
                       AND bm.id = (
                           SELECT bm2.id
                             FROM bimbingan_mahasiswa bm2
                            WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                              AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                            ORDER BY bm2.id DESC
                            LIMIT 1
                       )
                )"
            : '';
        $stmt = $this->db->prepare(
            "SELECT s.id, s.versi_kriteria_id, s.tanggal, s.jam_mulai, s.jam_selesai,
                    s.lokasi, s.status, s.waktu_finalisasi,
                    pj.id AS penguji_sidang_id, pj.peran_penguji, d.nama AS nama_penguji, d.nip
               FROM sidang s
               JOIN penguji_sidang pj ON pj.sidang_id = s.id
               JOIN dosen d ON d.id = pj.dosen_id
              WHERE s.id = :sidang_id
                AND s.jenis_sidang = 'skripsi'
                AND pj.dosen_id = :dosen_id
                AND {$peranSql}
                {$pembimbingSql}
                AND EXISTS (
                    SELECT 1
                      FROM peserta_sidang ps
                     WHERE ps.sidang_id = s.id
                )
              LIMIT 1"
        );
        $stmt->execute([
            ':sidang_id' => (int) $sidangId,
            ':dosen_id' => (int) $dosenId,
        ]);
        $sidang = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sidang) {
            return null;
        }

        $pesertaPembimbingSql = $role === 'pembimbing'
            ? "AND EXISTS (
                    SELECT 1
                      FROM bimbingan_mahasiswa bm
                     WHERE bm.mahasiswa_id = ps.mahasiswa_id
                       AND bm.dosen_id = :dosen_id
                       AND bm.id = (
                           SELECT bm2.id
                             FROM bimbingan_mahasiswa bm2
                            WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                              AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                            ORDER BY bm2.id DESC
                            LIMIT 1
                       )
                )"
            : '';
        $stmt = $this->db->prepare(
            "SELECT ps.id AS peserta_sidang_id, ps.kelompok_id, ps.mahasiswa_id,
                    ps.status_kehadiran, ps.nilai_akhir, ps.hasil,
                    m.nama, m.nim, prodi.nama AS program_studi, prodi.kode AS kode_prodi,
                    COALESCE(kelas.nama, '') AS kelas,
                    COALESCE(dp.nama, '') AS dosen_pembimbing,
                    COALESCE(topik.nama, '') AS topik,
                    COALESCE(pembahasan.judul, '') AS judul,
                    COALESCE(pembahasan.sub_judul, '') AS sub_judul
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
               JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               JOIN program_studi prodi ON prodi.id = m.program_studi_id
               LEFT JOIN kelas ON kelas.id = m.kelas_id
               LEFT JOIN pendaftaran_pembahasan pph
                      ON pph.pendaftaran_id = pds.pendaftaran_id
                     AND pph.mahasiswa_id = ps.mahasiswa_id
               LEFT JOIN pembahasan ON pembahasan.id = pph.pembahasan_id
               LEFT JOIN topik ON topik.id = pembahasan.topik_id
               LEFT JOIN bimbingan_mahasiswa bm ON bm.id = (
                    SELECT bm2.id
                      FROM bimbingan_mahasiswa bm2
                     WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                       AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                     ORDER BY bm2.id DESC
                     LIMIT 1
               )
               LEFT JOIN dosen dp ON dp.id = bm.dosen_id
              WHERE ps.sidang_id = :sidang_id
                {$pesertaPembimbingSql}
              ORDER BY m.nama, m.id"
        );
        $pesertaParams = [':sidang_id' => (int) $sidangId];
        if ($role === 'pembimbing') {
            $pesertaParams[':dosen_id'] = (int) $dosenId;
        }
        $stmt->execute($pesertaParams);
        $peserta = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filterKriteria = $role === 'pembimbing'
            ? "LOWER(TRIM(COALESCE(nama, ''))) <> 'penyajian alat/program aplikasi'"
            : "LOWER(TRIM(COALESCE(deskripsi, ''))) <> 'etika kerja'";
        $stmt = $this->db->prepare(
            "SELECT id, nama, deskripsi, bobot, batas_bawah, batas_atas
               FROM kriteria_nilai
              WHERE versi_kriteria_id = :versi_kriteria_id
                AND {$filterKriteria}
              ORDER BY id"
        );
        $stmt->execute([':versi_kriteria_id' => (int) $sidang['versi_kriteria_id']]);
        $kriteria = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $daftarJenis = [];
        foreach ($kriteria as $item) {
            $jenis = trim((string) ($item['deskripsi'] ?? ''));
            if ($jenis === '') {
                $jenis = 'Lainnya';
            }
            $daftarJenis[$jenis] = $jenis;
        }
        $daftarJenis = array_values($daftarJenis);
        $urutanJenis = [
            'tata tulis laporan' => 0,
            'keterampilan' => 1,
            'etika kerja' => 2,
        ];
        usort($daftarJenis, static function ($jenisA, $jenisB) use ($urutanJenis) {
            $urutanA = $urutanJenis[strtolower($jenisA)] ?? PHP_INT_MAX;
            $urutanB = $urutanJenis[strtolower($jenisB)] ?? PHP_INT_MAX;
            return $urutanA === $urutanB
                ? strnatcasecmp($jenisA, $jenisB)
                : $urutanA <=> $urutanB;
        });

        $jenisNilai = [];
        $hurufPerJenis = [];
        foreach ($daftarJenis as $index => $jenis) {
            $hurufPerJenis[$jenis] = chr(65 + $index);
            $jenisNilai[$hurufPerJenis[$jenis]] = $jenis;
        }
        foreach ($kriteria as &$item) {
            $jenis = trim((string) ($item['deskripsi'] ?? ''));
            if ($jenis === '') {
                $jenis = 'Lainnya';
            }
            $item['jenis'] = $jenis;
            $item['kode_jenis'] = $hurufPerJenis[$jenis];
        }
        unset($item);

        $nilaiByPeserta = [];
        $revisiByPeserta = [];
        $terkunciByPeserta = [];
        if ($peserta) {
            $stmt = $this->db->prepare(
                'SELECT pn.peserta_sidang_id, pn.kriteria_nilai_id, pn.nilai
                   FROM penilaian_sidang pn
                   JOIN peserta_sidang ps
                     ON ps.id = pn.peserta_sidang_id
                    AND ps.sidang_id = pn.sidang_id
                  WHERE pn.sidang_id = :sidang_id
                    AND pn.penguji_sidang_id = :penguji_sidang_id'
            );
            $stmt->execute([
                ':sidang_id' => (int) $sidangId,
                ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
            ]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $nilaiByPeserta[(int) $row['peserta_sidang_id']][(int) $row['kriteria_nilai_id']]
                    = (float) $row['nilai'];
            }

            $stmt = $this->db->prepare(
                'SELECT peserta_sidang_id
                   FROM penilaian_skripsi_terkunci
                  WHERE sidang_id = :sidang_id
                    AND penguji_sidang_id = :penguji_sidang_id'
            );
            $stmt->execute([
                ':sidang_id' => (int) $sidangId,
                ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
            ]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $pesertaIdTerkunci) {
                $terkunciByPeserta[(int) $pesertaIdTerkunci] = true;
            }

            if ($role !== 'pembimbing') {
                $stmt = $this->db->prepare(
                    'SELECT r.peserta_sidang_id, r.tipe, r.catatan
                       FROM revisi r
                       JOIN peserta_sidang ps
                         ON ps.id = r.peserta_sidang_id
                        AND ps.sidang_id = r.sidang_id
                      WHERE r.sidang_id = :sidang_id
                        AND r.penguji_sidang_id = :penguji_sidang_id
                      ORDER BY r.id'
                );
                $stmt->execute([
                    ':sidang_id' => (int) $sidangId,
                    ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
                ]);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $kunci = array_search(trim((string) $row['tipe']), $this->revisiTypes, true);
                    if ($kunci !== false) {
                        $revisiByPeserta[(int) $row['peserta_sidang_id']][$kunci] = $row['catatan'] ?? '';
                    }
                }
            }
        }

        $pesertaTerpilih = null;
        foreach ($peserta as &$row) {
            $pesertaId = (int) $row['peserta_sidang_id'];
            $row['nilai_kriteria'] = $nilaiByPeserta[$pesertaId] ?? [];
            $row['penilaian_terkunci'] = isset($terkunciByPeserta[$pesertaId]);
            if ($role !== 'pembimbing') {
                $row['catatan_revisi'] = [
                    'alat' => $revisiByPeserta[$pesertaId]['alat'] ?? '',
                    'laporan' => $revisiByPeserta[$pesertaId]['laporan'] ?? '',
                ];
            }
            $row['nilai_jenis'] = array_fill_keys(array_keys($jenisNilai), 0.0);
            foreach ($kriteria as $item) {
                $idKriteria = (int) $item['id'];
                if (array_key_exists($idKriteria, $row['nilai_kriteria'])) {
                    $row['nilai_jenis'][$item['kode_jenis']] += $row['nilai_kriteria'][$idKriteria];
                }
            }
            $row['jumlah_nilai'] = count(array_intersect_key(
                $row['nilai_kriteria'],
                array_fill_keys(array_map('intval', array_column($kriteria, 'id')), true)
            ));
            $row['penilaian_lengkap'] = count($kriteria) > 0
                && $row['jumlah_nilai'] === count($kriteria);

            if ($pesertaSidangId === null && $pesertaTerpilih === null) {
                $pesertaTerpilih = $row;
            } elseif ((int) $pesertaSidangId === $pesertaId) {
                $pesertaTerpilih = $row;
            }
        }
        unset($row);

        if ($pesertaSidangId !== null && $pesertaTerpilih === null) {
            return null;
        }

        $assessment = [
            'sidang' => $sidang,
            'peserta' => $peserta,
            'kriteria' => $kriteria,
            'jenis_nilai' => $jenisNilai,
            'peserta_terpilih' => $pesertaTerpilih,
        ];
        if ($role !== 'pembimbing') {
            $assessment['revisi_types'] = $this->revisiTypes;
        }

        return $assessment;
    }

    public function saveAssessment($sidangId, $pesertaSidangId, $dosenId, $akunId, array $nilai, array $catatanRevisi, $role = 'penguji')
    {
        $this->db->beginTransaction();

        try {
            $peranSql = $role === 'pembimbing'
                ? "pj.peran_penguji = 'pembimbing'"
                : "pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2')";
            $pembimbingSql = $role === 'pembimbing'
                ? "AND EXISTS (
                        SELECT 1
                          FROM peserta_sidang ps
                          JOIN bimbingan_mahasiswa bm ON bm.mahasiswa_id = ps.mahasiswa_id
                         WHERE ps.id = :peserta_sidang_id
                           AND ps.sidang_id = s.id
                           AND bm.dosen_id = pj.dosen_id
                           AND bm.id = (
                               SELECT bm2.id
                                 FROM bimbingan_mahasiswa bm2
                                WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                                  AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                                ORDER BY bm2.id DESC
                                LIMIT 1
                           )
                    )"
                : '';
            $stmt = $this->db->prepare(
                "SELECT s.versi_kriteria_id, s.waktu_finalisasi,
                        pj.id AS penguji_sidang_id, pj.peran_penguji
                   FROM sidang s
                   JOIN penguji_sidang pj ON pj.sidang_id = s.id
                  WHERE s.id = :sidang_id
                    AND s.jenis_sidang = 'skripsi'
                    AND pj.dosen_id = :dosen_id
                    AND {$peranSql}
                    {$pembimbingSql}
                    AND EXISTS (
                        SELECT 1
                          FROM peserta_sidang ps
                         WHERE ps.sidang_id = s.id
                    )
                  LIMIT 1
                  FOR UPDATE"
            );
            $sidangParams = [
                ':sidang_id' => (int) $sidangId,
                ':dosen_id' => (int) $dosenId,
            ];
            if ($role === 'pembimbing') {
                $sidangParams[':peserta_sidang_id'] = (int) $pesertaSidangId;
            }
            $stmt->execute($sidangParams);
            $sidang = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$sidang || $sidang['waktu_finalisasi'] !== null) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                'SELECT id, nilai_akhir, status_kehadiran FROM peserta_sidang
                  WHERE id = :peserta_sidang_id AND sidang_id = :sidang_id
                  LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([
                ':peserta_sidang_id' => (int) $pesertaSidangId,
                ':sidang_id' => (int) $sidangId,
            ]);
            $peserta = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($peserta === false || $peserta['nilai_akhir'] !== null || $peserta['status_kehadiran'] !== 'hadir') {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                'SELECT 1
                   FROM penilaian_skripsi_terkunci
                  WHERE sidang_id = :sidang_id
                    AND peserta_sidang_id = :peserta_sidang_id
                    AND penguji_sidang_id = :penguji_sidang_id
                  LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([
                ':sidang_id' => (int) $sidangId,
                ':peserta_sidang_id' => (int) $pesertaSidangId,
                ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
            ]);
            if ($stmt->fetchColumn() !== false) {
                $this->db->rollBack();
                return false;
            }

            $filterKriteria = $role === 'pembimbing'
                ? "LOWER(TRIM(COALESCE(nama, ''))) <> 'penyajian alat/program aplikasi'"
                : "LOWER(TRIM(COALESCE(deskripsi, ''))) <> 'etika kerja'";
            $stmt = $this->db->prepare(
                "SELECT id, batas_bawah, batas_atas
                   FROM kriteria_nilai
                  WHERE versi_kriteria_id = :versi_kriteria_id
                    AND {$filterKriteria}
                  ORDER BY id"
            );
            $stmt->execute([':versi_kriteria_id' => (int) $sidang['versi_kriteria_id']]);
            $kriteria = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $idKriteriaValid = array_map('strval', array_column($kriteria, 'id'));
            if (
                !$kriteria
                || count($nilai) !== count($idKriteriaValid)
                || array_diff(array_map('strval', array_keys($nilai)), $idKriteriaValid)
            ) {
                $this->db->rollBack();
                return false;
            }

            $nilaiTersimpan = [];
            foreach ($kriteria as $item) {
                $idKriteria = (int) $item['id'];
                $input = $nilai[$idKriteria] ?? $nilai[(string) $idKriteria] ?? null;
                if (!is_scalar($input)) {
                    $this->db->rollBack();
                    return false;
                }

                $input = trim((string) $input);
                if ($input === '') {
                    $nilaiTersimpan[$idKriteria] = null;
                    continue;
                }
                if (
                    !preg_match('/^\d+(?:\.\d{1,2})?$/D', $input)
                    || (float) $input < (float) $item['batas_bawah']
                    || (float) $input > (float) $item['batas_atas']
                ) {
                    $this->db->rollBack();
                    return false;
                }
                $nilaiTersimpan[$idKriteria] = (float) $input;
            }

            if ($role !== 'pembimbing') {
                foreach (array_keys($this->revisiTypes) as $kunci) {
                    if (!isset($catatanRevisi[$kunci]) || !is_string($catatanRevisi[$kunci])) {
                        $this->db->rollBack();
                        return false;
                    }
                    $catatanRevisi[$kunci] = trim($catatanRevisi[$kunci]);
                }
            }

            $stmt = $this->db->prepare('SET @app_akun_id = :akun_id');
            $stmt->execute([':akun_id' => (int) $akunId]);

            $cariNilai = $this->db->prepare(
                'SELECT id, nilai FROM penilaian_sidang
                  WHERE peserta_sidang_id = :peserta_sidang_id
                    AND sidang_id = :sidang_id
                    AND penguji_sidang_id = :penguji_sidang_id
                    AND kriteria_nilai_id = :kriteria_nilai_id
                  LIMIT 1'
            );
            $insertNilai = $this->db->prepare(
                'INSERT INTO penilaian_sidang
                    (peserta_sidang_id, sidang_id, penguji_sidang_id,
                     versi_kriteria_id, kriteria_nilai_id, nilai)
                 VALUES
                    (:peserta_sidang_id, :sidang_id, :penguji_sidang_id,
                     :versi_kriteria_id, :kriteria_nilai_id, :nilai)'
            );
            $updateNilai = $this->db->prepare('UPDATE penilaian_sidang SET nilai = :nilai WHERE id = :id');
            $deleteNilai = $this->db->prepare('DELETE FROM penilaian_sidang WHERE id = :id');

            foreach ($kriteria as $item) {
                $idKriteria = (int) $item['id'];
                $cariNilai->execute([
                    ':peserta_sidang_id' => (int) $pesertaSidangId,
                    ':sidang_id' => (int) $sidangId,
                    ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
                    ':kriteria_nilai_id' => $idKriteria,
                ]);
                $nilaiLama = $cariNilai->fetch(PDO::FETCH_ASSOC);
                $nilaiBaru = $nilaiTersimpan[$idKriteria];

                if ($nilaiBaru === null && $nilaiLama) {
                    $deleteNilai->execute([':id' => (int) $nilaiLama['id']]);
                } elseif ($nilaiBaru !== null && !$nilaiLama) {
                    $insertNilai->execute([
                        ':peserta_sidang_id' => (int) $pesertaSidangId,
                        ':sidang_id' => (int) $sidangId,
                        ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
                        ':versi_kriteria_id' => (int) $sidang['versi_kriteria_id'],
                        ':kriteria_nilai_id' => $idKriteria,
                        ':nilai' => $nilaiBaru,
                    ]);
                } elseif ($nilaiBaru !== null && (float) $nilaiLama['nilai'] !== $nilaiBaru) {
                    $updateNilai->execute([
                        ':nilai' => $nilaiBaru,
                        ':id' => (int) $nilaiLama['id'],
                    ]);
                }
            }

            if ($role !== 'pembimbing') {
                $cariRevisi = $this->db->prepare(
                    "SELECT id FROM revisi
                      WHERE sidang_id = :sidang_id
                        AND peserta_sidang_id = :peserta_sidang_id
                        AND penguji_sidang_id = :penguji_sidang_id
                        AND TRIM(REPLACE(REPLACE(tipe, CHAR(13), ''), CHAR(10), '')) = :tipe
                      ORDER BY id LIMIT 1"
                );
                $insertRevisi = $this->db->prepare(
                    "INSERT INTO revisi
                        (sidang_id, peserta_sidang_id, penguji_sidang_id, catatan, tipe, status)
                     VALUES
                        (:sidang_id, :peserta_sidang_id, :penguji_sidang_id, :catatan, :tipe, 'menunggu')"
                );
                $updateRevisi = $this->db->prepare('UPDATE revisi SET catatan = :catatan WHERE id = :id');

                foreach ($this->revisiTypes as $kunci => $tipe) {
                    $cariRevisi->execute([
                        ':sidang_id' => (int) $sidangId,
                        ':peserta_sidang_id' => (int) $pesertaSidangId,
                        ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
                        ':tipe' => $tipe,
                    ]);
                    $revisi = $cariRevisi->fetch(PDO::FETCH_ASSOC);
                    if ($revisi) {
                        $updateRevisi->execute([
                            ':catatan' => $catatanRevisi[$kunci],
                            ':id' => (int) $revisi['id'],
                        ]);
                    } elseif ($catatanRevisi[$kunci] !== '') {
                        $insertRevisi->execute([
                            ':sidang_id' => (int) $sidangId,
                            ':peserta_sidang_id' => (int) $pesertaSidangId,
                            ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
                            ':catatan' => $catatanRevisi[$kunci],
                            ':tipe' => $tipe,
                        ]);
                    }
                }
            }

            if (count(array_filter($nilaiTersimpan, static function ($value) {
                return $value !== null;
            })) === count($kriteria)) {
                $stmt = $this->db->prepare(
                    'INSERT INTO penilaian_skripsi_terkunci
                        (sidang_id, peserta_sidang_id, penguji_sidang_id, dikunci_oleh_akun_id)
                     VALUES
                        (:sidang_id, :peserta_sidang_id, :penguji_sidang_id, :akun_id)'
                );
                $stmt->execute([
                    ':sidang_id' => (int) $sidangId,
                    ':peserta_sidang_id' => (int) $pesertaSidangId,
                    ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
                    ':akun_id' => (int) $akunId,
                ]);
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function getRecap($sidangId, $dosenId, $pesertaSidangId = null, array $statusDrafts = [])
    {
        $stmt = $this->db->prepare(
            "SELECT s.id, s.kelompok_id, s.mahasiswa_id, s.versi_kriteria_id, s.tanggal,
                    s.jam_mulai, s.jam_selesai, s.lokasi, s.status,
                    s.waktu_finalisasi, s.difinalisasi_oleh_akun_id
               FROM sidang s
               JOIN penguji_sidang pj ON pj.sidang_id = s.id
              WHERE s.id = :sidang_id
                AND s.jenis_sidang = 'skripsi'
                AND pj.dosen_id = :dosen_id
                AND pj.peran_penguji = 'ketua_penguji'
              LIMIT 1"
        );
        $stmt->execute([
            ':sidang_id' => (int) $sidangId,
            ':dosen_id' => (int) $dosenId,
        ]);
        $sidang = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($sidang === false) {
            return null;
        }
        $sidang['tanggal_label'] = $this->formatTanggal($sidang['tanggal']);

        $stmt = $this->db->prepare(
            "SELECT ps.id AS peserta_sidang_id, ps.kelompok_id, ps.mahasiswa_id,
                    ps.status_kehadiran, ps.nilai_akhir, ps.hasil,
                    m.nama, m.nim, prodi.nama AS program_studi, prodi.kode AS kode_prodi,
                    COALESCE(kelas.nama, '') AS kelas,
                    COALESCE(dp.nama, '') AS dosen_pembimbing,
                    COALESCE(topik.nama, '') AS topik,
                    COALESCE(pembahasan.judul, '') AS judul,
                    COALESCE(pembahasan.sub_judul, '') AS sub_judul
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               JOIN program_studi prodi ON prodi.id = m.program_studi_id
               LEFT JOIN kelas ON kelas.id = m.kelas_id
               LEFT JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
               LEFT JOIN pendaftaran_pembahasan pph
                      ON pph.pendaftaran_id = pds.pendaftaran_id
                     AND pph.mahasiswa_id = ps.mahasiswa_id
               LEFT JOIN pembahasan ON pembahasan.id = pph.pembahasan_id
               LEFT JOIN topik ON topik.id = pembahasan.topik_id
               LEFT JOIN dosen dp ON dp.id = (
                   SELECT bm.dosen_id
                     FROM bimbingan_mahasiswa bm
                    WHERE bm.mahasiswa_id = ps.mahasiswa_id
                      AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                    ORDER BY bm.id DESC
                    LIMIT 1
               )
              WHERE ps.sidang_id = :sidang_id
              ORDER BY m.nama, m.id"
        );
        $stmt->execute([':sidang_id' => (int) $sidangId]);
        $peserta = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$peserta) {
            return [
                'sidang' => $sidang,
                'peserta' => [],
                'peserta_terpilih' => null,
                'dewan_penguji' => [],
                'revisi_types' => $this->revisiTypes,
            ];
        }

        $dewanPenguji = $this->getDewanPenguji($sidangId, $sidang['mahasiswa_id']);
        $pesertaTerpilih = null;
        foreach ($peserta as &$row) {
            $pesertaId = (int) $row['peserta_sidang_id'];
            $nilaiPeran = $this->getRoleScores(
                $sidangId,
                $pesertaId,
                (int) $sidang['versi_kriteria_id']
            );
            $row['nilai_peran'] = $nilaiPeran['nilai_peran'];
            $row['kesiapan_peran'] = $nilaiPeran['kesiapan_peran'];
            $row['penilaian_lengkap'] = $nilaiPeran['lengkap'];
            $row['revisi'] = $this->getRevisiByPeserta($sidangId, $pesertaId);

            $nilaiKetua = $row['nilai_peran']['ketua_penguji'];
            $nilaiAnggota1 = $row['nilai_peran']['anggota_1'];
            $nilaiAnggota2 = $row['nilai_peran']['anggota_2'];
            $nilaiPembimbing = $row['nilai_peran']['pembimbing'];
            $row['nrp'] = $nilaiKetua !== null && $nilaiAnggota1 !== null && $nilaiAnggota2 !== null
                ? round(($nilaiKetua + $nilaiAnggota1 + $nilaiAnggota2) / 3, 1)
                : null;
            $row['nb'] = $nilaiPembimbing;
            $nilaiHitung = $row['nrp'] !== null && $row['nb'] !== null
                ? round(($row['nb'] + (2 * $row['nrp'])) / 3, 2)
                : null;
            $row['nilai_skripsi'] = $row['nilai_akhir'] !== null
                ? round((float) $row['nilai_akhir'], 2)
                : $nilaiHitung;
            $row['mutu'] = $this->resolveGradeSkripsi($row['nilai_skripsi']);
            $row['sudah_final'] = $row['nilai_akhir'] !== null;
            $row['status_pilihan'] = $row['sudah_final']
                ? $row['hasil']
                : ($statusDrafts[$pesertaId] ?? $row['hasil']);
            $row['bisa_finalisasi'] = $row['status_kehadiran'] === 'hadir'
                && $row['penilaian_lengkap']
                && isset($this->hasilSkripsi()[$row['status_pilihan'] ?? ''])
                && !$row['sudah_final']
                && empty($sidang['waktu_finalisasi']);

            $statusSkripsi = $this->hasilSkripsi()[$row['status_pilihan'] ?? ''] ?? [
                'label' => 'Pilih Status',
                'class' => 'is-incomplete',
            ];
            $row['status_skripsi'] = $statusSkripsi;

            if ($pesertaSidangId === null && $pesertaTerpilih === null) {
                $pesertaTerpilih = $row;
            } elseif ((int) $pesertaSidangId === $pesertaId) {
                $pesertaTerpilih = $row;
            }
        }
        unset($row);

        if ($pesertaSidangId !== null && $pesertaTerpilih === null) {
            return null;
        }

        return [
            'sidang' => $sidang,
            'peserta' => $peserta,
            'peserta_terpilih' => $pesertaTerpilih,
            'dewan_penguji' => $dewanPenguji,
            'revisi_types' => $this->revisiTypes,
        ];
    }

    public function getPeranDosen($sidangId, $dosenId)
    {
        $stmt = $this->db->prepare(
            "SELECT pj.peran_penguji
               FROM penguji_sidang pj
               JOIN sidang s ON s.id = pj.sidang_id
              WHERE s.id = :sidang_id
                AND s.jenis_sidang = 'skripsi'
                AND pj.dosen_id = :dosen_id
                AND pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2')
              LIMIT 1"
        );
        $stmt->execute([
            ':sidang_id' => (int) $sidangId,
            ':dosen_id' => (int) $dosenId,
        ]);
        $peran = $stmt->fetchColumn();

        return $peran === false ? null : (string) $peran;
    }

    public function isAssessmentLocked($sidangId, $pesertaSidangId, $dosenId, $role = 'penguji')
    {
        $peranSql = $role === 'pembimbing'
            ? "pj.peran_penguji = 'pembimbing'"
            : "pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2')";
        $pembimbingSql = $role === 'pembimbing'
            ? "AND EXISTS (
                    SELECT 1
                      FROM bimbingan_mahasiswa bm
                     WHERE bm.mahasiswa_id = ps.mahasiswa_id
                       AND bm.dosen_id = pj.dosen_id
                       AND bm.id = (
                           SELECT bm2.id
                             FROM bimbingan_mahasiswa bm2
                            WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                              AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                            ORDER BY bm2.id DESC
                            LIMIT 1
                       )
                )"
            : '';
        $stmt = $this->db->prepare(
            "SELECT 1
               FROM sidang s
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
               JOIN penguji_sidang pj ON pj.sidang_id = s.id
               JOIN penilaian_skripsi_terkunci t
                 ON t.sidang_id = s.id
                AND t.peserta_sidang_id = ps.id
                AND t.penguji_sidang_id = pj.id
              WHERE s.id = :sidang_id
                AND ps.id = :peserta_sidang_id
                AND pj.dosen_id = :dosen_id
                AND {$peranSql}
                {$pembimbingSql}
              LIMIT 1"
        );
        $stmt->execute([
            ':sidang_id' => (int) $sidangId,
            ':peserta_sidang_id' => (int) $pesertaSidangId,
            ':dosen_id' => (int) $dosenId,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function canSetStatusSkripsi($sidangId, $pesertaSidangId, $dosenId, $hasil)
    {
        if (!isset($this->hasilSkripsi()[$hasil])) {
            return false;
        }

        $stmt = $this->db->prepare(
            "SELECT ps.nilai_akhir, ps.status_kehadiran
               FROM sidang s
               JOIN penguji_sidang pj ON pj.sidang_id = s.id
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
              WHERE s.id = :sidang_id
                AND s.jenis_sidang = 'skripsi'
                AND pj.dosen_id = :dosen_id
                AND pj.peran_penguji = 'ketua_penguji'
                AND ps.id = :peserta_sidang_id
                AND s.waktu_finalisasi IS NULL
              LIMIT 1"
        );
        $stmt->execute([
            ':sidang_id' => (int) $sidangId,
            ':dosen_id' => (int) $dosenId,
            ':peserta_sidang_id' => (int) $pesertaSidangId,
        ]);
        $peserta = $stmt->fetch(PDO::FETCH_ASSOC);

        return $peserta !== false
            && $peserta['nilai_akhir'] === null
            && $peserta['status_kehadiran'] === 'hadir';
    }

    public function confirmRoleCompletion($sidangId, $pesertaSidangId, $dosenId, $role = 'penguji')
    {
        $peranSql = $role === 'pembimbing'
            ? "pj.peran_penguji = 'pembimbing'"
            : "pj.peran_penguji IN ('anggota_1', 'anggota_2')";
        $pembimbingSql = $role === 'pembimbing'
            ? "AND EXISTS (
                    SELECT 1
                      FROM peserta_sidang ps
                      JOIN bimbingan_mahasiswa bm ON bm.mahasiswa_id = ps.mahasiswa_id
                     WHERE ps.id = :mentor_peserta_sidang_id
                       AND ps.sidang_id = s.id
                       AND bm.dosen_id = pj.dosen_id
                       AND bm.id = (
                           SELECT bm2.id
                             FROM bimbingan_mahasiswa bm2
                            WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                              AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                            ORDER BY bm2.id DESC
                            LIMIT 1
                       )
                )"
            : '';
        $stmt = $this->db->prepare(
            "SELECT s.versi_kriteria_id, s.waktu_finalisasi,
                    ps.status_kehadiran, ps.nilai_akhir, pj.peran_penguji
               FROM sidang s
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
               JOIN penguji_sidang pj ON pj.sidang_id = s.id
              WHERE s.id = :sidang_id
                AND ps.id = :peserta_sidang_id
                AND s.jenis_sidang = 'skripsi'
                AND pj.dosen_id = :dosen_id
                AND {$peranSql}
                {$pembimbingSql}
              LIMIT 1"
        );
        $params = [
            ':sidang_id' => (int) $sidangId,
            ':peserta_sidang_id' => (int) $pesertaSidangId,
            ':dosen_id' => (int) $dosenId,
        ];
        if ($role === 'pembimbing') {
            $params[':mentor_peserta_sidang_id'] = (int) $pesertaSidangId;
        }
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (
            $row === false
            || $row['waktu_finalisasi'] !== null
            || $row['status_kehadiran'] !== 'hadir'
            || $row['nilai_akhir'] !== null
        ) {
            return false;
        }

        $scores = $this->getRoleScores(
            $sidangId,
            $pesertaSidangId,
            (int) $row['versi_kriteria_id']
        );

        return !empty($scores['kesiapan_peran'][$row['peran_penguji']]);
    }

    public function finalizeSkripsiParticipant($sidangId, $pesertaSidangId, $dosenId, $akunId, $hasil)
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT s.versi_kriteria_id, s.waktu_finalisasi
                   FROM sidang s
                   JOIN penguji_sidang pj ON pj.sidang_id = s.id
                  WHERE s.id = :sidang_id
                    AND s.jenis_sidang = 'skripsi'
                    AND pj.dosen_id = :dosen_id
                    AND pj.peran_penguji = 'ketua_penguji'
                  LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([
                ':sidang_id' => (int) $sidangId,
                ':dosen_id' => (int) $dosenId,
            ]);
            $sidang = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($sidang === false || $sidang['waktu_finalisasi'] !== null) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                'SELECT status_kehadiran, nilai_akhir, hasil
                   FROM peserta_sidang
                  WHERE id = :peserta_sidang_id
                    AND sidang_id = :sidang_id
                  LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([
                ':peserta_sidang_id' => (int) $pesertaSidangId,
                ':sidang_id' => (int) $sidangId,
            ]);
            $peserta = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($peserta === false || $peserta['status_kehadiran'] !== 'hadir' || $peserta['nilai_akhir'] !== null) {
                $this->db->rollBack();
                return false;
            }
            if (!isset($this->hasilSkripsi()[$hasil])) {
                $hasil = $peserta['hasil'];
            }
            if (!isset($this->hasilSkripsi()[$hasil])) {
                $this->db->rollBack();
                return false;
            }

            $scores = $this->getRoleScores(
                $sidangId,
                $pesertaSidangId,
                (int) $sidang['versi_kriteria_id']
            );
            if (!$scores['lengkap']) {
                $this->db->rollBack();
                return false;
            }

            $nilaiPeran = $scores['nilai_peran'];
            $nrp = round((
                $nilaiPeran['ketua_penguji']
                + $nilaiPeran['anggota_1']
                + $nilaiPeran['anggota_2']
            ) / 3, 1);
            $nilaiAkhir = round(($nilaiPeran['pembimbing'] + (2 * $nrp)) / 3, 2);

            $stmt = $this->db->prepare(
                'UPDATE peserta_sidang
                    SET nilai_akhir = :nilai_akhir,
                        hasil = :hasil
                  WHERE id = :peserta_sidang_id
                    AND sidang_id = :sidang_id
                    AND nilai_akhir IS NULL'
            );
            $stmt->execute([
                ':nilai_akhir' => $nilaiAkhir,
                ':hasil' => $hasil,
                ':peserta_sidang_id' => (int) $pesertaSidangId,
                ':sidang_id' => (int) $sidangId,
            ]);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                "SELECT SUM(status_kehadiran = 'hadir') AS jumlah_hadir,
                        SUM(status_kehadiran = 'belum_dikonfirmasi') AS belum_dikonfirmasi,
                        SUM(status_kehadiran = 'hadir'
                            AND (nilai_akhir IS NULL OR hasil IS NULL)) AS belum_final
                   FROM peserta_sidang
                  WHERE sidang_id = :sidang_id"
            );
            $stmt->execute([':sidang_id' => (int) $sidangId]);
            $progress = $stmt->fetch(PDO::FETCH_ASSOC);
            if (
                (int) $progress['jumlah_hadir'] > 0
                && (int) $progress['belum_dikonfirmasi'] === 0
                && (int) $progress['belum_final'] === 0
            ) {
                $stmt = $this->db->prepare(
                    "SELECT id
                       FROM peserta_sidang
                      WHERE sidang_id = :sidang_id
                        AND status_kehadiran = 'hadir'
                      ORDER BY id"
                );
                $stmt->execute([':sidang_id' => (int) $sidangId]);
                foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $hadirId) {
                    $nilaiPeserta = $this->getRoleScores(
                        $sidangId,
                        (int) $hadirId,
                        (int) $sidang['versi_kriteria_id']
                    );
                    if (!$nilaiPeserta['lengkap']) {
                        $this->db->rollBack();
                        return false;
                    }
                }

                $stmt = $this->db->prepare(
                    "UPDATE sidang
                        SET waktu_finalisasi = NOW(),
                            difinalisasi_oleh_akun_id = :akun_id,
                            status = 'selesai'
                      WHERE id = :sidang_id
                        AND waktu_finalisasi IS NULL"
                );
                $stmt->execute([
                    ':akun_id' => (int) $akunId,
                    ':sidang_id' => (int) $sidangId,
                ]);
                if ($stmt->rowCount() !== 1) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function getNextParticipantId($sidangId, $pesertaSidangId = null, $dosenId = null, $role = 'penguji')
    {
        $pembimbingSql = $role === 'pembimbing'
            ? "AND EXISTS (
                    SELECT 1
                      FROM bimbingan_mahasiswa bm
                     WHERE bm.mahasiswa_id = ps.mahasiswa_id
                       AND bm.dosen_id = :dosen_id
                       AND bm.id = (
                           SELECT bm2.id
                             FROM bimbingan_mahasiswa bm2
                            WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                              AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                            ORDER BY bm2.id DESC
                            LIMIT 1
                       )
                )"
            : '';
        $stmt = $this->db->prepare(
            "SELECT ps.id
               FROM peserta_sidang ps
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
              WHERE ps.sidang_id = :sidang_id
                AND ps.status_kehadiran = 'hadir'
                AND ps.nilai_akhir IS NULL
                {$pembimbingSql}
              ORDER BY m.nama, m.id"
        );
        $params = [':sidang_id' => (int) $sidangId];
        if ($role === 'pembimbing') {
            $params[':dosen_id'] = (int) $dosenId;
        }
        $stmt->execute($params);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if (!$ids) {
            return null;
        }

        $currentIndex = array_search((int) $pesertaSidangId, $ids, true);
        $startIndex = $currentIndex === false ? 0 : ($currentIndex + 1) % count($ids);
        foreach ($ids as $offset => $id) {
            $candidate = $ids[($startIndex + $offset) % count($ids)];
            if ($candidate !== (int) $pesertaSidangId) {
                return $candidate;
            }
        }

        return null;
    }

    public function isPesertaSiapRekap($sidangId, $pesertaSidangId)
    {
        $stmt = $this->db->prepare(
            'SELECT versi_kriteria_id
               FROM sidang
              WHERE id = :sidang_id AND jenis_sidang = \'skripsi\'
              LIMIT 1'
        );
        $stmt->execute([':sidang_id' => (int) $sidangId]);
        $versiKriteriaId = $stmt->fetchColumn();
        if ($versiKriteriaId === false) {
            return false;
        }

        $scores = $this->getRoleScores(
            $sidangId,
            $pesertaSidangId,
            (int) $versiKriteriaId
        );

        return $scores['lengkap'];
    }

    private function getRoleScores($sidangId, $pesertaSidangId, $versiKriteriaId)
    {
        $stmt = $this->db->prepare(
            "SELECT pj.id AS penguji_sidang_id, pj.peran_penguji,
                    COUNT(DISTINCT kn.id) AS jumlah_kriteria,
                    COUNT(DISTINCT pn.kriteria_nilai_id) AS jumlah_nilai,
                    MAX(k.penguji_sidang_id IS NOT NULL) AS sudah_dikirim,
                    SUM(pn.nilai) AS nilai_total
               FROM penguji_sidang pj
               JOIN sidang s ON s.id = pj.sidang_id
               JOIN kriteria_nilai kn
                 ON kn.versi_kriteria_id = s.versi_kriteria_id
                AND (
                    (pj.peran_penguji = 'pembimbing'
                     AND LOWER(TRIM(COALESCE(kn.nama, ''))) <> 'penyajian alat/program aplikasi')
                    OR
                    (pj.peran_penguji <> 'pembimbing'
                     AND LOWER(TRIM(COALESCE(kn.deskripsi, ''))) <> 'etika kerja')
                )
               LEFT JOIN penilaian_sidang pn
                 ON pn.peserta_sidang_id = :peserta_sidang_id
                AND pn.sidang_id = s.id
                AND pn.penguji_sidang_id = pj.id
                AND pn.kriteria_nilai_id = kn.id
              LEFT JOIN penilaian_skripsi_terkunci k
                 ON k.sidang_id = s.id
                AND k.peserta_sidang_id = :status_peserta_sidang_id
                AND k.penguji_sidang_id = pj.id
              WHERE s.id = :sidang_id
                AND s.versi_kriteria_id = :versi_kriteria_id
                AND pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2', 'pembimbing')
                AND (
                    pj.peran_penguji <> 'pembimbing'
                    OR EXISTS (
                        SELECT 1
                          FROM peserta_sidang ps
                          JOIN bimbingan_mahasiswa bm ON bm.mahasiswa_id = ps.mahasiswa_id
                         WHERE ps.id = :mentor_peserta_sidang_id
                           AND ps.sidang_id = s.id
                           AND bm.dosen_id = pj.dosen_id
                           AND bm.id = (
                               SELECT bm2.id
                                 FROM bimbingan_mahasiswa bm2
                                WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                                  AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                                ORDER BY bm2.id DESC
                                LIMIT 1
                           )
                    )
                )
              GROUP BY pj.id, pj.peran_penguji"
        );
        $stmt->execute([
            ':peserta_sidang_id' => (int) $pesertaSidangId,
            ':status_peserta_sidang_id' => (int) $pesertaSidangId,
            ':sidang_id' => (int) $sidangId,
            ':versi_kriteria_id' => (int) $versiKriteriaId,
            ':mentor_peserta_sidang_id' => (int) $pesertaSidangId,
        ]);

        $requiredRoles = ['ketua_penguji', 'anggota_1', 'anggota_2', 'pembimbing'];
        $counts = array_fill_keys($requiredRoles, 0);
        $values = array_fill_keys($requiredRoles, null);
        $complete = array_fill_keys($requiredRoles, false);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $role = (string) $row['peran_penguji'];
            $counts[$role]++;
            $values[$role] = (int) $row['jumlah_nilai'] > 0
                ? round((float) $row['nilai_total'], 2)
                : null;
            $complete[$role] = (int) $row['jumlah_kriteria'] > 0
                && (int) $row['jumlah_nilai'] === (int) $row['jumlah_kriteria']
                && (bool) $row['sudah_dikirim'];
        }

        foreach ($requiredRoles as $role) {
            if ($counts[$role] !== 1) {
                $complete[$role] = false;
            }
        }

        return [
            'nilai_peran' => $values,
            'kesiapan_peran' => $complete,
            'lengkap' => !in_array(false, $complete, true),
        ];
    }

    private function getDewanPenguji($sidangId, $mahasiswaId)
    {
        $stmt = $this->db->prepare(
            "SELECT pj.peran_penguji, d.nama, d.nip
               FROM penguji_sidang pj
               JOIN dosen d ON d.id = pj.dosen_id
              WHERE pj.sidang_id = :sidang_id
                AND pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2', 'pembimbing')
                AND (
                    pj.peran_penguji <> 'pembimbing'
                    OR EXISTS (
                        SELECT 1
                          FROM bimbingan_mahasiswa bm
                         WHERE bm.mahasiswa_id = :mahasiswa_id
                           AND bm.dosen_id = pj.dosen_id
                           AND bm.id = (
                               SELECT bm2.id
                                 FROM bimbingan_mahasiswa bm2
                                WHERE bm2.mahasiswa_id = :mahasiswa_id_terbaru
                                  AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                                ORDER BY bm2.id DESC
                                LIMIT 1
                           )
                    )
                )
              ORDER BY FIELD(
                  pj.peran_penguji,
                  'ketua_penguji',
                  'anggota_1',
                  'anggota_2',
                  'pembimbing'
              ), pj.id"
        );
        $stmt->execute([
            ':sidang_id' => (int) $sidangId,
            ':mahasiswa_id' => (int) $mahasiswaId,
            ':mahasiswa_id_terbaru' => (int) $mahasiswaId,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $labels = [
            'ketua_penguji' => 'Ketua Sidang',
            'anggota_1' => 'Penguji 2',
            'anggota_2' => 'Penguji 3',
            'pembimbing' => 'Pembimbing',
        ];
        $dewan = [];
        foreach ($rows as $row) {
            $role = (string) $row['peran_penguji'];
            $dewan[] = [
                'peran' => $labels[$role] ?? 'Penguji',
                'nama' => $row['nama'],
                'nip' => $row['nip'],
            ];
        }

        return $dewan;
    }

    private function getRevisiByPeserta($sidangId, $pesertaSidangId)
    {
        $roles = ['ketua_penguji', 'anggota_1', 'anggota_2'];
        $revisi = [];
        foreach ($roles as $role) {
            $revisi[$role] = ['alat' => [], 'laporan' => []];
        }

        $stmt = $this->db->prepare(
            "SELECT pj.peran_penguji, r.tipe, r.catatan
               FROM penguji_sidang pj
               LEFT JOIN revisi r
                 ON r.penguji_sidang_id = pj.id
                AND r.sidang_id = pj.sidang_id
                AND r.peserta_sidang_id = :peserta_sidang_id
              WHERE pj.sidang_id = :sidang_id
                AND pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2')
              ORDER BY pj.id, r.id"
        );
        $stmt->execute([
            ':peserta_sidang_id' => (int) $pesertaSidangId,
            ':sidang_id' => (int) $sidangId,
        ]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = array_search(trim((string) ($row['tipe'] ?? '')), $this->revisiTypes, true);
            if ($key !== false && trim((string) ($row['catatan'] ?? '')) !== '') {
                $revisi[$row['peran_penguji']][$key][] = trim((string) $row['catatan']);
            }
        }

        foreach ($revisi as $role => $types) {
            foreach ($types as $key => $notes) {
                $revisi[$role][$key] = $notes ? implode("\n", $notes) : '-';
            }
        }

        return $revisi;
    }

    private function hasilSkripsi()
    {
        return [
            'lulus' => ['label' => 'Lulus', 'class' => 'is-accepted'],
            'lulus_revisi' => ['label' => 'Lulus dengan revisi', 'class' => 'is-revision'],
            'tidak_lulus' => ['label' => 'Tidak lulus', 'class' => 'is-rejected'],
        ];
    }

    private function resolveGradeSkripsi($nilai)
    {
        if ($nilai === null) {
            return ['angka_mutu' => '-', 'huruf_mutu' => '-'];
        }

        $nilai = round((float) $nilai, 1);
        if ($nilai >= 81 && $nilai <= 100) {
            return ['angka_mutu' => '4', 'huruf_mutu' => 'A'];
        }
        if ($nilai >= 76 && $nilai <= 80.9) {
            return ['angka_mutu' => '3.7', 'huruf_mutu' => 'A-'];
        }
        if ($nilai >= 72 && $nilai <= 75.9) {
            return ['angka_mutu' => '3.3', 'huruf_mutu' => 'B+'];
        }
        if ($nilai >= 68 && $nilai <= 71.9) {
            return ['angka_mutu' => '3', 'huruf_mutu' => 'B'];
        }
        if ($nilai >= 64 && $nilai <= 67.9) {
            return ['angka_mutu' => '2.7', 'huruf_mutu' => 'B-'];
        }
        if ($nilai >= 60 && $nilai <= 63.9) {
            return ['angka_mutu' => '2.3', 'huruf_mutu' => 'C+'];
        }
        if ($nilai >= 56 && $nilai <= 59.9) {
            return ['angka_mutu' => '2', 'huruf_mutu' => 'C'];
        }
        if ($nilai >= 41 && $nilai <= 55.9) {
            return ['angka_mutu' => '1', 'huruf_mutu' => 'D'];
        }
        if ($nilai >= 0.1 && $nilai <= 40.9) {
            return ['angka_mutu' => '0', 'huruf_mutu' => 'E'];
        }

        return ['angka_mutu' => '-', 'huruf_mutu' => '-'];
    }

    public function getDosenIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE akun_id = :akun_id LIMIT 1');
        $stmt->execute([':akun_id' => (int) $akunId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function countAll($dosenId, $search = '', $role = 'penguji')
    {
        [$where, $params] = $this->buildWhere($dosenId, $search, $role);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM sidang s' . $where);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function getAll($dosenId, $search = '', $sort = '', $limit = 10, $offset = 0, $role = 'penguji')
    {
        [$where, $params] = $this->buildWhere($dosenId, $search, $role);
        $orderBy = $this->sorts[$sort] ?? $this->sorts['tanggal_asc'];
        $stmt = $this->db->prepare(
            "SELECT s.id, s.lokasi, s.tanggal, s.jam_mulai, s.jam_selesai, s.status
               FROM sidang s
               {$where}
              ORDER BY {$orderBy}
              LIMIT :limit OFFSET :offset"
        );
        $this->bindParams($stmt, $params);
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            return [];
        }

        $sidangIds = array_column($rows, 'id');
        $pesertaBySidang = $this->getPesertaBySidangIds(
            $sidangIds,
            $role === 'pembimbing' ? (int) $dosenId : null
        );
        $pengujiBySidang = $this->getPengujiBySidangIds(
            $sidangIds,
            $role === 'pembimbing' ? (int) $dosenId : null
        );

        foreach ($rows as &$row) {
            $sidangId = (int) $row['id'];
            $row['peserta'] = $pesertaBySidang[$sidangId] ?? [];
            $row['penguji'] = $pengujiBySidang[$sidangId] ?? [];
            $row['hari_tanggal'] = $this->formatTanggal($row['tanggal']);
            $row['waktu'] = $this->formatWaktu($row['jam_mulai'], $row['jam_selesai']);
            [
                $row['status_label'],
                $row['status_class'],
                $row['input_nilai_bisa'],
            ] = $this->formatStatus(
                $row['status'],
                $row['tanggal'],
                $row['jam_mulai'],
                $row['jam_selesai']
            );
        }
        unset($row);

        return $rows;
    }

    private function buildWhere($dosenId, $search, $role = 'penguji')
    {
        $peranSql = $role === 'pembimbing'
            ? "pj.peran_penguji = 'pembimbing'"
            : "pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2')";
        $pembimbingSql = $role === 'pembimbing'
            ? "AND EXISTS (
                    SELECT 1
                      FROM peserta_sidang ps
                      JOIN bimbingan_mahasiswa bm ON bm.mahasiswa_id = ps.mahasiswa_id
                     WHERE ps.sidang_id = s.id
                       AND bm.dosen_id = pj.dosen_id
                       AND bm.id = (
                           SELECT bm2.id
                             FROM bimbingan_mahasiswa bm2
                            WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                              AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                            ORDER BY bm2.id DESC
                            LIMIT 1
                       )
                )"
            : '';
        $where = " WHERE s.jenis_sidang = 'skripsi'
                    AND EXISTS (
                        SELECT 1
                          FROM penguji_sidang pj
                         WHERE pj.sidang_id = s.id
                           AND pj.dosen_id = :dosen_id
                           AND {$peranSql}
                           {$pembimbingSql}
                    )";
        $where .= " AND EXISTS (
                        SELECT 1
                          FROM peserta_sidang ps
                         WHERE ps.sidang_id = s.id
                    )";
        $params = [':dosen_id' => (int) $dosenId];

        if ($search !== '') {
            $pesertaSearchScope = $role === 'pembimbing'
                ? "AND EXISTS (
                        SELECT 1
                          FROM bimbingan_mahasiswa bm
                         WHERE bm.mahasiswa_id = ps.mahasiswa_id
                           AND bm.dosen_id = :search_dosen_id
                           AND bm.id = (
                               SELECT bm2.id
                                 FROM bimbingan_mahasiswa bm2
                                WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                                  AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                                ORDER BY bm2.id DESC
                                LIMIT 1
                           )
                    )"
                : '';
            $kelompokSearchScope = $role === 'pembimbing'
                ? "AND EXISTS (
                        SELECT 1
                          FROM bimbingan_mahasiswa bm
                         WHERE bm.mahasiswa_id = ps.mahasiswa_id
                           AND bm.dosen_id = :group_search_dosen_id
                           AND bm.id = (
                               SELECT bm2.id
                                 FROM bimbingan_mahasiswa bm2
                                WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                                  AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                                ORDER BY bm2.id DESC
                                LIMIT 1
                           )
                    )"
                : '';
            $where .= " AND (
                            s.lokasi LIKE :q_lokasi
                            OR EXISTS (
                                SELECT 1
                                  FROM peserta_sidang ps
                                  JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                                 WHERE ps.sidang_id = s.id
                                   {$pesertaSearchScope}
                                   AND (m.nama LIKE :q_nama OR m.nim LIKE :q_nim)
                            )
                            OR EXISTS (
                                SELECT 1
                                  FROM peserta_sidang ps
                                  JOIN kelompok k ON k.id = ps.kelompok_id
                                 WHERE ps.sidang_id = s.id
                                   {$kelompokSearchScope}
                                   AND k.nama_kelompok LIKE :q_kelompok
                            )
                        )";
            $like = '%' . $search . '%';
            $params += [
                ':q_lokasi' => $like,
                ':q_nama' => $like,
                ':q_nim' => $like,
                ':q_kelompok' => $like,
            ];
            if ($role === 'pembimbing') {
                $params[':search_dosen_id'] = (int) $dosenId;
                $params[':group_search_dosen_id'] = (int) $dosenId;
            }
        }

        return [$where, $params];
    }

    private function getPesertaBySidangIds(array $sidangIds, $dosenId = null)
    {
        $params = [];
        $in = $this->inClause($sidangIds, 'peserta', $params);
        $pembimbingScope = '';
        if ($dosenId !== null) {
            $pembimbingScope = "AND EXISTS (
                    SELECT 1
                      FROM bimbingan_mahasiswa bm
                     WHERE bm.mahasiswa_id = ps.mahasiswa_id
                       AND bm.dosen_id = :peserta_dosen_id
                       AND bm.id = (
                           SELECT bm2.id
                             FROM bimbingan_mahasiswa bm2
                            WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                              AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                            ORDER BY bm2.id DESC
                            LIMIT 1
                       )
                )";
            $params[':peserta_dosen_id'] = (int) $dosenId;
        }
        $stmt = $this->db->prepare(
            "SELECT ps.sidang_id,
                    m.nama,
                    m.nim,
                    CONCAT(prodi.nama, ' (', prodi.kode, ')') AS program_studi,
                    COALESCE(kelas.nama, '') AS kelas
               FROM peserta_sidang ps
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               JOIN program_studi prodi ON prodi.id = m.program_studi_id
               LEFT JOIN kelas ON kelas.id = m.kelas_id
              WHERE ps.sidang_id IN ({$in})
                 {$pembimbingScope}
              ORDER BY ps.sidang_id, m.nama, m.id"
        );
        $this->bindParams($stmt, $params);
        $stmt->execute();

        $bySidang = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $bySidang[(int) $row['sidang_id']][] = $row;
        }

        return $bySidang;
    }

    private function getPengujiBySidangIds(array $sidangIds, $dosenId = null)
    {
        $params = [];
        $in = $this->inClause($sidangIds, 'penguji', $params);
        $pembimbingScope = '';
        if ($dosenId !== null) {
            $pembimbingScope = "AND (
                    pj.peran_penguji <> 'pembimbing'
                    OR pj.dosen_id = :penguji_dosen_id
                )";
            $params[':penguji_dosen_id'] = (int) $dosenId;
        }
        $stmt = $this->db->prepare(
            "SELECT pj.sidang_id,
                    pj.peran_penguji,
                    d.nama,
                    d.nip,
                    CASE pj.peran_penguji
                        WHEN 'ketua_penguji' THEN 'Ketua Penguji'
                        WHEN 'anggota_1' THEN 'Anggota Penguji 1'
                        WHEN 'anggota_2' THEN 'Anggota Penguji 2'
                        WHEN 'pembimbing' THEN 'Pembimbing'
                        ELSE 'Penguji'
                    END AS label_peran
               FROM penguji_sidang pj
               JOIN dosen d ON d.id = pj.dosen_id
              WHERE pj.sidang_id IN ({$in})
                 {$pembimbingScope}
              ORDER BY pj.sidang_id,
                       FIELD(pj.peran_penguji, 'ketua_penguji', 'anggota_1', 'anggota_2'),
                       pj.id"
        );
        $this->bindParams($stmt, $params);
        $stmt->execute();

        $bySidang = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $bySidang[(int) $row['sidang_id']][] = $row;
        }

        return $bySidang;
    }

    private function inClause(array $ids, $prefix, array &$params)
    {
        $placeholders = [];
        foreach (array_values($ids) as $index => $id) {
            $placeholder = ':' . $prefix . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = (int) $id;
        }

        return implode(', ', $placeholders);
    }

    private function bindParams($stmt, array $params)
    {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    private function formatTanggal($tanggal)
    {
        $timestamp = strtotime((string) $tanggal);
        if ($timestamp === false) {
            return '-';
        }

        $hari = [0 => 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $hari[(int) date('w', $timestamp)] . ', ' . date('j', $timestamp) . ' '
            . $bulan[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    }

    private function formatWaktu($mulai, $selesai)
    {
        $awal = strtotime((string) $mulai);
        $akhir = strtotime((string) $selesai);
        if ($awal === false) {
            return '-';
        }

        $waktu = date('H:i', $awal);
        if ($akhir !== false) {
            $waktu .= ' - ' . date('H:i', $akhir);
        }

        return $waktu . ' WIB';
    }

    private function formatStatus($status, $tanggal, $jamMulai, $jamSelesai)
    {
        $status = strtolower(trim((string) $status));

        if ($status === 'dibatalkan') {
            return ['Dibatalkan', 'badge-nonaktif', false];
        }
        if ($status === 'selesai') {
            return ['Selesai', 'badge-selesai', false];
        }

        $mulai = $this->parseWaktuSidang($tanggal, $jamMulai);
        $selesai = $this->parseWaktuSidang($tanggal, $jamSelesai);
        if ($selesai <= $mulai) {
            throw new UnexpectedValueException('Rentang waktu sidang tidak valid.');
        }

        // Tahap develop: pengecekan tanggal/waktu dinonaktifkan agar penilaian bisa diakses kapanpun
        $sekarang = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        if ($sekarang < $mulai) {
            return ['Terjadwal', 'badge-terjadwal', true];
        }
        if ($sekarang < $selesai) {
            return ['Berlangsung', 'badge-berlangsung', true];
        }

        return ['Selesai', 'badge-selesai', true];
    }

    public function confirmAttendance($sidangId, $pesertaSidangId, $dosenId, $statusKehadiran)
    {
        if (!in_array($statusKehadiran, ['hadir', 'tidak_hadir'], true)) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT ps.id, ps.status_kehadiran, ps.nilai_akhir, s.waktu_finalisasi
                   FROM sidang s
                   JOIN penguji_sidang pj ON pj.sidang_id = s.id
                   JOIN peserta_sidang ps ON ps.sidang_id = s.id
                  WHERE s.id = :sidang_id
                    AND s.jenis_sidang = 'skripsi'
                    AND pj.dosen_id = :dosen_id
                    AND pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2')
                    AND ps.id = :peserta_sidang_id
                    AND ps.sidang_id = s.id
                  LIMIT 1
                  FOR UPDATE"
            );
            $stmt->execute([
                ':sidang_id' => (int) $sidangId,
                ':dosen_id' => (int) $dosenId,
                ':peserta_sidang_id' => (int) $pesertaSidangId,
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row === false || $row['waktu_finalisasi'] !== null || $row['nilai_akhir'] !== null) {
                $this->db->rollBack();
                return false;
            }

            if ($row['status_kehadiran'] === 'hadir' && $statusKehadiran !== 'hadir') {
                $stmtNilai = $this->db->prepare(
                    'SELECT 1 FROM penilaian_sidang WHERE peserta_sidang_id = :peserta_sidang_id LIMIT 1'
                );
                $stmtNilai->execute([':peserta_sidang_id' => (int) $pesertaSidangId]);
                if ($stmtNilai->fetchColumn() !== false) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $stmtUpdate = $this->db->prepare(
                'UPDATE peserta_sidang
                    SET status_kehadiran = :status_kehadiran
                  WHERE id = :peserta_sidang_id
                    AND sidang_id = :sidang_id'
            );
            $stmtUpdate->execute([
                ':status_kehadiran' => $statusKehadiran,
                ':peserta_sidang_id' => (int) $pesertaSidangId,
                ':sidang_id' => (int) $sidangId,
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function parseWaktuSidang($tanggal, $waktu)
    {
        $jadwal = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            trim((string) $tanggal . ' ' . (string) $waktu),
            new DateTimeZone('Asia/Jakarta')
        );
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $jadwal === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        ) {
            throw new UnexpectedValueException('Tanggal atau waktu sidang tidak valid.');
        }

        return $jadwal;
    }
}