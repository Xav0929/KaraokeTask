@extends('layouts.app')

@section('title', $song->title)

@section('content')
<a class="back-link" href="{{ route('home') }}">← Back to songs</a>
<section class="player-heading">
    <div>
        <div class="eyebrow eyebrow-dark">{{ $song->category?->name ?? 'KARAOKE' }} · {{ $song->language }}</div>
        <h1>{{ $song->title }}</h1>
        <p>{{ $song->artist }}</p>
    </div>
    @auth
        <form method="post" action="{{ route('songs.queue', $song) }}">@csrf<button class="button button-outline" type="submit">＋ Add to queue</button></form>
    @endauth
</section>
<div data-gp-autoload="{{ $song->id }}" hidden></div>
<section class="player-card">
    <p>This song is playing in the player. Use the bar at the bottom to minimize it and keep browsing.</p>
    <div class="license-note">
        <strong>Rights information</strong>
        <span>{{ $song->license_name }}</span>
        @if($song->license_url)<a href="{{ $song->license_url }}" target="_blank" rel="noopener noreferrer">Track license source</a>@endif
        @if($song->lyrics_source_url)<a href="{{ $song->lyrics_source_url }}" target="_blank" rel="noopener noreferrer">Lyrics source</a>@endif
    </div>
</section>
@endsection