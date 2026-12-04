<?php

class AccessControl
{
    private static $permissionCache = [];
    private static $superadminCache = [];

    public static function permissionForRequest($method, $action)
    {
        if (strtoupper((string) $method) === 'GET') {
            return 'view';
        }

        $action = strtolower(str_replace('-', '', (string) $action));
        if (in_array($action, ['store', 'create', 'import', 'generateakun', 'submit'], true)) {
            return 'create';
        }
        if (in_array($action, ['delete', 'remove'], true)) {
            return 'delete';
        }
        if ($action === 'preview') {
            return 'view';
        }

        return 'update';
    }

    public static function allows($accountId, $profile, $module, $permission)
    {
        $accountId = (int) $accountId;
        $profile = strtolower(trim((string) $profile));
        $module = trim((string) $module, '/');
        $permission = trim((string) $permission);

        if ($accountId < 1 || $profile === '' || $module === '' || $permission === '') {
            return false;
        }

        if (in_array($permission, ['view', 'create', 'update', 'delete'], true)
            && preg_match('#^(komite|dosen|mahasiswa)/#', $module)
            && self::hasSuperadminRole($accountId)) {
            return true;
        }

        if ($profile === 'komite' && $module === 'komite/role'
            && in_array($permission, ['view', 'create', 'update'], true)) {
            return true;
        }

        $grants = self::getPermissionMap($accountId, $profile);
        if (isset($grants[$module][$permission])) {
            return true;
        }

        // The /dosen controller redirects to the pembimbing dashboard.
        $dashboardAlias = [
            'dosen/dasbor' => 'dosen/dasbor-pembimbing',
            'dosen/dasbor-pembimbing' => 'dosen/dasbor',
        ];
        $alias = $dashboardAlias[$module] ?? null;
        return $alias !== null && isset($grants[$alias][$permission]);
    }

    private static function hasSuperadminRole($accountId)
    {
        if (array_key_exists($accountId, self::$superadminCache)) {
            return self::$superadminCache[$accountId];
        }

        global $conn;
        $stmt = $conn->prepare(
            "SELECT EXISTS (
                SELECT 1
                  FROM role r
                  JOIN akun a ON a.id = :account_id
                 WHERE r.nama = 'superadmin'
                   AND r.status = 'aktif'
                   AND (
                        a.tipe_profil = 'superadmin'
                        OR EXISTS (
                            SELECT 1
                              FROM akun_role ar
                             WHERE ar.akun_id = a.id
                               AND ar.role_id = r.id
                        )
                   )
            )"
        );
        $stmt->execute([
            ':account_id' => (int) $accountId,
        ]);
        self::$superadminCache[$accountId] = (bool) $stmt->fetchColumn();

        return self::$superadminCache[$accountId];
    }

    public static function filterMenu(array $items, $accountId, $profile)
    {
        $visibleItems = [];
        foreach ($items as $item) {
            if (!empty($item['children']) && is_array($item['children'])) {
                $children = array_values(array_filter(
                    $item['children'],
                    static function ($child) use ($accountId, $profile) {
                        return self::menuUrlAllowed($child['url'] ?? '', $accountId, $profile);
                    }
                ));
                if ($children !== []) {
                    $item['children'] = $children;
                    $visibleItems[] = $item;
                }
                continue;
            }

            if (self::menuUrlAllowed($item['url'] ?? '', $accountId, $profile)) {
                $visibleItems[] = $item;
            }
        }

        return $visibleItems;
    }

    private static function menuUrlAllowed($url, $accountId, $profile)
    {
        $url = trim((string) $url, '/');
        if ($url === '' || $url === '#') {
            return false;
        }

        $segments = explode('/', $url);
        $role = strtolower($segments[0] ?? '');
        if (!in_array($role, ['komite', 'dosen', 'mahasiswa'], true)) {
            return false;
        }

        $controller = $segments[1] ?? 'dasbor';
        return self::allows($accountId, $profile, $role . '/' . $controller, 'view');
    }

    private static function getPermissionMap($accountId, $profile)
    {
        $cacheKey = $accountId . ':' . $profile;
        if (isset(self::$permissionCache[$cacheKey])) {
            return self::$permissionCache[$cacheKey];
        }

        global $conn;
        $stmt = $conn->prepare(
            "SELECT DISTINCT a.module, a.permission
               FROM role r
               JOIN role_akses ra ON ra.role_id = r.id
               JOIN akses a ON a.id = ra.akses_id
               WHERE r.status = 'aktif'
                 AND (
                     r.nama = :profile
                     OR EXISTS (
                    SELECT 1
                      FROM akun_role ar
                     WHERE ar.akun_id = :akun_id
                       AND ar.role_id = r.id
                     )
                 )"
        );
        $stmt->execute([
            ':profile' => $profile,
            ':akun_id' => $accountId,
        ]);

        $grants = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $grants[$row['module']][$row['permission']] = true;
        }

        self::$permissionCache[$cacheKey] = $grants;
        return $grants;
    }
}
