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

    public function find(Request $request)
    {
        $data = $request->validate(['q' => 'required|string|min:3|max:255']);
        $input = preg_replace('/\b(?:rt|rw)[\s.\/\\\\:-]*\d+[a-z]?\b/iu', '', $data['q']);
        $parts = collect(preg_split('/[,;]+/u', $input))
            ->map(fn ($part) => preg_replace('/^(?:kel|kec|kota|kab)\.?\s+/iu', '', trim($part, " \t\n\r/\\")))
            ->filter()->values();
        $line = preg_replace('/^jln?(?:\.\s*|\s+)/iu', 'Jalan ', $parts->shift() ?? '');
        if (Str::length($line) < 3) {
            return response()->json(['result' => null]);
        }

        if ($parts->isEmpty()) {
            $local = collect(self::LOCAL_SUGGESTIONS)->first(fn ($option) => strcasecmp(Str::before($option['label'], ','), $line) === 0);
            if ($local) {
                return $this->pinResult($local, 'area');
            }
        }

        $numberPattern = '/\bno(?:mor)?\.?\s*(\d+[a-z]?(?:[-\/]\d+[a-z]?)?)\b/iu';
        preg_match($numberPattern, $line, $number);
        $road = isset($number[1]) ? trim(Str::before($line, $number[0])) : $line;
        $context = $parts->take(2)->all();
        $term = implode(', ', [preg_replace($numberPattern, '$1', $line), ...$context]);
        $matches = $this->findMatches($term);
        $roadName = $this->streetName($road);

        foreach ($matches as $match) {
            $matchNumber = preg_replace('/^no\.?\s*/iu', '', $match['house_number']);
            if ($matchNumber === '' || $match['street'] === '') {
                continue;
            }
            $matchesAddress = isset($number[1])
                ? $this->streetName($match['street']) === $roadName && strcasecmp($matchNumber, $number[1]) === 0
                : $this->streetName($match['street'].' '.$matchNumber) === $roadName;
            if ($matchesAddress) {
                return $this->pinResult($match, 'address');
            }
        }

        $isStreet = fn ($match) => $match['type'] === 'street' && $this->streetName($match['name']) === $roadName;
        $street = collect($matches)->first($isStreet);
        if (! $street && isset($number[1])) {
            $street = collect($this->findMatches(implode(', ', [$road, ...$context])))->first($isStreet);
        }
        if ($street) {
            return $this->pinResult($street, 'street');
        }

        if (! isset($number[1]) && ! Str::startsWith(Str::lower($road), 'jalan ')) {
            foreach ($matches as $match) {
                if ($this->streetName($match['name']) === $roadName) {
                    return $this->pinResult($match, $match['type'] === 'house' ? 'address' : 'area');
                }
            }
        }

        if ($parts->isNotEmpty()) {
            $areaName = $this->streetName($parts->first());
            foreach ($this->findMatches(implode(', ', $context)) as $match) {
                if (in_array($match['type'], ['locality', 'district', 'city', 'county'], true)
                    && $this->streetName($match['name']) === $areaName) {
                    return $this->pinResult($match, 'area');
                }
            }
        }

        return response()->json(['result' => null]);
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

    private function findMatches(string $term): array
    {
        $matches = $this->lookup('/api/', ['q' => $term, 'countrycode' => 'ID', 'limit' => 6, 'lang' => 'en']);
        abort_if($matches === null, 503, 'Address search is unavailable.');

        return $matches;
    }

    private function streetName(string $name): string
    {
        $normalized = Str::lower(Str::ascii($name));

        return Str::slug(preg_replace('/^(?:jalan|jl|jln)\b\.?\s*/', '', $normalized), ' ');
    }

    private function pinResult(array $match, string $precision)
    {
        return response()->json(['result' => [
            'label' => $match['label'],
            'lat' => $match['lat'],
            'lng' => $match['lng'],
            'precision' => $precision,
        ]]);
    }

    private function lookup(string $path, array $query): ?array
    {
        $key = 'geocoding:v2:'.hash('sha256', $path.http_build_query($query));

        return Cache::remember($key, now()->addMinutes(15), function () use ($path, $query) {
            try {
                $response = Http::acceptJson()->connectTimeout(3)->timeout(5)
                    ->get(rtrim(config('helpie.geocoder'), '/').$path, $query);
            } catch (ConnectionException) {
                return null;
            }
            if (! $response->successful() || ! is_array($response->json('features'))) {
                return null;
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

                return [
                    'label' => $label,
                    'lat' => $coords[1],
                    'lng' => $coords[0],
                    'name' => $properties['name'] ?? '',
                    'street' => $properties['street'] ?? '',
                    'house_number' => (string) ($properties['housenumber'] ?? ''),
                    'type' => $properties['type'] ?? '',
                ];
            })->filter(fn ($result) => $result['label'] !== '')->values()->all();
        });
    }
}
