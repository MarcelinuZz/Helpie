<?php

namespace App\Support;

class Regions
{
    public static function all(): array
    {
        static $regions;

        return $regions ??= json_decode(file_get_contents(public_path('data/regions.json')), true);
    }

    public static function cities(string $province): array
    {
        return collect(self::all())->firstWhere('code', $province)['cities'] ?? [];
    }

    public static function cityName(string $province, string $city): string
    {
        $name = collect(self::cities($province))->firstWhere('code', $city)['name'] ?? $city;

        return trim(preg_replace('/^(Kota( Administrasi)?|Kabupaten( Administrasi)?) /i', '', $name));
    }
}
