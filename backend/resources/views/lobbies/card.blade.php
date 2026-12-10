@php $isAdmin = auth()->user()->role === 'admin'; @endphp
<section class="queue-card lobby-box" @if($myLobby) id="lobby-live" data-lobby-id="{{ $myLobby->id }}" data-lobby-host="{{ $myLobby->host_id === auth()->id() ? 1 : 0 }}" @endif>
    <div class="lobby-top">
        <span class="lobby-icon" aria-hidden="true">⌂</span>
        <div>
            <span class="lobby-eyebrow">SING TOGETHER</span>
            <h2>Shared lobby</h2>
        </div>
        @if($myLobby)<span class="lobby-live"><i></i>Live</span>@endif
    </div>

    @if($myLobby)
        @php
            $myLobby->load('members');
            $roomItems = $myLobby->queueItems()->with(['song', 'addedBy'])->get();
            $iAmHost = $myLobby->host_id === auth()->id();
        @endphp
        <div class="lobby-room">
            <strong>{{ $myLobby->name }}</strong>
            <button type="button" class="lobby-code-btn" onclick="navigator.clipboard?.writeText('{{ $myLobby->code }}'); this.dataset.copied='1'; setTimeout(() => delete this.dataset.copied, 1500)" title="Copy room code">
                <span class="lobby-code">{{ $myLobby->code }}</span>
                <small>Copy</small>
            </button>
            <div class="lobby-members">
                @foreach($myLobby->members->take(5) as $m)
                    <span class="lobby-avatar {{ $m->id === $myLobby->host_id ? 'is-host' : '' }}" title="{{ $m->name }}{{ $m->id === $myLobby->host_id ? ' (host)' : '' }}">{{ mb_strtoupper(mb_substr($m->name, 0, 1)) }}</span>
                @endforeach
                <span class="lobby-count">{{ $myLobby->members->count() }} {{ Str::plural('member', $myLobby->members->count()) }}</span>
                @if($iAmHost)
                    <button type="button" class="lobby-manage" onclick="document.getElementById('lobby-members-modal').showModal()">Manage</button>
                @endif
            </div>
        </div>

        @forelse($roomItems as $item)
            <div class="queue-item" data-song-id="{{ $item->song_id }}" @if((int) $myLobby->now_playing_song_id === (int) $item->song_id && $myLobby->now_playing_at && $myLobby->now_playing_at->gt(now()->subMinutes(15))) data-remote-now="1" @if($myLobby->now_playing_paused) data-remote-paused="1" @endif @endif>
                <span class="queue-number">{{ str_pad((string) $item->position, 2, '0', STR_PAD_LEFT) }}</span>
                <a class="queue-item-copy" href="{{ route('songs.show', $item->song) }}">
                    <strong>{{ $item->song->title }}</strong>
                    <span>{{ $item->addedBy?->name }}</span>
                </a>
                <span class="np-bars" aria-hidden="true">@for($b = 0; $b < 14; $b++)<i style="--i: {{ $b }}"></i>@endfor</span>
                @if($iAmHost)
                    <form method="post" action="{{ route('lobbies.queue.remove', [$myLobby, $item]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="icon-button queue-remove" type="submit" aria-label="Remove {{ $item->song->title }}" title="Remove">×</button>
                    </form>
                @endif
            </div>
        @empty
            <p>No songs yet. Use the ⌂ button on a song to add it for everyone in the room.</p>
        @endforelse

        <button type="button" class="button button-outline button-small lobby-leave {{ $iAmHost ? 'button-danger' : '' }}" onclick="document.getElementById('lobby-confirm').showModal()">{{ $iAmHost ? 'Close room' : 'Leave room' }}</button>

        @if($iAmHost)
            <dialog class="queue-modal" id="lobby-members-modal" onclick="if(event.target===this)this.close()">
                <div class="queue-modal-body">
                    <div class="queue-modal-head">
                        <h2>Room members <span>{{ $myLobby->members->count() }}</span></h2>
                        <button type="button" class="icon-button" aria-label="Close" onclick="this.closest('dialog').close()">✕</button>
                    </div>
                    @foreach($myLobby->members as $m)
                        <div class="member-row">
                            <span class="lobby-avatar {{ $m->id === $myLobby->host_id ? 'is-host' : '' }}">{{ mb_strtoupper(mb_substr($m->name, 0, 1)) }}</span>
                            <strong>{{ $m->name }}</strong>
                            @if($m->id === $myLobby->host_id)
                                <small class="host-badge">Host</small>
                            @else
                                <form method="post" action="{{ route('lobbies.kick', [$myLobby, $m]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button button-outline button-small button-danger" type="submit">Kick</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </dialog>
        @endif

        <dialog class="queue-modal confirm-modal" id="lobby-confirm" onclick="if(event.target===this)this.close()">
            <div class="queue-modal-body">
                <span class="confirm-icon" aria-hidden="true">{{ $iAmHost ? '⚠' : '↩' }}</span>
                <h2>{{ $iAmHost ? 'Close this room?' : 'Leave this room?' }}</h2>
                <p>{{ $iAmHost ? 'The shared queue will be deleted and everyone will be removed from the room.' : 'You can rejoin anytime with the room code.' }}</p>
                <div class="confirm-actions">
                    <button type="button" class="button button-outline" onclick="this.closest('dialog').close()">Cancel</button>
                    <form method="post" action="{{ $iAmHost ? route('lobbies.destroy', $myLobby) : route('lobbies.leave', $myLobby) }}" data-no-reopen>
                        @csrf
                        @method('DELETE')
                        <button class="button {{ $iAmHost ? 'button-danger-solid' : '' }}" type="submit">{{ $iAmHost ? 'Close room' : 'Leave room' }}</button>
                    </form>
                </div>
            </div>
        </dialog>
    @else
        @php $kickedFrom = \Illuminate\Support\Facades\Cache::get('lobby_kicked.'.auth()->id()); @endphp
        @if($kickedFrom)
            <dialog class="queue-modal confirm-modal" data-autoshow data-dismiss-url="{{ route('lobbies.kicked.dismiss') }}" onclick="if(event.target===this)this.close()">
                <div class="queue-modal-body">
                    <span class="confirm-icon" aria-hidden="true">⚠</span>
                    <h2>You were removed from the room</h2>
                    <p>The host removed you from “{{ $kickedFrom }}”. You can rejoin if they share the room code again.</p>
                    <div class="confirm-actions">
                        <button type="button" class="button" onclick="this.closest('dialog').close()">OK</button>
                    </div>
                </div>
            </dialog>
            <p class="lobby-kicked-note">The host removed you from {{ $kickedFrom }}.</p>
        @endif
        <p>Create a lobby or join one with a 6-character code. Add songs to the queue for everyone in the room.</p>
        <form method="post" action="{{ route('lobbies.store') }}">
            @csrf
            <button class="button" type="submit">Create a room</button>
        </form>
        <form class="lobby-join" method="post" action="{{ route('lobbies.join') }}">
            @csrf
            <input name="code" minlength="6" maxlength="6" placeholder="Enter room code" required autocomplete="off">
            <button type="submit">Join</button>
        </form>
    @endif
</section>