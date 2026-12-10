<?php

require_once __DIR__ . '/../config/database.php';

class RoleModel
{
    private const BUILT_IN_ROLES = ['superadmin', 'komite', 'dosen', 'pembimbing', 'penguji', 'mahasiswa'];
    private const PERMISSIONS = ['view', 'create', 'update', 'delete'];
    private const MODULE_AREAS = ['komite', 'dosen', 'mahasiswa'];

    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getAccessMatrix()
    {
        $this->syncAccessCatalog();

        $roles = $this->db->query(
            "SELECT r.id, r.nama, r.deskripsi, r.status, r.authority_level,
                    (SELECT COUNT(DISTINCT a.id)
                       FROM akun a
                       LEFT JOIN akun_role ar
                         ON ar.akun_id = a.id
                        AND ar.role_id = r.id
                      WHERE a.tipe_profil = r.nama
                         OR ar.akun_id IS NOT NULL) AS user_count
               FROM role r
              ORDER BY CASE r.nama
                            WHEN 'superadmin' THEN 0
                            WHEN 'komite' THEN 1
                            WHEN 'dosen' THEN 2
                            WHEN 'pembimbing' THEN 3
                            WHEN 'penguji' THEN 4
                            WHEN 'mahasiswa' THEN 5
                            ELSE 6
                       END,
                       r.nama"
        )->fetchAll(PDO::FETCH_ASSOC);

        $accessRows = $this->db->query(
            "SELECT m.id AS catalog_id, m.module, m.label, m.section, m.source,
                    a.id AS access_id, a.permission
               FROM modul_akses m
               LEFT JOIN akses a ON a.module = m.module
              WHERE m.module LIKE 'komite/%'
                 OR m.module LIKE 'dosen/%'
                 OR m.module LIKE 'mahasiswa/%'
              ORDER BY CASE m.section
                           WHEN 'Modul Superior' THEN 1
                           WHEN 'Manajemen' THEN 2
                           ELSE 3
                       END,
                       m.section, m.label, m.module,
                       FIELD(a.permission, 'view', 'create', 'update', 'delete')"
        )->fetchAll(PDO::FETCH_ASSOC);

        $modules = [];
        $allAccessIds = [];
        foreach ($accessRows as $access) {
            $module = (string) $access['module'];
            $group = explode('/', $module, 2)[0];
            if (!in_array($group, self::MODULE_AREAS, true)) {
                continue;
            }

            if (!isset($modules[$module])) {
                $modules[$module] = [
                    'id' => (int) $access['catalog_id'],
                    'key' => $module,
                    'group' => $group,
                    'label' => (string) $access['label'],
                    'section' => (string) $access['section'],
                    'source' => (string) $access['source'],
                    'permissions' => [],
                ];
            }
            if ($access['access_id'] !== null) {
                $modules[$module]['permissions'][$access['permission']] = (int) $access['access_id'];
                $allAccessIds[(int) $access['access_id']] = true;
            }
        }

        $roleIds = array_map(static function ($role) {
            return (int) $role['id'];
        }, $roles);
        $roleAccess = [];
        if ($roleIds !== []) {
            $placeholders = implode(',', array_fill(0, count($roleIds), '?'));
            $grantStmt = $this->db->prepare(
                "SELECT role_id, akses_id FROM role_akses WHERE role_id IN ({$placeholders})"
            );
            $grantStmt->execute($roleIds);
            foreach ($grantStmt->fetchAll(PDO::FETCH_ASSOC) as $grant) {
                $roleAccess[(int) $grant['role_id']][(int) $grant['akses_id']] = true;
            }
        }

        foreach ($roles as &$role) {
            $role['nama_tampilan'] = $this->roleLabel($role['nama']);
            $role['deskripsi'] = trim((string) ($role['deskripsi'] ?? ''));
            $role['status'] = (string) $role['status'];
            $role['authority_level'] = (int) $role['authority_level'];
            $role['user_count'] = (int) $role['user_count'];
            $role['is_builtin'] = in_array($role['nama'], self::BUILT_IN_ROLES, true);
            $role['access_ids'] = $role['nama'] === 'superadmin'
                ? $allAccessIds
                : ($roleAccess[(int) $role['id']] ?? []);
            $role['access_count'] = count($role['access_ids']);
        }
        unset($role);

        return [
            'roles' => $roles,
            'modules' => array_values($modules),
            'permission_labels' => [
                'view' => 'Lihat',
                'create' => 'Tambah',
                'update' => 'Ubah',
                'delete' => 'Hapus',
            ],
        ];
    }

