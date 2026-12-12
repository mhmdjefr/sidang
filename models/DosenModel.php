<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/CredentialHelper.php';

class DosenModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    // query dasar: data dosen + akun (email & status)
    private function baseSelect()
    {
        // role dosen (Pembimbing / Penguji) diambil dari tabel akun_role
        return "SELECT d.id, d.nip, d.nama, d.kuota_bimbingan,
                       (SELECT COUNT(*)
                          FROM bimbingan_mahasiswa bm
                         WHERE bm.dosen_id = d.id
                           AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')) AS jumlah_bimbingan_aktif,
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

    private function roleExistsSql($roleName)
    {
        return "EXISTS (SELECT 1
                        FROM akun_role ar
                        JOIN role r ON r.id = ar.role_id
                        WHERE ar.akun_id = d.akun_id AND r.nama = '{$roleName}')";
    }

    private function searchWhere($search, $filter = '')
    {
        $conditions = [];
        $params     = [];

        if ($search !== null && $search !== '') {
            $like = '%' . $search . '%';
            $conditions[] = "(d.nama LIKE :q1 OR a.email LIKE :q2 OR d.nip LIKE :q3)";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $filter = trim((string) $filter);
        if ($filter === 'role:pembimbing') {
            $conditions[] = $this->roleExistsSql('pembimbing');
        } elseif ($filter === 'role:penguji') {
            $conditions[] = $this->roleExistsSql('penguji');
        } elseif ($filter === 'role:semua') {
            $conditions[] = $this->roleExistsSql('pembimbing') . ' AND ' . $this->roleExistsSql('penguji');
        } elseif ($filter === 'aktif' || $filter === 'nonaktif') {
            $conditions[] = "a.status = :filter_status";
            $params[':filter_status'] = $filter;
        }

        $where = empty($conditions) ? '' : ' WHERE ' . implode(' AND ', $conditions);
        return [$where, $params];
    }

    public function getAll($search = '', $filter = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->searchWhere($search, $filter);

        $stmt = $this->db->prepare($this->baseSelect() . $where . " ORDER BY d.nama ASC LIMIT :limit OFFSET :offset");
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll($search = '', $filter = '')
    {
        [$where, $params] = $this->searchWhere($search, $filter);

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
        $stmt = $this->db->prepare("SELECT id FROM role WHERE nama = ?");
        $stmt->execute([$nama]);
        $existingId = $stmt->fetchColumn();
        if ($existingId !== false) {
            return $existingId;
        }

        $nextId = (int) $this->db->query("SELECT COALESCE(MAX(id), 0) + 1 FROM role")->fetchColumn();
        $stmt = $this->db->prepare("INSERT INTO role (id, nama, deskripsi) VALUES (?, ?, ?)");
        $stmt->execute([$nextId, $nama, $deskripsi]);

        return $nextId;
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
        $status = in_array($data['status'] ?? '', ['aktif', 'nonaktif'], true) ? $data['status'] : 'aktif';

        $this->db->beginTransaction();

        try {
            // 1. akun login
            $stmt = $this->db->prepare("INSERT INTO akun (username, email, password, tipe_profil, status, password_must_change) VALUES (?, ?, ?, 'dosen', ?, 1)");
            $stmt->execute([
                $data['nip'],
                $data['email'],
                password_hash($data['password_awal'] ?? CredentialHelper::generateTemporaryPassword(), PASSWORD_DEFAULT),
                $status,
            ]);
            $akunId = $this->db->lastInsertId();

            // 2. dosen
            $kuota = isset($data['kuota_bimbingan']) && $data['kuota_bimbingan'] !== ''
                ? max(0, (int) $data['kuota_bimbingan'])
                : 10;
            $stmt = $this->db->prepare("INSERT INTO dosen (akun_id, tipe_profil, nip, nama, kuota_bimbingan) VALUES (?, 'dosen', ?, ?, ?)");
            $stmt->execute([$akunId, $data['nip'], $data['nama'], $kuota]);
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
        $status = in_array($data['status'] ?? '', ['aktif', 'nonaktif'], true) ? $data['status'] : null;

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("SELECT akun_id FROM dosen WHERE id = ?");
            $stmt->execute([$id]);
            $akunId = $stmt->fetchColumn();

            if ($status !== null) {
                $stmt = $this->db->prepare("UPDATE akun SET email = ?, status = ? WHERE id = ?");
                $stmt->execute([$data['email'], $status, $akunId]);
            } else {
                $stmt = $this->db->prepare("UPDATE akun SET email = ? WHERE id = ?");
                $stmt->execute([$data['email'], $akunId]);
            }

            $kuota = isset($data['kuota_bimbingan']) && $data['kuota_bimbingan'] !== ''
                ? max(0, (int) $data['kuota_bimbingan'])
                : 10;
            $stmt = $this->db->prepare("UPDATE dosen SET nip = ?, nama = ?, kuota_bimbingan = ? WHERE id = ?");
            $stmt->execute([$data['nip'], $data['nama'], $kuota, $id]);

            $this->syncRoles($akunId, $data['roles']);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateStatusBulk(array $ids, $status)
    {
        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            throw new InvalidArgumentException('Status akun tidak valid.');
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
        if (empty($ids)) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $this->db->beginTransaction();
        try {
            $cek = $this->db->prepare("SELECT COUNT(*) FROM dosen WHERE id IN ($placeholders)");
            $cek->execute($ids);
            $validCount = (int) $cek->fetchColumn();

            if ($validCount === 0) {
                $this->db->rollBack();
                return 0;
            }

            $stmtAkun = $this->db->prepare(
                "UPDATE akun a
                 JOIN dosen d ON d.akun_id = a.id
                 SET a.status = ?
                 WHERE d.id IN ($placeholders)"
            );
            $stmtAkun->execute(array_merge([$status], $ids));

            $this->db->commit();
            return $validCount;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateKuotaBulk(array $ids, int $kuota)
    {
        if ($kuota < 0 || $kuota > 1000) {
            throw new InvalidArgumentException('Kuota bimbingan harus antara 0 hingga 1000.');
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
        if (empty($ids)) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $this->db->prepare("UPDATE dosen SET kuota_bimbingan = ? WHERE id IN ($placeholders)");
        $stmt->execute(array_merge([$kuota], $ids));
        return $stmt->rowCount();
    }

    public function delete($id)
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT akun_id FROM dosen WHERE id = ?");
            $stmt->execute([$id]);
            $akunId = $stmt->fetchColumn();

            if (!$akunId) {
                $this->db->rollBack();
                return false;
            }

            $delDosen = $this->db->prepare("DELETE FROM dosen WHERE id = ?");
            $delDosen->execute([$id]);

            $delAkun = $this->db->prepare("DELETE FROM akun WHERE id = ?");
            $delAkun->execute([$akunId]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getAllForExport($search = '', $filter = '')
    {
        [$where, $params] = $this->searchWhere($search, $filter);

        $stmt = $this->db->prepare($this->baseSelect() . $where . " ORDER BY d.nama ASC");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function generateAkunOtomatis()
    {
        $stmt = $this->db->query("SELECT d.id, d.nip, d.nama, a.email, a.id as akun_id 
                                  FROM dosen d 
                                  LEFT JOIN akun a ON a.id = d.akun_id");
        $allDosen = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $createdCount = 0;
        $updatedCount = 0;
        $credentials = [];

        $this->db->beginTransaction();
        try {
            foreach ($allDosen as $d) {
                $nip = trim($d['nip']);
                $email = !empty($d['email']) ? trim($d['email']) : strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nip)) . '@sidang.ac.id';
                $cek = $this->db->prepare("SELECT id FROM akun WHERE username = ? OR id = ?");
                $cek->execute([$nip, $d['akun_id'] ?? 0]);
                $existingAkunId = $cek->fetchColumn();

                if (!$existingAkunId) {
                    $password = CredentialHelper::generateTemporaryPassword();
                    $ins = $this->db->prepare("INSERT INTO akun (username, email, password, tipe_profil, status, password_must_change) VALUES (?, ?, ?, 'dosen', 'aktif', 1)");
                    $ins->execute([$nip, $email, password_hash($password, PASSWORD_DEFAULT)]);
                    $newAkunId = $this->db->lastInsertId();

                    $upd = $this->db->prepare("UPDATE dosen SET akun_id = ? WHERE id = ?");
                    $upd->execute([$newAkunId, $d['id']]);

                    $this->syncRoles($newAkunId, ['pembimbing', 'penguji']);
                    $credentials[] = [
                        'nip' => $nip,
                        'nama' => $d['nama'],
                        'email' => $email,
                        'password_awal' => $password,
                        'status' => 'aktif',
                        'roles' => ['pembimbing', 'penguji'],
                    ];
                    $createdCount++;
                } else {
                    $upd = $this->db->prepare("UPDATE akun SET tipe_profil = 'dosen', status = 'aktif' WHERE id = ?");
                    $upd->execute([$existingAkunId]);

                    $updDosen = $this->db->prepare("UPDATE dosen SET akun_id = ? WHERE id = ?");
                    $updDosen->execute([$existingAkunId, $d['id']]);

                    $this->syncRoles($existingAkunId, ['pembimbing', 'penguji']);
                    $updatedCount++;
                }
            }

            $this->db->commit();
            return ['created' => $createdCount, 'updated' => $updatedCount, 'total' => count($allDosen), 'credentials' => $credentials];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function importFromRows(array $rows)
    {
        $success = 0;
        $skipped = 0;
        $errors  = [];
        $credentials = [];

        foreach ($rows as $index => $row) {
            $barisKe = $index + 2;

            $nip     = '';
            $nama    = '';
            $email   = '';
            $roleStr = '';
            $kuota   = '10';
            $status  = 'aktif';

            foreach ($row as $k => $v) {
                $lk = strtolower(trim((string)$k));
                if (strpos($lk, 'nip') !== false) $nip = trim((string)$v);
                elseif (strpos($lk, 'nama') !== false) $nama = trim((string)$v);
                elseif (strpos($lk, 'email') !== false) $email = trim((string)$v);
                elseif (strpos($lk, 'role') !== false) $roleStr = trim((string)$v);
                elseif (strpos($lk, 'kuota') !== false) $kuota = trim((string)$v);
                elseif (strpos($lk, 'status') !== false) $status = strtolower(trim((string)$v));
            }

            if ($nip === '' || $nama === '') {
                $skipped++;
                continue;
            }

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nip)) . '@sidang.ac.id';
            }

            if (!in_array($status, ['aktif', 'nonaktif'], true)) {
                $status = 'aktif';
            }

            $roles = [];
            if (stripos($roleStr, 'pembimbing') !== false) $roles[] = 'pembimbing';
            if (stripos($roleStr, 'penguji') !== false) $roles[] = 'penguji';
            if (empty($roles)) {
                $roles = ['pembimbing', 'penguji'];
            }

            $kuotaInt = (ctype_digit($kuota) && (int) $kuota >= 0 && (int) $kuota <= 1000) ? (int) $kuota : 10;

            try {
                $cek = $this->db->prepare("SELECT id FROM dosen WHERE nip = ?");
                $cek->execute([$nip]);
                $existingId = $cek->fetchColumn();

                if ($existingId) {
                    $this->update($existingId, [
                        'nip'             => $nip,
                        'nama'            => $nama,
                        'email'           => $email,
                        'kuota_bimbingan' => $kuotaInt,
                        'status'          => $status,
                        'roles'           => $roles,
                    ]);
                    $skipped++;
                } else {
                    $payload = [
                        'nip'             => $nip,
                        'nama'            => $nama,
                        'email'           => $email,
                        'kuota_bimbingan' => $kuotaInt,
                        'status'          => $status,
                        'roles'           => $roles,
                        'password_awal'   => CredentialHelper::generateTemporaryPassword(),
                    ];
                    $this->create($payload);
                    $credentials[] = $payload;
                    $success++;
                }
            } catch (Throwable $e) {
                $errors[] = "Baris {$barisKe} (NIP {$nip}): " . $e->getMessage();
            }
        }

        return ['success' => $success, 'skipped' => $skipped, 'errors' => $errors, 'credentials' => $credentials];
    }
}