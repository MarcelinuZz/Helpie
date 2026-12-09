<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class LocationController extends Controller
{
    private const LOCAL_SUGGESTIONS = [
        ['label' => 'Alam Sutera, South Tangerang, Banten', 'lat' => -6.2266, 'lng' => 106.6501],
        ['label' => 'Gading Serpong, Tangerang, Banten', 'lat' => -6.2386, 'lng' => 106.6286],
        ['label' => 'Kelapa Gading, North Jakarta', 'lat' => -6.1580, 'lng' => 106.9086],
        ['label' => 'West Jakarta, DKI Jakarta', 'lat' => -6.1675, 'lng' => 106.7637],
        ['label' => 'Central Jakarta, DKI Jakarta', 'lat' => -6.1865, 'lng' => 106.8341],
        ['label' => 'Jakarta Barat, DKI Jakarta', 'lat' => -6.1675, 'lng' => 106.7637],
        ['label' => 'Jakarta Pusat, DKI Jakarta', 'lat' => -6.1865, 'lng' => 106.8341],
    ];

    public function search(Request $request)
    {
        $data = $request->validate(['q' => 'required|string|min:3|max:120']);
        $query = Str::lower($data['q']);
        $local = collect(self::LOCAL_SUGGESTIONS)->filter(fn ($option) => Str::contains(Str::lower($option['label']), $query));
        if ($local->isNotEmpty()) {
            return response()->json($local->values());
        }

        $results = $this->lookup('/api/', ['q' => $query, 'countrycode' => 'ID', 'limit' => 6, 'lang' => 'en']);
        if (! $results && config('helpie.public_geocoding_fallback')) {
            $results = $this->searchLocalities($query);
        }

        return response()->json($results);
    }

    public function reverse(Request $request)
    {
        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);
        $results = $this->lookup('/reverse', [
            'lat' => round($data['lat'], 5),
            'lon' => round($data['lng'], 5),
            'limit' => 1,
            'lang' => 'en',
        ]);

        return response()->json($results[0] ?? null);
    }

    private function searchLocalities(string $query): array
    {
        return Cache::remember('localities:'.hash('sha256', $query), now()->addMinutes(15), function () use ($query) {
            try {
                $response = Http::acceptJson()->connectTimeout(2)->timeout(3)
                    ->get('https://geocoding-api.open-meteo.com/v1/search', [
                        'name' => $query,
                        'countryCode' => 'ID',
                        'language' => 'en',
                        'count' => 6,
                    ]);
            } catch (ConnectionException) {
                return [];
            }

            return collect($response->json('results') ?? [])->map(fn ($place) => [
                'label' => collect([$place['name'], $place['admin2'] ?? null, $place['admin1'] ?? null])->filter()->unique()->implode(', '),
                'lat' => $place['latitude'],
                'lng' => $place['longitude'],
            ])->unique('label')->values()->all();
        });
    }

    private function lookup(string $path, array $query): array
    {
        $key = 'geocoding:'.hash('sha256', $path.http_build_query($query));

        return Cache::remember($key, now()->addMinutes(15), function () use ($path, $query) {
            try {
                $response = Http::acceptJson()->connectTimeout(2)->timeout(3)
                    ->get(rtrim(config('helpie.geocoder'), '/').$path, $query);
            } catch (ConnectionException) {
                return [];
            }

            return collect($response->json('features') ?? [])->map(function ($feature) {
                $properties = $feature['properties'];
                $coords = $feature['geometry']['coordinates'];
                $street = trim(($properties['street'] ?? '').' '.($properties['housenumber'] ?? ''));
                $label = collect([
                    $properties['name'] ?? null, $street,
                    $properties['district'] ?? null, $properties['city'] ?? null,
                    $properties['state'] ?? null,
                ])->filter()->unique()->implode(', ');

                return ['label' => $label, 'lat' => $coords[1], 'lng' => $coords[0]];
            })->filter(fn ($result) => $result['label'] !== '')->values()->all();
        });
    }
}
