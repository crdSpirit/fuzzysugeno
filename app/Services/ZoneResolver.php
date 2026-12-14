<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Zone;

/**
 * Menentukan zona pengiriman dari jarak dan arah (bearing) supplier ke toko.
 */
class ZoneResolver
{
    public function __construct(private GeoService $geo)
    {
    }

    /**
     * Kode zona untuk koordinat toko tertentu.
     */
    public function resolve(
        float $storeLat,
        float $storeLng,
        float $supplierLat,
        float $supplierLng
    ): string {
        $distance = $this->geo->haversine($supplierLat, $supplierLng, $storeLat, $storeLng);

        if ($distance < (float) config('zones.near_km')) {
            return (string) config('zones.near');
        }

        $bearing = $this->geo->bearing($supplierLat, $supplierLng, $storeLat, $storeLng);

        foreach (config('zones.sectors') as $sector) {
            if ($bearing >= $sector['min'] && $bearing < $sector['max']) {
                return $sector['code'];
            }
        }

        return (string) config('zones.default');
    }

    /**
     * Zona untuk sebuah toko, memakai koordinat supplier di database.
     */
    public function forStore(Store $store): ?Zone
    {
        $supplier = Store::where('type', 'supplier')->first();

        if (! $supplier || $store->latitude === null || $store->longitude === null) {
            return null;
        }

        $code = $this->resolve(
            (float) $store->latitude,
            (float) $store->longitude,
            (float) $supplier->latitude,
            (float) $supplier->longitude
        );

        return Zone::where('code', $code)->first();
    }
}
