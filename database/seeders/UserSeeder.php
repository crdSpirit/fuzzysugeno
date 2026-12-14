<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $toko4 = Store::where('store_code', 'TOKO-004')->first();

        $users = [
            [
                'name' => 'Admin Ban Jaya Abadi',
                'email' => 'jaya@bja.id',
                'password' => Hash::make('qwe123'),
                'store_id' => $toko4?->id,
                'role' => 'customer_admin',
            ],
            [
                'name' => 'Staff Ban Jaya Abadi',
                'email' => 'staff@bja.id',
                'password' => Hash::make('password'),
                'store_id' => $toko4?->id,
                'role' => 'customer_staff',
            ],
        ];

        foreach ($users as $user) {
            if ($user['store_id'] === null) {
                continue;
            }

            User::updateOrCreate(['email' => $user['email']], $user);
        }
    }
}
