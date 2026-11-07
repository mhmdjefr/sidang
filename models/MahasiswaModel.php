<?php

require_once __DIR__ . '/../config/database.php';

class MahasiswaModel
{
    private $db;

    // pilihan urutan yang diizinkan (key = nilai dropdown "Urutkan")
    private $sorts = [
        'nama_asc'  => 'm.nama ASC',
        'nama_desc' => 'm.nama DESC',
        'nim_asc'   => 'm.nim ASC',
        'nim_desc'  => 'm.nim DESC',
    ];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    // query dasar: data mahasiswa + akun + prodi + kelas + no hp + orang tua (wali utama)
    private function baseSelect()
    {
        return "SELECT m.id, m.nim, m.nama,
                       a.email,
                       dp.nomor_telepon AS no_hp,
                       ps.kode AS prodi,
                       k.nama AS kelas,
                       m.status_mahasiswa AS status,
                       o.nama AS ortu_nama,
                       o.no_telepon AS ortu_no_hp
                FROM mahasiswa m
                JOIN akun a ON a.id = m.akun_id
                JOIN program_studi ps ON ps.id = m.program_studi_id
                LEFT JOIN kelas k ON k.id = m.kelas_id
                LEFT JOIN data_pribadi_mahasiswa dp ON dp.mahasiswa_id = m.id
                LEFT JOIN orang_tua_mahasiswa otm ON otm.mahasiswa_id = m.id AND otm.is_wali_utama = 1
                LEFT JOIN orang_tua o ON o.id = otm.orang_tua_id";
    }

    private function searchWhere($search)
    {
        if ($search === null || $search === '') {
            return ['', []];
        }

        $like = '%' . $search . '%';
        return [
            " WHERE (m.nama LIKE :q1 OR a.email LIKE :q2 OR m.nim LIKE :q3)",
            [':q1' => $like, ':q2' => $like, ':q3' => $like],
        ];
    }

