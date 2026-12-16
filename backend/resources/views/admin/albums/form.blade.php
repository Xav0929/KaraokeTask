@extends('layouts.app')

@php $editing = $album !== null; @endphp

@section('title', $editing ? 'Edit album' : 'Add album')

@section('content')
<section class="page-heading">
    <div class="eyebrow eyebrow-dark">ADMINISTRATION</div>
    <h1>{{ $editing ? 'Edit album' : 'Add album' }}</h1>
    <p>Pick the songs that belong in this album.</p>
</section>

<section class="panel">
    <form class="stack-form" method="post" action="{{ $editing ? route('admin.albums.update', $album) : route('admin.albums.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif

        <label>Album name<input name="name" value="{{ old('name', $album?->name) }}" maxlength="80" required></label>
        <label>Description<input name="description" value="{{ old('description', $album?->description) }}" maxlength="300" placeholder="Optional"></label>
        <label>Cover image link<input name="cover_url" type="url" value="{{ old('cover_url', $album?->cover_url) }}" placeholder="https://... (optional)"></label>
        <label>Order (lower shows first)<input name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', $album?->sort_order ?? 0) }}"></label>

        <div>
            <strong>Songs</strong>
            <div style="max-height:280px;overflow-y:auto;margin-top:8px;padding-right:6px;">
                @php $picked = old('song_ids', $selected); @endphp
                @foreach($songs as $song)
                    <label class="check-line">
                        <input type="checkbox" name="song_ids[]" value="{{ $song->id }}" @checked(in_array($song->id, $picked))>
                        {{ $song->title }} <small>· {{ $song->artist }}</small>
                    </label>
                @endforeach
            </div>
        </div>

        <label class="check-line">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $album?->is_published ?? true))>
            Show this album on the library page
        </label>

        <div class="form-actions">
            <button class="button" type="submit">{{ $editing ? 'Save album' : 'Create album' }}</button>
            <a class="button button-outline" href="{{ route('admin.albums.index') }}">Cancel</a>
        </div>
    </form>
</section>
@endsection