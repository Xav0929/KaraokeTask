@extends('layouts.app')

@section('title', 'Song queue')

@section('content')
<section class="page-heading">
    <div class="eyebrow eyebrow-dark">UP NEXT</div>
    <h1>Your song queue</h1>
    <p>Saved to your account and shared with the mobile app.</p>
</section>
<div class="queue-page">
    @forelse($items as $item)
        <article class="song-card">
            <span class="queue-position">{{ str_pad((string) $item->position, 2, '0', STR_PAD_LEFT) }}</span>
            <div class="song-main"><a class="song-name" href="{{ route('songs.show', $item->song) }}">{{ $item->song->title }}</a><span class="song-artist">{{ $item->song->artist }}</span></div>
            <form method="post" action="{{ route('queue.remove', $item) }}">@csrf @method('DELETE')<button class="button button-outline" type="submit">Remove</button></form>
        </article>
    @empty
        <div class="empty-state"><div class="empty-note">Your queue is clear.</div><a class="text-link" href="{{ route('home') }}">Browse songs →</a></div>
    @endforelse
</div>
@endsection
