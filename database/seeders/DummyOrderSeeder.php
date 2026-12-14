<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Shipment;
use App\Models\Sparepart;
use App\Models\Store;
use App\Services\FuzzySugenoService;
use App\Services\GeoService;
use App\Services\ShippingCostService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Sekitar 30 order submitted untuk memperagakan:
 * - satu order jauh dan berat yang menunggu lebih dari 72 jam (Mendesak),
 * - satu order dekat dan ringan yang baru beberapa menit masuk,
 * - beberapa order di zona yang sama (Z3 Pantura),
 * - sebaran waktu tunggu selama empat hari terakhir.
 */
class DummyOrderSeeder extends Seeder
{
    public function run(): void
    {
        $supplier = Store::where('type', 'supplier')->first();
        $spareparts = Sparepart::orderBy('id')->get();

        if (! $supplier || $spareparts->isEmpty()) {
            return;
        }

        $geo = app(GeoService::class);
        $shipping = app(ShippingCostService::class);
        $fuzzy = app(FuzzySugenoService::class);

        // [kode toko, jam tunggu, [(indeks sparepart, qty)]]
        $rows = [
            // jauh + berat, menunggu > 72 jam (harus Mendesak)
            ['TOKO-108', 92, [[8, 30], [7, 20]]],
            // dekat + ringan, baru masuk beberapa menit
            ['TOKO-101', 0.08, [[0, 2]]],

            // Z3 Pantura (beberapa order di zona yang sama)
            ['TOKO-106', 5, [[1, 6], [2, 4]]],
            ['TOKO-107', 9, [[3, 5], [4, 6]]],
            ['TOKO-109', 14, [[5, 8]]],
            ['TOKO-106', 26, [[6, 4], [0, 6]]],
            ['TOKO-107', 33, [[8, 10]]],
            ['TOKO-109', 55, [[2, 12]]],
            ['TOKO-108', 61, [[7, 8], [5, 10]]],

            // Z1 Semarang kota
            ['TOKO-102', 3, [[1, 4]]],
            ['TOKO-103', 12, [[0, 5], [2, 3]]],
            ['TOKO-104', 20, [[4, 6]]],
            ['TOKO-105', 30, [[3, 4]]],
            ['TOKO-102', 47, [[6, 2]]],
            ['TOKO-103', 80, [[8, 12]]],

            // Z4 Tenggara (Purwodadi)
            ['TOKO-110', 7, [[2, 6]]],
            ['TOKO-111', 18, [[5, 9], [1, 3]]],
            ['TOKO-110', 40, [[7, 5]]],
            ['TOKO-111', 52, [[3, 7]]],

            // Z2 Selatan
            ['TOKO-114', 6, [[4, 5]]],
            ['TOKO-115', 22, [[8, 6], [0, 4]]],
            ['TOKO-114', 44, [[6, 3]]],
            ['TOKO-115', 70, [[2, 10]]],

            // Z5 Barat
            ['TOKO-112', 2, [[1, 5]]],
            ['TOKO-113', 16, [[5, 6]]],
            ['TOKO-112', 38, [[7, 4], [6, 2]]],
            ['TOKO-113', 58, [[3, 8]]],

            // Z6 Utara
            ['TOKO-116', 10, [[0, 4], [4, 3]]],
            ['TOKO-117', 28, [[8, 5]]],
            ['TOKO-116', 64, [[2, 9]]],
        ];

        foreach ($rows as $index => [$storeCode, $waitingHours, $lines]) {
            $store = Store::where('store_code', $storeCode)->first();

            if (! $store || $store->latitude === null || $store->longitude === null) {
                continue;
            }

            $submittedAt = Carbon::now()->subMinutes((int) round($waitingHours * 60));
            $code = sprintf('ORD-DEMO-%03d', $index + 1);

            $order = Order::updateOrCreate(
                ['order_code' => $code],
                [
                    'store_id' => $store->id,
                    'order_date' => $submittedAt->toDateString(),
                    'status' => 'submitted',
                    'submitted_at' => $submittedAt,
                ]
            );

            $order->items()->delete();

            foreach ($lines as [$sparepartIndex, $quantity]) {
                $sparepart = $spareparts[$sparepartIndex % $spareparts->count()];

                OrderItem::create([
                    'order_id' => $order->id,
                    'sparepart_id' => $sparepart->id,
                    'quantity' => $quantity,
                    'unit_weight' => $sparepart->weight,
                    'total_weight' => $sparepart->weight * $quantity,
                    'unit_volume' => $sparepart->volume_m3,
                    'total_volume' => (float) $sparepart->volume_m3 * $quantity,
                ]);
            }

            $order->unsetRelation('items');
            $order->recalculateTotals();
            $order->refresh();

            $distance = $geo->haversine(
                (float) $supplier->latitude,
                (float) $supplier->longitude,
                (float) $store->latitude,
                (float) $store->longitude
            );

            $cost = $shipping->calculate($distance);

            Shipment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'distance_km' => round($distance, 2),
                    'shipping_cost' => $cost,
                ]
            );

            // Simpan hasil fuzzy tanpa mengubah status agar demo tetap "submitted";
            // tombol "Hitung Prioritas Semua" akan menghitung ulang.
            $result = $fuzzy->calculate($distance, (float) $order->total_load, $waitingHours);

            $order->shipment->update([
                'fuzzy_score' => $result['score'],
                'priority_label' => $result['label'],
                'fuzzy_detail' => $result + [
                    'distance_km' => round($distance, 2),
                    'total_weight' => (float) $order->total_weight,
                    'total_volume' => (float) $order->total_volume,
                    'volumetric_weight' => round((float) $order->total_volume * (float) config('fuzzy.density_kg_per_m3'), 2),
                    'load_kg' => (float) $order->total_load,
                    'density_kg_per_m3' => (float) config('fuzzy.density_kg_per_m3'),
                ],
                'calculated_at' => now(),
            ]);
        }
    }
}
