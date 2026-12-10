<?php

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            // Run seed groups in dependency order.
            GrupAkunAksesSeeder::class,
            GrupMasterAkademikSeeder::class,
            GrupProfilPenggunaSeeder::class,
            GrupKelompokSeeder::class,
            GrupPembahasanSeeder::class,
            GrupPendaftaranSeeder::class,
            GrupBimbinganSeeder::class,
            GrupRubrikSeeder::class,
            GrupSidangSeeder::class,
            // [makeSeeder] <- do not remove, `composer makeSeeder` adds new seeders above this line
        ]);
    }
}
