<?php

namespace App\Support;

final class Geo
{
    private const RAIO_TERRA_METROS = 6371000;

    public static function distanciaMetros(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $lat1 = deg2rad($lat1);
        $lng1 = deg2rad($lng1);
        $lat2 = deg2rad($lat2);
        $lng2 = deg2rad($lng2);

        $deltaLat = $lat2 - $lat1;
        $deltaLng = $lng2 - $lng1;

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($deltaLng / 2) ** 2;

        return self::RAIO_TERRA_METROS * 2 * asin(min(1, sqrt($a)));
    }
}
