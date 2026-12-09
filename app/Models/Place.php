<?php

namespace App\Models;

use App\Support\Regions;
use Illuminate\Database\Eloquent\Model;

class Place extends Model
{
    public const CATEGORIES = ['Children’s home', 'Community pantry', 'Learning center', 'School', 'Individual', 'Other'];

    public const MAX_PHOTOS = 5;

    protected $fillable = [
        'name', 'category', 'phone', 'description', 'needs', 'province', 'city',
        'area', 'address', 'latitude', 'longitude', 'accepts_money',
    ];

    protected $casts = [
        'accepts_money' => 'boolean',
        'demo' => 'boolean',
        'approved_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function photos()
    {
        return $this->hasMany(PlacePhoto::class)->orderBy('id');
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    public function startConversation(User $visitor): Conversation
    {
        return $this->conversations()->firstOrCreate([
            'visitor_id' => $visitor->id,
            'recipient_id' => $this->user_id,
            'kind' => 'place',
        ]);
    }

    public function getCityNameAttribute(): string
    {
        return Regions::cityName($this->province, $this->city);
    }

    public function getLocationLabelAttribute(): string
    {
        return collect([$this->area, $this->city_name])->filter()->unique()->implode(', ');
    }

    public function getCoverUrlAttribute(): string
    {
        $photo = $this->photos->first();

        return $photo ? route('places.photo', [$this, $photo]) : asset('media/hero.webp');
    }

    public function canBeViewedBy(?User $user): bool
    {
        return $this->status === 'approved' || ($user && ($user->id === $this->user_id || $user->isAdmin()));
    }

    public function distanceFrom(float $latitude, float $longitude): float
    {
        $lat = deg2rad($latitude);
        $placeLat = deg2rad((float) $this->latitude);
        $delta = deg2rad((float) $this->longitude - $longitude);
        $distance = sin(($placeLat - $lat) / 2) ** 2 + cos($lat) * cos($placeLat) * sin($delta / 2) ** 2;

        return 6371 * 2 * asin(sqrt(min(1, $distance)));
    }
}
