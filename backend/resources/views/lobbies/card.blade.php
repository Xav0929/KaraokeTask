@php $isAdmin = auth()->user()->role === 'admin'; @endphp
<section class="queue-card lobby-box" @if($myLobby) id="lobby-live" @endif>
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
            </div>
        </div>

        @forelse($roomItems as $item)
            <div class="queue-item">
                <span class="queue-number">{{ str_pad((string) $item->position, 2, '0', STR_PAD_LEFT) }}</span>
                <a class="queue-item-copy" href="{{ route('songs.show', $item->song) }}">
                    <strong>{{ $item->song->title }}</strong>
                    <span>{{ $item->addedBy?->name }}</span>
                </a>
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