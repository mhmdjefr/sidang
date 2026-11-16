<?php

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            // Order matters: parent tables first, then tables that depend on them.
            RoleSeeder::class,
            PeriodeAkademikSeeder::class,
            JurusanSeeder::class,
            ProgramStudiSeeder::class,
            KelasSeeder::class,
            AkunSeeder::class,
            MahasiswaSeeder::class,
            DosenSeeder::class,
            AkunRoleSeeder::class,

            // Data yang bergantung pada periode, kelompok, dan profil
            KelompokSeeder::class,
            AnggotaKelompokSeeder::class,
            DosenPembimbingKelompokSeeder::class,
            JadwalKegiatanSeeder::class,
            // [makeSeeder] <- do not remove, `composer makeSeeder` adds new seeders above this line
        ]);
    }
}