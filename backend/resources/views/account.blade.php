@extends('layouts.app')

@section('title', 'Account settings')

@section('content')
@php
    $acctUser = auth()->user();
@endphp
<style>
    .acct { max-width: 1120px; display: grid; gap: 20px; }
    .acct-hero { display: flex; align-items: center; gap: 20px; padding: 22px 26px; border-radius: 20px; border: 1px solid var(--border-subtle); background: linear-gradient(120deg, var(--brand-soft), var(--bg-surface) 70%); }
    .acct-avatar { flex: none; width: 76px; height: 76px; border-radius: 50%; display: grid; place-items: center; font-size: 30px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #ff4d6a, #dc0a2d); box-shadow: 0 10px 24px rgba(220,10,45,.35); }
    .acct-hero-copy { min-width: 0; }
    .acct-avatar-wrap { position: relative; flex: none; display: flex; flex-direction: column; align-items: center; gap: 8px; }
    .acct-avatar { overflow: hidden; }
    .acct-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .acct-avatar-edit { position: absolute; right: -2px; top: 52px; width: 30px; height: 30px; border-radius: 50%; border: 2px solid var(--bg-surface); background: var(--brand-hover); color: #fff; font-size: 14px; cursor: pointer; display: grid; place-items: center; transition: transform .15s; }
    .acct-avatar-edit:hover { transform: scale(1.1); }
    .acct-avatar-remove { margin: 0; }
    .acct-avatar-remove button { background: none; border: 0; padding: 0; color: var(--text-muted); font-size: 12px; cursor: pointer; text-decoration: underline; }
    .acct-avatar-remove button:hover { color: var(--brand-hover); }
    .acct-hero h2 { margin: 0 0 2px; font-size: clamp(20px, 3vw, 26px); letter-spacing: -.02em; color: var(--text-primary); }
    .acct-hero p { margin: 0; color: var(--text-secondary); font-size: 14px; overflow-wrap: anywhere; }
    .acct-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .acct-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; background: var(--bg-elevated); border: 1px solid var(--border-default); color: var(--text-secondary); }
    .acct-chip.is-admin { background: var(--brand-soft); border-color: var(--border-brand); color: var(--brand-hover); }
    .acct-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; align-items: start; }
    .acct-col { display: grid; gap: 20px; align-content: start; min-width: 0; }
    .acct-card { border: 1px solid var(--border-subtle); border-radius: 20px; background: var(--bg-surface); overflow: hidden; }
    .acct-card-head { display: flex; align-items: flex-start; gap: 14px; padding: 20px 24px; border-bottom: 1px solid var(--border-subtle); }
    .acct-icon { flex: none; width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 18px; background: var(--brand-soft); color: var(--brand-hover); }
    .acct-card-head h2 { margin: 0; font-size: 17px; color: var(--text-primary); }
    .acct-card-head p { margin: 3px 0 0; font-size: 13px; color: var(--text-secondary); line-height: 1.5; }
    .acct-card-body { padding: 22px 24px 24px; }
    .acct-note { padding: 11px 14px; margin-bottom: 16px; border-radius: 12px; background: var(--bg-surface-alt); border: 1px solid var(--border-subtle); color: var(--text-secondary); font-size: 13px; line-height: 1.55; }
    .acct-actions { display: flex; justify-content: flex-end; margin-top: 6px; padding-top: 18px; border-top: 1px solid var(--border-subtle); }
    .acct-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .acct-stat { padding: 14px 16px; border-radius: 14px; background: var(--bg-surface-alt); border: 1px solid var(--border-subtle); }
    .acct-stat strong { display: block; font-size: 26px; line-height: 1.1; color: var(--text-primary); }
    .acct-stat span { display: block; margin-top: 4px; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--text-muted); }
    .acct-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; padding: 18px 24px; }
    .acct-row strong { display: block; color: var(--text-primary); font-size: 15px; }
    .acct-row .sub { display: block; margin-top: 2px; color: var(--text-secondary); font-size: 13px; line-height: 1.5; max-width: 38ch; }
    .acct-theme-btn .ti-moon { display: none; }
    html[data-theme="light"] .acct-theme-btn .ti-sun { display: none; }
    html[data-theme="light"] .acct-theme-btn .ti-moon { display: inline; }
    @media (max-width: 960px) { .acct-grid { grid-template-columns: 1fr; } }
    @media (max-width: 560px) {
        .acct-hero { flex-direction: column; text-align: center; }
        .acct-meta { justify-content: center; }
        .acct-actions .button, .acct-row .button { width: 100%; }
    }
</style>

<section class="page-heading">
    <div class="eyebrow eyebrow-dark">YOUR ACCOUNT</div>
    <h1>Account settings</h1>
    <p>Manage your profile, password, security, and appearance. Changes sync automatically with the mobile app.</p>
</section>

