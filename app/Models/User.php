<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'email_verified_at'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function place()
    {
        return $this->hasOne(Place::class);
    }

    public function unreadMessages(): Builder
    {
        return Message::unreadIncoming($this->id)
            ->whereHas('conversation', fn (Builder $query) => $query->forUser($this->id));
    }

    public function unreadChatSummary(): array
    {
        $counts = $this->unreadMessages()
            ->selectRaw('conversation_id, COUNT(*) AS total')
            ->withExists(['conversation as in_place_inbox' => fn (Builder $query) => $query->inPlaceInboxFor($this)])
            ->groupBy('conversation_id')
            ->get();
        $total = $counts->sum('total');
        $placeTotal = $counts->where('in_place_inbox', true)->sum('total');

        return [
            'total' => $total,
            'chatTotal' => $total - $placeTotal,
            'placeTotal' => $placeTotal,
            'threads' => $counts->pluck('total', 'conversation_id'),
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? Storage::disk('public')->url($this->avatar) : null;
    }
}
