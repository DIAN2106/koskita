<?php

namespace App\Support;

/**
 * Hitung jarak garis lurus antar dua titik koordinat (rumus haversine).
 * Jarak jalan sebenarnya biasanya lebih jauh; rute ditangani Google Maps.
 */
class Jarak
{
    private const JARI_JARI_BUMI_KM = 6371.0;

    public static function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::JARI_JARI_BUMI_KM * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Koordinat pengunjung dibulatkan ke 3 desimal (± 100 m) sebelum dipakai,
     * supaya lokasi persisnya tidak tersimpan di log server atau riwayat browser.
     *
     * @return array{0: float, 1: float}
     */
    public static function bulatkan(float $lat, float $lng): array
    {
        return [round($lat, 3), round($lng, 3)];
    }
}
