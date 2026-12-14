<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Shipment;
use App\Models\Store;

/**
 * Menghitung prioritas satu order lalu menyimpan hasilnya ke shipment.
 * Satu-satunya tempat yang menyentuh database untuk perhitungan fuzzy.
 */
class OrderPriorityService
{
    public function __construct(
        private FuzzySugenoService $fuzzy,
        private GeoService $geo,
        private ShippingCostService $shipping
    ) {
    }

    /**
     * @return array Hasil inferensi fuzzy (score, label, detail, ...).
     */
    public function calculate(Order $order): array
    {
        $order->loadMissing(['items.sparepart', 'store', 'shipment']);

        $supplier = Store::where('type', 'supplier')->firstOrFail();

        $shipment = $order->shipment;

        $distanceKm = $shipment?->distance_km;

        if ($distanceKm === null) {
            if ($order->store?->latitude === null || $order->store?->longitude === null) {
                throw new \RuntimeException('Lokasi toko belum diatur.');
            }

            $distanceKm = $this->geo->haversine(
                (float) $supplier->latitude,
                (float) $supplier->longitude,
                (float) $order->store->latitude,
                (float) $order->store->longitude
            );
        }

        $distanceKm = round((float) $distanceKm, 2);

        if ($shipment === null) {
            $shipment = new Shipment(['order_id' => $order->id]);
        }

        $shipment->distance_km = $distanceKm;

        if ($shipment->shipping_cost === null && $this->shipping->isServiceable($distanceKm)) {
            $shipment->shipping_cost = $this->shipping->calculate($distanceKm);
        }

        $shipment->save();

        $load = (float) ($order->total_load ?? 0);

        if ($load <= 0) {
            $weight = (float) $order->items->sum('total_weight');
            $volume = (float) $order->items->sum('total_volume');
            $load = max($weight, $volume * (float) config('fuzzy.density_kg_per_m3'));
        }

        $result = $this->fuzzy->calculate($distanceKm, $load, $order->waitingHours());

        $shipment->update([
            'fuzzy_score' => $result['score'],
            'priority_label' => $result['label'],
            'fuzzy_detail' => $result + [
                'distance_km' => $distanceKm,
                'total_weight' => (float) $order->total_weight,
                'total_volume' => (float) $order->total_volume,
                'volumetric_weight' => round((float) $order->total_volume * (float) config('fuzzy.density_kg_per_m3'), 2),
                'load_kg' => round($load, 2),
                'density_kg_per_m3' => (float) config('fuzzy.density_kg_per_m3'),
            ],
            'calculated_at' => now(),
        ]);

        if ($order->status === 'submitted') {
            $order->update(['status' => 'processed']);
        }

        return $result;
    }
}
