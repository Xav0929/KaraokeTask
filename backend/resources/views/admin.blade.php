@extends('layouts.app')

@section('title', 'Admin dashboard')

@section('content')
<section class="page-heading">
    <div class="eyebrow eyebrow-dark">ADMINISTRATION</div>
    <h1>Library control room</h1>
    <p>Manage the searchable catalog and user accounts. Only publish content after verifying its rights.</p>
</section>

<div class="admin-columns">
    <section class="panel">
        <div class="eyebrow eyebrow-dark">CATALOG</div>
        <h2>{{ $editSong ? 'Edit song' : 'Add a song' }}</h2>
        <form class="stack-form" method="post" action="{{ $editSong ? route('admin.songs.update', $editSong) : route('admin.songs.store') }}">
            @csrf
            @if($editSong) @method('PUT') @endif
            <label>Song title<input name="title" value="{{ old('title', $editSong?->title) }}" maxlength="120" required></label>
            <label>Artist<input name="artist" value="{{ old('artist', $editSong?->artist) }}" maxlength="120" required></label>
            <div class="form-pair">
                <label>Category<select name="category_id"><option value="">Uncategorized</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $editSong?->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                <label>Language<input name="language" value="{{ old('language', $editSong?->language ?? 'English') }}" maxlength="40" required></label>
            </div>
            <label>Duration (seconds)<input name="duration_seconds" type="number" min="1" max="7200" value="{{ old('duration_seconds', $editSong?->duration_seconds) }}"></label>
            <label>Playback source
                <select name="media_provider">
                    <option value="">Not added</option>
                    <option value="youtube" @selected(old('media_provider', $editSong?->media_provider) === 'youtube')>Official YouTube embed</option>
                    <option value="licensed_url" @selected(old('media_provider', $editSong?->media_provider) === 'licensed_url')>Licensed HTTPS media URL</option>
                </select>
            </label>
            <label>YouTube link, video ID, or licensed HTTPS URL<input name="media_reference" placeholder="Paste the YouTube link or only the video ID" value="{{ old('media_reference', $editSong?->media_reference) }}" maxlength="2048"></label>
            <label>License / rights basis<input name="license_name" value="{{ old('license_name', $editSong?->license_name) }}" maxlength="160" placeholder="Leave empty for YouTube: filled in automatically"><span class="field-help">For a YouTube video, the channel credit is added for you.</span></label>
            <label>License source URL<input name="license_url" type="url" value="{{ old('license_url', $editSong?->license_url) }}" placeholder="Leave empty for YouTube: the video link is added"></label>
            <label>Lyrics source URL<input name="lyrics_source_url" type="url" value="{{ old('lyrics_source_url', $editSong?->lyrics_source_url) }}" placeholder="https://..."></label>
            <label>Synchronized lyric cues<textarea name="lyrics" rows="8" placeholder="[00:05.250] First lyric cue&#10;[00:09.000] Next cue">{{ old('lyrics', $editLyrics) }}</textarea><span class="field-help">One cue per line: [mm:ss.mmm] lyric text. Only add lyrics you have rights to use.</span></label>
            <label class="check-line"><input name="rights_verified" type="checkbox" value="1" @checked(old('rights_verified', $editSong?->rights_verified_at ? 1 : 0))> I verified the rights for the track and lyrics</label>
            <label class="check-line"><input name="is_published" type="checkbox" value="1" @checked(old('is_published', $editSong?->is_published ? 1 : 0))> Publish in the shared web/mobile library</label>
            <div class="form-actions"><button class="button" type="submit">{{ $editSong ? 'Save song' : 'Add song' }}</button>@if($editSong)<a class="button button-outline" href="{{ route('admin.index') }}">Cancel</a>@endif</div>
        </form>
        <div class="content-warning">YouTube videos are played only through the official embedded player. Audio is never extracted or downloaded.</div>
    </section>

    <div class="admin-side">
        <section class="panel">
            <div class="eyebrow eyebrow-dark">SONG CATEGORIES</div>
            <h2>Categories</h2>
            <form class="inline-form" method="post" action="{{ route('admin.categories.store') }}">
                @csrf
                <label class="sr-only" for="category-name">Category name</label>
                <input id="category-name" name="name" maxlength="60" placeholder="New category" required>
                <button class="button button-small" type="submit">Add</button>
            </form>
            <div class="category-admin-list">
                @foreach($categories as $category)
                    <span>{{ $category->name }}<form method="post" action="{{ route('admin.categories.destroy', $category) }}">@csrf @method('DELETE')<button class="icon-action" aria-label="Delete {{ $category->name }}">×</button></form></span>
                @endforeach
            </div>
        </section>
        <section class="panel">
            <div class="eyebrow eyebrow-dark">REGISTERED USERS</div>
            <h2>Account oversight</h2>
            <div class="admin-list">
                @foreach($users as $user)
                    <div class="admin-user-row">
                        <div><strong>{{ $user->name }}</strong><small>{{ $user->email }} · {{ $user->role }}</small></div>
                        @if(!$user->is(auth()->user()))
                            <form method="post" action="{{ route('admin.users.status', $user) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}"><button class="button button-outline button-small" type="submit">{{ $user->is_active ? 'Suspend' : 'Activate' }}</button></form>
                        @else
                            <span class="status-tag">You</span>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="pagination">{{ $users->links() }}</div>
        </section>
    </div>
</div>

<section class="panel admin-song-table">
    <div class="section-title-row"><div><div class="eyebrow eyebrow-dark">CATALOG MANAGEMENT</div><h2>Song library</h2></div><span class="result-count">{{ $songs->total() }} total</span></div>
    @forelse($songs as $song)
        <div class="admin-song-row">
            <div><strong>{{ $song->title }}</strong><small>{{ $song->artist }} · {{ $song->category?->name ?? 'Uncategorized' }}</small></div>
            <span class="status-tag {{ $song->is_published && $song->rights_verified_at ? 'status-live' : '' }}">{{ $song->is_published && $song->rights_verified_at ? 'Published' : 'Draft' }}</span>
            <a class="button button-outline button-small" href="{{ route('admin.index', ['edit' => $song->id]) }}">Edit</a>
            <form method="post" action="{{ route('admin.songs.destroy', $song) }}" onsubmit="return confirm('Remove this song and its cues?')">@csrf @method('DELETE')<button class="button button-outline button-small" type="submit">Delete</button></form>
        </div>
    @empty
        <p class="muted">No songs yet. Add verified content to start the library.</p>
    @endforelse
    <div class="pagination">{{ $songs->links() }}</div>
</section>
@endsection
