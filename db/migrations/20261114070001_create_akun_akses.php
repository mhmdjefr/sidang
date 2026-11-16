<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tabel (grup_1_akun_akses): akun, role, akun_role, akses, role_akses
 */
final class CreateAkunAkses extends AbstractMigration
{
    public function up(): void
    {
        $this->table('akun', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('username', 'string', ['limit' => 50, 'null' => false])
            ->addColumn('email', 'string', ['limit' => 150, 'null' => false])
            ->addColumn('password', 'string', ['limit' => 255, 'null' => false, 'comment' => 'Simpan password hash (bcrypt/Argon2), bukan plaintext'])
            ->addColumn('tipe_profil', 'string', ['limit' => 20, 'null' => false])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'aktif'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['username'], ['name' => 'username', 'unique' => true])
            ->addIndex(['email'], ['name' => 'email', 'unique' => true])
            ->addIndex(['id', 'tipe_profil'], ['name' => 'uq_akun_id_tipe', 'unique' => true])
            ->create();

        $this->table('role', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('nama', 'string', ['limit' => 50, 'null' => false])
            ->addColumn('deskripsi', 'string', ['limit' => 255, 'null' => true])
            ->addIndex(['nama'], ['name' => 'nama', 'unique' => true])
            ->create();

        $this->table('akun_role', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('akun_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('role_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addIndex(['akun_id', 'role_id'], ['name' => 'uq_akun_role', 'unique' => true])
            ->addIndex(['role_id'], ['name' => 'idx_akun_role_role'])
            ->addForeignKey('akun_id', 'akun', 'id', ['constraint' => 'fk_akun_role_akun', 'delete' => 'CASCADE'])
            ->addForeignKey('role_id', 'role', 'id', ['constraint' => 'fk_akun_role_role', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('akses', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('module', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('permission', 'string', ['limit' => 30, 'null' => false, 'default' => 'view'])
            ->addColumn('deskripsi', 'string', ['limit' => 255, 'null' => true])
            ->addIndex(['module', 'permission'], ['name' => 'uq_akses_module_permission', 'unique' => true])
            ->create();

        $this->table('role_akses', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('role_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('akses_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addIndex(['role_id', 'akses_id'], ['name' => 'uq_role_akses', 'unique' => true])
            ->addIndex(['akses_id'], ['name' => 'idx_role_akses_akses'])
            ->addForeignKey('akses_id', 'akses', 'id', ['constraint' => 'fk_role_akses_akses', 'delete' => 'CASCADE'])
            ->addForeignKey('role_id', 'role', 'id', ['constraint' => 'fk_role_akses_role', 'delete' => 'CASCADE'])
            ->create();
    }

    public function down(): void
    {
        $this->table('role_akses')->drop()->save();
        $this->table('akses')->drop()->save();
        $this->table('akun_role')->drop()->save();
        $this->table('role')->drop()->save();
        $this->table('akun')->drop()->save();
    }
}
