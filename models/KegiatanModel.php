<?php

require_once __DIR__ . '/../config/database.php';

class KegiatanModel
{
    private $db;
    private $table = 'jadwal_kegiatan';

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil semua kegiatan dengan pencarian dan pagination
     */
    public function getAll($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        $like = '%' . $search . '%';
        $stmt = $this->db->prepare("SELECT id,
                                           nama,
                                           nama AS nama_kegiatan,
                                           deskripsi,
                                           jenis_kegiatan,
                                           DATE_FORMAT(tanggal_mulai, '%Y-%m-%d') AS mulai,
                                           DATE_FORMAT(tanggal_selesai, '%Y-%m-%d') AS selesai,
                                           tanggal_mulai,
                                           tanggal_selesai,
                                           status
                                    FROM {$this->table}
                                    WHERE nama LIKE :q
                                    ORDER BY tanggal_mulai ASC, id DESC
                                    LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':q', $like);
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllForCalendar()
    {
        $query = "SELECT id,
                         nama,
                         nama AS nama_kegiatan,
                         nama AS title,
                         DATE_FORMAT(tanggal_mulai, '%Y-%m-%d') AS mulai,
                         DATE_FORMAT(tanggal_selesai, '%Y-%m-%d') AS selesai,
                         tanggal_mulai AS start,
                         tanggal_selesai AS end,
                         deskripsi,
                         status
                  FROM {$this->table}
                  ORDER BY tanggal_mulai ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung total kegiatan untuk pagination / countAll
     */
    public function countAll($search = '')
    {
        if ($search !== null && $search !== '') {
            $like = '%' . $search . '%';
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE nama LIKE :q");
            $stmt->execute([':q' => $like]);
        } else {
            $stmt = $this->db->query("SELECT COUNT(*) FROM {$this->table}");
        }

        return (int) $stmt->fetchColumn();
    }

    /**
     * Menghitung total kegiatan yang statusnya aktif
     */
    public function countAktif()
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM {$this->table} WHERE status = 'aktif'");
        return (int) $stmt->fetchColumn();
    }

    /**
     * Ambil detail kegiatan berdasarkan ID
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /**
     * Tambah kegiatan baru
     */
    public function create($data)
    {
        // Ambil periode_akademik_id aktif secara otomatis jika tidak dikirim dari form
        $periodeId = $data['periode_akademik_id'] ?? null;
        if ($periodeId === null) {
            $qPeriode = $this->db->query("SELECT id FROM periode_akademik ORDER BY id DESC LIMIT 1");
            $periodeId = $qPeriode ? ($qPeriode->fetchColumn() ?: 1) : 1;
        }

        $stmt = $this->db->prepare("INSERT INTO {$this->table} (periode_akademik_id, nama, deskripsi, jenis_kegiatan, tanggal_mulai, tanggal_selesai, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ok = $stmt->execute([
            $periodeId,
            $data['nama_kegiatan'] ?? $data['nama'],
            $data['deskripsi'] ?? null,
            $data['jenis_kegiatan'] ?? 'umum',
            $data['mulai'] ?? $data['tanggal_mulai'],
            $data['selesai'] ?? $data['tanggal_selesai'],
            $data['status'] ?? 'aktif'
        ]);

        if ($ok) {
            $this->syncRubrikFromKegiatan(
                (int) $periodeId,
                (string) ($data['nama_kegiatan'] ?? $data['nama'] ?? ''),
                (string) ($data['jenis_kegiatan'] ?? 'umum'),
                (string) ($data['mulai'] ?? $data['tanggal_mulai'] ?? '')
            );
        }

        return $ok;
    }

    /**
     * Buat otomatis rubrik penilaian (versi_kriteria) jika kegiatan akademik
     * terkait Seminar Proposal atau Sidang Skripsi dan belum memiliki rubrik di periode tersebut.
     */
    private function syncRubrikFromKegiatan($periodeId, $namaKegiatan, $jenisKegiatan, $tanggalMulai)
    {
        $haystack = strtolower($jenisKegiatan . ' ' . $namaKegiatan);
        $targetJenis = [];

        if (strpos($haystack, 'proposal') !== false || strpos($haystack, 'sempro') !== false) {
            $targetJenis[] = 'proposal';
        }
        if (strpos($haystack, 'skripsi') !== false || (strpos($haystack, 'sidang') !== false && strpos($haystack, 'proposal') === false)) {
            $targetJenis[] = 'skripsi';
        }

        if (empty($targetJenis)) {
            return;
        }

        $dikunciPada = ($tanggalMulai !== '' && strtotime($tanggalMulai) !== false) ? $tanggalMulai : null;

        foreach ($targetJenis as $jenisSidang) {
            $stmtCek = $this->db->prepare(
                "SELECT 1 FROM versi_kriteria WHERE periode_akademik_id = ? AND jenis_sidang = ? LIMIT 1"
            );
            $stmtCek->execute([$periodeId, $jenisSidang]);
            if ($stmtCek->fetchColumn() !== false) {
                continue;
            }

            $label = $jenisSidang === 'proposal' ? 'Rubrik Seminar Proposal' : 'Rubrik Sidang Skripsi';
            $namaRubrik = $namaKegiatan !== '' ? "{$label} - {$namaKegiatan}" : $label;

            $stmtIns = $this->db->prepare(
                "INSERT INTO versi_kriteria (periode_akademik_id, jenis_sidang, nama, status, dikunci, dikunci_pada)
                 VALUES (?, ?, ?, 'draft', 0, ?)"
            );
            $stmtIns->execute([$periodeId, $jenisSidang, $namaRubrik, $dikunciPada]);
        }
    }

    /**
     * Update data kegiatan
     */
    public function update($id, $data)
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET nama = ?, deskripsi = ?, tanggal_mulai = ?, tanggal_selesai = ? WHERE id = ?");
        return $stmt->execute([
            $data['nama_kegiatan'] ?? $data['nama'],
            $data['deskripsi'] ?? null,
            $data['mulai'] ?? $data['tanggal_mulai'],
            $data['selesai'] ?? $data['tanggal_selesai'],
            $id
        ]);
    }

    /**
     * Hapus kegiatan
     */
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM jadwal_kegiatan WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}