<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lobby extends Model
{
    protected $fillable = ['host_id', 'name', 'code', 'now_playing_song_id', 'now_playing_at', 'now_playing_paused'];

    protected $casts = ['now_playing_at' => 'datetime'];

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lobby_members')->withTimestamps();
    }

    public function queueItems(): HasMany
    {
        return $this->hasMany(LobbyQueueItem::class)->orderBy('position');
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->where('users.id', $user->id)->exists();
    }
}