<?php

namespace Database\Seeders;

use App\Models\Zone;
use Illuminate\Database\Seeder;

class ZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            ['code' => 'Z1', 'name' => 'Semarang Kota'],
            ['code' => 'Z2', 'name' => 'Selatan'],
            ['code' => 'Z3', 'name' => 'Timur (Pantura)'],
            ['code' => 'Z4', 'name' => 'Tenggara (Purwodadi)'],
            ['code' => 'Z5', 'name' => 'Barat'],
            ['code' => 'Z6', 'name' => 'Utara'],
        ];

        foreach ($zones as $zone) {
            Zone::updateOrCreate(['code' => $zone['code']], $zone);
        }
    }
}
