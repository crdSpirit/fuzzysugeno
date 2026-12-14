<?php

namespace App\Services;

use RuntimeException;

/**
 * Ongkos kirim = jarak (km) x tarif per km, dibulatkan ke atas per 100 rupiah.
 * Tarif dan batas layanan ada di config/shipping.php.
 */
class ShippingCostService
{
    public function limitKm(): float
    {
        return (float) config('shipping.max_distance_km');
    }

    public function isServiceable(float $distanceKm): bool
    {
        return $distanceKm <= $this->limitKm();
    }

    public function calculate(float $distanceKm): int
    {
        if (! $this->isServiceable($distanceKm)) {
            throw new RuntimeException(
                'Jarak pengiriman '.number_format($distanceKm, 2, ',', '.').
                ' km melebihi batas layanan '.number_format($this->limitKm(), 0, ',', '.').' km.'
            );
        }

        $rate = (float) config('shipping.rate_per_km');
        $roundTo = max(1, (int) config('shipping.round_to'));
        $minimum = (int) config('shipping.minimum');

        $raw = $distanceKm * $rate;
        $rounded = (int) (ceil($raw / $roundTo) * $roundTo);

        return max($minimum, $rounded);
    }
}
