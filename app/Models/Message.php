<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = ['user_id', 'body'];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function scopeUnreadIncoming(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', '!=', $userId)->whereNull('read_at');
    }

    public function payload(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'body' => $this->body,
            'time' => $this->created_at->format('g:i A'),
        ];
    }
}
