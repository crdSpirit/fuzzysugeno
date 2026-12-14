<?php

/*
|--------------------------------------------------------------------------
| Zona Pengiriman
|--------------------------------------------------------------------------
| Zona ditentukan dari jarak dan bearing (arah kompas) antara supplier dan
| toko. Bearing 0 derajat = utara, 90 = timur.
*/

return [

    // Jarak di bawah nilai ini masuk zona kota (Z1).
    'near_km' => 10.0,

    // Sektor arah. min inklusif, max eksklusif.
    'sectors' => [
        ['code' => 'Z3', 'min' => 40.0, 'max' => 85.0],
        ['code' => 'Z4', 'min' => 85.0, 'max' => 150.0],
        ['code' => 'Z2', 'min' => 150.0, 'max' => 215.0],
        ['code' => 'Z5', 'min' => 215.0, 'max' => 330.0],
    ],

    // Zona untuk arah yang tidak masuk sektor mana pun (330-360 dan 0-40).
    'default' => 'Z6',

    // Zona untuk jarak dekat.
    'near' => 'Z1',
];
