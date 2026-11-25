<?php

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            // Run seed groups in dependency order.
            Grup1AkunAksesSeeder::class,
            Grup3MasterAkademikSeeder::class,
            Grup2ProfilPenggunaSeeder::class,
            Grup4KelompokSeeder::class,
            Grup5PembahasanSeeder::class,
            Grup6PendaftaranSeeder::class,
            Grup7BimbinganSeeder::class,
            Grup8RubrikSeeder::class,
            Grup9SidangSeeder::class,
            Grup10PengajuanSeminarProposalSeeder::class,
            Grup11RevisiSeminarProposalSeeder::class,
            // [makeSeeder] <- do not remove, `composer makeSeeder` adds new seeders above this line
        ]);
    }
}
