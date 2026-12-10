<?php

declare(strict_types=1);

use Phinx\Db\Adapter\MysqlAdapter;
use Phinx\Migration\AbstractMigration;

final class AddTahunAkademikToMahasiswa extends AbstractMigration
{
    public function up(): void
    {
        $table = $this->table('mahasiswa');

        if (!$table->hasColumn('semester')) {
            $table->addColumn('semester', 'integer', [
                'limit'   => MysqlAdapter::INT_TINY,
                'signed'  => false,
                'null'    => false,
                'default' => 1,
                'after'   => 'angkatan',
            ]);
        }

        if (!$table->hasColumn('tahun_akademik')) {
            $table->addColumn('tahun_akademik', 'string', [
                'limit'   => 9,
                'null'    => true,
                'after'   => 'semester',
                'comment' => 'Contoh: 2026/2027',
            ]);
        }

        $table->update();
    }

    public function down(): void
    {
        $table = $this->table('mahasiswa');

        if ($table->hasColumn('tahun_akademik')) {
            $table->removeColumn('tahun_akademik')->update();
        }
    }
}
