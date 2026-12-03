<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SongResource;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminSongController extends Controller
{
    public function index()
    {
        return SongResource::collection(Song::with(['category', 'lyricCues'])->orderBy('title')->paginate(50));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedSong($request);
        $song = DB::transaction(fn () => $this->saveSong(new Song, $data));

        return (new SongResource($song->load(['category', 'lyricCues'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, Song $song): SongResource
    {
        $data = $this->validatedSong($request);
        $song = DB::transaction(fn () => $this->saveSong($song, $data));

        return new SongResource($song->load(['category', 'lyricCues']));
    }

    public function destroy(Song $song): JsonResponse
    {
        $song->delete();

        return response()->json(['message' => 'Song deleted.']);
    }

    private function validatedSong(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:1', 'max:120'],
            'artist' => ['required', 'string', 'min:1', 'max:120'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'language' => ['required', 'string', 'max:40'],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:7200'],
            'media_provider' => ['nullable', Rule::in(['youtube', 'licensed_url'])],
            'media_reference' => ['nullable', 'string', 'max:2048'],
            'license_name' => ['nullable', 'string', 'max:160'],
            'license_url' => ['nullable', 'url:https', 'max:2048'],
            'lyrics_source_url' => ['nullable', 'url:https', 'max:2048'],
            'rights_verified' => ['required', 'boolean'],
            'is_published' => ['required', 'boolean'],
            'lyric_cues' => ['sometimes', 'array', 'max:500'],
            'lyric_cues.*.time_ms' => ['required_with:lyric_cues', 'integer', 'min:0', 'max:7200000'],
            'lyric_cues.*.text' => ['required_with:lyric_cues', 'string', 'min:1', 'max:500'],
        ]);

        if (($data['media_provider'] ?? null) === 'youtube' &&
            ! preg_match('/^[A-Za-z0-9_-]{11}$/', $data['media_reference'] ?? '')) {
            $this->invalid('media_reference', 'Enter a valid 11-character YouTube video ID.');
        }

        if (empty($data['media_provider']) && ! empty($data['media_reference'])) {
            $this->invalid('media_provider', 'Choose a media provider for the media reference.');
        }

        if (($data['media_provider'] ?? null) === 'licensed_url' &&
            ! str_starts_with($data['media_reference'] ?? '', 'https://')) {
            $this->invalid('media_reference', 'Licensed media must use a secure HTTPS URL.');
        }

        if (($data['is_published'] ?? false) &&
            (! ($data['rights_verified'] ?? false) || empty($data['license_name']))) {
            $this->invalid('rights_verified', 'Verify the track and lyrics rights and provide the license before publishing.');
        }

        if (! empty($data['lyric_cues']) &&
            (empty($data['rights_verified']) || empty($data['lyrics_source_url']))) {
            $this->invalid('lyric_cues', 'Synchronized lyrics require verified rights and a source URL.');
        }

        return $data;
    }

    private function saveSong(Song $song, array $data): Song
    {
        $cues = $data['lyric_cues'] ?? null;
        unset($data['lyric_cues']);
        $rightsVerified = (bool) $data['rights_verified'];
        unset($data['rights_verified']);

        $song->fill($data);
        $song->rights_verified_at = $rightsVerified ? now() : null;
        $song->save();

        if ($cues !== null) {
            $song->lyricCues()->delete();
            $song->lyricCues()->createMany(
                collect($cues)->values()->map(fn (array $cue, int $position) => [
                    'time_ms' => $cue['time_ms'],
                    'text' => trim($cue['text']),
                    'position' => $position + 1,
                ])->all()
            );
        }

        return $song->fresh();
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
