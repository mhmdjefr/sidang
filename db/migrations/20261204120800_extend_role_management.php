<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ExtendRoleManagement extends AbstractMigration
{
    public function up(): void
    {
        $this->table('role')
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'aktif'])
            ->update();
    }

    public function down(): void
    {
        $this->table('role')
            ->removeColumn('status')
            ->update();
    }
}
