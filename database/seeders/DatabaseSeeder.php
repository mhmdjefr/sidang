<?php

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            // Order matters: parent tables first, then tables that depend on them.
            ProgramStudiSeeder::class,
            // [makeSeeder] <- do not remove, `composer makeSeeder` adds new seeders above this line
        ]);
    }
}