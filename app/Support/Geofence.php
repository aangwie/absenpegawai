<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Pembatas area absensi (geofence).
 *
 * Pegawai hanya boleh absen bila titik lokasinya berada di dalam radius
 * tertentu dari koordinat pusat kantor. Radius maksimal dibatasi 30 km.
 */
class Geofence
{
    public const KEY_ENABLED = 'geofence_enabled';

    public const KEY_LATITUDE = 'geofence_latitude';

    public const KEY_LONGITUDE = 'geofence_longitude';

    public const KEY_RADIUS_KM = 'geofence_radius_km';

    /** Radius maksimal yang diizinkan (kilometer). */
    public const MAX_RADIUS_KM = 30;

    /** Radius bawaan saat belum diatur (kilometer). */
    public const DEFAULT_RADIUS_KM = 5;

    /** Jari-jari bumi rata-rata dalam meter. */
    private const EARTH_RADIUS_METERS = 6371000.0;

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            self::KEY_ENABLED => false,
            self::KEY_LATITUDE => null,
            self::KEY_LONGITUDE => null,
            self::KEY_RADIUS_KM => self::DEFAULT_RADIUS_KM,
        ];
    }

    public static function isEnabled(): bool
    {
        if (! filter_var(Setting::get(self::KEY_ENABLED, false), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        // Tanpa koordinat pusat, geofence tidak dapat dihitung.
        return self::latitude() !== null && self::longitude() !== null;
    }

    public static function latitude(): ?float
    {
        return self::number(Setting::get(self::KEY_LATITUDE), -90, 90);
    }

    public static function longitude(): ?float
    {
        return self::number(Setting::get(self::KEY_LONGITUDE), -180, 180);
    }

    public static function radiusKm(): float
    {
        $radius = self::number(Setting::get(self::KEY_RADIUS_KM), 0.01, self::MAX_RADIUS_KM);

        return $radius ?? self::DEFAULT_RADIUS_KM;
    }

    public static function radiusMeters(): float
    {
        return self::radiusKm() * 1000;
    }

    public static function radiusLabel(): string
    {
        return rtrim(rtrim(number_format(self::radiusKm(), 2, ',', '.'), '0'), ',').' km';
    }

    /**
     * Jarak antara koordinat pusat dan titik tertentu (meter).
     */
    public static function distanceInMeters(float $latitude, float $longitude): ?float
    {
        $centerLat = self::latitude();
        $centerLng = self::longitude();

        if ($centerLat === null || $centerLng === null) {
            return null;
        }

        return self::haversine($centerLat, $centerLng, $latitude, $longitude);
    }

    /**
     * Apakah titik berada di dalam radius geofence.
     *
     * Mengembalikan true bila geofence nonaktif agar absensi tetap berjalan.
     */
    public static function allows(float $latitude, float $longitude): bool
    {
        if (! self::isEnabled()) {
            return true;
        }

        $distance = self::distanceInMeters($latitude, $longitude);

        return $distance === null || $distance <= self::radiusMeters();
    }

    /**
     * Pesan penolakan bila titik di luar radius, atau null bila masih diizinkan.
     */
    public static function violationMessage(float $latitude, float $longitude, string $label = 'Lokasi absen'): ?string
    {
        if (! self::isEnabled()) {
            return null;
        }

        $distance = self::distanceInMeters($latitude, $longitude);

        if ($distance === null || $distance <= self::radiusMeters()) {
            return null;
        }

        return sprintf(
            '%s berada di luar area kantor: jarak Anda %s dari titik pusat, '
            .'sedangkan radius maksimal %s. Dekati lokasi kantor lalu coba lagi.',
            $label,
            self::formatDistance($distance),
            self::radiusLabel()
        );
    }

    /**
     * Format jarak ke satuan yang mudah dibaca, mis. "1,25 km" atau "850 m".
     */
    public static function formatDistance(float $meters): string
    {
        if ($meters >= 1000) {
            return number_format($meters / 1000, 2, ',', '.').' km';
        }

        return number_format($meters, 0, ',', '.').' m';
    }

    /**
     * Data geofence untuk tampilan admin.
     *
     * @return array<string, mixed>
     */
    public static function summary(): array
    {
        return [
            'enabled' => self::isEnabled(),
            'latitude' => self::latitude(),
            'longitude' => self::longitude(),
            'radius_km' => self::radiusKm(),
            'radius_label' => self::radiusLabel(),
            'max_radius_km' => self::MAX_RADIUS_KM,
            'has_center' => self::latitude() !== null && self::longitude() !== null,
        ];
    }

    /**
     * Data geofence untuk dikirim ke aplikasi Android.
     *
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        return [
            'enabled' => self::isEnabled(),
            'latitude' => self::latitude(),
            'longitude' => self::longitude(),
            'radius_km' => self::radiusKm(),
            'radius_meters' => self::radiusMeters(),
            'radius_label' => self::radiusLabel(),
        ];
    }

    /**
     * Hitung jarak dua koordinat memakai rumus Haversine (meter).
     */
    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($deltaLng / 2) ** 2;

        return self::EARTH_RADIUS_METERS * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private static function number(mixed $value, float $min, float $max): ?float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        return $number >= $min && $number <= $max ? $number : null;
    }
}
