@extends('layouts.app')

@php
    $pageTitle = match ($view) {
        'popular' => 'Popular',
        'recently-added' => 'Recently added',
        'favorites' => 'Favorites',
        'recent' => 'Recently played',
        'playlist' => $playlist?->name ?? 'Playlists',
        'album' => $album?->name ?? 'Album',
        default => 'Song library',
    };
    $hasFilters = $search !== '' || (bool) $selectedCategory;
    $myLobby = auth()->check()
        ? \App\Models\Lobby::whereHas('members', fn ($q) => $q->where('users.id', auth()->id()))->first()
        : null;
    $featuredSong = null;
    $activeCategoryName = $selectedCategory
        ? $categories->firstWhere('slug', $selectedCategory)?->name
        : null;
@endphp

@section('title', $pageTitle)

@section('content')
<header class="library-header">
    <div class="library-header-main">
        <h1>{{ $pageTitle }}</h1>
        <span class="result-count">{{ number_format($songs->total()) }} {{ Str::plural('song', $songs->total()) }}</span>
        @if($view === 'playlist' && $playlist)
            <details class="playlist-actions">
                <summary class="icon-button" aria-label="Playlist options" title="Playlist options">☰</summary>
                <div class="playlist-actions-list">
                    <button type="button" onclick="this.closest('details').removeAttribute('open'); document.getElementById('playlist-edit-modal').showModal()">Edit name, details &amp; cover</button>
                    <form method="post" action="{{ route('playlists.destroy', $playlist) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Delete the playlist "'.$playlist->name.'"? The songs themselves stay in the library.') }})">
                        @csrf
                        @method('DELETE')
                        <button class="danger" type="submit">Delete playlist</button>
                    </form>
                </div>
            </details>

            <dialog class="queue-modal" id="playlist-edit-modal" onclick="if(event.target===this)this.close()">
                <div class="queue-modal-body">
                    <div class="queue-modal-head">
                        <h2>Edit playlist</h2>
                        <button type="button" class="icon-button" aria-label="Close" onclick="this.closest('dialog').close()">✕</button>
                    </div>
                    <form class="playlist-edit-form" method="post" action="{{ route('playlists.details', $playlist) }}" enctype="multipart/form-data" data-no-reopen>
                        <div class="pl-edit-head">
                            <div class="pl-edit-cover">@if($playlist->cover_path)<img src="{{ asset('storage/'.$playlist->cover_path) }}?v={{ $playlist->updated_at?->timestamp }}" alt="">@else<span aria-hidden="true">♫</span>@endif</div>
                            <div>
                                <strong>{{ $playlist->name }}</strong>
                                <small>{{ $playlist->songs->count() }} {{ Str::plural('song', $playlist->songs->count()) }}</small>
                            </div>
                        </div>
                        @csrf
                        <label>Name
                            <input name="name" value="{{ old('name', $playlist->name) }}" maxlength="80" required>
                        </label>
                        <label>Details
                            <textarea name="description" rows="3" maxlength="300" placeholder="What is this playlist for?">{{ old('description', $playlist->description) }}</textarea>
                        </label>
                        <label>Cover art (JPG, PNG or WEBP, max 2 MB)
                            <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
                        </label>
                        @if($playlist->cover_path)
                            <label class="check"><input type="checkbox" name="remove_cover" value="1"> Remove current cover</label>
                        @endif
                        <button class="button" type="submit">Save changes</button>
                    </form>
                </div>
            </dialog>
        @endif
    </div>
    @if($hasFilters)
        <div class="active-filters">
            @if($search !== '')
                <span class="filter-pill">Search: “{{ $search }}”</span>
            @endif
            @if($activeCategoryName)
                <span class="filter-pill">Category: {{ $activeCategoryName }}</span>
            @endif
            <a class="filter-clear" href="{{ route('home', array_filter(['view' => $view, 'playlist' => $playlist?->id])) }}">Clear filters</a>
        </div>
    @endif
</header>



@if($view === 'playlist' && $playlist)
    <section class="playlist-hero">
        <div class="playlist-cover">
            @if($playlist->cover_path)
                <img src="{{ asset('storage/'.$playlist->cover_path) }}" alt="Cover art for {{ $playlist->name }}">
            @else
                <span aria-hidden="true">♫</span>
            @endif
        </div>
        <div>
            @if($playlist->description)<p>{{ $playlist->description }}</p>@endif
        </div>
    </section>
