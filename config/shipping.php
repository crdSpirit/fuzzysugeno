<?php

/*
|--------------------------------------------------------------------------
| Tarif Ongkos Kirim (simulasi)
|--------------------------------------------------------------------------
| Ongkir = jarak (km) x tarif per km, dibulatkan ke atas per 100 rupiah.
| Tarif adalah asumsi simulasi yang dijustifikasi dengan studi biaya
| operasional kendaraan, jadi cukup ubah satu angka di sini.
*/

return [

    // Rupiah per kilometre.
    'rate_per_km' => 2500,

    // Ongkir dibulatkan ke atas ke kelipatan ini (rupiah).
    'round_to' => 100,

    // Ongkir minimum (rupiah).
    'minimum' => 0,

    // Batas layanan pengiriman (km). Disamakan dengan batas fuzzy.
    'max_distance_km' => 100.0,
];
