<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddRoleAuthorityLevels extends AbstractMigration
{
    public function up(): void
    {
        if ($this->fetchRow("SELECT id FROM role WHERE nama = 'superadmin' LIMIT 1") !== false) {
            throw new RuntimeException(
                'Nama role superadmin sudah digunakan. Ubah nama role tersebut sebelum migrasi.'
            );
        }

        $this->table('role')
            ->addColumn('authority_level', 'integer', [
                'signed' => false,
                'null' => false,
                'default' => 10,
            ])
            ->update();

        $this->execute(
            "UPDATE role
                SET authority_level = CASE
                    WHEN nama = 'komite' THEN 80
                    WHEN nama IN ('dosen', 'pembimbing', 'penguji', 'mahasiswa') THEN 40
                    ELSE 10
                END"
        );

        $nextRoleId = (int) $this->fetchRow(
            'SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM role'
        )['next_id'];
        $this->execute(
            'INSERT INTO role (id, nama, deskripsi, status, authority_level)
             VALUES (?, ?, ?, ?, ?)',
            [$nextRoleId, 'superadmin', 'Otoritas tertinggi untuk pengelolaan sistem', 'aktif', 100]
        );
    }

    public function down(): void
    {
        $superadmin = $this->fetchRow("SELECT id FROM role WHERE nama = 'superadmin' LIMIT 1");
        if ($superadmin !== false) {
            $roleId = (int) $superadmin['id'];
            $this->execute('DELETE FROM akun_role WHERE role_id = ?', [$roleId]);
            $this->execute('DELETE FROM role_akses WHERE role_id = ?', [$roleId]);
            $this->execute('DELETE FROM role WHERE id = ?', [$roleId]);
        }

        $this->table('role')
            ->removeColumn('authority_level')
            ->update();
    }
}
