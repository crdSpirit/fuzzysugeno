<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use App\Services\ZoneResolver;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Toko dummy di sekitar Semarang (TOKO-101 s.d. TOKO-117).
 * Koordinat sengaja tersebar ke semua zona dan satu toko jauh (~50 km)
 * supaya skenario zona, kemacetan, dan starvation dapat diperagakan.
 */
class CustomerDummySeeder extends Seeder
{
    private const CUSTOMERS = [
        ['TOKO-101', 'Bengkel Sumber Rejeki', 'Jl. Majapahit No. 21, Pedurungan, Semarang', 'Semarang', -7.005000, 110.475000],
        ['TOKO-102', 'Toko Ban Makmur', 'Jl. Sultan Agung No. 88, Candisari, Semarang', 'Semarang', -6.993000, 110.482000],
        ['TOKO-103', 'Bengkel Jaya Motor', 'Jl. Sriwijaya No. 12, Semarang Selatan', 'Semarang', -7.020000, 110.450000],
        ['TOKO-104', 'Toko Ban Sinar Jaya', 'Jl. Gajahmada No. 45, Semarang Tengah', 'Semarang', -6.980000, 110.470000],
        ['TOKO-105', 'Bengkel Karya Abadi', 'Jl. Setiabudi No. 77, Gajahmungkur, Semarang', 'Semarang', -7.050000, 110.440000],
        ['TOKO-106', 'Toko Ban Pantura', 'Jl. Kaligawe Raya No. 15, Genuk, Semarang', 'Semarang', -6.950000, 110.550000],
        ['TOKO-107', 'Bengkel Roda Mas', 'Jl. Raya Sayung KM 8, Demak', 'Demak', -6.930000, 110.590000],
        ['TOKO-108', 'Toko Ban Demak Jaya', 'Jl. Raya Demak - Kudus KM 18, Demak', 'Demak', -6.850000, 110.900000],
        ['TOKO-109', 'Bengkel Sido Makmur', 'Jl. Raya Trengguli No. 5, Demak', 'Demak', -6.970000, 110.660000],
        ['TOKO-110', 'Toko Ban Purwodadi', 'Jl. Ahmad Yani No. 31, Purwodadi', 'Grobogan', -7.100000, 110.550000],
        ['TOKO-111', 'Bengkel Tunas Harapan', 'Jl. Raya Purwodadi - Wirosari KM 12', 'Grobogan', -7.150000, 110.600000],
        ['TOKO-112', 'Toko Ban Ungaran', 'Jl. Diponegoro No. 120, Ungaran', 'Semarang', -7.100000, 110.380000],
        ['TOKO-113', 'Bengkel Mitra Jaya', 'Jl. Raya Ungaran - Bawen KM 6', 'Semarang', -7.150000, 110.350000],
        ['TOKO-114', 'Toko Ban Ambarawa', 'Jl. Jenderal Sudirman No. 9, Ambarawa', 'Semarang', -7.200000, 110.420000],
        ['TOKO-115', 'Bengkel Setia Kawan', 'Jl. Raya Bawen No. 44, Bawen', 'Semarang', -7.250000, 110.450000],
        ['TOKO-116', 'Toko Ban Kendal', 'Jl. Raya Kendal No. 56, Kendal', 'Kendal', -6.880000, 110.420000],
        ['TOKO-117', 'Bengkel Sumber Makmur', 'Jl. Soekarno Hatta No. 10, Kaliwungu', 'Kendal', -6.850000, 110.500000],
    ];

    public function run(): void
    {
        $resolver = app(ZoneResolver::class);

        foreach (self::CUSTOMERS as [$code, $name, $address, $city, $lat, $lng]) {
            $number = str_replace('TOKO-', '', $code);

            $store = Store::updateOrCreate(
                ['store_code' => $code],
                [
                    'store_name' => $name,
                    'type' => 'customer',
                    'owner_name' => 'Pemilik '.$name,
                    'phone' => '0812'.str_pad($number, 8, '0', STR_PAD_LEFT),
                    'email' => 'toko'.$number.'@example.com',
                    'address' => $address,
                    'city' => $city,
                    'latitude' => $lat,
                    'longitude' => $lng,
                ]
            );

            $zone = $resolver->forStore($store);

            if ($zone !== null) {
                Store::whereKey($store->id)->update(['zone_id' => $zone->id]);
            }

            User::updateOrCreate(
                ['email' => 'admin.toko'.$number.'@example.com'],
                [
                    'name' => 'Admin '.$name,
                    'password' => Hash::make('password'),
                    'store_id' => $store->id,
                    'role' => 'customer_admin',
                ]
            );
        }
    }
}
