<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ZoneSeeder::class,
            SupplierStoreSeeder::class,
            SupplierAdminSeeder::class,
            StoreSeeder::class,
            UserSeeder::class,
            SparepartSeeder::class,
            CustomerDummySeeder::class,
            DummyOrderSeeder::class,
        ]);
    }
}
