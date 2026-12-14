<?php

namespace Tests\Unit;

use App\Services\ZoneResolver;
use Tests\TestCase;

class ZoneResolverTest extends TestCase
{
    private ZoneResolver $resolver;

    private float $supplierLat = -7.008493;

    private float $supplierLng = 110.468946;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new ZoneResolver(new \App\Services\GeoService());
    }

    private function resolveAtBearing(float $bearingDeg, float $distanceKm): string
    {
        $bearing = deg2rad($bearingDeg);
        $northKm = cos($bearing) * $distanceKm;
        $eastKm = sin($bearing) * $distanceKm;

        $lat = $this->supplierLat + $northKm / 110.57;
        $lng = $this->supplierLng + $eastKm / 109.75;

        return $this->resolver->resolve($lat, $lng, $this->supplierLat, $this->supplierLng);
    }

    public function test_near_store_is_z1(): void
    {
        $this->assertSame('Z1', $this->resolveAtBearing(0, 3));
        $this->assertSame('Z1', $this->resolveAtBearing(180, 9.9));
    }

    public function test_eight_km_east_is_still_z1(): void
    {
        $this->assertSame('Z1', $this->resolveAtBearing(90, 8));
    }

    public function test_sectors(): void
    {
        $this->assertSame('Z3', $this->resolveAtBearing(60, 20));
        $this->assertSame('Z4', $this->resolveAtBearing(120, 25));
        $this->assertSame('Z2', $this->resolveAtBearing(190, 25));
        $this->assertSame('Z5', $this->resolveAtBearing(280, 20));
        $this->assertSame('Z6', $this->resolveAtBearing(350, 20));
        $this->assertSame('Z3', $this->resolveAtBearing(45, 30));
        $this->assertSame('Z2', $this->resolveAtBearing(210, 30));
        $this->assertSame('Z5', $this->resolveAtBearing(325, 30));
    }
}
