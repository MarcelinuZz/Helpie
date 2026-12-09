<?php

namespace App\Http\Controllers;

use App\Models\Place;
use App\Support\Regions;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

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

        $query = Place::with('photos')->where('status', 'approved')->latest('approved_at')->latest('id');
        if (! empty($filters['province'])) {
            $query->where('province', $filters['province']);

            if (! empty($filters['city'])) {
                $query->where('city', $filters['city']);
            }
        }

        if (isset($filters['q']) && $filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';
            $query->where(function ($query) use ($term) {
                $query->where('name', 'like', $term)
                    ->orWhere('area', 'like', $term)
                    ->orWhere('address', 'like', $term)
                    ->orWhere('needs', 'like', $term);
            });
        }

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
}
