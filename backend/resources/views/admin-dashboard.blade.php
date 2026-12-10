@extends('layouts.app')

@section('title', 'Admin dashboard')

@section('content')
<header class="library-header">
    <div class="library-header-main">
        <h1>Dashboard</h1>
    </div>
</header>

<section class="stat-grid">
    <div class="stat-card"><small>Songs</small><strong>{{ $stats['songs'] }}</strong><span>{{ $stats['published'] }} published</span></div>
    <div class="stat-card"><small>Users</small><strong>{{ $stats['users'] }}</strong><span>registered</span></div>
    <div class="stat-card"><small>Total plays</small><strong>{{ number_format($stats['plays']) }}</strong><span>all time</span></div>
    <div class="stat-card"><small>Plays today</small><strong>{{ number_format($stats['today']) }}</strong><span>since midnight</span></div>
</section>

<div id="admin-live" class="dash-grid">
    <section class="queue-card dash-panel">
        <div class="queue-heading"><h2>Playing now <span>{{ count($live) }}</span></h2></div>
        @forelse($live as $row)
            <div class="live-row">
                <span class="lobby-eq" aria-hidden="true"><i></i><i></i><i></i></span>
                <div>
                    <strong>{{ $row['title'] }}</strong>
                    <span>{{ $row['artist'] }} · {{ $row['user'] }}</span>
                </div>
            </div>
        @empty
            <p class="queue-empty">Nobody is playing right now.</p>
        @endforelse
    </section>

    <section class="queue-card dash-panel">
        <div class="queue-heading"><h2>Most played</h2></div>
        @php $max = max(1, (int) $topSongs->max('plays')); @endphp
        @forelse($topSongs as $i => $row)
            <div class="top-row">
                <span class="queue-number">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <div class="top-copy">
                    <strong>{{ $row->title }}</strong>
                    <span>{{ $row->artist }}</span>
                    <i style="width: {{ round($row->plays / $max * 100) }}%"></i>
                </div>
                <b>{{ $row->plays }}</b>
            </div>
        @empty
            <p class="queue-empty">No plays yet.</p>
        @endforelse
    </section>

    <section class="queue-card dash-panel dash-wide">
        <div class="queue-heading"><h2>Recent plays</h2></div>
        @forelse($recent as $row)
            <div class="top-row">
                <div class="top-copy">
                    <strong>{{ $row->title }}</strong>
                    <span>{{ $row->artist }} · {{ $row->user }}</span>
                </div>
                <small>{{ \Carbon\Carbon::parse($row->played_at)->diffForHumans() }}</small>
            </div>
        @empty
            <p class="queue-empty">No plays yet.</p>
        @endforelse
    </section>
</div>
@endsection