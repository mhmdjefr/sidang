<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/CredentialHelper.php';

class MahasiswaModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    private function baseSelect()
    {
        return "SELECT m.id, m.nim, m.nama,
                       a.email,
                       dp.nomor_telepon AS no_hp,
                       dp.tanggal_lahir,
                       dp.alamat,
                       ps.kode AS prodi,
                       k.nama AS kelas,
                       m.semester,
                       m.tahun_akademik,
                       a.status AS status,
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

    private function searchWhere($search, $filter = '')
    {
        $conditions = [];
        $params     = [];

        if ($search !== null && $search !== '') {
            $like = '%' . $search . '%';
            $conditions[] = "(m.nama LIKE :q1 OR a.email LIKE :q2 OR m.nim LIKE :q3)";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $filter = trim((string) $filter);
        if (strpos($filter, 'prodi:') === 0) {
            $kode = substr($filter, 6);
            if ($kode !== '') {
                $conditions[] = "ps.kode = :filter_prodi";
                $params[':filter_prodi'] = $kode;
            }
        } elseif (strpos($filter, 'kelas:') === 0) {
            $kelas = substr($filter, 6);
            if ($kelas !== '') {
                $conditions[] = "k.nama = :filter_kelas";
                $params[':filter_kelas'] = $kelas;
            }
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

        $stmt = $this->db->prepare($this->baseSelect() . $where . " ORDER BY m.nama ASC LIMIT :limit OFFSET :offset");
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

        $stmt = $this->db->prepare("SELECT COUNT(*)
                                    FROM mahasiswa m
                                    JOIN akun a ON a.id = m.akun_id
                                    JOIN program_studi ps ON ps.id = m.program_studi_id
                                    LEFT JOIN kelas k ON k.id = m.kelas_id" . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function countAktif()
    {
        $stmt = $this->db->query("SELECT COUNT(*)
                                  FROM mahasiswa m
                                  JOIN akun a ON a.id = m.akun_id
                                  WHERE a.status = 'aktif'");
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

    public function getTahunAkademikList()
    {
        $stmt = $this->db->query("SELECT DISTINCT tahun_ajaran FROM periode_akademik ORDER BY tahun_ajaran DESC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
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

    public function create($data)
    {
        $status = in_array($data['status'] ?? '', ['aktif', 'nonaktif'], true) ? $data['status'] : 'aktif';

        $this->db->beginTransaction();

        try {
            // 1. akun login
            $stmt = $this->db->prepare("INSERT INTO akun (username, email, password, tipe_profil, status, password_must_change) VALUES (?, ?, ?, 'mahasiswa', ?, 1)");
            $stmt->execute([
                $data['nim'],
                $data['email'],
                password_hash($data['password_awal'] ?? CredentialHelper::generateTemporaryPassword(), PASSWORD_DEFAULT),
                $status,
            ]);
            $akunId = $this->db->lastInsertId();

            // 2. mahasiswa (status_mahasiswa dimulai dari 'aktif' untuk tahap akademik, terpisah dari status akun)
            $semester = max(1, (int) ($data['semester'] ?? 1));
            $tahunAkademik = trim((string) ($data['tahun_akademik'] ?? ''));
            $tahunAkademik = $tahunAkademik !== '' ? $tahunAkademik : null;

            $stmt = $this->db->prepare("INSERT INTO mahasiswa
                (akun_id, tipe_profil, nim, nama, program_studi_id, kelas_id, angkatan, semester, tahun_akademik, status_mahasiswa)
                VALUES (?, 'mahasiswa', ?, ?, " . $this->prodiIdSql() . ", " . $this->kelasIdSql() . ", ?, ?, ?, 'aktif')");
            $stmt->execute([
                $akunId,
                $data['nim'],
                $data['nama'],
                $data['prodi'],
                $data['prodi'], $data['kelas'],
                $this->angkatanDariNim($data['nim']),
                $semester,
                $tahunAkademik,
            ]);
            $id = $this->db->lastInsertId();

            // 3. no hp
            $stmt = $this->db->prepare(
                "INSERT INTO data_pribadi_mahasiswa (mahasiswa_id, nomor_telepon, tanggal_lahir, alamat)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([
                $id,
                $data['no_hp'],
                ($data['tanggal_lahir'] ?? '') !== '' ? $data['tanggal_lahir'] : null,
                ($data['alamat'] ?? '') !== '' ? $data['alamat'] : null,
            ]);

            // 4. orang tua
            $this->simpanOrangTua($id, $data);

            // 5. otomatis pasang role mahasiswa ke akun_role
            $roleId = $this->roleId('mahasiswa', 'Mahasiswa');
            $link = $this->db->prepare("INSERT IGNORE INTO akun_role (akun_id, role_id) VALUES (?, ?)");
            $link->execute([$akunId, $roleId]);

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
            $stmt = $this->db->prepare("SELECT akun_id FROM mahasiswa WHERE id = ?");
            $stmt->execute([$id]);
            $akunId = $stmt->fetchColumn();

            if (!$akunId) {
                $this->db->rollBack();
                return false;
            }

            if ($status !== null) {
                $stmt = $this->db->prepare("UPDATE akun SET username = ?, email = ?, status = ? WHERE id = ?");
                $stmt->execute([$data['nim'], $data['email'], $status, $akunId]);
            } else {
                $stmt = $this->db->prepare("UPDATE akun SET username = ?, email = ? WHERE id = ?");
                $stmt->execute([$data['nim'], $data['email'], $akunId]);
            }

            $semester = max(1, (int) ($data['semester'] ?? 1));
            $tahunAkademik = trim((string) ($data['tahun_akademik'] ?? ''));
            $tahunAkademik = $tahunAkademik !== '' ? $tahunAkademik : null;

            $stmt = $this->db->prepare("UPDATE mahasiswa
                SET nim = ?, nama = ?,
                    program_studi_id = " . $this->prodiIdSql() . ",
                    kelas_id = " . $this->kelasIdSql() . ",
                    angkatan = ?,
                    semester = ?,
                    tahun_akademik = ?
                WHERE id = ?");
            $stmt->execute([
                $data['nim'],
                $data['nama'],
                $data['prodi'],
                $data['prodi'], $data['kelas'],
                $this->angkatanDariNim($data['nim']),
                $semester,
                $tahunAkademik,
                $id,
            ]);

            $personalData = ['nomor_telepon' => $data['no_hp']];
            foreach (['tanggal_lahir', 'alamat'] as $field) {
                if (array_key_exists($field, $data)) {
                    $personalData[$field] = $data[$field] !== '' ? $data[$field] : null;
                }
            }
            $columns = array_keys($personalData);
            $updates = array_map(
                static fn($column) => "{$column} = VALUES({$column})",
                $columns
            );
            $stmt = $this->db->prepare(
                'INSERT INTO data_pribadi_mahasiswa (mahasiswa_id, ' . implode(', ', $columns) . ')
                 VALUES (?,' . implode(', ', array_fill(0, count($columns), '?')) . ')
                 ON DUPLICATE KEY UPDATE ' . implode(', ', $updates)
            );
            $stmt->execute(array_merge([$id], array_values($personalData)));

            $this->simpanOrangTua($id, $data);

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
            $cek = $this->db->prepare("SELECT COUNT(*) FROM mahasiswa WHERE id IN ($placeholders)");
            $cek->execute($ids);
            $validCount = (int) $cek->fetchColumn();

            if ($validCount === 0) {
                $this->db->rollBack();
                return 0;
            }

            $stmtAkun = $this->db->prepare(
                "UPDATE akun a
                 JOIN mahasiswa m ON m.akun_id = a.id
                 SET a.status = ?
                 WHERE m.id IN ($placeholders)"
            );
            $stmtAkun->execute(array_merge([$status], $ids));

            $this->db->commit();
            return $validCount;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function delete($id)
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT akun_id FROM mahasiswa WHERE id = ?");
            $stmt->execute([$id]);
            $akunId = $stmt->fetchColumn();

            if (!$akunId) {
                $this->db->rollBack();
                return false;
            }

            $stmtOrtu = $this->db->prepare("SELECT orang_tua_id FROM orang_tua_mahasiswa WHERE mahasiswa_id = ?");
            $stmtOrtu->execute([$id]);
            $ortuIds = $stmtOrtu->fetchAll(PDO::FETCH_COLUMN);

            $delMhs = $this->db->prepare("DELETE FROM mahasiswa WHERE id = ?");
            $delMhs->execute([$id]);

            $delAkun = $this->db->prepare("DELETE FROM akun WHERE id = ?");
            $delAkun->execute([$akunId]);

            if (!empty($ortuIds)) {
                $placeholders = implode(',', array_fill(0, count($ortuIds), '?'));
                $delOrtu = $this->db->prepare(
                    "DELETE FROM orang_tua
                     WHERE id IN ($placeholders)
                       AND NOT EXISTS (SELECT 1 FROM orang_tua_mahasiswa WHERE orang_tua_id = orang_tua.id)"
                );
                $delOrtu->execute($ortuIds);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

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

    public function getAllForExport($search = '', $filter = '')
    {
        [$where, $params] = $this->searchWhere($search, $filter);

        $stmt = $this->db->prepare($this->baseSelect() . $where . " ORDER BY m.nama ASC");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function generateAkunOtomatis()
    {
        $stmt = $this->db->query("SELECT m.id, m.nim, m.nama, a.email, a.id as akun_id 
                                  FROM mahasiswa m 
                                  LEFT JOIN akun a ON a.id = m.akun_id");
        $allMhs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $createdCount = 0;
        $updatedCount = 0;
        $credentials = [];

        $this->db->beginTransaction();
        try {
            $roleId = $this->roleId('mahasiswa', 'Mahasiswa');

            foreach ($allMhs as $m) {
                $nim = trim((string)$m['nim']);
                $email = !empty($m['email']) ? trim($m['email']) : strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nim)) . '@stu.pnj.ac.id';
                $cek = $this->db->prepare("SELECT id FROM akun WHERE username = ? OR id = ?");
                $cek->execute([$nim, $m['akun_id'] ?? 0]);
                $existingAkunId = $cek->fetchColumn();

                if (!$existingAkunId) {
                    $password = CredentialHelper::generateTemporaryPassword();
                    $ins = $this->db->prepare("INSERT INTO akun (username, email, password, tipe_profil, status, password_must_change) VALUES (?, ?, ?, 'mahasiswa', 'aktif', 1)");
                    $ins->execute([$nim, $email, password_hash($password, PASSWORD_DEFAULT)]);
                    $newAkunId = $this->db->lastInsertId();

                    $upd = $this->db->prepare("UPDATE mahasiswa SET akun_id = ? WHERE id = ?");
                    $upd->execute([$newAkunId, $m['id']]);

                    $link = $this->db->prepare("INSERT IGNORE INTO akun_role (akun_id, role_id) VALUES (?, ?)");
                    $link->execute([$newAkunId, $roleId]);

                    $credentials[] = [
                        'nim' => $nim,
                        'nama' => $m['nama'],
                        'email' => $email,
                        'password_awal' => $password,
                        'status' => 'aktif',
                    ];
                    $createdCount++;
                } else {
                    $upd = $this->db->prepare("UPDATE akun SET tipe_profil = 'mahasiswa', status = 'aktif' WHERE id = ?");
                    $upd->execute([$existingAkunId]);

                    $updMhs = $this->db->prepare("UPDATE mahasiswa SET akun_id = ? WHERE id = ?");
                    $updMhs->execute([$existingAkunId, $m['id']]);

                    $link = $this->db->prepare("INSERT IGNORE INTO akun_role (akun_id, role_id) VALUES (?, ?)");
                    $link->execute([$existingAkunId, $roleId]);

                    $updatedCount++;
                }
            }

            $this->db->commit();
            return ['created' => $createdCount, 'updated' => $updatedCount, 'total' => count($allMhs), 'credentials' => $credentials];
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

        $prodiList = array_keys($this->getProdiList());
        $defaultProdi = $prodiList[0] ?? 'TI';

        foreach ($rows as $index => $row) {
            $barisKe = $index + 2;

            $nim            = '';
            $nama           = '';
            $email          = '';
            $noHp           = '';
            $tanggalLahir   = '';
            $alamat         = '';
            $tanggalLahirAda = false;
            $alamatAda       = false;
            $prodi          = '';
            $kelas          = '';
            $semester       = '1';
            $tahunAkademik  = '';
            $status         = 'aktif';
            $ortuNama       = '';
            $ortuNoHp       = '';

            foreach ($row as $k => $v) {
                $lk = strtolower(trim((string)$k));
                if (strpos($lk, 'nim') !== false) $nim = trim((string)$v);
                elseif (strpos($lk, 'nama wali') !== false || strpos($lk, 'ortu_nama') !== false || strpos($lk, 'nama orang tua') !== false) $ortuNama = trim((string)$v);
                elseif (strpos($lk, 'nama') !== false) $nama = trim((string)$v);
                elseif (strpos($lk, 'email') !== false) $email = trim((string)$v);
                elseif (strpos($lk, 'hp wali') !== false || strpos($lk, 'ortu_no_hp') !== false || strpos($lk, 'no wali') !== false) $ortuNoHp = trim((string)$v);
                elseif (strpos($lk, 'tanggal lahir') !== false || strpos($lk, 'tanggal_lahir') !== false) {
                    $tanggalLahir = trim((string) $v);
                    $tanggalLahirAda = true;
                } elseif (strpos($lk, 'alamat') !== false) {
                    $alamat = trim((string) $v);
                    $alamatAda = true;
                }
                elseif (strpos($lk, 'no') !== false || strpos($lk, 'telepon') !== false || strpos($lk, 'hp') !== false) $noHp = trim((string)$v);
                elseif (strpos($lk, 'prodi') !== false || strpos($lk, 'program studi') !== false) $prodi = strtoupper(trim((string)$v));
                elseif (strpos($lk, 'kelas') !== false) $kelas = strtoupper(trim((string)$v));
                elseif (strpos($lk, 'semester') !== false) $semester = trim((string)$v);
                elseif (strpos($lk, 'tahun akademik') !== false || strpos($lk, 'tahun_akademik') !== false || strpos($lk, 'tahun ajaran') !== false) $tahunAkademik = trim((string)$v);
                elseif (strpos($lk, 'status') !== false) $status = strtolower(trim((string)$v));
            }

            if ($nim === '' || $nama === '') {
                $skipped++;
                continue;
            }

            if ($tanggalLahir !== '' && !$this->isValidBirthDate($tanggalLahir)) {
                $errors[] = "Baris {$barisKe} (NIM {$nim}): Format tanggal lahir harus YYYY-MM-DD.";
                continue;
            }

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nim)) . '@stu.pnj.ac.id';
            }

            if ($noHp === '') $noHp = '-';
            if ($ortuNama === '') $ortuNama = 'Wali ' . $nama;
            if ($ortuNoHp === '') $ortuNoHp = '-';
            if (!in_array($status, ['aktif', 'nonaktif'], true)) $status = 'aktif';

            if (!in_array($prodi, $prodiList, true)) {
                $matched = false;
                foreach ($prodiList as $p) {
                    if (stripos($prodi, $p) !== false) {
                        $prodi = $p;
                        $matched = true;
                        break;
                    }
                }
                if (!$matched) $prodi = $defaultProdi;
            }

            if ($kelas === '') $kelas = 'REGULER A';
            if (!ctype_digit($semester) || (int) $semester < 1 || (int) $semester > 14) $semester = '1';

            try {
                $cek = $this->db->prepare("SELECT id FROM mahasiswa WHERE nim = ?");
                $cek->execute([$nim]);
                $existingId = $cek->fetchColumn();

                $payload = [
                    'nim'            => $nim,
                    'nama'           => $nama,
                    'email'          => $email,
                    'no_hp'          => $noHp,
                    'tanggal_lahir'  => $tanggalLahir,
                    'alamat'         => $alamat,
                    'prodi'          => $prodi,
                    'kelas'          => $kelas,
                    'semester'       => $semester,
                    'tahun_akademik' => $tahunAkademik,
                    'status'         => $status,
                    'ortu_nama'      => $ortuNama,
                    'ortu_no_hp'     => $ortuNoHp,
                ];
                if (!$tanggalLahirAda) {
                    unset($payload['tanggal_lahir']);
                }
                if (!$alamatAda) {
                    unset($payload['alamat']);
                }

                if ($existingId) {
                    $this->update($existingId, $payload);
                    $skipped++;
                } else {
                    $payload['password_awal'] = CredentialHelper::generateTemporaryPassword();
                    $this->create($payload);
                    $credentials[] = $payload;
                    $success++;
                }
            } catch (Throwable $e) {
                $errors[] = "Baris {$barisKe} (NIM {$nim}): " . $e->getMessage();
            }
        }

        return ['success' => $success, 'skipped' => $skipped, 'errors' => $errors, 'credentials' => $credentials];
    }

    private function isValidBirthDate($date)
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}