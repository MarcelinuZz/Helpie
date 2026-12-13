<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = ['kind', 'visitor_id', 'recipient_id'];

    public function place()
    {
        return $this->belongsTo(Place::class);
    }

    public function visitor()
    {
        return $this->belongsTo(User::class, 'visitor_id');
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where(function (Builder $query) use ($userId) {
            $query->where('visitor_id', $userId)->orWhere('recipient_id', $userId);
        });
    }

    public function scopeFriendsFor(Builder $query, int $userId): Builder
    {
        return $query->forUser($userId)
            ->with('place.photos', 'visitor', 'recipient', 'latestMessage')
            ->latest('updated_at');
    }

    public function scopeInPlaceInboxFor(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereRelation('place', 'user_id', $user->id)
            ->where(function (Builder $query) use ($user) {
                $query->where(fn (Builder $query) => $query->where('kind', 'place')->where('recipient_id', $user->id))
                    ->orWhere(fn (Builder $query) => $query->where('kind', 'review')->where('visitor_id', $user->id));
            });
    }

    public function hasParticipant(int $userId): bool
    {
        return in_array($userId, [$this->visitor_id, $this->recipient_id], true);
    }

    public function peer(int $userId): User
    {
        return $this->visitor_id === $userId ? $this->recipient : $this->visitor;
    }

    public function labelFor(int $userId): string
    {
        if ($this->kind === 'review') {
            return $this->recipient_id === $userId ? $this->place->name : 'Helpie Team';
        }

        return $this->visitor_id === $userId ? $this->place->name : $this->visitor->name;
    }

    public function pictureFor(int $userId): ?string
    {
        if ($this->kind === 'review' && $this->visitor_id === $userId) {
            return asset('media/logo.webp');
        }

        return $this->visitor_id === $userId || $this->kind === 'review'
            ? $this->place->cover_url
            : $this->visitor->avatar_url;
    }
}
