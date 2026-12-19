@php
    $tfaUser = auth()->user();
    $tfaOn = (bool) $tfaUser->two_factor_confirmed_at;
    $tfaPending = ! $tfaOn && $tfaUser->two_factor_secret;
    $tfaCodes = session('recovery_codes');
    if ($tfaPending) {
        $tfaSecret = $tfaUser->two_factor_secret;
        $tfaUrl = \App\Support\TwoFactor::otpAuthUrl($tfaUser, $tfaSecret);
        $tfaSvg = \App\Support\TwoFactor::qrSvg($tfaUrl);
    }
@endphp
<style>
    .tfa-chip-on { background: var(--status-success-bg); border-color: var(--status-success-border); color: var(--status-success-text); }
    .tfa-steps { margin: 0 0 16px; padding-left: 20px; display: grid; gap: 18px; color: var(--text-secondary); font-size: 14px; line-height: 1.55; }
    .tfa-steps li strong { color: var(--text-primary); }
    .tfa-qr { width: 184px; margin: 12px 0; padding: 10px; border-radius: 14px; background: #fff; border: 1px solid var(--border-default); }
    .tfa-qr svg { display: block; width: 100%; height: auto; }
    .tfa-key { display: grid; gap: 4px; margin: 6px 0; font-size: 13px; }
    .tfa-key code, .tfa-codes code { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: .08em; padding: 6px 10px; border-radius: 8px; background: var(--bg-surface-alt); border: 1px solid var(--border-subtle); color: var(--text-primary); overflow-wrap: anywhere; }
    .tfa-codes { margin-bottom: 16px; padding: 14px 16px; border-radius: 14px; border: 1px solid var(--status-warning-border); background: var(--status-warning-bg); }
    .tfa-codes p { margin: 0; color: var(--status-warning); font-size: 13px; line-height: 1.5; }
    .tfa-codes ul { list-style: none; margin: 10px 0 12px; padding: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .tfa-forms { display: grid; gap: 14px; margin-top: 16px; }
    .tfa-forms form { display: grid; gap: 8px; padding-top: 14px; border-top: 1px solid var(--border-subtle); }
    .tfa-key-row { display: flex; align-items: center; gap: 8px; }
    .tfa-key-row code { flex: 1; min-width: 0; }
    .tfa-key-row .tfa-copy { flex: none; }
    .tfa-forms h3 { margin: 0; font-size: 14px; color: var(--text-primary); }
    .tfa-forms .sub { margin: 0; font-size: 13px; color: var(--text-secondary); }
    .tfa-forms .button { justify-self: start; }
</style>

<section class="acct-card" aria-labelledby="tfa-title">
    <div class="acct-card-head">
        <span class="acct-icon" aria-hidden="true"><svg class="ic"><use href="#i-shield"/></svg></span>
        <div style="flex:1;min-width:0;">
            <h2 id="tfa-title">Two-factor authentication</h2>
            <p>Add a second step at sign-in using a 6-digit code from an authenticator app.</p>
        </div>
        <span class="acct-chip {{ $tfaOn ? 'tfa-chip-on' : '' }}">{{ $tfaOn ? 'On' : ($tfaPending ? 'Setup' : 'Off') }}</span>
    </div>

    <div class="acct-card-body">
        @if($tfaOn)
            @if($tfaCodes)
                <div class="tfa-codes">
                    <p><strong>Save your recovery codes now.</strong> Each works once if you lose your phone. They will not be shown again.</p>
                    <ul>
                        @foreach($tfaCodes as $c)
                            <li><code>{{ $c }}</code></li>
                        @endforeach
                    </ul>
                    <button type="button" class="button button-outline button-small" data-codes="{{ implode("\n", $tfaCodes) }}" onclick="navigator.clipboard.writeText(this.dataset.codes); this.textContent='Copied';">Copy codes</button>
                </div>
            @endif

            <div class="acct-note">Your account is protected. You have {{ count($tfaUser->two_factor_recovery_codes ?? []) }} unused recovery {{ \Illuminate\Support\Str::plural('code', count($tfaUser->two_factor_recovery_codes ?? [])) }}.</div>

            <div class="tfa-forms">
                <form method="post" action="{{ route('two-factor.recovery') }}">
                    @csrf
                    <h3>Recovery codes</h3>
                    <p class="sub">Create a fresh set. The old codes stop working.</p>
                    <input class="form-input" type="password" name="two_factor_password" placeholder="Confirm your password" autocomplete="current-password" required aria-label="Password">
                    <button class="button button-outline button-small" type="submit">Create new recovery codes</button>
                </form>
                <form method="post" action="{{ route('two-factor.disable') }}">
                    @csrf
                    <h3>Turn off</h3>
                    <p class="sub">Your account will be protected by your password only.</p>
                    <input class="form-input" type="password" name="two_factor_password" placeholder="Confirm your password" autocomplete="current-password" required aria-label="Password">
                    <button class="button button-outline button-small" type="submit">Turn off two-factor</button>
                </form>
            </div>
        @elseif($tfaPending)
            <ol class="tfa-steps">
                <li>
                    <strong>Scan this QR code</strong> with Google Authenticator, Microsoft Authenticator, or Authy.
                    @if($tfaSvg)<div class="tfa-qr">{!! $tfaSvg !!}</div>@endif
                    <div class="tfa-key"><span>{{ $tfaSvg ? "Can't scan? Enter this key instead:" : 'In your app, choose "Enter a setup key" and type:' }}</span><div class="tfa-key-row"><code>{{ trim(chunk_split($tfaSecret, 4, ' ')) }}</code><button type="button" class="button button-outline button-small tfa-copy" data-key="{{ $tfaSecret }}" onclick="navigator.clipboard.writeText(this.dataset.key);var b=this;b.textContent='Copied';setTimeout(function(){b.textContent='Copy'},1500);">Copy</button></div></div>
                    <a class="text-link" href="{{ $tfaUrl }}">Open in authenticator app</a>
                </li>
                <li>
                    <strong>Enter the 6-digit code</strong> your app shows.
                    <form method="post" action="{{ route('two-factor.confirm') }}" class="stack-form" style="margin-top:10px;">
                        @csrf
                        <div class="form-field">
                            <input class="form-input @error('code') is-invalid @enderror" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="123456" required aria-label="6-digit code">
                            @error('code')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="acct-actions"><button class="button" type="submit">Confirm and turn on</button></div>
                    </form>
                </li>
            </ol>
            <form method="post" action="{{ route('two-factor.disable') }}">
                @csrf
                <button class="button button-outline button-small" type="submit">Cancel setup</button>
            </form>
        @else
            <div class="acct-note">You will need an authenticator app such as Google Authenticator, Microsoft Authenticator, or Authy.</div>
            <form method="post" action="{{ route('two-factor.enable') }}" class="stack-form">
                @csrf
                <div class="form-field">
                    <label class="form-label" for="tfa-enable-password">Confirm your password to begin</label>
                    <input class="form-input" id="tfa-enable-password" name="two_factor_password" type="password" autocomplete="current-password" required>
                </div>
                <div class="acct-actions"><button class="button" type="submit">Turn on</button></div>
            </form>
        @endif
    </div>
</section>