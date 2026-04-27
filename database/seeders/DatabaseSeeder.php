<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            OutletSeeder::class,
            MasterDataSeeder::class,
            UserSeeder::class,
            InventorySeeder::class,
        ]);
    }
}
