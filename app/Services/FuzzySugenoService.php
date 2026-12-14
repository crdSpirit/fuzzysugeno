<?php

namespace App\Services;

/**
 * Mesin inferensi Fuzzy Sugeno orde nol dengan tiga input:
 * jarak (km), beban (kg-ekuivalen), dan waktu tunggu (jam).
 *
 * Service ini murni PHP: tidak menyentuh database dan tidak memakai waktu
 * sekarang. Semua input diberikan oleh pemanggil sehingga mudah diuji.
 */
class FuzzySugenoService
{
    public const DISTANCE_SETS = ['Dekat', 'Sedang', 'Jauh'];

    public const LOAD_SETS = ['Ringan', 'Sedang', 'Berat'];

    public const WAITING_SETS = ['Baru', 'Sedang', 'Lama'];

    /** Nilai crisp W untuk konstanta z. */
    private const WAITING_SCORE = ['Baru' => 0.0, 'Sedang' => 0.5, 'Lama' => 1.0];

    /** Nilai crisp J untuk konstanta z. */
    private const DISTANCE_SCORE = ['Dekat' => 1.0, 'Sedang' => 0.5, 'Jauh' => 0.0];

    /** Nilai crisp B untuk konstanta z. */
    private const LOAD_SCORE = ['Ringan' => 1.0, 'Sedang' => 0.5, 'Berat' => 0.0];

    /**
     * Hitung prioritas satu order.
     *
     * @return array{
     *     score: float,
     *     label: string,
     *     urgent: bool,
     *     waiting_hours: float,
     *     memberships: array<string, array<string, float>>,
     *     rules: array<int, array<string, mixed>>,
     *     fired_rules: array<int, array<string, mixed>>,
     *     alpha_total: float
     * }
     */
    public function calculate(float $distanceKm, float $loadKg, float $waitingHours): array
    {
        $distance = $this->distanceMemberships($distanceKm);
        $load = $this->loadMemberships($loadKg);
        $waiting = $this->waitingMemberships($waitingHours);

        $weights = config('fuzzy.weights');
        $rules = [];
        $numerator = 0.0;
        $denominator = 0.0;
        $number = 0;

        foreach (self::WAITING_SETS as $waitingSet) {
            foreach (self::DISTANCE_SETS as $distanceSet) {
                foreach (self::LOAD_SETS as $loadSet) {
                    $number++;

                    $alpha = min(
                        $waiting[$waitingSet],
                        $distance[$distanceSet],
                        $load[$loadSet]
                    );

                    $z = 100 * (
                        $weights['waiting'] * self::WAITING_SCORE[$waitingSet]
                        + $weights['distance'] * self::DISTANCE_SCORE[$distanceSet]
                        + $weights['load'] * self::LOAD_SCORE[$loadSet]
                    );

                    $rules[] = [
                        'no' => $number,
                        'waiting' => $waitingSet,
                        'distance' => $distanceSet,
                        'load' => $loadSet,
                        'alpha' => round($alpha, 4),
                        'z' => round($z, 2),
                    ];

                    $numerator += $alpha * $z;
                    $denominator += $alpha;
                }
            }
        }

        $score = $denominator > 0 ? $numerator / $denominator : 0.0;
        $score = round($score, 2);

        $urgent = $waitingHours >= (float) config('fuzzy.urgent_hours');

        return [
            'score' => $score,
            'label' => $this->label($score, $waitingHours),
            'urgent' => $urgent,
            'waiting_hours' => round($waitingHours, 2),
            'memberships' => [
                'distance' => $this->rounded($distance),
                'load' => $this->rounded($load),
                'waiting' => $this->rounded($waiting),
            ],
            'rules' => $rules,
            'fired_rules' => array_values(array_filter(
                $rules,
                fn (array $rule) => $rule['alpha'] > 0
            )),
            'alpha_total' => round($denominator, 4),
        ];
    }

    /**
     * Label prioritas. Waktu tunggu 72 jam atau lebih selalu "Mendesak".
     */
    public function label(float $score, float $waitingHours): string
    {
        if ($waitingHours >= (float) config('fuzzy.urgent_hours')) {
            return 'Mendesak';
        }

        if ($score >= (float) config('fuzzy.labels.tinggi')) {
            return 'Tinggi';
        }

        if ($score >= (float) config('fuzzy.labels.sedang')) {
            return 'Sedang';
        }

        return 'Rendah';
    }

    private function distanceMemberships(float $distance): array
    {
        $cfg = config('fuzzy.distance');

        return [
            'Dekat' => $this->falling($distance, $cfg['dekat']['full'], $cfg['dekat']['zero']),
            'Sedang' => $this->triangle(
                $distance,
                $cfg['sedang']['zero_left'],
                $cfg['sedang']['full'],
                $cfg['sedang']['zero_right']
            ),
            'Jauh' => $this->rising($distance, $cfg['jauh']['zero'], $cfg['jauh']['full']),
        ];
    }

    private function loadMemberships(float $load): array
    {
        $cfg = config('fuzzy.load');

        return [
            'Ringan' => $this->falling($load, $cfg['ringan']['full'], $cfg['ringan']['zero']),
            'Sedang' => $this->triangle(
                $load,
                $cfg['sedang']['zero_left'],
                $cfg['sedang']['full'],
                $cfg['sedang']['zero_right']
            ),
            'Berat' => $this->rising($load, $cfg['berat']['zero'], $cfg['berat']['full']),
        ];
    }

    private function waitingMemberships(float $hours): array
    {
        $cfg = config('fuzzy.waiting');

        return [
            'Baru' => $this->falling($hours, $cfg['baru']['full'], $cfg['baru']['zero']),
            'Sedang' => $this->triangle(
                $hours,
                $cfg['sedang']['zero_left'],
                $cfg['sedang']['full'],
                $cfg['sedang']['zero_right']
            ),
            'Lama' => $this->rising($hours, $cfg['lama']['zero'], $cfg['lama']['full']),
        ];
    }

    /** Naik dari 0 di $zero ke 1 di $full, lalu tetap 1. */
    private function rising(float $x, float $zero, float $full): float
    {
        if ($x <= $zero) {
            return 0.0;
        }

        if ($x >= $full) {
            return 1.0;
        }

        return ($x - $zero) / ($full - $zero);
    }

    /** Tetap 1 sampai $full, lalu turun ke 0 di $zero. */
    private function falling(float $x, float $full, float $zero): float
    {
        if ($x <= $full) {
            return 1.0;
        }

        if ($x >= $zero) {
            return 0.0;
        }

        return ($zero - $x) / ($zero - $full);
    }

    /** Segitiga: 0 di kiri, 1 di puncak, 0 di kanan. */
    private function triangle(float $x, float $left, float $peak, float $right): float
    {
        if ($x <= $left || $x >= $right) {
            return 0.0;
        }

        if ($x === $peak) {
            return 1.0;
        }

        if ($x < $peak) {
            return ($x - $left) / ($peak - $left);
        }

        return ($right - $x) / ($right - $peak);
    }

    private function rounded(array $memberships): array
    {
        return array_map(fn (float $value) => round($value, 4), $memberships);
    }
}
