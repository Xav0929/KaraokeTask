<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SongResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $youtubeId = $this->media_provider === 'youtube' ? $this->media_reference : null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'artist' => $this->artist,
            'language' => $this->language,
            'duration_seconds' => $this->duration_seconds,
            'category' => $this->whenLoaded('category', fn () => $this->category?->only(['id', 'name', 'slug'])),
            'playback' => [
                'provider' => $this->media_provider,
                'embed_url' => $youtubeId ? "https://www.youtube-nocookie.com/embed/{$youtubeId}" : null,
                'media_url' => $this->media_provider === 'licensed_url' ? $this->media_reference : null,
            ],
            'license' => [
                'name' => $this->license_name,
                'url' => $this->license_url,
                'lyrics_source_url' => $this->lyrics_source_url,
            ],
            'lyric_cues' => $this->whenLoaded('lyricCues', fn () => $this->lyricCues->map(fn ($cue) => [
                'time_ms' => $cue->time_ms,
                'text' => $cue->text,
            ])->values()),
            'created_at' => $this->created_at,
        ];
    }
}