    public function getAll($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->searchWhere($search);
        $order = $this->sorts[$sort] ?? 'm.nama ASC';

        $stmt = $this->db->prepare($this->baseSelect() . $where . " ORDER BY $order LIMIT :limit OFFSET :offset");
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll($search = '')
    {
        [$where, $params] = $this->searchWhere($search);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM mahasiswa m JOIN akun a ON a.id = m.akun_id" . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function countAktif()
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM mahasiswa WHERE status_mahasiswa = 'aktif'");
        return (int) $stmt->fetchColumn();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare($this->baseSelect() . " WHERE m.id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    // ['TI' => 'Teknik Informatika', ...]
    public function getProdiList()
    {
        $stmt = $this->db->query("SELECT kode, nama FROM program_studi ORDER BY kode ASC");
        $list = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $list[$row['kode']] = $row['nama'] . ' (' . $row['kode'] . ')';
        }
        return $list;
    }

    // ['TI' => ['REGULER A', 'REGULER B'], ...]
    public function getKelasByProdi()
    {
        $stmt = $this->db->query("SELECT ps.kode, k.nama
                                  FROM kelas k
                                  JOIN program_studi ps ON ps.id = k.program_studi_id
                                  ORDER BY ps.kode ASC, k.nama ASC");
        $list = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $list[$row['kode']][] = $row['nama'];
        }
        return $list;
    }

    // 2 digit pertama NIM = tahun angkatan (2507411010 -> 2025)
    private function angkatanDariNim($nim)
    {
        $dua = substr($nim, 0, 2);
        return ctype_digit($dua) ? 2000 + (int) $dua : null;
    }

    // subquery untuk mengubah kode prodi / nama kelas dari form menjadi id
    private function prodiIdSql()
    {
        return "(SELECT id FROM program_studi WHERE kode = ?)";
    }

    private function kelasIdSql()
    {
        return "(SELECT k.id FROM kelas k JOIN program_studi p ON p.id = k.program_studi_id WHERE p.kode = ? AND k.nama = ?)";
    }

    public function create($data)
    {
        $this->db->beginTransaction();

        try {
            // 1. akun login (password awal = NIM, di-hash)
            $stmt = $this->db->prepare("INSERT INTO akun (username, email, password, tipe_profil, status) VALUES (?, ?, ?, 'mahasiswa', ?)");
            $stmt->execute([
                $data['nim'],
                $data['email'],
                password_hash($data['nim'], PASSWORD_DEFAULT),
                $data['status'],
            ]);
            $akunId = $this->db->lastInsertId();

            // 2. mahasiswa
            $stmt = $this->db->prepare("INSERT INTO mahasiswa
                (akun_id, tipe_profil, nim, nama, program_studi_id, kelas_id, angkatan, status_mahasiswa)
                VALUES (?, 'mahasiswa', ?, ?, " . $this->prodiIdSql() . ", " . $this->kelasIdSql() . ", ?, ?)");
            $stmt->execute([
                $akunId,
                $data['nim'],
                $data['nama'],
                $data['prodi'],
                $data['prodi'], $data['kelas'],
                $this->angkatanDariNim($data['nim']),
                $data['status'],
            ]);
            $id = $this->db->lastInsertId();

            // 3. no hp
            $stmt = $this->db->prepare("INSERT INTO data_pribadi_mahasiswa (mahasiswa_id, nomor_telepon) VALUES (?, ?)");
            $stmt->execute([$id, $data['no_hp']]);

            // 4. orang tua
            $this->simpanOrangTua($id, $data);

            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update($id, $data)
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("SELECT akun_id FROM mahasiswa WHERE id = ?");
            $stmt->execute([$id]);
            $akunId = $stmt->fetchColumn();

            $stmt = $this->db->prepare("UPDATE akun SET email = ?, status = ? WHERE id = ?");
            $stmt->execute([$data['email'], $data['status'], $akunId]);

            $stmt = $this->db->prepare("UPDATE mahasiswa
                SET nim = ?, nama = ?,
                    program_studi_id = " . $this->prodiIdSql() . ",
                    kelas_id = " . $this->kelasIdSql() . ",
                    angkatan = ?, status_mahasiswa = ?
                WHERE id = ?");
            $stmt->execute([
                $data['nim'],
                $data['nama'],
                $data['prodi'],
                $data['prodi'], $data['kelas'],
                $this->angkatanDariNim($data['nim']),
                $data['status'],
                $id,
            ]);

            $stmt = $this->db->prepare("INSERT INTO data_pribadi_mahasiswa (mahasiswa_id, nomor_telepon) VALUES (?, ?)
                                        ON DUPLICATE KEY UPDATE nomor_telepon = VALUES(nomor_telepon)");
            $stmt->execute([$id, $data['no_hp']]);

            $this->simpanOrangTua($id, $data);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // update data wali utama kalau sudah ada, kalau belum buat baru
    private function simpanOrangTua($mahasiswaId, $data)
    {
        $stmt = $this->db->prepare("SELECT orang_tua_id FROM orang_tua_mahasiswa WHERE mahasiswa_id = ? AND is_wali_utama = 1 LIMIT 1");
        $stmt->execute([$mahasiswaId]);
        $orangTuaId = $stmt->fetchColumn();

        if ($orangTuaId) {
            $stmt = $this->db->prepare("UPDATE orang_tua SET nama = ?, no_telepon = ? WHERE id = ?");
            $stmt->execute([$data['ortu_nama'], $data['ortu_no_hp'], $orangTuaId]);
            return;
        }

        $stmt = $this->db->prepare("INSERT INTO orang_tua (nama, no_telepon) VALUES (?, ?)");
        $stmt->execute([$data['ortu_nama'], $data['ortu_no_hp']]);
        $orangTuaId = $this->db->lastInsertId();

        $stmt = $this->db->prepare("INSERT INTO orang_tua_mahasiswa (mahasiswa_id, orang_tua_id, hubungan, is_wali_utama) VALUES (?, ?, 'wali', 1)");
        $stmt->execute([$mahasiswaId, $orangTuaId]);
    }
}