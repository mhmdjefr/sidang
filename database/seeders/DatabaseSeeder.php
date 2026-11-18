<?php

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            // Run existing groups in dependency order; groups 7-9 have no existing seeders.
            Grup1AkunAksesSeeder::class,
            Grup3MasterAkademikSeeder::class,
            Grup2ProfilPenggunaSeeder::class,
            Grup4KelompokSeeder::class,
            Grup5PembahasanSeeder::class,
            Grup6PendaftaranSeeder::class,
            // [makeSeeder] <- do not remove, `composer makeSeeder` adds new seeders above this line
        ]);
    }
}