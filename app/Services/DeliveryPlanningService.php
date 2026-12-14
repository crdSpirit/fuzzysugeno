<?php

namespace App\Services;

/**
 * Algoritma perencanaan pengiriman harian.
 *
 * Input berupa array order (tanpa model, supaya mudah diuji):
 * [
 *   'id' => int,
 *   'zone_id' => int,
 *   'zone_code' => string,
 *   'score' => float,
 *   'label' => string,      // Mendesak/Tinggi/Sedang/Rendah
 *   'load' => float,        // kg-ekuivalen
 *   'distance_km' => float,
 *   'submitted_at' => string|Carbon,
 * ]
 *
 * Aturan:
 * 1. Skor zona = skor order tertinggi di zona itu.
 * 2. Zona yang punya order Mendesak dikerjakan lebih dulu.
 * 3. Zona diisi ke trip berurutan menurut skor zona menurun.
 * 4. Satu order tidak dipecah. Zona yang lebih besar dari kapasitas menjadi
 *    beberapa trip menurut prioritas order.
 * 5. Order yang tidak muat ditinggal untuk hari berikutnya.
 * 6. Urutan henti dalam trip: jarak terdekat ke terjauh dari supplier.
 */
class DeliveryPlanningService
{
    /**
     * @param  array<int, array<string, mixed>>  $orders
     * @return array{trips: array<int, array<string, mixed>>, unassigned: array<int, int>, deferred_by_vehicle: array<int, int>}
     */
    public function plan(array $orders, float $capacity, int $vehicles): array
    {
        $capacity = max(0.01, $capacity);
        $vehicles = max(0, $vehicles);

        if ($orders === [] || $vehicles === 0) {
            return [
                'trips' => [],
                'unassigned' => array_map(fn ($o) => (int) $o['id'], $orders),
                'deferred_by_vehicle' => [],
            ];
        }

        $zones = [];

        foreach ($orders as $order) {
            $zoneId = (int) $order['zone_id'];

            if (! isset($zones[$zoneId])) {
                $zones[$zoneId] = [
                    'zone_id' => $zoneId,
                    'zone_code' => (string) $order['zone_code'],
                    'score' => (float) $order['score'],
                    'urgent' => false,
                    'orders' => [],
                ];
            }

            $zones[$zoneId]['orders'][] = $order;

            if (($order['label'] ?? '') === 'Mendesak') {
                $zones[$zoneId]['urgent'] = true;
            }

            $zones[$zoneId]['score'] = max($zones[$zoneId]['score'], (float) $order['score']);
        }

        foreach ($zones as &$zone) {
            usort($zone['orders'], function (array $a, array $b) {
                if (($a['label'] ?? '') === 'Mendesak' && ($b['label'] ?? '') !== 'Mendesak') {
                    return -1;
                }

                if (($b['label'] ?? '') === 'Mendesak' && ($a['label'] ?? '') !== 'Mendesak') {
                    return 1;
                }

                if ((float) $a['score'] !== (float) $b['score']) {
                    return (float) $b['score'] <=> (float) $a['score'];
                }

                return strtotime((string) $a['submitted_at']) <=> strtotime((string) $b['submitted_at']);
            });
        }
        unset($zone);

        usort($zones, function (array $a, array $b) {
            if ($a['urgent'] !== $b['urgent']) {
                return $a['urgent'] ? -1 : 1;
            }

            return $b['score'] <=> $a['score'];
        });

        $trips = [];
        $unassigned = [];
        $vehicleNo = 0;

        foreach ($zones as $zone) {
            foreach ($zone['orders'] as $order) {
                $load = (float) $order['load'];

                if ($load > $capacity) {
                    // Satu order melebihi kapasitas kendaraan: tidak mungkin diangkut.
                    $unassigned[(int) $order['id']] = (int) $order['id'];

                    continue;
                }

                $placed = false;

                // Cari trip yang masih zona ini dan masih muat.
                foreach ($trips as $index => $trip) {
                    if ($trip['zone_id'] !== $zone['zone_id']) {
                        continue;
                    }

                    if ($trip['total_load'] + $load <= $capacity + 1e-9) {
                        $trips[$index]['orders'][] = $order;
                        $trips[$index]['total_load'] += $load;
                        $placed = true;

                        break;
                    }
                }

                if ($placed) {
                    continue;
                }

                // Butuh trip baru.
                if ($vehicleNo >= $vehicles) {
                    $unassigned[(int) $order['id']] = (int) $order['id'];

                    continue;
                }

                $vehicleNo++;
                $trips[] = [
                    'zone_id' => $zone['zone_id'],
                    'zone_code' => $zone['zone_code'],
                    'vehicle_no' => $vehicleNo,
                    'total_load' => $load,
                    'status' => 'planned',
                    'orders' => [$order],
                ];
            }
        }

        // Urutkan henti dari terdekat ke terjauh.
        foreach ($trips as $index => $trip) {
            usort($trip['orders'], function (array $a, array $b) {
                return (float) $a['distance_km'] <=> (float) $b['distance_km'];
            });

            foreach ($trip['orders'] as $sequence => $order) {
                $trip['orders'][$sequence]['stop_sequence'] = $sequence + 1;
            }

            $trips[$index] = $trip;
        }

        return [
            'trips' => $trips,
            'unassigned' => array_values($unassigned),
            'deferred_by_vehicle' => array_values($unassigned),
        ];
    }
}
