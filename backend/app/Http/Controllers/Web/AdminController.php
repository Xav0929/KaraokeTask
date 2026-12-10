<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Song;
use App\Models\User;
use App\Services\YoutubeInfo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $editSong = $request->filled('edit') ? Song::with('lyricCues')->findOrFail($request->integer('edit')) : null;

        return view('admin', [
            'songs' => Song::with('category')->orderBy('title')->paginate(30),
            'categories' => Category::orderBy('name')->get(),
            'users' => User::orderBy('name')->paginate(30, ['*'], 'users_page'),
            'editSong' => $editSong,
            'editLyrics' => $editSong?->lyricCues->map(fn ($cue) => sprintf(
                '[%02d:%02d.%03d] %s',
                intdiv($cue->time_ms, 60000),
                intdiv($cue->time_ms % 60000, 1000),
                $cue->time_ms % 1000,
                $cue->text,
            ))->implode("\n") ?? '',
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $request->merge(['slug' => Str::slug((string) $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:60', 'unique:categories,name'],
            'slug' => ['required', 'string', 'max:70', 'unique:categories,slug'],
        ]);
        Category::create(['name' => trim($data['name']), 'slug' => $data['slug']]);

        return redirect()->route('admin.index')->with('status', 'Category created.');
    }

    public function deleteCategory(Category $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('admin.index')->with('status', 'Category deleted.');
    }

    public function storeSong(Request $request): RedirectResponse
    {
        $song = DB::transaction(fn () => $this->saveSong(new Song, $this->validatedSong($request)));

        return redirect()->route('admin.index')->with('status', "\"{$song->title}\" added.");
    }

    public function updateSong(Request $request, Song $song): RedirectResponse
    {
        $song = DB::transaction(fn () => $this->saveSong($song, $this->validatedSong($request)));

        return redirect()->route('admin.index')->with('status', "\"{$song->title}\" updated.");
    }

    public function deleteSong(Song $song): RedirectResponse
    {
        $song->delete();

        return redirect()->route('admin.index')->with('status', 'Song removed from the catalog.');
    }

    public function updateUserStatus(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages(['user' => 'You cannot suspend your own account.']);
        }

        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $user->update(['is_active' => $data['is_active']]);
        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return back()->with('status', 'Account status updated.');
    }

    private function validatedSong(Request $request): array
    {
        $request->merge([
            'rights_verified' => $request->boolean('rights_verified'),
            'is_published' => $request->boolean('is_published'),
        ]);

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
            'lyrics' => ['nullable', 'string', 'max:60000'],
        ]);

        if (($data['media_provider'] ?? null) === 'youtube' &&
            ! preg_match('/^[A-Za-z0-9_-]{11}$/', $data['media_reference'] ?? '')) {
            throw ValidationException::withMessages(['media_reference' => 'Enter a valid 11-character YouTube video ID.']);
        }
        if (($data['media_provider'] ?? null) === 'licensed_url' &&
            ! str_starts_with($data['media_reference'] ?? '', 'https://')) {
            throw ValidationException::withMessages(['media_reference' => 'Licensed media must use a secure HTTPS URL.']);
        }
        // YouTube songs: fill the credit and link automatically, and refuse videos that can't be embedded.
        if (($data['media_provider'] ?? null) === 'youtube') {
            $info = YoutubeInfo::lookup($data['media_reference']);

            if ($info['status'] === 'blocked') {
                throw ValidationException::withMessages(['media_reference' => 'YouTube says this video is private, removed, or not allowed to be embedded. Please pick another video.']);
            }
            if (empty($data['license_name'])) {
                $data['license_name'] = $info['status'] === 'ok'
                    ? Str::limit(YoutubeInfo::credit($info['channel']), 160, '')
                    : 'Karaoke track on YouTube (official embed). Lyrics not stored.';
            }
            if (empty($data['license_url'])) {
                $data['license_url'] = YoutubeInfo::link($data['media_reference']);
            }
        }

        if (($data['is_published'] ?? false) &&
            (! $data['rights_verified'] || empty($data['license_name']))) {
            throw ValidationException::withMessages(['rights_verified' => 'Verify the rights and provide a license before publishing.']);
        }

        $data['lyric_cues'] = $this->parseLyrics($data['lyrics'] ?? '');
        if ($data['lyric_cues'] && (empty($data['rights_verified']) || empty($data['lyrics_source_url']))) {
            throw ValidationException::withMessages(['lyrics' => 'Synchronized lyrics require verified rights and a source URL.']);
        }
        unset($data['lyrics']);

        return $data;
    }

    private function parseLyrics(string $lyrics): array
    {
        $cues = [];
        foreach (preg_split('/\r?\n/', $lyrics) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (! preg_match('/^\[(\d{2}):(\d{2})(?:\.(\d{1,3}))?\]\s*(.{1,500})$/u', $line, $matches)) {
                throw ValidationException::withMessages(['lyrics' => 'Use one cue per line, for example [00:05.250] lyric text.']);
            }

            $milliseconds = (int) str_pad($matches[3] ?? '', 3, '0', STR_PAD_RIGHT);
            $cues[] = [
                'time_ms' => ((int) $matches[1] * 60 + (int) $matches[2]) * 1000 + $milliseconds,
                'text' => trim($matches[4]),
            ];
        }

        return $cues;
    }

    private function saveSong(Song $song, array $data): Song
    {
        $cues = $data['lyric_cues'];
        $rightsVerified = (bool) $data['rights_verified'];
        unset($data['lyric_cues'], $data['rights_verified']);

        $song->fill($data);
        $song->rights_verified_at = $rightsVerified ? now() : null;
        $song->save();
        $song->lyricCues()->delete();
        $song->lyricCues()->createMany(
            collect($cues)->values()->map(fn (array $cue, int $position) => [
                ...$cue,
                'position' => $position + 1,
            ])->all()
        );

        return $song;
    }
}
