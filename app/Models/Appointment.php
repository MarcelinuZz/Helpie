<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = ['user_id', 'title', 'location', 'notes', 'starts_at'];

    protected $casts = ['starts_at' => 'datetime'];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }
}
