<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateNotifikasiBaca extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('notifikasi_baca')) {
            return;
        }

        $this->table('notifikasi_baca', [
            'id' => false,
            'primary_key' => ['id'],
            'encoding' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('akun_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('notif_key', 'string', ['limit' => 160, 'null' => false])
            ->addColumn('read_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['akun_id', 'notif_key'], ['name' => 'uq_notifikasi_baca_akun_key', 'unique' => true])
            ->addIndex(['akun_id'], ['name' => 'idx_notifikasi_baca_akun'])
            ->addForeignKey('akun_id', 'akun', 'id', [
                'constraint' => 'fk_notifikasi_baca_akun',
                'delete' => 'CASCADE',
            ])
            ->create();
    }

    public function down(): void
    {
        if ($this->hasTable('notifikasi_baca')) {
            $this->table('notifikasi_baca')->drop()->save();
        }
    }
}
