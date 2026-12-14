<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Services\ZoneResolver;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    public function run(): void
    {
        $stores = [
            [
                'store_code' => 'TOKO-004',
                'store_name' => 'PT Ban Jaya Abadi',
                'type' => 'customer',
                'owner_name' => 'Jaya',
                'phone' => '081234567890123',
                'email' => 'admin@bja.id',
                'address' => 'Jalan Kijang I, RW 05, Gayamsari, Semarang, Central Java, 50248, Indonesia',
                'city' => 'Semarang',
                'latitude' => -6.996758,
                'longitude' => 110.446458,
            ],
            /*
             * Kasus uji validasi: toko ini sengaja berada di luar batas layanan
             * 100 km (Jakarta, sekitar 400 km dari supplier Semarang). Ongkir
             * untuk toko ini harus ditolak.
             */
            [
                'store_code' => 'TOKO-900',
                'store_name' => 'Toko Validasi Luar Jangkauan',
                'type' => 'customer',
                'owner_name' => 'Uji Jarak',
                'phone' => '081200000900',
                'email' => 'luar.jangkauan@example.com',
                'address' => 'Jl. Contoh No. 1, Jakarta',
                'city' => 'Jakarta',
                'latitude' => -6.200000,
                'longitude' => 106.816666,
            ],
        ];

        foreach ($stores as $store) {
            Store::updateOrCreate(['store_code' => $store['store_code']], $store);
        }

        // Zona untuk toko dalam jangkauan.
        $resolver = app(ZoneResolver::class);

        Store::where('type', 'customer')->whereNotNull('latitude')->get()
            ->each(function (Store $store) use ($resolver) {
                $zone = $resolver->forStore($store);

                if ($zone !== null) {
                    Store::whereKey($store->id)->update(['zone_id' => $zone->id]);
                }
            });
    }
}
