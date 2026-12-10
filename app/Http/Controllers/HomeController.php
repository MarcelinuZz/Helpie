<?php

namespace App\Http\Controllers;

use App\Models\Place;
use App\Support\Regions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'province' => 'nullable|string|max:5',
            'city' => 'nullable|string|max:10',
            'q' => 'nullable|string|max:100',
            'sort' => 'nullable|in:newest,nearest',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $query = Place::with('photos')->where('status', 'approved');
        if (! empty($filters['province'])) {
            $query->where('province', $filters['province']);

            if (! empty($filters['city'])) {
                $query->where('city', $filters['city']);
            }
        }

        if (isset($filters['q']) && $filters['q'] !== '') {
            $this->searchPlaces($query, $filters['q']);
        }
        $query->latest('approved_at')->latest('id');

        $nearest = ($filters['sort'] ?? null) === 'nearest' && isset($filters['lat'], $filters['lng']);
        if ($nearest) {
            $byDistance = $query->get()->each(function (Place $place) use ($filters) {
                $place->distance = $place->distanceFrom($filters['lat'], $filters['lng']);
            })->sortBy('distance')->values();
            $page = LengthAwarePaginator::resolveCurrentPage();
            $places = new LengthAwarePaginator($byDistance->forPage($page, 9), $byDistance->count(), 9, $page, [
                'path' => $request->url(),
            ]);
        } else {
            $places = $query->paginate(9);
        }

        $places->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('home.results', compact('places'))->render(),
                'total' => $places->total(),
            ]);
        }

        $regions = Regions::all();
        $cities = Regions::cities($filters['province'] ?? '');

        return view('home', compact('places', 'regions', 'cities', 'filters', 'nearest'));
    }

    private function searchPlaces(Builder $query, string $search): void
    {
        $words = Str::of($search)->lower()->matchAll('/[\p{L}\p{N}]+/u')->unique()->values();
        if ($words->isEmpty()) {
            $query->whereRaw('1 = 0');

            return;
        }

        $singleLetter = $words->count() === 1 && Str::length($words->first()) === 1;
        foreach ($words as $word) {
            $query->where(function (Builder $matches) use ($word, $singleLetter) {
                foreach (['name', 'area', 'address', 'needs'] as $column) {
                    $field = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER($column), '-', ' '), '/', ' '), ',', ' '), '.', ' '), '(', ' ')";
                    $matches->orWhereRaw("$field LIKE ?", [$singleLetter ? '%'.$word.'%' : $word.'%']);
                    if (! $singleLetter) {
                        $matches->orWhereRaw("$field LIKE ?", ['% '.$word.'%']);
                    }
                }
            });
        }

        $query->orderByRaw('CASE WHEN LOWER(name) LIKE ? THEN 0 ELSE 1 END', ['%'.$words->implode('%').'%']);
    }
}
