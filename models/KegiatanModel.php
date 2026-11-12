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
        $stmt = $this->db->prepare("INSERT INTO {$this->table} (periode_akademik_id, nama, deskripsi, jenis_kegiatan, tanggal_mulai, tanggal_selesai, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['periode_akademik_id'] ?? null,
            $data['nama'],
            $data['deskripsi'] ?? null,
            $data['jenis_kegiatan'] ?? null,
            $data['tanggal_mulai'] ?? null,
            $data['tanggal_selesai'] ?? null,
            $data['status'] ?? 'aktif'
        ]);
    }

    /**
     * Update data kegiatan
     */
    public function update($id, $data)
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET periode_akademik_id = ?, nama = ?, deskripsi = ?, jenis_kegiatan = ?, tanggal_mulai = ?, tanggal_selesai = ?, status = ? WHERE id = ?");
        return $stmt->execute([
            $data['periode_akademik_id'] ?? null,
            $data['nama'],
            $data['deskripsi'] ?? null,
            $data['jenis_kegiatan'] ?? null,
            $data['tanggal_mulai'] ?? null,
            $data['tanggal_selesai'] ?? null,
            $data['status'] ?? 'aktif',
            $id
        ]);
    }

    /**
     * Hapus kegiatan
     */
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }
}