<?php

namespace App\Http\Controllers;

use App\Models\Place;
use App\Models\PlacePhoto;
use App\Support\Regions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use League\Flysystem\UnableToRetrieveMetadata;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PlaceController extends Controller
{
    public function mine(Request $request)
    {
        $user = $request->user();
        $place = $user->place()->with('photos')->first();
        if ($place) {
            $inboxCount = $place->conversations()->inPlaceInboxFor($user)->count();

            return view('places.mine', compact('place', 'inboxCount'));
        }

        $regions = Regions::all();
        $cities = Regions::cities((string) old('province', ''));

        return view('places.create', compact('regions', 'cities'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if ($user->place()->exists()) {
            return redirect()->route('places.mine');
        }

        $province = $request->input('province');
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'category' => ['required', Rule::in(Place::CATEGORIES)],
            'phone' => 'required|string|max:35|regex:/^[+\d\s().-]{7,35}$/',
            'description' => 'required|string|min:20|max:2000',
            'needs' => 'required|string|max:160',
            'province' => ['required', Rule::in(array_column(Regions::all(), 'code'))],
            'city' => ['required', Rule::in(array_column(Regions::cities(is_string($province) ? $province : ''), 'code'))],
            'area' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'photos' => 'required|array|min:1|max:'.Place::MAX_PHOTOS,
            'photos.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
            'accepts_money' => 'nullable|boolean',
            'qr' => 'nullable|required_if:accepts_money,1|image|mimes:jpg,jpeg,png,webp|max:4096',
        ], [
            'latitude.required' => 'Select an address, use your location, or drop a pin on the map.',
            'longitude.required' => 'Pick a location on the map.',
            'photos.max' => 'Choose up to '.Place::MAX_PHOTOS.' place photos.',
            'qr.required_if' => 'Add the payment QR image to enable money donations.',
        ]);
        $data['address'] = $data['address'] ?? $data['area'] ?? Regions::cityName($data['province'], $data['city']);

        $uploaded = [];
        try {
            DB::transaction(function () use ($user, $request, $data, &$uploaded) {
                $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                if ($user->place()->exists()) {
                    throw ValidationException::withMessages(['name' => 'You already registered a place.']);
                }

                $place = new Place;
                $place->fill(collect($data)->except(['photos', 'qr'])->all());
                $place->accepts_money = $request->boolean('accepts_money');
                $user->place()->save($place);

                foreach ($request->file('photos') as $image) {
                    $path = $image->store('places/'.$place->id, 'local');
                    if (! $path) {
                        throw new \RuntimeException('The place photo could not be saved.');
                    }

                    $uploaded[] = $path;
                    $place->photos()->create(['path' => $path]);
                }

                if ($request->hasFile('qr')) {
                    $path = $request->file('qr')->store('payments/'.$place->id, 'local');
                    if (! $path) {
                        throw new \RuntimeException('The QR image could not be saved.');
                    }

                    $uploaded[] = $path;
                    $place->qr = $path;
                    $place->save();
                }
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($uploaded);

            throw $error;
        }

        return redirect()->route('places.mine')->with('status', 'Your place was sent to the Helpie team for review.');
    }

    public function show(Request $request, Place $place)
    {
        abort_unless($place->canBeViewedBy($request->user()), 404);

        $place->load('photos');

        return view($request->boolean('preview') ? 'places.detail' : 'places.show', compact('place'));
    }

    public function photo(Request $request, Place $place, PlacePhoto $photo)
    {
        abort_unless($place->canBeViewedBy($request->user()) && $photo->place_id === $place->id, 404);

        return $this->mediaResponse($photo->path, [
            'Cache-Control' => $place->status === 'approved' ? 'public, max-age=3600' : 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function qr(Place $place)
    {
        abort_unless($place->status === 'approved' && $place->accepts_money && $place->qr, 404);

        return $this->mediaResponse($place->qr, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function mediaResponse(string $path, array $headers): StreamedResponse
    {
        $disk = Storage::disk('local');

        try {
            return $disk->response($path, null, $headers);
        } catch (UnableToRetrieveMetadata $error) {
            $absolutePath = $disk->path($path);
            clearstatcache(true, $absolutePath);
            error_clear_last();

            $stream = @fopen($absolutePath, 'rb');
            $openError = $stream === false ? (error_get_last()['message'] ?? null) : null;
            $readable = false;
            if ($stream !== false) {
                $firstByte = @fread($stream, 1);
                $readable = $firstByte !== false && $firstByte !== '';
                fclose($stream);
            }

            Log::error('Helpie media storage diagnostic', [
                'path' => $absolutePath,
                'disk_root_exists' => is_dir($disk->path('')),
                'parent_directory_exists' => is_dir(dirname($absolutePath)),
                'is_file' => is_file($absolutePath),
                'file_size' => @filesize($absolutePath),
                'stream_opened' => $stream !== false,
                'first_byte_read' => $readable,
                'open_error' => $openError,
            ]);

            throw $error;
        }
    }
}
