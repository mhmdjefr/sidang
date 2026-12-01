<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class MakePembahasanTopikIdNullable extends AbstractMigration
{
    public function up(): void
    {
        $this->table('pembahasan')
            ->changeColumn('topik_id', 'biginteger', ['signed' => false, 'null' => true])
            ->update();
    }

    public function down(): void
    {
        $this->table('pembahasan')
            ->changeColumn('topik_id', 'biginteger', ['signed' => false, 'null' => false])
            ->update();
    }
}
