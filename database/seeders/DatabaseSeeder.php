<?php

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            // Order matters: parent tables first, then tables that depend on them.
            PeriodeAkademikSeeder::class,
            JurusanSeeder::class,
            ProgramStudiSeeder::class,
            KelasSeeder::class,
            AkunSeeder::class,
            AkunRoleSeeder::class,
            MahasiswaSeeder::class,
            DosenSeeder::class,
            KelompokSeeder::class,
            AnggotaKelompokSeeder::class,
            DosenPembimbingKelompokSeeder::class,
            JadwalKegiatanSeeder::class,
            // [makeSeeder] <- do not remove, `composer makeSeeder` adds new seeders above this line
        ]);
    }
}