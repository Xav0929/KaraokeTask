@extends('layouts.app')

@section('title', 'Two-factor verification')

@section('content')
<div class="auth-shell">
    <aside class="auth-stage" aria-hidden="true">
        <div class="auth-stage-photo"></div>
        <div class="auth-stage-shade"></div>
        <a class="auth-brand" href="{{ route('home') }}">
            <img class="brand-logo" src="{{ asset('images/awitify-icon.png') }}" alt="" width="36" height="36">
            <span class="brand-name">awit<span>ify</span></span>
        </a>
        <div class="auth-stage-note">
            <p class="auth-stage-title">One more step</p>
            <p class="auth-stage-copy">Two-factor authentication keeps your playlists and account safe, even if your password is stolen.</p>
        </div>
    </aside>

    <section class="auth-panel">
        <div class="auth-panel-top">
            <a class="auth-mobile-brand" href="{{ route('home') }}">
                <img class="brand-logo" src="{{ asset('images/awitify-icon.png') }}" alt="" width="30" height="30">
                <span class="brand-name">awit<span>ify</span></span>
            </a>
            <a class="auth-back-link" href="{{ route('login') }}">&larr; Back to sign in</a>
        </div>

        <div class="auth-form-wrap">
            <h1>Verify it's you</h1>
            <p class="auth-form-intro">Open your authenticator app and enter the 6-digit code for Awitify. Lost your phone? Use one of your recovery codes instead.</p>

            @if($errors->any())
                <div class="auth-message auth-message-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form class="auth-form" method="post" action="{{ route('two-factor.verify') }}">
                @csrf
                <div class="form-field">
                    <label class="form-label" for="two-factor-code">Authentication code</label>
                    <input class="form-input @error('code') is-invalid @enderror" id="two-factor-code" name="code" type="text" autocomplete="one-time-code" autofocus required maxlength="32" placeholder="123456 or a recovery code">
                </div>
                <button class="auth-submit" type="submit">Verify and sign in</button>
            </form>
        </div>

        <div class="auth-footer">
            <span>&copy; {{ date('Y') }} Awitify</span>
            <a href="{{ route('login') }}">Use a different account</a>
        </div>
    </section>
</div>
@endsection