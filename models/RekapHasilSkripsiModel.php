<?php

require_once __DIR__ . '/../config/database.php';

class RekapHasilSkripsiModel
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
            "SELECT m.id, m.nim, m.nama, m.program_studi_id,
                    ps.nama AS program_studi, kls.nama AS kelas
               FROM mahasiswa m
               LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
               LEFT JOIN kelas kls ON kls.id = m.kelas_id
              WHERE m.akun_id = :akun_id
              LIMIT 1"
        );
        $stmt->execute([':akun_id' => (int) $akunId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Ambil rekap hasil sidang skripsi terbaru milik mahasiswa beserta nilai per penguji,
     * nilai pembimbing, nilai akhir, dan dewan penguji & pembimbing.
     */
    public function getRekapSkripsiByMahasiswaId($mahasiswaId)
    {
        $mahasiswaId = (int) $mahasiswaId;

        $stmt = $this->db->prepare(
            "SELECT ps.id AS peserta_sidang_id,
                    ps.sidang_id,
                    ps.kelompok_id,
                    ps.nilai_akhir,
                    ps.hasil,
                    ps.status_kehadiran,
                    s.jenis_sidang,
                    s.versi_kriteria_id,
                    s.tanggal,
                    s.jam_mulai,
                    s.jam_selesai,
                    s.lokasi,
                    s.status AS status_sidang,
                    s.waktu_finalisasi,
                    pa.tahun_ajaran,
                    pa.semester,
                    COALESCE(NULLIF(pb.judul, ''), t.nama, '-') AS judul_skripsi,
                    pb.sub_judul,
                    t.nama AS topik_nama
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
               JOIN periode_akademik pa ON pa.id = s.periode_akademik_id
               LEFT JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
               LEFT JOIN pendaftaran_pembahasan pp
                 ON pp.pendaftaran_id = pds.pendaftaran_id AND pp.mahasiswa_id = ps.mahasiswa_id
               LEFT JOIN pembahasan pb ON pb.id = COALESCE(pp.pembahasan_id, (
                   SELECT pb2.id
                     FROM pembahasan pb2
                    WHERE pb2.mahasiswa_id = ps.mahasiswa_id
                    ORDER BY pb2.updated_at DESC, pb2.id DESC
                    LIMIT 1
               ))
               LEFT JOIN topik t ON t.id = pb.topik_id
              WHERE ps.mahasiswa_id = :mahasiswa_id
                AND s.jenis_sidang IN ('skripsi', 'sidang_skripsi')
                AND s.status <> 'dibatalkan'
              ORDER BY s.tanggal DESC, s.id DESC
              LIMIT 1"
        );
        $stmt->execute([':mahasiswa_id' => $mahasiswaId]);
        $header = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($header === false) {
            return null;
        }

        $pesertaSidangId = (int) $header['peserta_sidang_id'];
        $sidangId        = (int) $header['sidang_id'];
        // 1. Hitung nilai per penguji berdasarkan kriteria_nilai & penilaian_sidang
        $stmtPenguji = $this->db->prepare(
            "SELECT pj.id AS penguji_sidang_id,
                    pj.peran_penguji,
                    d.id AS dosen_id,
                    d.nama,
                    d.nip,
                    COUNT(pn.id) AS jumlah_nilai,
                    SUM(pn.nilai) AS nilai_total
               FROM penguji_sidang pj
               JOIN dosen d ON d.id = pj.dosen_id
               LEFT JOIN penilaian_sidang pn
                 ON pn.penguji_sidang_id = pj.id
                AND pn.peserta_sidang_id = :peserta_sidang_id
              WHERE pj.sidang_id = :sidang_id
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
                                WHERE bm2.mahasiswa_id = bm.mahasiswa_id
                                  AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                                ORDER BY bm2.id DESC
                                LIMIT 1
                           )
                    )
                )
              GROUP BY pj.id, pj.peran_penguji, d.id, d.nama, d.nip
              ORDER BY FIELD(pj.peran_penguji, 'ketua_penguji', 'anggota_1', 'anggota_2', 'pembimbing', 'penguji_1', 'penguji_2', 'penguji_3'), pj.id ASC"
        );
        $stmtPenguji->execute([
            ':peserta_sidang_id' => $pesertaSidangId,
            ':sidang_id'         => $sidangId,
            ':mahasiswa_id'      => $mahasiswaId,
        ]);

        $isFinalized   = !empty($header['waktu_finalisasi']);
        $pengujiMap    = [];
        $pengujiScores = [];
        $nilaiPembimbingFromTable = null;

        foreach ($stmtPenguji->fetchAll(PDO::FETCH_ASSOC) as $pj) {
            $peran      = (string) $pj['peran_penguji'];
            $hasScore   = (int) $pj['jumlah_nilai'] > 0;
            $nilai      = $hasScore ? round((float) $pj['nilai_total'], 1) : null;

            if ($peran === 'pembimbing') {
                $nilaiPembimbingFromTable = $nilai;
                continue;
            }

            $slot = match ($peran) {
                'ketua_penguji', 'penguji_1' => 'penguji_1',
                'anggota_1', 'penguji_2' => 'penguji_2',
                'anggota_2', 'penguji_3' => 'penguji_3',
                default => null,
            };
            if ($slot === null) {
                continue;
            }
            if ($nilai !== null) {
                $pengujiScores[$slot] = $nilai;
            }
            $label = match ($peran) {
                'ketua_penguji', 'penguji_1' => 'Ketua Sidang',
                'anggota_1', 'penguji_2' => 'Penguji 2',
                'anggota_2', 'penguji_3' => 'Penguji 3',
                default     => ucwords(str_replace('_', ' ', $peran)),
            };

            $pengujiMap[$slot] = [
                'role'      => $label,
                'nama'      => $pj['nama'],
                'nip'       => $pj['nip'],
                'nilai'     => $nilai,
                'validated' => $isFinalized || ((int) $pj['jumlah_nilai'] > 0),
            ];
        }

        $nrp = count($pengujiScores) === 3
            ? round(array_sum($pengujiScores) / 3, 1)
            : null;

        // 2. Dosen Pembimbing aktif
        $stmtPembimbing = $this->db->prepare(
            "SELECT d.id, d.nama, d.nip
               FROM bimbingan_mahasiswa bm
               JOIN dosen d ON d.id = bm.dosen_id
              WHERE bm.mahasiswa_id = :mahasiswa_id
                AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
              ORDER BY bm.id DESC
              LIMIT 1"
        );
        $stmtPembimbing->execute([':mahasiswa_id' => $mahasiswaId]);
        $pembimbing = $stmtPembimbing->fetch(PDO::FETCH_ASSOC);

        $stmtPersetujuan = $this->db->prepare(
            "SELECT status
               FROM persetujuan_pembimbing
              WHERE mahasiswa_id = :mahasiswa_id
                AND tahap = 'skripsi'
              ORDER BY id DESC
              LIMIT 1"
        );
        $stmtPersetujuan->execute([':mahasiswa_id' => $mahasiswaId]);
        $statusPersetujuan = $stmtPersetujuan->fetchColumn();

        // Nilai pembimbing (NB) dan Nilai Akhir Skripsi (NS)
        $nilaiAkhirStored = ($header['nilai_akhir'] !== null) ? round((float) $header['nilai_akhir'], 1) : null;
        $nb = $nilaiPembimbingFromTable;
        $ns = $nilaiAkhirStored ?? (($nrp !== null && $nb !== null) ? round((2 * $nrp + $nb) / 3, 1) : null);

        $dewanList = [
            $pengujiMap['penguji_1'] ?? ['role' => 'Ketua Sidang', 'nama' => '-', 'nip' => '', 'nilai' => null, 'validated' => false],
            $pengujiMap['penguji_2'] ?? ['role' => 'Penguji 2', 'nama' => '-', 'nip' => '', 'nilai' => null, 'validated' => false],
            $pengujiMap['penguji_3'] ?? ['role' => 'Penguji 3', 'nama' => '-', 'nip' => '', 'nilai' => null, 'validated' => false],
            [
                'role'      => 'Pembimbing',
                'nama'      => $pembimbing ? $pembimbing['nama'] : '-',
                'nip'       => $pembimbing ? $pembimbing['nip'] : '',
                'nilai'     => $nb,
                'validated' => $isFinalized || ($statusPersetujuan === 'disetujui') || (!empty($header['hasil'])),
            ],
        ];

        $grade = $this->resolveGrade($ns);

        return [
            'header'        => $header,
            'nilai_penguji' => [
                'penguji_1' => $pengujiMap['penguji_1']['nilai'] ?? null,
                'penguji_2' => $pengujiMap['penguji_2']['nilai'] ?? null,
                'penguji_3' => $pengujiMap['penguji_3']['nilai'] ?? null,
                'nrp'       => $nrp,
            ],
            'nilai_pembimbing' => $nb,
            'nilai_akhir'      => $ns,
            'grade'            => $grade,
            'dewan'            => $dewanList,
        ];
    }

    private function resolveGrade($ns)
    {
        if ($ns === null) {
            return [
                'angka_mutu' => '-',
                'huruf_mutu' => '-',
                'predikat'   => 'MENUNGGU PENILAIAN',
            ];
        }

        $score = (float) $ns;
        if ($score >= 81.0) {
            return ['angka_mutu' => '4.00', 'huruf_mutu' => 'A', 'predikat' => 'LULUS SANGAT MEMUASKAN'];
        }
        if ($score >= 76.0) {
            return ['angka_mutu' => '3.70', 'huruf_mutu' => 'A-', 'predikat' => 'LULUS SANGAT MEMUASKAN'];
        }
        if ($score >= 72.0) {
            return ['angka_mutu' => '3.30', 'huruf_mutu' => 'B+', 'predikat' => 'LULUS MEMUASKAN'];
        }
        if ($score >= 68.0) {
            return ['angka_mutu' => '3.00', 'huruf_mutu' => 'B', 'predikat' => 'LULUS MEMUASKAN'];
        }
        if ($score >= 64.0) {
            return ['angka_mutu' => '2.70', 'huruf_mutu' => 'B-', 'predikat' => 'LULUS MEMUASKAN'];
        }
        if ($score >= 60.0) {
            return ['angka_mutu' => '2.30', 'huruf_mutu' => 'C+', 'predikat' => 'LULUS'];
        }
        if ($score >= 56.0) {
            return ['angka_mutu' => '2.00', 'huruf_mutu' => 'C', 'predikat' => 'LULUS'];
        }
        if ($score >= 41.0) {
            return ['angka_mutu' => '1.00', 'huruf_mutu' => 'D', 'predikat' => 'TIDAK LULUS'];
        }
        return ['angka_mutu' => '0.00', 'huruf_mutu' => 'E', 'predikat' => 'TIDAK LULUS'];
    }
}
