<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LyricCue extends Model
{
    protected $fillable = ['song_id', 'time_ms', 'text', 'position'];

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }
}
