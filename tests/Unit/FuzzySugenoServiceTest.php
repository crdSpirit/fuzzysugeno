<?php

namespace Tests\Unit;

use App\Services\FuzzySugenoService;
use Tests\TestCase;

class FuzzySugenoServiceTest extends TestCase
{
    private FuzzySugenoService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new FuzzySugenoService();
    }

    /**
     * Nilai acuan untuk pembuktian di skripsi.
     */
    public function test_reference_values(): void
    {
        $cases = [
            ['distance' => 5.0, 'load' => 80.0, 'waiting' => 0.0, 'expected' => 40.00],
            ['distance' => 91.3, 'load' => 400.0, 'waiting' => 50.0, 'expected' => 60.00],
            ['distance' => 35.0, 'load' => 250.0, 'waiting' => 24.0, 'expected' => 50.00],
            ['distance' => 22.5, 'load' => 175.0, 'waiting' => 16.0, 'expected' => 45.00],
        ];

        foreach ($cases as $case) {
            $result = $this->service->calculate($case['distance'], $case['load'], $case['waiting']);

            $this->assertEqualsWithDelta(
                $case['expected'],
                $result['score'],
                0.01,
                sprintf(
                    'Skor untuk jarak %.1f, beban %.1f, tunggu %.1f',
                    $case['distance'],
                    $case['load'],
                    $case['waiting']
                )
            );
        }
    }

    public function test_each_membership_triple_sums_to_one(): void
    {
        $distances = [0.0, 4.0, 10.0, 12.5, 22.5, 35.0, 47.0, 60.0, 91.3, 150.0];
        $loads = [0.0, 50.0, 100.0, 175.0, 250.0, 325.0, 400.0, 900.0];
        $waitings = [0.0, 4.0, 8.0, 16.0, 24.0, 36.0, 48.0, 72.0, 100.0];

        foreach ($distances as $distance) {
            foreach ($loads as $load) {
                foreach ($waitings as $waiting) {
                    $result = $this->service->calculate($distance, $load, $waiting);

                    foreach ($result['memberships'] as $variable => $memberships) {
                        $this->assertEqualsWithDelta(
                            1.0,
                            array_sum($memberships),
                            0.0001,
                            "Jumlah derajat keanggotaan $variable harus 1"
                        );
                    }
                }
            }
        }
    }

    public function test_waiting_72_hours_forces_mendesak_label(): void
    {
        $result = $this->service->calculate(5.0, 80.0, 72.0);

        $this->assertSame('Mendesak', $result['label']);
        $this->assertTrue($result['urgent']);
        // Skor tetap dihitung normal dari rule; label saja yang dipaksa.
        $this->assertSame(100.0, $result['score']);
    }

    public function test_waiting_below_72_hours_is_not_mendesak(): void
    {
        $result = $this->service->calculate(5.0, 80.0, 71.9);

        $this->assertNotSame('Mendesak', $result['label']);
        $this->assertFalse($result['urgent']);
        $this->assertSame('Tinggi', $result['label']);
    }

    public function test_all_27_rules_are_evaluated_and_fired_rules_have_alpha(): void
    {
        $result = $this->service->calculate(22.5, 175.0, 16.0);

        $this->assertCount(27, $result['rules']);
        $this->assertNotEmpty($result['fired_rules']);
        $this->assertGreaterThan(0, $result['alpha_total']);

        foreach ($result['fired_rules'] as $rule) {
            $this->assertGreaterThan(0, $rule['alpha']);
            $this->assertGreaterThanOrEqual(0, $rule['z']);
            $this->assertLessThanOrEqual(100, $rule['z']);
        }
    }

    public function test_label_thresholds(): void
    {
        $this->assertSame('Tinggi', $this->service->label(60.0, 0.0));
        $this->assertSame('Sedang', $this->service->label(59.99, 0.0));
        $this->assertSame('Sedang', $this->service->label(35.0, 0.0));
        $this->assertSame('Rendah', $this->service->label(34.99, 0.0));
        $this->assertSame('Mendesak', $this->service->label(90.0, 80.0));
    }
}