@endif

<nav class="category-row" aria-label="Filter by category">
    <a class="category-chip {{ ! $selectedCategory ? 'category-selected' : '' }}" href="{{ route('home', array_filter(['view' => $view, 'playlist' => $playlist?->id, 'q' => $search])) }}">All</a>
    @foreach($categories as $category)
        <a class="category-chip {{ $selectedCategory === $category->slug ? 'category-selected' : '' }}" href="{{ route('home', array_filter(['view' => $view, 'playlist' => $playlist?->id, 'category' => $category->slug, 'q' => $search])) }}">{{ $category->name }}</a>
    @endforeach
</nav>

@if($featuredSong)
    <section class="featured-song" aria-label="Featured song">
        <a class="featured-song-art album-crimson" href="{{ route('songs.show', $featuredSong) }}" aria-label="Play {{ $featuredSong->title }}">
            <span class="album-glyph" aria-hidden="true">♫</span>
            <span class="album-play" aria-hidden="true">▶</span>
        </a>
        <div class="featured-song-info">
            <span class="featured-label">Featured</span>
            <h2><a href="{{ route('songs.show', $featuredSong) }}">{{ $featuredSong->title }}</a></h2>
            <p>
                {{ $featuredSong->artist }}
                @if($featuredSong->category)
                    · {{ $featuredSong->category->name }}
                @endif
                @if($featuredSong->duration_seconds)
                    · {{ gmdate('i:s', $featuredSong->duration_seconds) }}
                @endif
            </p>
        </div>
        <div class="featured-song-actions">
            <a class="button" href="{{ route('songs.show', $featuredSong) }}">Play</a>
            @auth
                <form method="post" action="{{ route('songs.queue', $featuredSong) }}">
                    @csrf
                    <button class="button button-outline" type="submit">+ Queue</button>
                </form>
            @endauth
        </div>
    </section>
@endif

@foreach([] as $shelf)
    @php $covers = ['album-peach', 'album-crimson', 'album-amber', 'album-blue', 'album-rose', 'album-green', 'album-coral', 'album-gold']; @endphp
    <section class="shelf" aria-label="{{ $shelf['title'] }}">
        <div class="shelf-head">
            <h2>{{ $shelf['title'] }}</h2>
            <div class="shelf-nav">
                @if(auth()->user()?->role === 'admin')
                    <button type="button" class="shelf-add-head" onclick="document.getElementById('album-dialog-new').showModal()">+ Add album</button>
                @endif
                <button type="button" data-shelf-dir="-1" aria-label="Scroll left">‹</button>
                <button type="button" data-shelf-dir="1" aria-label="Scroll right">›</button>
            </div>
        </div>
        <div class="shelf-track">
            @if(auth()->user()?->role === 'admin')
                <button type="button" class="shelf-add" onclick="document.getElementById('album-dialog-new').showModal()"><span class="shelf-add-plus" aria-hidden="true">＋</span><strong>Add album</strong><span class="shelf-sub">New collection</span></button>
            @endif
            @foreach($shelf['songs'] as $i => $s)
                <a class="shelf-card" href="{{ route('songs.show', $s) }}">
                    <div class="shelf-art {{ $covers[($s->id + $i) % 8] }}">
                        <span aria-hidden="true">♫</span>
                        <span class="shelf-play" aria-hidden="true">▶</span>
                    </div>
                    <strong>{{ $s->title }}</strong>
                    <span class="shelf-sub">{{ $s->artist }}</span>
                </a>
            @endforeach
        </div>
    </section>
@endforeach

