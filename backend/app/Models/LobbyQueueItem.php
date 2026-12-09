<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LobbyQueueItem extends Model
{
    protected $fillable = ['lobby_id', 'song_id', 'added_by', 'position'];

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}