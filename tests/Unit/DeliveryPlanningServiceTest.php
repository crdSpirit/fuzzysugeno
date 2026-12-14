<?php

namespace Tests\Unit;

use App\Services\DeliveryPlanningService;
use Tests\TestCase;

class DeliveryPlanningServiceTest extends TestCase
{
    private function order(int $id, int $zoneId, string $code, float $score, string $label, float $load, float $distance, string $submitted): array
    {
        return [
            'id' => $id,
            'zone_id' => $zoneId,
            'zone_code' => $code,
            'score' => $score,
            'label' => $label,
            'load' => $load,
            'distance_km' => $distance,
            'submitted_at' => $submitted,
        ];
    }

    public function test_zones_are_filled_by_score_and_stops_are_sorted_nearest_first(): void
    {
        $orders = [
            $this->order(1, 1, 'Z1', 30, 'Rendah', 100, 6.0, '2026-01-01 08:00:00'),
            $this->order(2, 1, 'Z1', 20, 'Rendah', 100, 3.0, '2026-01-01 09:00:00'),
            $this->order(3, 3, 'Z3', 80, 'Tinggi', 200, 8.0, '2026-01-01 10:00:00'),
            $this->order(4, 3, 'Z3', 75, 'Tinggi', 200, 4.0, '2026-01-01 10:30:00'),
        ];

        $plan = app(DeliveryPlanningService::class)->plan($orders, 500, 2);

        $this->assertCount(2, $plan['trips']);
        $this->assertSame('Z3', $plan['trips'][0]['zone_code']);
        $this->assertSame([4, 3], array_column($plan['trips'][0]['orders'], 'id'));
        $this->assertSame([1, 2], array_column($plan['trips'][0]['orders'], 'stop_sequence'));
        $this->assertSame('Z1', $plan['trips'][1]['zone_code']);
    }

    public function test_zone_with_urgent_order_goes_first(): void
    {
        $orders = [
            $this->order(1, 1, 'Z1', 30, 'Rendah', 100, 6.0, '2026-01-01 08:00:00'),
            $this->order(2, 2, 'Z2', 45, 'Sedang', 100, 20.0, '2026-01-01 08:00:00'),
            $this->order(3, 3, 'Z3', 80, 'Tinggi', 100, 12.0, '2026-01-01 08:00:00'),
            $this->order(4, 1, 'Z1', 10, 'Mendesak', 100, 7.0, '2026-01-01 07:00:00'),
        ];

        $plan = app(DeliveryPlanningService::class)->plan($orders, 500, 3);

        $this->assertSame('Z1', $plan['trips'][0]['zone_code']);
        $this->assertSame('Z3', $plan['trips'][1]['zone_code']);
        $this->assertSame('Z2', $plan['trips'][2]['zone_code']);
    }

    public function test_zone_larger_than_capacity_is_split_and_vehicle_limit_defers_rest(): void
    {
        $orders = [
            $this->order(1, 1, 'Z1', 80, 'Tinggi', 400, 5.0, '2026-01-01 08:00:00'),
            $this->order(2, 1, 'Z1', 70, 'Tinggi', 350, 6.0, '2026-01-01 08:10:00'),
            $this->order(3, 1, 'Z1', 60, 'Sedang', 300, 7.0, '2026-01-01 08:20:00'),
        ];

        $plan = app(DeliveryPlanningService::class)->plan($orders, 500, 2);

        $this->assertCount(2, $plan['trips']);
        $this->assertSame([1], array_column($plan['trips'][0]['orders'], 'id'));
        $this->assertSame([2], array_column($plan['trips'][1]['orders'], 'id'));
        $this->assertSame([3], $plan['unassigned']);
    }

    public function test_order_heavier_than_capacity_is_never_loaded(): void
    {
        $orders = [
            $this->order(1, 1, 'Z1', 80, 'Tinggi', 900, 5.0, '2026-01-01 08:00:00'),
        ];

        $plan = app(DeliveryPlanningService::class)->plan($orders, 500, 1);

        $this->assertCount(0, $plan['trips']);
        $this->assertSame([1], $plan['unassigned']);
    }
}