<div class="acct">
    <section class="acct-hero" aria-label="Your profile summary">
        <div class="acct-avatar-wrap">
            <div class="acct-avatar" aria-hidden="true">
                @if($acctUser->avatar_url)<img src="{{ $acctUser->avatar_url }}" alt="" id="avatar-preview">@else{{ mb_strtoupper(mb_substr($acctUser->name, 0, 1)) }}@endif
            </div>
            <button type="button" class="acct-avatar-edit" data-avatar-pick aria-label="Change profile photo" title="Change photo"><svg class="ic"><use href="#i-camera"/></svg></button>
            <form id="avatar-form" method="post" action="{{ route('account.avatar') }}" hidden>@csrf<input type="hidden" name="avatar" id="avatar-value"></form>
            <input type="file" id="avatar-file" accept="image/jpeg,image/png,image/webp" hidden>
            @if($acctUser->avatar_url)
                <form method="post" action="{{ route('account.avatar.remove') }}" class="acct-avatar-remove">@csrf @method('DELETE')<button type="submit">Remove photo</button></form>
            @endif
        </div>
        <div class="acct-hero-copy">
            <h2>{{ $acctUser->name }}</h2>
            <p>{{ $acctUser->email }}</p>
            <div class="acct-meta">
                <span class="acct-chip {{ $acctUser->role === 'admin' ? 'is-admin' : '' }}">{{ $acctUser->role === 'admin' ? 'Administrator' : 'Singer' }}</span>
                @if($acctUser->created_at)
                    <span class="acct-chip">Member since {{ $acctUser->created_at->format('F Y') }}</span>
                @endif
            </div>
        </div>
    </section>

    <div class="acct-grid">
        <div class="acct-col">
            <section class="acct-card" aria-labelledby="profile-settings-title">
                <div class="acct-card-head">
                    <span class="acct-icon" aria-hidden="true"><svg class="ic"><use href="#i-user"/></svg></span>
                    <div>
                        <h2 id="profile-settings-title">Profile information</h2>
                        <p>Update the display name and email address linked to your Awitify account.</p>
                    </div>
                </div>
                <div class="acct-card-body">
                    <form method="post" action="{{ route('account.update') }}" class="stack-form">
                        @csrf
                        @method('PUT')
                        <x-form-field
                            label="Your name"
                            name="name"
                            id="account-name"
                            type="text"
                            :value="$acctUser->name"
                            placeholder="How should we call you?"
                            autocomplete="name"
                            minlength="2"
                            maxlength="80"
                            :required="true"
                        />
                        <x-form-field
                            label="Email address"
                            name="email"
                            id="account-email"
                            type="email"
                            :value="$acctUser->email"
                            placeholder="you@example.com"
                            autocomplete="email"
                            maxlength="254"
                            :required="true"
                        />
                        <div class="acct-actions">
                            <button class="button" type="submit">Save profile</button>
                        </div>
                    </form>
                </div>
            </section>

            @include('account.two-factor')
        </div>

        <div class="acct-col">
            <section class="acct-card" aria-labelledby="password-settings-title">
                <div class="acct-card-head">
                    <span class="acct-icon" aria-hidden="true"><svg class="ic"><use href="#i-key"/></svg></span>
                    <div>
                        <h2 id="password-settings-title">Change password</h2>
                        <p>Choose a strong password to keep your playlists, favorites, and queue protected.</p>
                    </div>
                </div>
                <div class="acct-card-body">
                    <div class="acct-note">Your current password is only needed when setting a new one. Leave this section alone if you are only updating your profile.</div>
                    <form method="post" action="{{ route('account.update') }}" class="stack-form">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="name" value="{{ $acctUser->name }}">
                        <input type="hidden" name="email" value="{{ $acctUser->email }}">
                        <x-form-field
                            label="Current password"
                            name="current_password"
                            id="account-current-password"
                            type="password"
                            placeholder="Enter your current password"
                            hint="Required to verify your identity before updating your password."
                            autocomplete="current-password"
                            :password-toggle="true"
                            :required="true"
                        />
                        <x-form-field
                            label="New password"
                            name="password"
                            id="account-new-password"
                            type="password"
                            placeholder="At least 8 characters"
                            hint="Use at least 8 characters."
                            autocomplete="new-password"
                            minlength="8"
                            :password-toggle="true"
                            :required="true"
                        />
                        <x-form-field
                            label="Confirm new password"
                            name="password_confirmation"
                            id="account-password-confirmation"
                            type="password"
                            placeholder="Enter your new password again"
                            autocomplete="new-password"
                            minlength="8"
                            :password-toggle="true"
                            confirm-target="account-new-password"
                            :required="true"
                        />
                        <div class="acct-actions">
                            <button class="button" type="submit">Update password</button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="acct-card" aria-label="Appearance">
                <div class="acct-row">
                    <div>
                        <strong>Appearance</strong>
                        <span class="sub">Switch between dark and light mode. Your choice is saved on this device.</span>
                    </div>
                    <button type="button" class="button button-outline acct-theme-btn" data-theme-toggle>
                        <span class="ti-sun"><svg class="ic"><use href="#i-sun"/></svg>Switch to light mode</span>
                        <span class="ti-moon"><svg class="ic"><use href="#i-moon"/></svg>Switch to dark mode</span>
                    </button>
                </div>
            </section>
        </div>
    </div>
</div>
<script>
(function () {
    var file = document.getElementById('avatar-file');
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-avatar-pick]')) file.click();
    });
    file.addEventListener('change', function () {
        var f = file.files[0];
        if (!f) return;
        if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { alert('Please choose a JPG, PNG or WEBP image.'); file.value = ''; return; }
        var r = new FileReader();
        r.onload = function () {
            var im = new Image();
            im.onload = function () {
                var side = Math.min(im.width, im.height), size = Math.min(256, side);
                var c = document.createElement('canvas');
                c.width = size; c.height = size;
                var x = c.getContext('2d');
                x.fillStyle = '#fff'; x.fillRect(0, 0, size, size);
                x.drawImage(im, (im.width - side) / 2, (im.height - side) / 2, side, side, 0, 0, size, size);
                document.getElementById('avatar-value').value = c.toDataURL('image/jpeg', 0.85);
                document.getElementById('avatar-form').submit();
            };
            im.onerror = function () { alert('That file could not be read as an image.'); };
            im.src = r.result;
        };
        r.readAsDataURL(f);
    });
})();
</script>
@endsection
