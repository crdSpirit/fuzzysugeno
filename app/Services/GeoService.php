<?php

namespace App\Services;

/**
 * Perhitungan geografis sederhana: jarak Haversine (km) dan bearing (derajat).
 */
class GeoService
{
    public const EARTH_RADIUS_KM = 6371.0;

    public function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_KM * $c;
    }

    /**
     * Bearing awal dari titik 1 ke titik 2, 0-360 derajat (0 = utara).
     */
    public function bearing(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $deltaLng = deg2rad($lng2 - $lng1);

        $y = sin($deltaLng) * cos($phi2);
        $x = cos($phi1) * sin($phi2) - sin($phi1) * cos($phi2) * cos($deltaLng);

        $bearing = rad2deg(atan2($y, $x));

        return fmod($bearing + 360, 360);
    }
}
