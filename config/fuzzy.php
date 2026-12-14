<?php

/*
|--------------------------------------------------------------------------
| Parameter Fuzzy Sugeno (zero-order)
|--------------------------------------------------------------------------
| Semua angka model ada di sini supaya bisa diubah tanpa menyentuh kode.
| Variabel input: jarak (km), beban (kg-ekuivalen), waktu tunggu (jam).
*/

return [

    // Batas layanan pengiriman (km). Order di atas batas ini ditolak.
    'service_limit_km' => 100.0,

    // Faktor densitas untuk berat volumetrik (kg per m3).
    'density_kg_per_m3' => 250.0,

    // Waktu tunggu yang dianggap mendesak (jam). Label dipaksa "Mendesak".
    'urgent_hours' => 72.0,

    // Bobot kepentingan pada z: waktu tunggu > jarak > beban.
    'weights' => [
        'waiting' => 0.60,
        'distance' => 0.25,
        'load' => 0.15,
    ],

    // Ambang label prioritas berdasarkan skor.
    'labels' => [
        'tinggi' => 60.0,
        'sedang' => 35.0,
    ],

    // Himpunan fuzzy jarak (km).
    'distance' => [
        'dekat' => ['full' => 10.0, 'zero' => 35.0],
        'sedang' => ['zero_left' => 10.0, 'full' => 35.0, 'zero_right' => 60.0],
        'jauh' => ['zero' => 35.0, 'full' => 60.0],
    ],

    // Himpunan fuzzy beban (kg-ekuivalen).
    'load' => [
        'ringan' => ['full' => 100.0, 'zero' => 250.0],
        'sedang' => ['zero_left' => 100.0, 'full' => 250.0, 'zero_right' => 400.0],
        'berat' => ['zero' => 250.0, 'full' => 400.0],
    ],

    // Himpunan fuzzy waktu tunggu (jam).
    'waiting' => [
        'baru' => ['full' => 8.0, 'zero' => 24.0],
        'sedang' => ['zero_left' => 8.0, 'full' => 24.0, 'zero_right' => 48.0],
        'lama' => ['zero' => 24.0, 'full' => 48.0],
    ],
];
