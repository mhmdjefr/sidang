<?php

require_once __DIR__ . '/../config/database.php';

class PenilaianProposalModel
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

    public function getDosenIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE akun_id = :akun_id LIMIT 1');
        $stmt->execute([':akun_id' => (int) $akunId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function getAssessment($sidangId, $dosenId, $pesertaSidangId = null, array $drafts = [])
    {
        $stmt = $this->db->prepare(
            "SELECT s.id, s.versi_kriteria_id, s.tanggal, s.jam_mulai, s.jam_selesai,
                    s.lokasi, s.status, s.waktu_finalisasi,
                    pj.id AS penguji_sidang_id, d.nama AS ketua_penguji, d.nip
               FROM sidang s
               JOIN penguji_sidang pj ON pj.sidang_id = s.id
               JOIN dosen d ON d.id = pj.dosen_id
              WHERE s.id = :sidang_id
                AND s.jenis_sidang = 'proposal'
                AND pj.dosen_id = :dosen_id
                AND pj.peran_penguji = 'ketua_penguji'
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

        $stmt = $this->db->prepare(
            "SELECT ps.id AS peserta_sidang_id, ps.kelompok_id, ps.mahasiswa_id,
                    ps.status_kehadiran, ps.hasil, ps.nilai_akhir AS nilai_akhir_tersimpan,
                    m.nama, m.nim,
                    prodi.nama AS program_studi, prodi.kode AS kode_prodi,
                    COALESCE(kelas.nama, '') AS kelas, k.nama_kelompok,
                    COALESCE(dp.nama, '') AS dosen_pembimbing,
                    COALESCE(topik.nama, '') AS topik,
                    COALESCE(pembahasan.judul, '') AS judul,
                    COALESCE(pembahasan.sub_judul, '') AS sub_judul
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
               JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               JOIN program_studi prodi ON prodi.id = m.program_studi_id
               LEFT JOIN kelompok k ON k.id = ps.kelompok_id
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
              ORDER BY m.nama, m.id"
        );
        $stmt->execute([':sidang_id' => (int) $sidangId]);
        $peserta = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare(
            'SELECT id, nama, deskripsi, bobot, batas_bawah, batas_atas
               FROM kriteria_nilai
              WHERE versi_kriteria_id = :versi_kriteria_id
              ORDER BY id'
        );
        $stmt->execute([':versi_kriteria_id' => (int) $sidang['versi_kriteria_id']]);
        $kriteria = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare(
            "SELECT pj.peran_penguji, d.nama, d.nip
               FROM penguji_sidang pj
               JOIN dosen d ON d.id = pj.dosen_id
              WHERE pj.sidang_id = :sidang_id
              ORDER BY FIELD(pj.peran_penguji, 'ketua_penguji', 'anggota_1', 'anggota_2'), pj.id"
        );
        $stmt->execute([':sidang_id' => (int) $sidangId]);
        $dewanPenguji = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($dewanPenguji as &$penguji) {
            $penguji['label_peran'] = [
                'ketua_penguji' => 'Ketua Sidang',
                'anggota_1' => 'Penguji 2',
                'anggota_2' => 'Penguji 3',
            ][$penguji['peran_penguji']] ?? 'Penguji';
        }
        unset($penguji);

        $nilaiByPeserta = [];
        $revisiByPeserta = [];
        $adaCatatanRevisiByPeserta = [];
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
                $tipe = trim((string) $row['tipe']);
                $kunci = array_search($tipe, $this->revisiTypes, true);
                if ($kunci !== false) {
                    $revisiByPeserta[(int) $row['peserta_sidang_id']][$kunci] = $row['catatan'];
                }
                if (trim((string) ($row['catatan'] ?? '')) !== '') {
                    $adaCatatanRevisiByPeserta[(int) $row['peserta_sidang_id']] = true;
                }
            }
        }

        $pesertaTerpilih = null;
        foreach ($peserta as &$row) {
            $idPeserta = (int) $row['peserta_sidang_id'];
            $row['nilai_kriteria'] = $nilaiByPeserta[$idPeserta] ?? [];
            $row['catatan_revisi'] = [
                'alat' => $revisiByPeserta[$idPeserta]['alat'] ?? '',
                'laporan' => $revisiByPeserta[$idPeserta]['laporan'] ?? '',
            ];
            if (isset($drafts[$idPeserta]) && $row['hasil'] === null) {
                $row['nilai_kriteria'] = $drafts[$idPeserta]['nilai'];
                $row['catatan_revisi'] = $drafts[$idPeserta]['catatan_revisi'];
            }
            $row['jumlah_nilai'] = count($row['nilai_kriteria']);
            $row['penilaian_lengkap'] = count($kriteria) > 0
                && $row['jumlah_nilai'] === count($kriteria);
            $row['nilai_akhir'] = $row['nilai_akhir_tersimpan'] === null
                ? null
                : (float) $row['nilai_akhir_tersimpan'];

            if ($row['penilaian_lengkap']) {
                $total = 0.0;
                foreach ($kriteria as $item) {
                    $total += $row['nilai_kriteria'][(int) $item['id']] * (float) $item['bobot'];
                }
                $row['nilai_akhir'] = round($total, 2);
            }
            $row['ada_catatan_revisi'] = isset($drafts[$idPeserta]) && $row['hasil'] === null
                ? (bool) array_filter($row['catatan_revisi'], static function ($catatan) {
                    return trim((string) $catatan) !== '';
                })
                : !empty($adaCatatanRevisiByPeserta[$idPeserta]);
            $row['status_proposal'] = $this->statusProposal(
                $row['nilai_akhir'],
                $row['ada_catatan_revisi'],
                $row['hasil'],
                $row['status_kehadiran'],
                $row['penilaian_lengkap']
            );

            if (
                $pesertaSidangId === null
                && $pesertaTerpilih === null
            ) {
                $pesertaTerpilih = $row;
            } elseif ((int) $pesertaSidangId === $idPeserta) {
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
            'kriteria' => $kriteria,
            'dewan_penguji' => $dewanPenguji,
            'peserta_terpilih' => $pesertaTerpilih,
            'revisi_types' => $this->revisiTypes,
        ];
    }

    public function validateAssessmentDraft($sidangId, $pesertaSidangId, $dosenId, array $nilai, array $catatanRevisi)
    {
        $stmt = $this->db->prepare(
            "SELECT s.versi_kriteria_id, s.waktu_finalisasi, ps.status_kehadiran, ps.hasil
               FROM sidang s
               JOIN penguji_sidang pj ON pj.sidang_id = s.id
               JOIN peserta_sidang ps ON ps.sidang_id = s.id
              WHERE s.id = :sidang_id
                AND s.jenis_sidang = 'proposal'
                AND pj.dosen_id = :dosen_id
                AND pj.peran_penguji = 'ketua_penguji'
                AND ps.id = :peserta_sidang_id
                AND ps.sidang_id = s.id
              LIMIT 1"
        );
        $stmt->execute([
            ':sidang_id' => (int) $sidangId,
            ':dosen_id' => (int) $dosenId,
            ':peserta_sidang_id' => (int) $pesertaSidangId,
        ]);
        $sidang = $stmt->fetch(PDO::FETCH_ASSOC);
        if (
            !$sidang
            || $sidang['waktu_finalisasi'] !== null
            || $sidang['hasil'] !== null
            || $sidang['status_kehadiran'] !== 'hadir'
        ) {
            return false;
        }

        $stmt = $this->db->prepare(
            'SELECT id, batas_bawah, batas_atas
               FROM kriteria_nilai
              WHERE versi_kriteria_id = :versi_kriteria_id
              ORDER BY id'
        );
        $stmt->execute([':versi_kriteria_id' => (int) $sidang['versi_kriteria_id']]);
        $kriteria = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$kriteria || count($nilai) !== count($kriteria)) {
            return false;
        }

        $nilaiTersimpan = [];
        foreach ($kriteria as $item) {
            $idKriteria = (int) $item['id'];
            $input = $nilai[$idKriteria] ?? $nilai[(string) $idKriteria] ?? null;
            if (!is_scalar($input)) {
                return false;
            }

            $skor = filter_var(trim((string) $input), FILTER_VALIDATE_INT);
            if (
                $skor === false
                || !in_array($skor, [1, 2, 4, 5], true)
                || $skor < (float) $item['batas_bawah']
                || $skor > (float) $item['batas_atas']
            ) {
                return false;
            }
            $nilaiTersimpan[$idKriteria] = $skor;
        }

        $catatanTersimpan = [];
        foreach (array_keys($this->revisiTypes) as $kunci) {
            if (!array_key_exists($kunci, $catatanRevisi) || !is_string($catatanRevisi[$kunci])) {
                return false;
            }
            $catatanTersimpan[$kunci] = trim($catatanRevisi[$kunci]);
        }

        return [
            'nilai' => $nilaiTersimpan,
            'catatan_revisi' => $catatanTersimpan,
        ];
    }

    public function finalizeAssessment($sidangId, $pesertaSidangId, $dosenId, $akunId, array $nilai, array $catatanRevisi)
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT s.versi_kriteria_id, s.waktu_finalisasi, pj.id AS penguji_sidang_id
                   FROM sidang s
                   JOIN penguji_sidang pj ON pj.sidang_id = s.id
                  WHERE s.id = :sidang_id
                    AND s.jenis_sidang = 'proposal'
                    AND pj.dosen_id = :dosen_id
                    AND pj.peran_penguji = 'ketua_penguji'
                    AND EXISTS (
                        SELECT 1
                          FROM peserta_sidang ps
                         WHERE ps.sidang_id = s.id
                    )
                  LIMIT 1
                  FOR UPDATE"
            );
            $stmt->execute([
                ':sidang_id' => (int) $sidangId,
                ':dosen_id' => (int) $dosenId,
            ]);
            $sidang = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$sidang || $sidang['waktu_finalisasi'] !== null) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                'SELECT status_kehadiran, hasil
                   FROM peserta_sidang
                  WHERE id = :peserta_sidang_id
                    AND sidang_id = :sidang_id
                  LIMIT 1
                  FOR UPDATE'
            );
            $stmt->execute([
                ':peserta_sidang_id' => (int) $pesertaSidangId,
                ':sidang_id' => (int) $sidangId,
            ]);
            $peserta = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$peserta || $peserta['hasil'] !== null) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                'SELECT id, bobot, batas_bawah, batas_atas
                   FROM kriteria_nilai
                  WHERE versi_kriteria_id = :versi_kriteria_id
                  ORDER BY id'
            );
            $stmt->execute([':versi_kriteria_id' => (int) $sidang['versi_kriteria_id']]);
            $kriteria = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$kriteria) {
                $this->db->rollBack();
                return false;
            }

            $idKriteriaValid = array_map(
                'strval',
                array_column($kriteria, 'id')
            );
            if (array_diff(array_map('strval', array_keys($nilai)), $idKriteriaValid)) {
                $this->db->rollBack();
                return false;
            }
            foreach (array_keys($this->revisiTypes) as $kunci) {
                if (!array_key_exists($kunci, $catatanRevisi) || !is_string($catatanRevisi[$kunci])) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $nilaiTersimpan = [];
            foreach ($kriteria as $item) {
                $idKriteria = (int) $item['id'];
                $input = $nilai[$idKriteria] ?? $nilai[(string) $idKriteria] ?? '';
                if (!is_scalar($input)) {
                    $this->db->rollBack();
                    return false;
                }
                $input = trim((string) $input);
                if ($input === '') {
                    $nilaiTersimpan[$idKriteria] = null;
                    continue;
                }

                $skor = filter_var($input, FILTER_VALIDATE_INT);
                if (
                    $skor === false
                    || !in_array($skor, [1, 2, 4, 5], true)
                    || $skor < (float) $item['batas_bawah']
                    || $skor > (float) $item['batas_atas']
                    || $peserta['status_kehadiran'] !== 'hadir'
                ) {
                    $this->db->rollBack();
                    return false;
                }
                $nilaiTersimpan[$idKriteria] = $skor;
            }
            if (count(array_filter($nilaiTersimpan, static function ($skor) {
                return $skor !== null;
            })) !== count($kriteria)) {
                $this->db->rollBack();
                return false;
            }

            $adaCatatanRevisi = false;
            foreach ($catatanRevisi as $catatan) {
                if (trim($catatan) !== '') {
                    $adaCatatanRevisi = true;
                    break;
                }
            }
            $total = 0.0;
            foreach ($kriteria as $item) {
                $total += $nilaiTersimpan[(int) $item['id']] * (float) $item['bobot'];
            }
            $nilaiAkhir = round($total, 2);
            if ($nilaiAkhir < 400 && !$adaCatatanRevisi) {
                $this->db->rollBack();
                return false;
            }
            $hasil = $nilaiAkhir < 400
                ? 'tidak_lulus'
                : ($adaCatatanRevisi ? 'lulus_revisi' : 'lulus');

            $stmt = $this->db->prepare('SET @app_akun_id = :akun_id');
            $stmt->execute([':akun_id' => (int) $akunId]);

            $cariNilai = $this->db->prepare(
                'SELECT id, nilai
                   FROM penilaian_sidang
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
            $updateNilai = $this->db->prepare(
                'UPDATE penilaian_sidang
                    SET nilai = :nilai
                  WHERE id = :id'
            );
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
                $skor = $nilaiTersimpan[$idKriteria];

                if ($skor === null && $nilaiLama) {
                    $deleteNilai->execute([':id' => (int) $nilaiLama['id']]);
                } elseif ($skor !== null && !$nilaiLama) {
                    $insertNilai->execute([
                        ':peserta_sidang_id' => (int) $pesertaSidangId,
                        ':sidang_id' => (int) $sidangId,
                        ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
                        ':versi_kriteria_id' => (int) $sidang['versi_kriteria_id'],
                        ':kriteria_nilai_id' => $idKriteria,
                        ':nilai' => $skor,
                    ]);
                } elseif ($skor !== null && (float) $nilaiLama['nilai'] !== (float) $skor) {
                    $updateNilai->execute([
                        ':nilai' => $skor,
                        ':id' => (int) $nilaiLama['id'],
                    ]);
                }
            }

            $stmt = $this->db->prepare(
                'UPDATE peserta_sidang
                    SET nilai_akhir = :nilai_akhir,
                        hasil = :hasil
                  WHERE id = :peserta_sidang_id
                    AND sidang_id = :sidang_id'
            );
            $stmt->execute([
                ':nilai_akhir' => $nilaiAkhir,
                ':hasil' => $hasil,
                ':peserta_sidang_id' => (int) $pesertaSidangId,
                ':sidang_id' => (int) $sidangId,
            ]);

            $cariRevisi = $this->db->prepare(
                'SELECT id
                   FROM revisi
                  WHERE sidang_id = :sidang_id
                    AND peserta_sidang_id = :peserta_sidang_id
                    AND penguji_sidang_id = :penguji_sidang_id
                    AND TRIM(tipe) = :tipe
                  ORDER BY id
                  LIMIT 1'
            );
            $insertRevisi = $this->db->prepare(
                'INSERT INTO revisi
                    (sidang_id, peserta_sidang_id, penguji_sidang_id, catatan, tipe, status)
                 VALUES
                    (:sidang_id, :peserta_sidang_id, :penguji_sidang_id, :catatan, :tipe, \'menunggu\')'
            );
            $updateRevisi = $this->db->prepare(
                'UPDATE revisi SET catatan = :catatan WHERE id = :id'
            );

            foreach ($this->revisiTypes as $kunci => $tipe) {
                $cariRevisi->execute([
                    ':sidang_id' => (int) $sidangId,
                    ':peserta_sidang_id' => (int) $pesertaSidangId,
                    ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
                    ':tipe' => $tipe,
                ]);
                $revisi = $cariRevisi->fetch(PDO::FETCH_ASSOC);
                $catatan = trim($catatanRevisi[$kunci]);

                if ($revisi) {
                    $updateRevisi->execute([
                        ':catatan' => $catatan,
                        ':id' => (int) $revisi['id'],
                    ]);
                } else {
                    $insertRevisi->execute([
                        ':sidang_id' => (int) $sidangId,
                        ':peserta_sidang_id' => (int) $pesertaSidangId,
                        ':penguji_sidang_id' => (int) $sidang['penguji_sidang_id'],
                        ':catatan' => $catatan,
                        ':tipe' => $tipe,
                    ]);
                }
            }

            $stmt = $this->db->prepare(
                "SELECT COUNT(*)
                   FROM peserta_sidang
                  WHERE sidang_id = :sidang_id
                    AND status_kehadiran = 'hadir'
                    AND hasil IS NULL"
            );
            $stmt->execute([':sidang_id' => (int) $sidangId]);
            $pesertaBelumFinal = (int) $stmt->fetchColumn();

            if ($pesertaBelumFinal === 0) {
                $stmt = $this->db->prepare(
                    "SELECT COUNT(*)
                       FROM peserta_sidang
                      WHERE sidang_id = :sidang_id
                        AND status_kehadiran = 'hadir'"
                );
                $stmt->execute([':sidang_id' => (int) $sidangId]);
                if ((int) $stmt->fetchColumn() > 0) {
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
                }
            }

            $this->db->exec('SET @app_akun_id = NULL');
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function statusProposal(
        $nilaiAkhir,
        $adaCatatanRevisi,
        $hasil = null,
        $statusKehadiran = 'hadir',
        $penilaianLengkap = true
    )
    {
        if ($statusKehadiran !== 'hadir') {
            return [
                'label' => 'Dikecualikan',
                'class' => 'is-excluded',
                'hasil' => null,
                'can_finalize' => false,
            ];
        }

        $hasilTersimpan = [
            'lulus' => ['label' => 'Diterima', 'class' => 'is-accepted', 'can_finalize' => true],
            'lulus_revisi' => ['label' => 'Revisi', 'class' => 'is-revision', 'can_finalize' => true],
            'tidak_lulus' => ['label' => 'Ditolak', 'class' => 'is-rejected', 'can_finalize' => true],
        ];
        if (is_string($hasil) && isset($hasilTersimpan[$hasil])) {
            return $hasilTersimpan[$hasil] + ['hasil' => $hasil];
        }

        if (!$penilaianLengkap || $nilaiAkhir === null) {
            return [
                'label' => 'Lengkapi Penilaian',
                'class' => 'is-incomplete',
                'hasil' => null,
                'can_finalize' => false,
            ];
        }
        if ($nilaiAkhir >= 400) {
            $hasil = $adaCatatanRevisi ? 'lulus_revisi' : 'lulus';
            return $hasilTersimpan[$hasil] + ['hasil' => $hasil];
        }
        if ($adaCatatanRevisi) {
            return $hasilTersimpan['tidak_lulus'] + ['hasil' => 'tidak_lulus'];
        }

        return [
            'label' => 'Lengkapi Catatan Revisi',
            'class' => 'is-incomplete',
            'hasil' => null,
            'can_finalize' => false,
        ];
    }

    public function countAll($dosenId, $search = '')
    {
        [$where, $params] = $this->buildWhere($dosenId, $search);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM sidang s' . $where);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function getAll($dosenId, $search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->buildWhere($dosenId, $search);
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
        $pesertaBySidang = $this->getPesertaBySidangIds($sidangIds);
        $pengujiBySidang = $this->getPengujiBySidangIds($sidangIds);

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
            $row['lokasi_tautan'] = $this->validTautan($row['lokasi']);
        }
        unset($row);

        return $rows;
    }

    private function buildWhere($dosenId, $search)
    {
        $where = " WHERE s.jenis_sidang = 'proposal'
                    AND EXISTS (
                        SELECT 1
                          FROM penguji_sidang pj
                         WHERE pj.sidang_id = s.id
                           AND pj.dosen_id = :dosen_id
                           AND pj.peran_penguji = 'ketua_penguji'
                    )
                    AND EXISTS (
                        SELECT 1
                          FROM peserta_sidang ps
                         WHERE ps.sidang_id = s.id
                    )";
        $params = [':dosen_id' => (int) $dosenId];

        if ($search !== '') {
            $where .= " AND (
                            s.lokasi LIKE :q_lokasi
                            OR EXISTS (
                                SELECT 1
                                  FROM peserta_sidang ps
                                  JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                                 WHERE ps.sidang_id = s.id
                                   AND (m.nama LIKE :q_nama OR m.nim LIKE :q_nim)
                            )
                            OR EXISTS (
                                SELECT 1
                                  FROM peserta_sidang ps
                                  JOIN kelompok k ON k.id = ps.kelompok_id
                                 WHERE ps.sidang_id = s.id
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
        }

        return [$where, $params];
    }

    private function getPesertaBySidangIds(array $sidangIds)
    {
        $params = [];
        $in = $this->inClause($sidangIds, 'peserta', $params);
        $stmt = $this->db->prepare(
            "SELECT ps.id AS peserta_sidang_id,
                    ps.sidang_id,
                    ps.kelompok_id,
                    m.nama,
                    m.nim,
                    CONCAT(prodi.nama, ' (', prodi.kode, ')') AS program_studi,
                    COALESCE(kelas.nama, '') AS kelas
               FROM peserta_sidang ps
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               JOIN program_studi prodi ON prodi.id = m.program_studi_id
               LEFT JOIN kelas ON kelas.id = m.kelas_id
              WHERE ps.sidang_id IN ({$in})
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

    private function getPengujiBySidangIds(array $sidangIds)
    {
        $params = [];
        $in = $this->inClause($sidangIds, 'penguji', $params);
        $stmt = $this->db->prepare(
            "SELECT pj.sidang_id,
                    pj.peran_penguji,
                    d.nama,
                    d.nip,
                    CASE pj.peran_penguji
                        WHEN 'ketua_penguji' THEN 'Ketua Penguji'
                        WHEN 'anggota_1' THEN 'Anggota Penguji 1'
                        WHEN 'anggota_2' THEN 'Anggota Penguji 2'
                        ELSE 'Penguji'
                    END AS label_peran
               FROM penguji_sidang pj
               JOIN dosen d ON d.id = pj.dosen_id
              WHERE pj.sidang_id IN ({$in})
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

        $sekarang = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        if ($sekarang < $mulai) {
            return ['Terjadwal', 'badge-terjadwal', false];
        }
        if ($sekarang < $selesai) {
            return ['Berlangsung', 'badge-berlangsung', true];
        }

        return ['Selesai', 'badge-selesai', false];
    }

    public function confirmAttendance($sidangId, $pesertaSidangId, $dosenId, $statusKehadiran)
    {
        if (!in_array($statusKehadiran, ['hadir', 'tidak_hadir'], true)) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT ps.id, ps.status_kehadiran, ps.hasil, s.waktu_finalisasi
                   FROM sidang s
                   JOIN penguji_sidang pj ON pj.sidang_id = s.id
                   JOIN peserta_sidang ps ON ps.sidang_id = s.id
                  WHERE s.id = :sidang_id
                    AND s.jenis_sidang = 'proposal'
                    AND pj.dosen_id = :dosen_id
                    AND pj.peran_penguji = 'ketua_penguji'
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

            if ($row === false || $row['waktu_finalisasi'] !== null || $row['hasil'] !== null) {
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

    private function validTautan($lokasi)
    {
        $lokasi = trim((string) $lokasi);
        if ($lokasi === '') {
            return null;
        }

        $url = preg_match('/^https?:\\/\\//i', $lokasi) ? $lokasi : 'https://' . $lokasi;
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return filter_var($url, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)
            ? $url
            : null;
    }
}
