<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddInitialPasswordAndProfileAccess extends AbstractMigration
{
    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }

    public function up(): void
    {
        $accounts = $this->table('akun');
        if (!$accounts->hasColumn('password_must_change')) {
            $accounts->addColumn('password_must_change', 'boolean', [
                'null' => false,
                'default' => false,
                'after' => 'password',
            ])->update();
        }

        $this->execute(
            "UPDATE akun
                SET password_must_change = 1
              WHERE tipe_profil IN ('mahasiswa', 'dosen')"
        );

        $nextRoleAccessId = (int) $this->fetchRow(
            'SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM role_akses'
        )['next_id'];

        foreach (['mahasiswa', 'dosen'] as $profile) {
            $module = $profile . '/profile';
            $this->execute(
                'INSERT IGNORE INTO akses (module, permission, deskripsi) VALUES (?, ?, ?)',
                [$module, 'view', 'View ' . $module]
            );
            $accessId = (int) $this->fetchRow(
                'SELECT id FROM akses WHERE module = ' . $this->quote($module)
                . " AND permission = 'view' LIMIT 1"
            )['id'];
            $roleId = (int) $this->fetchRow(
                'SELECT id FROM role WHERE nama = ' . $this->quote($profile) . ' LIMIT 1'
            )['id'];
            $existingGrant = $this->fetchRow(
                'SELECT id FROM role_akses WHERE role_id = ' . $roleId
                . ' AND akses_id = ' . $accessId . ' LIMIT 1'
            );
            if ($existingGrant === false) {
                $this->execute(
                    'INSERT INTO role_akses (id, role_id, akses_id) VALUES (?, ?, ?)',
                    [$nextRoleAccessId++, $roleId, $accessId]
                );
            }
        }
    }

    public function down(): void
    {
        foreach (['mahasiswa/profile', 'dosen/profile'] as $module) {
            $this->execute(
                'DELETE ra FROM role_akses ra JOIN akses a ON a.id = ra.akses_id WHERE a.module = ?',
                [$module]
            );
            $this->execute('DELETE FROM akses WHERE module = ?', [$module]);
        }

        $accounts = $this->table('akun');
        if ($accounts->hasColumn('password_must_change')) {
            $accounts->removeColumn('password_must_change')->update();
        }
    }
}
