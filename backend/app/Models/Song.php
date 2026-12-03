<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Song extends Model
{
    protected $fillable = [
        'category_id',
        'title',
        'artist',
        'language',
        'duration_seconds',
        'media_provider',
        'media_reference',
        'license_name',
        'license_url',
        'lyrics_source_url',
        'rights_verified_at',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'rights_verified_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function lyricCues(): HasMany
    {
        return $this->hasMany(LyricCue::class)->orderBy('position');
    }

    public function playlists(): BelongsToMany
    {
        return $this->belongsToMany(Playlist::class)->withPivot('position')->withTimestamps();
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function listeningActivities(): HasMany
    {
        return $this->hasMany(ListeningActivity::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->whereNotNull('rights_verified_at');
    }
}
