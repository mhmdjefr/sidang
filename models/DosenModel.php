<?php

require_once __DIR__ . '/../config/database.php';

class DosenModel
{
    private $db;

    // pilihan urutan yang diizinkan (key = nilai dropdown "Urutkan")
    private $sorts = [
        'nama_asc'  => 'd.nama ASC',
        'nama_desc' => 'd.nama DESC',
        'nip_asc'   => 'd.nip ASC',
        'nip_desc'  => 'd.nip DESC',
    ];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    // query dasar: data dosen + akun (email & status)
    private function baseSelect()
    {
        // role dosen (Pembimbing / Penguji) diambil dari tabel akun_role
        return "SELECT d.id, d.nip, d.nama,
                       a.email,
                       a.status,
                       COALESCE((SELECT GROUP_CONCAT(
                                        CASE r.nama WHEN 'pembimbing' THEN 'Pembimbing' WHEN 'penguji' THEN 'Penguji' END
                                        ORDER BY r.nama SEPARATOR ', ')
                                 FROM akun_role ar
                                 JOIN role r ON r.id = ar.role_id
                                 WHERE ar.akun_id = d.akun_id AND r.nama IN ('pembimbing', 'penguji')), '-') AS role
                FROM dosen d
                JOIN akun a ON a.id = d.akun_id";
    }

    private function searchWhere($search)
    {
        if ($search === null || $search === '') {
            return ['', []];
        }

        $like = '%' . $search . '%';
        return [
            " WHERE (d.nama LIKE :q1 OR a.email LIKE :q2 OR d.nip LIKE :q3)",
            [':q1' => $like, ':q2' => $like, ':q3' => $like],
        ];
    }

    public function getAll($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->searchWhere($search);
        $order = $this->sorts[$sort] ?? 'd.nama ASC';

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

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM dosen d JOIN akun a ON a.id = d.akun_id" . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function countAktif()
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM dosen d JOIN akun a ON a.id = d.akun_id WHERE a.status = 'aktif'");
        return (int) $stmt->fetchColumn();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare($this->baseSelect() . " WHERE d.id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    // role yang bisa dipilih di form: 'nama di tabel role' => 'label'
    public function getRoleOptions()
    {
        return ['pembimbing' => 'Pembimbing', 'penguji' => 'Penguji'];
    }

    // ambil id role; kalau belum ada di tabel role, dibuat dulu
    private function roleId($nama, $deskripsi)
    {
        $stmt = $this->db->prepare("INSERT INTO role (nama, deskripsi)
                                    SELECT ?, ? FROM DUAL
                                    WHERE NOT EXISTS (SELECT 1 FROM role WHERE nama = ?)");
        $stmt->execute([$nama, $deskripsi, $nama]);

        $stmt = $this->db->prepare("SELECT id FROM role WHERE nama = ?");
        $stmt->execute([$nama]);
        return $stmt->fetchColumn();
    }

    // role dasar 'dosen' selalu ada; pembimbing / penguji mengikuti centang di form
    private function syncRoles($akunId, $roles)
    {
        $link = $this->db->prepare("INSERT IGNORE INTO akun_role (akun_id, role_id) VALUES (?, ?)");
        $link->execute([$akunId, $this->roleId('dosen', 'Dosen')]);

        foreach ($this->getRoleOptions() as $nama => $label) {
            $roleId = $this->roleId($nama, $label);

            if (in_array($nama, $roles, true)) {
                $link->execute([$akunId, $roleId]);
            } else {
                $del = $this->db->prepare("DELETE FROM akun_role WHERE akun_id = ? AND role_id = ?");
                $del->execute([$akunId, $roleId]);
            }
        }
    }

    public function create($data)
    {
        $this->db->beginTransaction();

        try {
            // 1. akun login (username = NIP, password awal = NIP yang di-hash)
            $stmt = $this->db->prepare("INSERT INTO akun (username, email, password, tipe_profil, status) VALUES (?, ?, ?, 'dosen', ?)");
            $stmt->execute([
                $data['nip'],
                $data['email'],
                password_hash($data['nip'], PASSWORD_DEFAULT),
                'aktif',
            ]);
            $akunId = $this->db->lastInsertId();

            // 2. dosen
            $stmt = $this->db->prepare("INSERT INTO dosen (akun_id, tipe_profil, nip, nama) VALUES (?, 'dosen', ?, ?)");
            $stmt->execute([$akunId, $data['nip'], $data['nama']]);
            $id = $this->db->lastInsertId();

            // 3. role dosen
            $this->syncRoles($akunId, $data['roles']);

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
            $stmt = $this->db->prepare("SELECT akun_id FROM dosen WHERE id = ?");
            $stmt->execute([$id]);
            $akunId = $stmt->fetchColumn();

            $stmt = $this->db->prepare("UPDATE akun SET email = ? WHERE id = ?");
            $stmt->execute([$data['email'], $akunId]);

            $stmt = $this->db->prepare("UPDATE dosen SET nip = ?, nama = ? WHERE id = ?");
            $stmt->execute([$data['nip'], $data['nama'], $id]);

            $this->syncRoles($akunId, $data['roles']);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}