    public function getAccountsForRole($roleId = null)
    {
        if ($roleId === null) {
            return $this->db->query(
                "SELECT id, username, email, tipe_profil, status, 0 AS assigned,
                        " . $this->accountAuthorityLevelSql('akun') . " AS authority_level
                   FROM akun
                  ORDER BY tipe_profil, username"
            )->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt = $this->db->prepare(
            "SELECT a.id, a.username, a.email, a.tipe_profil, a.status,
                    " . $this->accountAuthorityLevelSql('a') . " AS authority_level,
                    EXISTS (
                        SELECT 1
                          FROM akun_role ar
                         WHERE ar.akun_id = a.id
                           AND ar.role_id = :role_id
                    ) AS assigned
               FROM akun a
              ORDER BY a.tipe_profil, a.username"
        );
        $stmt->execute([':role_id' => (int) $roleId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAssignedRoleIds($accountId)
    {
        $accountId = (int) $accountId;
        if ($accountId < 1) {
            return [];
        }

        $stmt = $this->db->prepare(
            "SELECT r.id
               FROM role r
               JOIN akun a ON a.id = :account_id
              WHERE r.nama = a.tipe_profil
                 OR EXISTS (
                     SELECT 1
                       FROM akun_role ar
                      WHERE ar.akun_id = a.id
                        AND ar.role_id = r.id
                 )"
        );
        $stmt->execute([':account_id' => $accountId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getAccountAuthorityLevel($accountId)
    {
        $accountId = (int) $accountId;
        if ($accountId < 1) {
            return 0;
        }

        $stmt = $this->db->prepare(
            'SELECT ' . $this->accountAuthorityLevelSql('a') . '
               FROM akun a
              WHERE a.id = :account_id'
        );
        $stmt->execute([':account_id' => $accountId]);
        $level = $stmt->fetchColumn();

        return $level === false ? 0 : (int) $level;
    }

    public function getRoleIdsWithAccountsAtOrAboveAuthorityLevel($minimumLevel)
    {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT managed_role.id
               FROM role managed_role
              WHERE EXISTS (
                    SELECT 1
                      FROM akun target_account
                     WHERE (
                            target_account.tipe_profil = managed_role.nama
                            OR EXISTS (
                                SELECT 1
                                  FROM akun_role managed_assignment
                                 WHERE managed_assignment.akun_id = target_account.id
                                   AND managed_assignment.role_id = managed_role.id
                            )
                     )
                       AND " . $this->accountAuthorityLevelSql('target_account') . " >= :minimum_level
              )"
        );
        $stmt->execute([':minimum_level' => (int) $minimumLevel]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function canManageRole($accountId, $roleId)
    {
        $accountLevel = $this->getAccountAuthorityLevel($accountId);
        $roleStmt = $this->db->prepare('SELECT authority_level FROM role WHERE id = :id LIMIT 1');
        $roleStmt->execute([':id' => (int) $roleId]);
        $roleLevel = $roleStmt->fetchColumn();
        if ($roleLevel === false || (int) $roleLevel >= $accountLevel) {
            return false;
        }

        return !in_array(
            (int) $roleId,
            $this->getRoleIdsWithAccountsAtOrAboveAuthorityLevel($accountLevel),
            true
        );
    }

    public function saveRole(
        $roleId,
        $name,
        $description,
        $status,
        array $accessIds,
        array $accountIds = [],
        $authorityLevel = 10
    )
    {
        $roleId = $roleId === null ? null : (int) $roleId;
        $name = strtolower(trim((string) $name));
        $description = trim((string) $description);
        $status = trim((string) $status);
        $authorityLevel = filter_var($authorityLevel, FILTER_VALIDATE_INT);

        if (!preg_match('/^[a-z][a-z0-9_-]{0,49}$/', $name)) {
            throw new InvalidArgumentException('Nama role harus diawali huruf dan hanya boleh berisi huruf kecil, angka, tanda hubung, atau garis bawah.');
        }
        if ($authorityLevel === false || $authorityLevel < 1 || $authorityLevel > 100) {
            throw new InvalidArgumentException('Level otoritas harus berupa angka antara 1 dan 100.');
        }
        if (mb_strlen($description) > 255) {
            throw new InvalidArgumentException('Deskripsi role maksimal 255 karakter.');
        }
        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            throw new InvalidArgumentException('Status role tidak valid.');
        }

        $existingRole = null;
        if ($roleId !== null) {
            $roleStmt = $this->db->prepare('SELECT id, nama FROM role WHERE id = :id LIMIT 1');
            $roleStmt->execute([':id' => $roleId]);
            $existingRole = $roleStmt->fetch(PDO::FETCH_ASSOC);
            if ($existingRole === false) {
                throw new InvalidArgumentException('Role yang dipilih tidak ditemukan.');
            }

            if (in_array($existingRole['nama'], self::BUILT_IN_ROLES, true) && $name !== $existingRole['nama']) {
                throw new InvalidArgumentException('Nama role bawaan tidak dapat diubah.');
            }
        } elseif (in_array($name, self::BUILT_IN_ROLES, true)) {
            throw new InvalidArgumentException('Nama tersebut sudah digunakan oleh role bawaan.');
        }

        $duplicateSql = 'SELECT id FROM role WHERE nama = :nama';
        $duplicateParams = [':nama' => $name];
        if ($roleId !== null) {
            $duplicateSql .= ' AND id <> :id';
            $duplicateParams[':id'] = $roleId;
        }
        $duplicateStmt = $this->db->prepare($duplicateSql . ' LIMIT 1');
        $duplicateStmt->execute($duplicateParams);
        if ($duplicateStmt->fetchColumn() !== false) {
            throw new InvalidArgumentException('Nama role sudah digunakan.');
        }

        $accessIds = $this->normalizeIds($accessIds, 'Daftar akses');
        $accountIds = $this->normalizeIds($accountIds, 'Daftar akun');
        if ($existingRole !== null && in_array($existingRole['nama'], self::BUILT_IN_ROLES, true) && $accountIds !== []) {
            throw new InvalidArgumentException('Penetapan akun untuk role bawaan dikelola melalui menu pengguna.');
        }

        $accessRows = $this->getAccessRows($accessIds);
        if (count($accessRows) !== count($accessIds)) {
            throw new InvalidArgumentException('Daftar akses berisi data yang tidak valid.');
        }

        $roleNameForArea = $existingRole['nama'] ?? $name;
        $roleArea = $this->roleArea($roleNameForArea);
        foreach ($accessRows as $access) {
            $area = explode('/', (string) $access['module'], 2)[0];
            if (!in_array($area, self::MODULE_AREAS, true)) {
                throw new InvalidArgumentException('Akses harus menunjuk ke modul Komite, Dosen, atau Mahasiswa.');
            }
        }

        if ($roleNameForArea === 'komite') {
            $requiredStmt = $this->db->prepare(
                "SELECT id
                   FROM akses
                  WHERE module = 'komite/role'
                     AND permission IN ('view', 'create', 'update')"
            );
            $requiredStmt->execute();
            foreach ($requiredStmt->fetchAll(PDO::FETCH_COLUMN) as $requiredId) {
                $accessIds[] = (int) $requiredId;
            }
            $accessIds = array_values(array_unique($accessIds));
        }

        if ($roleArea === null && $accountIds !== []) {
            $placeholders = implode(',', array_fill(0, count($accountIds), '?'));
            $accountStmt = $this->db->prepare("SELECT id FROM akun WHERE id IN ({$placeholders})");
            $accountStmt->execute($accountIds);
            if (count($accountStmt->fetchAll(PDO::FETCH_COLUMN)) !== count($accountIds)) {
                throw new InvalidArgumentException('Daftar akun berisi data yang tidak valid.');
            }
        }

        $this->db->beginTransaction();
        try {
            if ($roleId === null) {
                $roleId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) + 1 FROM role')->fetchColumn();
                $insertRole = $this->db->prepare(
                    'INSERT INTO role (id, nama, deskripsi, status, authority_level)
                     VALUES (:id, :nama, :deskripsi, :status, :authority_level)'
                );
                $insertRole->execute([
                    ':id' => $roleId,
                    ':nama' => $name,
                    ':deskripsi' => $description,
                    ':status' => $status,
                    ':authority_level' => $authorityLevel,
                ]);
            } else {
                $updateRole = $this->db->prepare(
                    'UPDATE role
                        SET nama = :nama, deskripsi = :deskripsi, status = :status,
                            authority_level = :authority_level
                      WHERE id = :id'
                );
                $updateRole->execute([
                    ':nama' => $name,
                    ':deskripsi' => $description,
                    ':status' => $status,
                    ':authority_level' => $authorityLevel,
                    ':id' => $roleId,
                ]);
            }

            $deleteGrants = $this->db->prepare('DELETE FROM role_akses WHERE role_id = :role_id');
            $deleteGrants->execute([':role_id' => $roleId]);

            $nextGrantId = (int) $this->db->query(
                'SELECT COALESCE(MAX(id), 0) + 1 FROM role_akses'
            )->fetchColumn();
            $insertGrant = $this->db->prepare(
                'INSERT INTO role_akses (id, role_id, akses_id) VALUES (:id, :role_id, :akses_id)'
            );
            foreach ($accessIds as $accessId) {
                $insertGrant->execute([
                    ':id' => $nextGrantId++,
                    ':role_id' => $roleId,
                    ':akses_id' => $accessId,
                ]);
            }

            if ($roleArea === null) {
                $deleteAccounts = $this->db->prepare('DELETE FROM akun_role WHERE role_id = :role_id');
                $deleteAccounts->execute([':role_id' => $roleId]);

                $insertAccount = $this->db->prepare(
                    'INSERT INTO akun_role (akun_id, role_id) VALUES (:akun_id, :role_id)'
                );
                foreach ($accountIds as $accountId) {
                    $insertAccount->execute([
                        ':akun_id' => $accountId,
                        ':role_id' => $roleId,
                    ]);
                }
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return $this->roleLabel($name);
    }

    public function setRoleStatus($roleId, $status)
    {
        $status = trim((string) $status);
        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            throw new InvalidArgumentException('Status role tidak valid.');
        }

        $stmt = $this->db->prepare('UPDATE role SET status = :status WHERE id = :id');
        $stmt->execute([
            ':status' => $status,
            ':id' => (int) $roleId,
        ]);
        if ($stmt->rowCount() === 0 && !$this->roleExists($roleId)) {
            throw new InvalidArgumentException('Role yang dipilih tidak ditemukan.');
        }

        return $status;
    }

    public function deleteRole($roleId)
    {
        $stmt = $this->db->prepare(
            "SELECT r.id, r.nama,
                    (SELECT COUNT(DISTINCT a.id)
                       FROM akun a
                       LEFT JOIN akun_role ar
                         ON ar.akun_id = a.id
                        AND ar.role_id = r.id
                      WHERE a.tipe_profil = r.nama
                         OR ar.akun_id IS NOT NULL) AS user_count
               FROM role r
              WHERE r.id = :id
              LIMIT 1"
        );
        $stmt->execute([':id' => (int) $roleId]);
        $role = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($role === false) {
            throw new InvalidArgumentException('Role yang dipilih tidak ditemukan.');
        }
        if ((int) $role['user_count'] > 0) {
            throw new InvalidArgumentException('Role tidak dapat dihapus karena masih digunakan oleh akun.');
        }

        $delete = $this->db->prepare('DELETE FROM role WHERE id = :id');
        $delete->execute([':id' => (int) $roleId]);
        return $this->roleLabel($role['nama']);
    }

    public function createModule($module, $label, $section)
    {
        $module = $this->validateModuleKey($module);
        $label = $this->validateModuleText($label, 'Nama modul', 120);
        $section = $this->validateModuleText($section, 'Section', 100);

        $exists = $this->db->prepare('SELECT 1 FROM modul_akses WHERE module = :module LIMIT 1');
        $exists->execute([':module' => $module]);
        if ($exists->fetchColumn() !== false) {
            throw new InvalidArgumentException('Modul tersebut sudah terdaftar.');
        }

        $this->db->beginTransaction();
        try {
            $insertModule = $this->db->prepare(
                "INSERT INTO modul_akses (module, label, section, source)
                 VALUES (:module, :label, :section, 'manual')"
            );
            $insertModule->execute([
                ':module' => $module,
                ':label' => $label,
                ':section' => $section,
            ]);

            $insertAccess = $this->db->prepare(
                'INSERT INTO akses (module, permission, deskripsi) VALUES (:module, :permission, :description)'
            );
            foreach (self::PERMISSIONS as $permission) {
                $insertAccess->execute([
                    ':module' => $module,
                    ':permission' => $permission,
                    ':description' => $this->permissionLabel($permission) . ' ' . $label,
                ]);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return $label;
    }

    public function updateModule($moduleId, $module, $label, $section)
    {
        $moduleId = (int) $moduleId;
        $module = $this->validateModuleKey($module);
        $label = $this->validateModuleText($label, 'Nama modul', 120);
        $section = $this->validateModuleText($section, 'Section', 100);

        $select = $this->db->prepare(
            'SELECT id, module, source FROM modul_akses WHERE id = :id LIMIT 1'
        );
        $select->execute([':id' => $moduleId]);
        $existing = $select->fetch(PDO::FETCH_ASSOC);
        if ($existing === false) {
            throw new InvalidArgumentException('Modul yang dipilih tidak ditemukan.');
        }
        if ($existing['source'] === 'route' && $module !== $existing['module']) {
            throw new InvalidArgumentException('Kode modul route tidak dapat diubah; ubah hanya nama atau section.');
        }

        $duplicate = $this->db->prepare(
            'SELECT id FROM modul_akses WHERE module = :module AND id <> :id LIMIT 1'
        );
        $duplicate->execute([
            ':module' => $module,
            ':id' => $moduleId,
        ]);
        if ($duplicate->fetchColumn() !== false) {
            throw new InvalidArgumentException('Kode modul sudah digunakan.');
        }

        $this->db->beginTransaction();
        try {
            if ($module !== $existing['module']) {
                $updateAccess = $this->db->prepare(
                    'UPDATE akses SET module = :new_module WHERE module = :old_module'
                );
                $updateAccess->execute([
                    ':new_module' => $module,
                    ':old_module' => $existing['module'],
                ]);
            }

            $updateModule = $this->db->prepare(
                'UPDATE modul_akses SET module = :module, label = :label, section = :section WHERE id = :id'
            );
            $updateModule->execute([
                ':module' => $module,
                ':label' => $label,
                ':section' => $section,
                ':id' => $moduleId,
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return $label;
    }

    private function getAccessRows(array $accessIds)
    {
        if ($accessIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($accessIds), '?'));
        $stmt = $this->db->prepare("SELECT id, module FROM akses WHERE id IN ({$placeholders})");
        $stmt->execute($accessIds);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function normalizeIds(array $values, $label)
    {
        $ids = [];
        foreach ($values as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id < 1) {
                throw new InvalidArgumentException($label . ' tidak valid.');
            }
            $ids[] = (int) $id;
        }
        return array_values(array_unique($ids));
    }

    private function roleArea($roleName)
    {
        if (in_array($roleName, ['pembimbing', 'penguji'], true)) {
            return 'dosen';
        }
        if (in_array($roleName, ['komite', 'dosen', 'mahasiswa'], true)) {
            return $roleName;
        }
        return null;
    }

    private function roleExists($roleId)
    {
        $stmt = $this->db->prepare('SELECT 1 FROM role WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $roleId]);
        return $stmt->fetchColumn() !== false;
    }

    private function validateModuleKey($module)
    {
        $module = strtolower(trim((string) $module));
        if (strlen($module) > 100
            || !preg_match('/^(komite|dosen|mahasiswa)\/[a-z][a-z0-9-]*$/', $module)) {
            throw new InvalidArgumentException('Kode modul harus menggunakan format area/nama-modul, misalnya dosen/laporan-bimbingan.');
        }
        return $module;
    }

    private function validateModuleText($value, $label, $maximumLength)
    {
        $value = trim((string) $value);
        if ($value === '' || mb_strlen($value) > $maximumLength) {
            throw new InvalidArgumentException($label . ' wajib diisi dan maksimal ' . $maximumLength . ' karakter.');
        }
        return $value;
    }

    private function syncAccessCatalog()
    {
        $moduleMetadata = $this->getModuleMetadata();
        foreach (self::BUILT_IN_ROLES as $role) {
            $directory = __DIR__ . '/../controllers/' . $role;
            foreach (glob($directory . '/*.php') ?: [] as $file) {
                $controller = basename($file, '.php');
                $slug = strtolower((string) preg_replace('/(?<!^)([A-Z])/', '-$1', $controller));
                $module = $role . '/' . $slug;
                $metadata = $moduleMetadata[$module] ?? [
                    'label' => $this->humanizeModule($module),
                    'section' => $this->sectionForModule($module),
                ];

                foreach (self::PERMISSIONS as $permission) {
                    $stmt = $this->db->prepare(
                        'INSERT IGNORE INTO akses (module, permission, deskripsi) VALUES (:module, :permission, :deskripsi)'
                    );
                    $stmt->execute([
                        ':module' => $module,
                        ':permission' => $permission,
                        ':deskripsi' => $this->permissionLabel($permission) . ' ' . $metadata['label'],
                    ]);
                }
                $this->syncModuleMetadata($module, $metadata['label'], $metadata['section'], 'route');
            }
        }

        $existingModules = $this->db->query('SELECT DISTINCT module FROM akses')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($existingModules as $module) {
            $area = explode('/', (string) $module, 2)[0];
            if (!in_array($area, self::MODULE_AREAS, true)) {
                continue;
            }

            $metadata = $moduleMetadata[$module] ?? [
                'label' => $this->humanizeModule($module),
                'section' => $this->sectionForModule($module),
            ];
            $this->syncModuleMetadata($module, $metadata['label'], $metadata['section'], 'route');
        }
    }

    private function syncModuleMetadata($module, $label, $section, $source)
    {
        $select = $this->db->prepare('SELECT id, source FROM modul_akses WHERE module = :module LIMIT 1');
        $select->execute([':module' => $module]);
        $existing = $select->fetch(PDO::FETCH_ASSOC);
        if ($existing === false) {
            $insert = $this->db->prepare(
                'INSERT INTO modul_akses (module, label, section, source) VALUES (:module, :label, :section, :source)'
            );
            $insert->execute([
                ':module' => $module,
                ':label' => $label,
                ':section' => $section,
                ':source' => $source,
            ]);
        }
    }

    private function getModuleMetadata()
    {
        $menu = require __DIR__ . '/../views/layout/menu.php';
        $metadata = [];
        foreach (self::BUILT_IN_ROLES as $role) {
            foreach ($menu[$role] ?? [] as $item) {
                $links = !empty($item['children']) ? $item['children'] : [$item];
                $section = $this->sectionForMenuItem($role, $item['label'] ?? '');
                foreach ($links as $link) {
                    $url = trim((string) ($link['url'] ?? ''), '/');
                    if ($url === '' || $url === '#') {
                        continue;
                    }
                    $parts = explode('/', $url);
                    $module = count($parts) === 1 ? $role . '/dasbor' : $url;
                    $metadata[$module] = [
                        'label' => (string) ($link['label'] ?? $item['label'] ?? $module),
                        'section' => $section,
                    ];
                }
            }
        }

        return $metadata;
    }

    private function sectionForMenuItem($role, $label)
    {
        $label = trim((string) $label);
        $sections = [
            'Manajemen Akun' => 'Manajemen',
            'Manajemen Kegiatan' => 'Manajemen',
            'Manajemen Akademik & Lokasi' => 'Manajemen',
            'Manajemen Nilai' => 'Penilaian & Rubrik',
            'Manajemen Skripsi' => 'Topik & Skripsi',
            'Manajemen Bimbingan' => 'Bimbingan & Revisi',
            'Manajemen Seminar' => 'Seminar Proposal',
            'Manajemen Sidang' => 'Sidang & Skripsi',
            'Bimbingan' => 'Bimbingan & Revisi',
            'Seminar Proposal' => 'Seminar Proposal',
            'Sidang Skripsi' => 'Sidang & Skripsi',
            'Rekap Hasil' => 'Rekap Hasil',
            'Dasbor' => 'Modul Superior',
            'Dasbor Pembimbing' => 'Modul Superior',
            'Dasbor Penguji' => 'Modul Superior',
            'Manajemen Role' => 'Modul Superior',
            'Jadwal' => 'Jadwal',
            'Jadwal Pembimbing' => 'Jadwal',
            'Jadwal Penguji' => 'Jadwal',
            'Topik Dosen' => 'Topik & Skripsi',
            'Pengajuan Materi' => 'Pengajuan',
        ];

        return $sections[$label] ?? $this->sectionForModule(strtolower($role . '/' . str_replace(' ', '-', $label)));
    }

    private function sectionForModule($module)
    {
        $controller = strtolower(explode('/', (string) $module, 2)[1] ?? $module);
        if ($controller === 'dasbor' || $controller === 'role') {
            return 'Modul Superior';
        }
        if (preg_match('/^(mahasiswa|dosen|gedung|ruangan|kelas|program-studi|kegiatan)$/', $controller)) {
            return 'Manajemen';
        }
        if (strpos($controller, 'jadwal') !== false) {
            return 'Jadwal';
        }
        if (strpos($controller, 'topik') !== false || strpos($controller, 'pembahasan') !== false) {
            return 'Topik & Skripsi';
        }
        if (strpos($controller, 'pengajuan') !== false || strpos($controller, 'pendaftaran') !== false) {
            return 'Pengajuan';
        }
        if (strpos($controller, 'bimbingan') !== false || strpos($controller, 'revisi') !== false) {
            return 'Bimbingan & Revisi';
        }
        if (strpos($controller, 'penilaian') !== false || strpos($controller, 'rubrik') !== false) {
            return 'Penilaian & Rubrik';
        }
        if (strpos($controller, 'rekap') !== false) {
            return 'Rekap Hasil';
        }
        if (strpos($controller, 'seminar') !== false || strpos($controller, 'proposal') !== false) {
            return 'Seminar Proposal';
        }
        if (strpos($controller, 'sidang') !== false || strpos($controller, 'skripsi') !== false) {
            return 'Sidang & Skripsi';
        }
        return 'Lainnya';
    }

    private function humanizeModule($module)
    {
        $parts = explode('/', (string) $module, 2);
        $controller = $parts[1] ?? $parts[0];
        return ucwords(str_replace('-', ' ', $controller));
    }

    private function permissionLabel($permission)
    {
        $labels = [
            'view' => 'Lihat',
            'create' => 'Tambah',
            'update' => 'Ubah',
            'delete' => 'Hapus',
        ];
        return $labels[$permission] ?? ucfirst($permission);
    }

    private function accountAuthorityLevelSql($accountAlias)
    {
        return "(SELECT COALESCE(MAX(authority_role.authority_level), 0)
                  FROM role authority_role
                 WHERE authority_role.status = 'aktif'
                   AND (
                        authority_role.nama = {$accountAlias}.tipe_profil
                        OR EXISTS (
                            SELECT 1
                              FROM akun_role authority_assignment
                             WHERE authority_assignment.akun_id = {$accountAlias}.id
                               AND authority_assignment.role_id = authority_role.id
                        )
                   ))";
    }

    private function roleLabel($role)
    {
        $labels = [
            'superadmin' => 'Superadmin',
            'komite' => 'Komite',
            'dosen' => 'Dosen',
            'pembimbing' => 'Dosen Pembimbing',
            'penguji' => 'Dosen Penguji',
            'mahasiswa' => 'Mahasiswa',
        ];
        return $labels[$role] ?? ucwords(str_replace(['_', '-'], ' ', $role));
    }
}
