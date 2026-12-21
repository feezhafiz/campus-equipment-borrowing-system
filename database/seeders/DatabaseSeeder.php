<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** php artisan db:seed: akaun demo dan peralatan contoh. Rekod sedia ada tidak diubah. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([DemoAccountsSeeder::class, SampleEquipmentSeeder::class]);
    }
}