@foreach(($shelves ?? []) as $shelf)
    <section class="shelf" aria-label="{{ $shelf['title'] }}">
        <div class="shelf-head">
            <h2>{{ $shelf['title'] }}</h2>
            <div class="shelf-nav">
                @if(auth()->user()?->role === 'admin')
                    <button type="button" class="shelf-add-head" onclick="document.getElementById('album-dialog-new').showModal()">+ Add album</button>
                @endif
                <button type="button" data-shelf-dir="-1" aria-label="Scroll left">‹</button>
                <button type="button" data-shelf-dir="1" aria-label="Scroll right">›</button>
            </div>
        </div>
        <div class="shelf-track">
            @if(auth()->user()?->role === 'admin')
                <button type="button" class="shelf-add" onclick="document.getElementById('album-dialog-new').showModal()"><span class="shelf-add-plus" aria-hidden="true">＋</span><strong>Add album</strong><span class="shelf-sub">New collection</span></button>
            @endif
            @foreach($shelf['cards'] as $card)
                <a class="shelf-card" href="{{ $card['url'] }}">
                    <div class="shelf-art {{ $card['tone'] ?? 'album-crimson' }}">
                        @if(!empty($card['cover']))
                            <span aria-hidden="true">{{ $card['icon'] ?? '♫' }}</span><img src="{{ $card['cover'] }}" alt="" onerror="this.remove()">
                        @else
                            <span aria-hidden="true">{{ $card['icon'] ?? '♫' }}</span>
                        @endif
                    </div>
                    <strong>{{ $card['title'] }}</strong>
                    <span class="shelf-sub">{{ $card['sub'] }}</span>
                    @if(auth()->user()?->role === 'admin' && ! empty($card['album']))
                        <span class="album-tools">
                            <span role="button" tabindex="0" class="album-tool" title="Edit album" aria-label="Edit album" onclick="event.preventDefault();event.stopPropagation();document.getElementById('album-dialog-{{ $card['album']['id'] }}').showModal()">✎</span>
                            <span role="button" tabindex="0" class="album-tool" title="Delete album" aria-label="Delete album" onclick="event.preventDefault();event.stopPropagation();if(confirm('Delete this album? The songs stay in the library.'))document.getElementById('album-del-{{ $card['album']['id'] }}').requestSubmit()">✕</span>
                        </span>
                        @if(! empty($card['draft']))<span class="album-draft">Draft</span>@endif
                    @endif
                </a>
            @endforeach
        </div>
    </section>
@endforeach

@if(auth()->user()?->role === 'admin')
    @php
        $adminAlbums = collect($shelves ?? [])->flatMap(fn ($s) => $s['cards'])->filter(fn ($c) => ! empty($c['album']))->pluck('album')->values();
    @endphp
    @foreach(collect([null])->concat($adminAlbums) as $a)
        <dialog class="queue-modal album-modal" id="{{ $a ? 'album-dialog-'.$a['id'] : 'album-dialog-new' }}" onclick="if(event.target===this)this.close()">
            <div class="queue-modal-body">
                <div class="queue-modal-head">
                    <h2>{{ $a ? 'Edit album' : 'New album' }}</h2>
                    <button type="button" class="icon-button" aria-label="Close" onclick="this.closest('dialog').close()">✕</button>
                </div>
                <form class="stack-form" method="post" action="{{ $a ? route('admin.albums.update', $a['id']) : route('admin.albums.store') }}" data-no-reopen data-album-form>
                    @csrf
                    @if($a) @method('PUT') @endif

                    <div class="album-preview">
                        <div class="shelf-art album-crimson">
                            <span aria-hidden="true">♫</span>
                            <img data-preview-img src="{{ $a['cover_url'] ?? '' }}" alt="" onerror="this.hidden=true" @if(empty($a['cover_url'])) hidden @endif>
                        </div>
                        <strong data-preview-name>{{ $a['name'] ?? 'New album' }}</strong>
                        <span class="shelf-sub" data-preview-sub>{{ $a ? count($a['song_ids']) : 0 }} {{ ($a && count($a['song_ids']) === 1) ? 'song' : 'songs' }}</span>
                    </div>

                    <label>Album name<input name="name" value="{{ $a['name'] ?? '' }}" maxlength="80" required></label>
                    <label>Description<input name="description" value="{{ $a['description'] ?? '' }}" maxlength="300" placeholder="Optional"></label>
                    <div>
                        <strong>Cover image</strong>
                        <div class="cover-drop {{ ! empty($a['cover_url']) ? 'has-image' : '' }}" data-cover-drop role="button" tabindex="0">
                            <input type="hidden" name="cover_url" value="{{ $a['cover_url'] ?? '' }}" data-cover-value>
                            <input type="file" accept="image/jpeg,image/png,image/webp" hidden data-cover-file>
                            <span class="cover-drop-icon" aria-hidden="true">⇪</span>
                            <span class="cover-drop-copy">
                                <span data-cover-text>{{ ! empty($a['cover_url']) ? 'Cover set. Drop a new image to replace it.' : 'Drag & drop an image here' }}</span>
                                <small>or click to browse · JPG, PNG or WEBP</small>
                            </span>
                            <button type="button" class="cover-remove" data-cover-remove @if(empty($a['cover_url'])) hidden @endif>Remove</button>
                        </div>
                    </div>
                    <label>Order (lower shows first)<input name="sort_order" type="number" min="0" max="9999" value="{{ $a['sort_order'] ?? 0 }}"></label>

                    <div>
                        <strong>Songs</strong>
                        <div class="album-songs">
                            @foreach($adminSongs as $song)
                                <label class="check-line">
                                    <input type="checkbox" name="song_ids[]" value="{{ $song->id }}" @checked($a && in_array($song->id, $a['song_ids']))>
                                    {{ $song->title }} <small>· {{ $song->artist }}</small>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <label class="check-line">
                        <input type="checkbox" name="is_published" value="1" @checked($a ? $a['is_published'] : true)>
                        Show this album on the library page
                    </label>

                    <div class="form-actions">
                        <button class="button" type="submit">{{ $a ? 'Save album' : 'Create album' }}</button>
                        <button class="button button-outline" type="button" onclick="this.closest('dialog').close()">Cancel</button>
                    </div>
                </form>
            </div>
        </dialog>
    @endforeach

    @foreach($adminAlbums as $a)
        <form id="album-del-{{ $a['id'] }}" method="post" action="{{ route('admin.albums.destroy', $a['id']) }}" hidden>@csrf @method('DELETE')</form>
    @endforeach
