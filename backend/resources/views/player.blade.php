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
<div class="player-layout">
    <section class="player-card">
        @if($song->media_provider === 'youtube' && $song->media_reference)
            <div class="video-frame"><div id="youtube-player"></div></div>
        @elseif($song->media_provider === 'licensed_url' && $song->media_reference)
            <audio id="licensed-audio" class="licensed-audio" controls preload="metadata" src="{{ $song->media_reference }}">Your browser does not support audio playback.</audio>
        @else
            <div class="media-unavailable">Playback reference is not available for this track yet.</div>
        @endif
        <div class="license-note">
            <strong>Rights information</strong>
            <span>{{ $song->license_name }}</span>
            @if($song->license_url)<a href="{{ $song->license_url }}" target="_blank" rel="noopener noreferrer">Track license source</a>@endif
            @if($song->lyrics_source_url)<a href="{{ $song->lyrics_source_url }}" target="_blank" rel="noopener noreferrer">Lyrics source</a>@endif
        </div>
    </section>
    <section class="lyrics-card" aria-labelledby="lyrics-title">
        <div class="eyebrow eyebrow-dark">SING ALONG · SYNCHRONIZED CUES</div>
        <h2 id="lyrics-title">Lyrics</h2>
        @if($song->lyricCues->isNotEmpty())
            <div class="lyric-list" id="lyric-list" aria-live="polite">
                @foreach($song->lyricCues as $index => $cue)
                    <p data-time-ms="{{ $cue->time_ms }}" data-cue-index="{{ $index }}">{{ $cue->text }}</p>
                @endforeach
            </div>
        @else
            <div class="empty-note">No lyric cues have been added to this track.</div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const cues = Array.from(document.querySelectorAll('[data-cue-index]'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    let activeCue = -1;
    let activitySent = false;
    let timer = null;
    const activityUrl = @json(route('songs.play', $song));

    function syncLyrics(timeSeconds) {
        const timeMs = timeSeconds * 1000;
        let nextCue = -1;
        cues.forEach((cue, index) => {
            if (Number(cue.dataset.timeMs) <= timeMs) nextCue = index;
        });
        if (nextCue === activeCue) return;
        activeCue = nextCue;
        cues.forEach((cue, index) => {
            cue.classList.toggle('lyric-active', index === activeCue);
            if (index === activeCue) cue.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        });
    }

    function recordPlayback() {
        if (activitySent || !csrf) return;
        activitySent = true;
        fetch(activityUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
        }).catch(() => { activitySent = false; });
    }

    const audio = document.getElementById('licensed-audio');
    if (audio) {
        audio.addEventListener('timeupdate', () => syncLyrics(audio.currentTime));
        audio.addEventListener('play', recordPlayback);
    }

    const playerHost = document.getElementById('youtube-player');
    if (playerHost) {
        const script = document.createElement('script');
        script.src = 'https://www.youtube.com/iframe_api';
        document.head.appendChild(script);
        window.onYouTubeIframeAPIReady = () => {
            const player = new YT.Player('youtube-player', {
                videoId: @json($song->media_reference),
                playerVars: { playsinline: 1, rel: 0 },
                events: {
                    onStateChange: event => {
                        if (event.data === YT.PlayerState.PLAYING) {
                            recordPlayback();
                            if (timer) clearInterval(timer);
                            timer = setInterval(() => syncLyrics(player.getCurrentTime()), 300);
                        } else if (timer) {
                            clearInterval(timer);
                            timer = null;
                        }
                    }
                }
            });
        };
        window.addEventListener('beforeunload', () => timer && clearInterval(timer));
    }
})();
</script>
@endpush
