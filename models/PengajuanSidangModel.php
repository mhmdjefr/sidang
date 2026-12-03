<?php

require_once __DIR__ . '/../config/database.php';

class PengajuanSidangModel
{
    private $db;

    // kunci sort harus sama dengan sortOptions di view & SORT_ALLOW di controller
    private $orderMap = [
        'tanggal_asc'  => 'ps.tanggal_pengajuan ASC, ps.id ASC',
        'tanggal_desc' => 'ps.tanggal_pengajuan DESC, ps.id DESC',
        'nama_asc'     => 'm.nama ASC, ps.id ASC',
        'nama_desc'    => 'm.nama DESC, ps.id DESC',
    ];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    // ------------------------------------------------------------------
    // query dasar: pengajuan sidang yang belum dijadwalkan
    //   satu baris = satu mahasiswa yang terdaftar pada pengajuan sidang
    // ------------------------------------------------------------------
    private function fromWhere($search)
    {
        $sql = " FROM pendaftaran_sidang ps
                 JOIN pendaftaran p ON p.id = ps.pendaftaran_id
                 LEFT JOIN anggota_kelompok ak
                   ON ak.mahasiswa_id = ps.mahasiswa_id
                  AND ak.status_konfirmasi = 'disetujui'
                  AND (p.kelompok_id IS NULL OR ak.kelompok_id = p.kelompok_id)
                 JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                 LEFT JOIN program_studi prodi ON prodi.id = m.program_studi_id
                 LEFT JOIN kelas kls ON kls.id = m.kelas_id
                 LEFT JOIN bimbingan_mahasiswa bm ON bm.id = (
                        SELECT bm2.id FROM bimbingan_mahasiswa bm2
                         WHERE bm2.mahasiswa_id = ps.mahasiswa_id
                           AND bm2.status = 'aktif'
                         ORDER BY bm2.id ASC LIMIT 1)
                 LEFT JOIN dosen d ON d.id = bm.dosen_id
                 LEFT JOIN pendaftaran_pembahasan pp
                   ON pp.pendaftaran_id = ps.pendaftaran_id
                  AND pp.mahasiswa_id = m.id
                 LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
                 LEFT JOIN topik t ON t.id = pb.topik_id
                WHERE ps.jenis_sidang = 'skripsi'
                  AND ps.status = 'diajukan'
                  AND p.status = 'diterima'
                  AND NOT EXISTS (SELECT 1 FROM sidang s WHERE s.pendaftaran_sidang_id = ps.id)";
        $params = [];

        if ($search !== null && $search !== '') {
            $like = '%' . $search . '%';
            $sql .= " AND (m.nama LIKE :q1 OR m.nim LIKE :q2 OR pb.judul LIKE :q3 OR pb.sub_judul LIKE :q4 OR d.nama LIKE :q5)";
            $params += [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like, ':q5' => $like];
        }

        return [$sql, $params];
    }

    public function countAll($search = '')
    {
        [$from, $params] = $this->fromWhere($search);

        $stmt = $this->db->prepare('SELECT COUNT(DISTINCT ps.id)' . $from);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Daftar pengajuan (satu baris = satu pengajuan), lengkap dengan data untuk modal detail.
     * Anggota kelompok ikut diambil (satu query tambahan untuk semua baris di halaman).
     */
    public function getAll($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$from, $params] = $this->fromWhere($search);
        $order = $this->orderMap[$sort] ?? $this->orderMap['tanggal_asc'];

        $stmt = $this->db->prepare(
            "SELECT ps.id,
                    COALESCE(p.kelompok_id, ak.kelompok_id) AS kelompok_id,
                    ps.jenis_sidang,
                    ps.status,
                    ps.tanggal_pengajuan AS tanggal,
                    m.id   AS mahasiswa_id,
                    m.nama AS mahasiswa,
                    m.nim,
                    CONCAT(prodi.nama, ' (', prodi.kode, ')') AS prodi,
                    kls.nama AS kelas,
                    d.nama AS dosen_nama,
                    d.nip  AS dosen_nip,
                    pb.id  AS pembahasan_id,
                    pb.judul,
                    pb.sub_judul,
                    pb.abstrak,
                    pb.studi_kasus,
                    t.nama AS bidang"
            . $from . " ORDER BY $order LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) {
            return [];
        }

        $anggota   = $this->getAnggota(array_column($rows, 'kelompok_id'));
        $referensi = $this->getReferensi(array_filter(array_column($rows, 'pembahasan_id')));

        foreach ($rows as &$row) {
            $row['jenis_label'] = $row['jenis_sidang'] === 'proposal' ? 'Proposal' : 'Skripsi';

            // anggota lain di kelompok (mahasiswa utama tidak diulang)
            $row['anggota'] = array_values(array_filter(
                $anggota[$row['kelompok_id']] ?? [],
                fn($a) => (int) $a['mahasiswa_id'] !== (int) $row['mahasiswa_id']
            ));

            // form.php membaca dosen sebagai daftar [nama, nip]
            $row['dosen'] = $row['dosen_nama'] !== null
                ? [['nama' => $row['dosen_nama'], 'nip' => $row['dosen_nip']]]
                : [];

            $row['topik_dosen'] = $row['bidang'];
            $row['referensi']   = $referensi[$row['pembahasan_id']] ?? [];

            unset($row['dosen_nama'], $row['dosen_nip']);
        }
        unset($row);

        return $rows;
    }

    /** Satu pengajuan (hanya untuk cek keberadaan / aksi lanjutan). */
    public function getById($id)
    {
        [$from, $params] = $this->fromWhere('');

        $stmt = $this->db->prepare(
            'SELECT ps.id, COALESCE(p.kelompok_id, ak.kelompok_id) AS kelompok_id,
                    ps.jenis_sidang, ps.status, m.nama AS mahasiswa'
            . $from . ' AND ps.id = :id'
        );
        $stmt->execute($params + [':id' => (int) $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ------------------------------------------------------------------
    // helper: ambil data pendukung untuk banyak baris sekaligus
    // ------------------------------------------------------------------

    /** @return array kelompok_id => approved student details */
    private function getAnggota(array $kelompokIds)
    {
        $kelompokIds = array_values(array_unique(array_map('intval', $kelompokIds)));
        if (!$kelompokIds) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($kelompokIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT ak.kelompok_id, m.id AS mahasiswa_id, m.nama, m.nim,
                    prodi.nama AS program_studi, kls.nama AS kelas
               FROM anggota_kelompok ak
               JOIN mahasiswa m ON m.id = ak.mahasiswa_id
               LEFT JOIN program_studi prodi ON prodi.id = m.program_studi_id
               LEFT JOIN kelas kls ON kls.id = m.kelas_id
              WHERE ak.kelompok_id IN ($in) AND ak.status_konfirmasi = 'disetujui'
              ORDER BY ak.id ASC"
        );
        $stmt->execute($kelompokIds);

        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[$r['kelompok_id']][] = $r;
        }
        return $out;
    }

    /** @return array pembahasan_id => [['referensi' => teks], ...] */
    private function getReferensi(array $pembahasanIds)
    {
        $pembahasanIds = array_values(array_unique(array_map('intval', $pembahasanIds)));
        if (!$pembahasanIds) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($pembahasanIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT pembahasan_id, referensi FROM referensi_pembahasan
              WHERE pembahasan_id IN ($in) ORDER BY id ASC"
        );
        $stmt->execute($pembahasanIds);

        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[$r['pembahasan_id']][] = ['referensi' => $r['referensi']];
        }
        return $out;
    }
}