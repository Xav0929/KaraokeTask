@extends('layouts.app')

@section('title', 'Albums')

@section('content')
<section class="page-heading">
    <div class="eyebrow eyebrow-dark">ADMINISTRATION</div>
    <h1>Albums</h1>
    <p>Collections shown in the "Jump back in" row on the library page.</p>
</section>

<section class="panel admin-song-table">
    <div class="section-title-row">
        <div>
            <div class="eyebrow eyebrow-dark">COLLECTIONS</div>
            <h2>All albums</h2>
        </div>
        <div>
            <span class="result-count">{{ $albums->count() }} total</span>
            <a class="button button-small" href="{{ route('admin.albums.create') }}">+ Add album</a>
        </div>
    </div>

    @forelse($albums as $album)
        <div class="admin-song-row">
            <div style="display:flex;align-items:center;gap:12px;">
                <span class="pl-thumb" style="width:40px;height:40px;" aria-hidden="true">@if($album->cover_url)<img src="{{ $album->cover_url }}" alt="">@else♫@endif</span>
                <div>
                    <strong>{{ $album->name }}</strong>
                    <small>{{ $album->songs_count }} {{ Str::plural('song', $album->songs_count) }}@if($album->description) · {{ Str::limit($album->description, 60) }}@endif</small>
                </div>
            </div>
            <span class="status-tag {{ $album->is_published ? 'status-live' : '' }}">{{ $album->is_published ? 'Published' : 'Draft' }}</span>
            <a class="button button-outline button-small" href="{{ route('admin.albums.edit', $album) }}">Edit</a>
            <form method="post" action="{{ route('admin.albums.destroy', $album) }}" onsubmit="return confirm('Delete this album? The songs stay in the library.')">
                @csrf
                @method('DELETE')
                <button class="button button-outline button-small" type="submit">Delete</button>
            </form>
        </div>
    @empty
        <p class="muted">No albums yet. Click "+ Add album" to create one.</p>
    @endforelse
</section>
@endsection