<?php

namespace App\Services;

/**
 * Membaca ukuran ban seperti "80/90-14" menjadi dimensi dan volume.
 *
 * lebar luar (mm)  = diameter rim (inci) x 25,4 + 2 x lebar x rasio / 100
 * volume (m3)      = pi x radius^2 x lebar
 */
class TireSizeParser
{
    public function parse(?string $size): ?array
    {
        if ($size === null || trim($size) === '') {
            return null;
        }

        if (! preg_match('/(\d+(?:[.,]\d+)?)\s*\/\s*(\d+(?:[.,]\d+)?)\s*[-xX ]\s*(\d+(?:[.,]\d+)?)/', $size, $matches)) {
            return null;
        }

        $widthMm = (float) str_replace(',', '.', $matches[1]);
        $aspectRatio = (float) str_replace(',', '.', $matches[2]);
        $rimInch = (float) str_replace(',', '.', $matches[3]);

        if ($widthMm <= 0 || $aspectRatio <= 0 || $rimInch <= 0) {
            return null;
        }

        $outerDiameterMm = $rimInch * 25.4 + 2 * $widthMm * $aspectRatio / 100;

        $radiusM = ($outerDiameterMm / 2) / 1000;
        $widthM = $widthMm / 1000;
        $volumeM3 = pi() * $radiusM * $radiusM * $widthM;

        return [
            'width_mm' => round($widthMm, 2),
            'aspect_ratio' => round($aspectRatio, 2),
            'rim_inch' => round($rimInch, 2),
            'outer_diameter_mm' => round($outerDiameterMm, 2),
            'volume_m3' => round($volumeM3, 6),
        ];
    }

    public function isValid(?string $size): bool
    {
        return $this->parse($size) !== null;
    }
}
