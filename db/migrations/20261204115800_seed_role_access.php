<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class SeedRoleAccess extends AbstractMigration
{
    private const ROLES = [
        'komite' => 'Akses pengelolaan dan persetujuan aplikasi',
        'dosen' => 'Akses fitur dosen',
        'pembimbing' => 'Akses fitur dosen pembimbing',
        'penguji' => 'Akses fitur dosen penguji',
        'mahasiswa' => 'Akses fitur mahasiswa',
    ];

    private const PERMISSIONS = ['view', 'create', 'update', 'delete'];

    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }

    public function up(): void
    {
        foreach (self::ROLES as $name => $description) {
            $existing = $this->fetchRow('SELECT id FROM role WHERE nama = ' . $this->quote($name));
            if ($existing !== false) {
                continue;
            }

            $nextId = (int) $this->fetchRow(
                'SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM role'
            )['next_id'];
            $this->execute(
                'INSERT INTO role (id, nama, deskripsi) VALUES (?, ?, ?)',
                [$nextId, $name, $description]
            );
        }

        $nextRoleAccessId = (int) $this->fetchRow(
            'SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM role_akses'
        )['next_id'];

        foreach (['komite', 'dosen', 'mahasiswa'] as $area) {
            $directory = dirname(__DIR__, 2) . '/controllers/' . $area;
            foreach (glob($directory . '/*.php') ?: [] as $file) {
                $controller = basename($file, '.php');
                $slug = strtolower((string) preg_replace('/(?<!^)([A-Z])/', '-$1', $controller));
                $module = $area . '/' . $slug;
                $roleId = (int) $this->fetchRow(
                    'SELECT id FROM role WHERE nama = ' . $this->quote($area) . ' LIMIT 1'
                )['id'];

                foreach (self::PERMISSIONS as $permission) {
                    $this->execute(
                        'INSERT IGNORE INTO akses (module, permission, deskripsi) VALUES (?, ?, ?)',
                        [$module, $permission, ucfirst($permission) . ' ' . $module]
                    );
                    $accessId = (int) $this->fetchRow(
                        'SELECT id FROM akses WHERE module = ' . $this->quote($module)
                        . ' AND permission = ' . $this->quote($permission) . ' LIMIT 1'
                    )['id'];
                    $existingGrant = $this->fetchRow(
                        'SELECT id FROM role_akses WHERE role_id = ' . $roleId
                        . ' AND akses_id = ' . $accessId . ' LIMIT 1'
                    );
                    if ($existingGrant !== false) {
                        continue;
                    }

                    $this->execute(
                        'INSERT INTO role_akses (id, role_id, akses_id) VALUES (?, ?, ?)',
                        [$nextRoleAccessId++, $roleId, $accessId]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['komite', 'dosen', 'mahasiswa'] as $area) {
            $directory = dirname(__DIR__, 2) . '/controllers/' . $area;
            foreach (glob($directory . '/*.php') ?: [] as $file) {
                $controller = basename($file, '.php');
                $slug = strtolower((string) preg_replace('/(?<!^)([A-Z])/', '-$1', $controller));
                $module = $area . '/' . $slug;

                $this->execute(
                    'DELETE ra FROM role_akses ra JOIN akses a ON a.id = ra.akses_id WHERE a.module = ?',
                    [$module]
                );
                $this->execute('DELETE FROM akses WHERE module = ?', [$module]);
            }
        }
    }
}