@endif

<div class="content-grid @guest content-grid-single @endguest" id="song-library">
    <section class="library-section" aria-label="{{ $pageTitle }}">
        @if($songs->isNotEmpty())
            <div class="table-heading" aria-hidden="true">
                <span>Song</span>
                <span>Genre</span>
                <span>Length</span>
                <span class="sr-only">Actions</span>
            </div>
        @endif
        <div class="song-list">
            @forelse($songs as $index => $song)
                @php($cover = ['album-peach', 'album-crimson', 'album-amber', 'album-blue', 'album-rose', 'album-green', 'album-coral', 'album-gold'][$index % 8])
                <article class="song-row">
                    <a class="album-art {{ $cover }}" href="{{ route('songs.show', $song) }}" aria-label="Play {{ $song->title }}">
                        <span class="album-glyph" aria-hidden="true">♫</span>
                        <span class="album-play" aria-hidden="true">▶</span>
                    </a>
                    <div class="song-title-cell">
                        <a href="{{ route('songs.show', $song) }}"><strong>{{ $song->title }}</strong></a>
                        <span>{{ $song->artist }}</span>
                    </div>
                    <span class="song-mood">{{ $song->category?->name ?? 'General' }}</span>
                    <span class="song-length">{{ $song->duration_seconds ? gmdate('i:s', $song->duration_seconds) : '—' }}</span>
                    <div class="song-actions">
                        @auth
                            @if(in_array($song->id, $favoriteIds))
                                <form method="post" action="{{ route('songs.unfavorite', $song) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="icon-button favorite-button is-favorite" type="submit" aria-label="Remove {{ $song->title }} from favorites" title="Remove from favorites">♥</button>
                                </form>
                            @else
                                <form method="post" action="{{ route('songs.favorite', $song) }}">
                                    @csrf
                                    <button class="icon-button favorite-button" type="submit" aria-label="Add {{ $song->title }} to favorites" title="Add to favorites">♡</button>
                                </form>
                            @endif
                            <form method="post" action="{{ route('songs.queue', $song) }}">
                                @csrf
                                <button class="icon-button add-button" type="submit" aria-label="Add {{ $song->title }} to queue" title="Add to queue">+</button>
                            </form>
                            @if($myLobby)
                                <form method="post" action="{{ route('lobbies.songs.add', [$myLobby, $song]) }}">
                                    @csrf
                                    <button class="icon-button" type="submit" aria-label="Add {{ $song->title }} to the room queue" title="Add to room queue">⌂</button>
                                </form>
                            @endif
                            <details class="playlist-menu">
                                <summary class="icon-button playlist-add-button" aria-label="Add {{ $song->title }} to a playlist" title="Add to playlist">≡</summary>
                                <div class="playlist-menu-list">
                                    @forelse($playlists as $target)
                                        <form method="post" action="{{ route('playlists.songs.add', [$target, $song]) }}">
                                            @csrf
                                            <button type="submit">{{ $target->name }}</button>
                                        </form>
                                    @empty
                                        <span class="playlist-menu-empty">Create a playlist first (+ in the sidebar).</span>
                                    @endforelse
                                </div>
                            </details>
                        @endauth
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    @if($hasFilters)
                        <strong>No matching songs</strong>
                        <span>Try a different search term or clear your active filters.</span>
                        <a class="button button-outline button-small" href="{{ route('home', array_filter(['view' => $view, 'playlist' => $playlist?->id])) }}">Clear filters</a>
                    @elseif($view === 'favorites')
                        <strong>No favorites yet</strong>
                        <span>Use the heart icon on any song to save it here.</span>
                        <a class="button button-outline button-small" href="{{ route('home') }}">Browse songs</a>
                    @elseif($view === 'recent')
                        <strong>No listening history yet</strong>
                        <span>Songs you play will appear here.</span>
                        <a class="button button-outline button-small" href="{{ route('home') }}">Browse songs</a>
                    @elseif($view === 'playlist')
                        <strong>No songs in this playlist</strong>
                        <span>Select a playlist from the sidebar or browse the song library.</span>
                        <a class="button button-outline button-small" href="{{ route('home') }}">Browse songs</a>
                    @else
                        <strong>No songs available yet</strong>
                        <span>Published songs will appear here once added to the catalog.</span>
                        @if(auth()->user()?->role === 'admin')
                            <a class="button button-outline button-small" href="{{ route('admin.index') }}">Add songs in Admin</a>
                        @endif
                    @endif
                </div>
            @endforelse
        </div>
        @if($songs->hasPages())
            <div class="pagination">{{ $songs->links() }}</div>
        @endif
    </section>

    @auth
        @section('rail')
        <aside class="right-rail" aria-label="Playlists, queue and lobby">
            @if(auth()->user()->role !== 'admin')
            <section class="queue-card">
                <div class="queue-heading">
                    <h2 class="pl-toggle" data-pl-toggle role="button" tabindex="0" title="Collapse or expand playlists">Playlists <span>{{ $playlists->count() }}</span><i class="pl-chev" aria-hidden="true">⌄</i></h2>
                    <details class="playlist-create-toggle" @if($errors->has('name')) open @endif>
                        <summary aria-label="Create playlist" title="Create playlist">+</summary>
                        <form class="playlist-create-form" method="post" action="{{ route('playlists.store') }}">
                            @csrf
                            <label class="sr-only" for="rail-new-playlist">New playlist name</label>
                            <input id="rail-new-playlist" name="name" value="{{ old('name') }}" maxlength="80" placeholder="Playlist name" required>
                            <button type="submit" aria-label="Save playlist">✓</button>
                        </form>
                    </details>
                </div>
                <div class="playlist-scroll">
                @forelse($playlists as $item)
                    <a class="playlist-link {{ $playlist?->id === $item->id ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'playlist', 'playlist' => $item->id]) }}"><span class="pl-thumb" aria-hidden="true">@if($item->cover_path)<img src="{{ asset('storage/'.$item->cover_path) }}?v={{ $item->updated_at?->timestamp }}" alt="">@else♫@endif</span>{{ $item->name }}<small>{{ $item->songs_count }}</small></a>
                @empty
                    <p class="queue-empty">No playlists yet. Use + to create one.</p>
                @endforelse
                </div>
                @if(false)
                    <button type="button" class="queue-manage-link" onclick="document.getElementById('playlists-modal').showModal()">View all {{ $playlists->count() }} playlists →</button>
                    <dialog class="queue-modal" id="playlists-modal" onclick="if(event.target===this)this.close()">
                        <div class="queue-modal-body">
                            <div class="queue-modal-head">
                                <h2>All playlists <span>{{ $playlists->count() }}</span></h2>
                                <button type="button" class="icon-button" aria-label="Close" onclick="this.closest('dialog').close()">✕</button>
                            </div>
                            @foreach($playlists as $item)
                                <a class="playlist-link {{ $playlist?->id === $item->id ? 'nav-active' : '' }}" href="{{ route('home', ['view' => 'playlist', 'playlist' => $item->id]) }}"><span class="pl-thumb" aria-hidden="true">@if($item->cover_path)<img src="{{ asset('storage/'.$item->cover_path) }}?v={{ $item->updated_at?->timestamp }}" alt="">@else♫@endif</span>{{ $item->name }}<small>{{ $item->songs_count }}</small></a>
                            @endforeach
                        </div>
                    </dialog>
                @endif
            </section>
            @endif
            <section class="queue-card">
                <div class="queue-heading">
                    <h2>Up next <span>{{ $queue->count() }}</span></h2>
                    <button type="button" class="queue-manage-link" onclick="document.getElementById('queue-modal').showModal()">Manage</button>
                </div>
                <button type="button" class="up-arrow up-arrow-prev" data-up-dir="-1" aria-label="Previous songs">‹</button>
                <button type="button" class="up-arrow up-arrow-next" data-up-dir="1" aria-label="Next songs">›</button>
                <div class="queue-scroll">@forelse($queue as $item)
                    <div class="queue-item">
                        <span class="queue-number">{{ str_pad((string) $item->position, 2, '0', STR_PAD_LEFT) }}</span>
                        <a class="queue-item-copy" href="{{ route('songs.show', $item->song) }}">
                            <strong>{{ $item->song->title }}</strong>
                            <span>{{ $item->song->artist }}</span>
                        </a>
                        <form method="post" action="{{ route('queue.remove', $item) }}">
                            @csrf
                            @method('DELETE')
                            <button class="icon-button queue-remove" type="submit" aria-label="Remove {{ $item->song->title }} from queue" title="Remove from queue">×</button>
                        </form>
                    </div>
                @empty
                    <p class="queue-empty">Your queue is empty. Use + next to any song to add it.</p>
                @endforelse
            </div>
            </section>
            @include('lobbies.card')
        </aside>
        @endsection

        @section('upnext')
        <section class="queue-card">
            <div class="queue-heading">
                <h2>Up next <span>{{ $queue->count() }}</span></h2>
                <button type="button" class="queue-manage-link" onclick="document.getElementById('queue-modal').showModal()">Manage</button>
            </div>
            <button type="button" class="up-arrow up-arrow-prev" data-up-dir="-1" aria-label="Previous songs">‹</button>
                <button type="button" class="up-arrow up-arrow-next" data-up-dir="1" aria-label="Next songs">›</button>
                <div class="queue-scroll">
                @forelse($queue as $item)
                    <div class="queue-item">
                        <a class="queue-item-copy" href="{{ route('songs.show', $item->song) }}">
                            <strong>{{ $item->song->title }}</strong>
                            <span>{{ $item->song->artist }}</span>
                        </a>
                        <form method="post" action="{{ route('queue.remove', $item) }}">
                            @csrf
                            @method('DELETE')
                            <button class="icon-button queue-remove" type="submit" aria-label="Remove {{ $item->song->title }} from queue" title="Remove from queue">×</button>
                        </form>
                    </div>
                @empty
                    <p class="queue-empty">Your queue is empty. Use + next to any song to add it.</p>
                @endforelse
            </div>
        </section>
        @endsection

        <dialog class="queue-modal" id="queue-modal" onclick="if(event.target===this)this.close()">
            <div class="queue-modal-body">
                <div class="queue-modal-head">
                    <h2>Manage queue <span>{{ $queue->count() }}</span></h2>
                    <button type="button" class="icon-button" aria-label="Close" onclick="this.closest('dialog').close()">✕</button>
                </div>

                <h3>Up next</h3>
                @forelse($queue as $item)
                    <div class="queue-item">
                        <span class="queue-number">{{ str_pad((string) $item->position, 2, '0', STR_PAD_LEFT) }}</span>
                        <div class="queue-item-copy"><strong>{{ $item->song->title }}</strong><span>{{ $item->song->artist }}</span></div>
                        <form method="post" action="{{ route('queue.remove', $item) }}">
                            @csrf
                            @method('DELETE')
                            <button class="icon-button queue-remove" type="submit" aria-label="Remove {{ $item->song->title }}" title="Remove">×</button>
                        </form>
                    </div>
                @empty
                    <p class="queue-empty">Your queue is empty.</p>
                @endforelse

                <h3>Add songs</h3>
                @foreach($songs->getCollection()->take(10) as $song)
                    <div class="queue-item">
                        <div class="queue-item-copy"><strong>{{ $song->title }}</strong><span>{{ $song->artist }}</span></div>
                        <form method="post" action="{{ route('songs.queue', $song) }}">
                            @csrf
                            <button class="icon-button add-button" type="submit" aria-label="Add {{ $song->title }}" title="Add to queue">+</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </dialog>
    @endauth
</div>
@endsection
