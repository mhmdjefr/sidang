<?php

require_once __DIR__ . '/../config/database.php';

class RekapHasilProposalModel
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
     * Ambil rekap hasil seminar proposal terbaru milik mahasiswa beserta kriteria penilaian
     * dan dewan penguji & pembimbing.
     */
    public function getRekapProposalByMahasiswaId($mahasiswaId)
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
                    COALESCE(NULLIF(pb.judul, ''), t.nama, '-') AS judul_proposal,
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
                AND s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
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
        $versiKriteriaId = (int) $header['versi_kriteria_id'];

        // 1. Kriteria penilaian beserta rata-rata skor dari penilaian_sidang
        $stmtKrit = $this->db->prepare(
            "SELECT kn.id,
                    kn.nama,
                    kn.deskripsi,
                    kn.bobot,
                    AVG(pn.nilai) AS rata_skor,
                    COUNT(pn.id) AS jumlah_penilai
               FROM kriteria_nilai kn
               LEFT JOIN penilaian_sidang pn
                 ON pn.kriteria_nilai_id = kn.id
                AND pn.peserta_sidang_id = :peserta_sidang_id
              WHERE kn.versi_kriteria_id = :versi_kriteria_id
              GROUP BY kn.id, kn.nama, kn.deskripsi, kn.bobot
              ORDER BY kn.id ASC"
        );
        $stmtKrit->execute([
            ':peserta_sidang_id' => $pesertaSidangId,
            ':versi_kriteria_id' => $versiKriteriaId,
        ]);

        $kriteriaList = [];
        $nilaiTotal   = 0.0;
        $hasAnyScore  = false;

        foreach ($stmtKrit->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $bobot = (float) $row['bobot'];
            $hasScore = ((int) $row['jumlah_penilai']) > 0 && $row['rata_skor'] !== null;
            $skor = $hasScore ? round((float) $row['rata_skor'], 2) : null;
            $nilai = $hasScore ? round($skor * $bobot, 2) : null;

            if ($hasScore) {
                $hasAnyScore = true;
                $nilaiTotal += $nilai;
            }

            $kriteriaList[] = [
                'id'             => (int) $row['id'],
                'nama'           => $row['nama'],
                'deskripsi'      => $row['deskripsi'] ?? '',
                'bobot'          => $bobot,
                'skor'           => $skor,
                'nilai'          => $nilai,
                'jumlah_penilai' => (int) $row['jumlah_penilai'],
            ];
        }

        // 2. Dewan Penguji (penguji_1, penguji_2, penguji_3)
        $stmtPenguji = $this->db->prepare(
            "SELECT pj.id AS penguji_sidang_id,
                    pj.peran_penguji,
                    d.id AS dosen_id,
                    d.nama,
                    d.nip,
                    COUNT(pn.id) AS jumlah_nilai
               FROM penguji_sidang pj
               JOIN dosen d ON d.id = pj.dosen_id
               LEFT JOIN penilaian_sidang pn
                 ON pn.penguji_sidang_id = pj.id
                AND pn.peserta_sidang_id = :peserta_sidang_id
              WHERE pj.sidang_id = :sidang_id
              GROUP BY pj.id, pj.peran_penguji, d.id, d.nama, d.nip
              ORDER BY FIELD(pj.peran_penguji, 'ketua_penguji', 'anggota_1', 'anggota_2', 'penguji_1', 'penguji_2', 'penguji_3'), pj.id ASC"
        );
        $stmtPenguji->execute([
            ':peserta_sidang_id' => $pesertaSidangId,
            ':sidang_id'         => $sidangId,
        ]);

        $isFinalized = !empty($header['waktu_finalisasi']);
        $pengujiMap  = [];
        foreach ($stmtPenguji->fetchAll(PDO::FETCH_ASSOC) as $pj) {
            $peran = (string) $pj['peran_penguji'];
            $slot = match ($peran) {
                'ketua_penguji', 'penguji_1' => 'penguji_1',
                'anggota_1', 'penguji_2' => 'penguji_2',
                'anggota_2', 'penguji_3' => 'penguji_3',
                default => null,
            };
            if ($slot === null) {
                continue;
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
                'validated' => $isFinalized || ((int) $pj['jumlah_nilai'] > 0),
            ];
        }

        // 3. Dosen Pembimbing aktif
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

        // Cek persetujuan pembimbing tahap proposal (jika ada)
        $stmtPersetujuan = $this->db->prepare(
            "SELECT status
               FROM persetujuan_pembimbing
              WHERE mahasiswa_id = :mahasiswa_id
                AND tahap = 'proposal'
              ORDER BY id DESC
              LIMIT 1"
        );
        $stmtPersetujuan->execute([':mahasiswa_id' => $mahasiswaId]);
        $statusPersetujuan = $stmtPersetujuan->fetchColumn();

        $dewanList = [
            $pengujiMap['penguji_1'] ?? ['role' => 'Ketua Sidang', 'nama' => '-', 'nip' => '', 'validated' => false],
            $pengujiMap['penguji_2'] ?? ['role' => 'Penguji 2', 'nama' => '-', 'nip' => '', 'validated' => false],
            $pengujiMap['penguji_3'] ?? ['role' => 'Penguji 3', 'nama' => '-', 'nip' => '', 'validated' => false],
            [
                'role'      => 'Pembimbing',
                'nama'      => $pembimbing ? $pembimbing['nama'] : '-',
                'nip'       => $pembimbing ? $pembimbing['nip'] : '',
                'validated' => $isFinalized || ($statusPersetujuan === 'disetujui') || (!empty($header['hasil'])),
            ],
        ];

        // 4. Catatan penguji dari tabel revisi (jika ada)
        $stmtCatatan = $this->db->prepare(
            "SELECT pj.peran_penguji,
                    d.nama AS dosen_nama,
                    TRIM(r.tipe) AS kriteria_nama,
                    r.catatan
               FROM revisi r
               JOIN penguji_sidang pj ON pj.id = r.penguji_sidang_id
               JOIN dosen d ON d.id = pj.dosen_id
              WHERE r.peserta_sidang_id = :peserta_sidang_id
                AND TRIM(COALESCE(r.catatan, '')) <> ''
              ORDER BY pj.peran_penguji ASC, r.id ASC"
        );
        $stmtCatatan->execute([':peserta_sidang_id' => $pesertaSidangId]);
        $catatanList = $stmtCatatan->fetchAll(PDO::FETCH_ASSOC);

        return [
            'header'        => $header,
            'kriteria'      => $kriteriaList,
            'has_any_score' => $hasAnyScore,
            'nilai_total'   => round($nilaiTotal, 2),
            'dewan'         => $dewanList,
            'catatan'       => $catatanList,
        ];
    }
}
