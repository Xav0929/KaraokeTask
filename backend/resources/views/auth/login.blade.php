@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<div class="auth-shell">
    @include('auth.partials.stage')
    <section class="auth-panel" aria-labelledby="auth-title">
        <div class="auth-panel-top">
            <div class="auth-panel-brand">
                <a href="{{ route('home') }}" class="auth-mobile-brand" aria-label="Singalong home">
                    <span class="brand-mark">♫</span>
                    <span>singalong<span class="brand-period">.</span></span>
                </a>
                <a href="{{ route('home') }}" class="auth-back-link"><span aria-hidden="true">←</span> Song library</a>
            </div>
            <nav class="auth-switcher" aria-label="Account access">
                <a href="{{ route('login') }}" aria-current="page" class="auth-switch-active">Sign in</a>
                <a href="{{ route('register') }}">Register</a>
            </nav>
        </div>
        <div class="auth-form-wrap">
            <h1 id="auth-title">Sign in</h1>
            <p class="auth-form-intro">Access your playlists, favorites, and song queue.</p>
            @if(session('status'))
                <div class="auth-message" role="status">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="auth-message auth-message-error" role="alert">Please check the highlighted {{ Str::plural('field', $errors->count()) }} below and try again.</div>
            @endif
            <form method="post" action="{{ route('login') }}" class="auth-form">
                @csrf
                <x-form-field
                    label="Email address"
                    name="email"
                    id="login-email"
                    type="email"
                    placeholder="you@example.com"
                    autocomplete="email"
                    maxlength="254"
                    :required="true"
                />
                <x-form-field
                    label="Password"
                    name="password"
                    id="login-password"
                    type="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    :password-toggle="true"
                    :required="true"
                />
                <div class="auth-form-options">
                    <label class="auth-check-label">
                        <input name="remember" type="checkbox" value="1" @checked(old('remember'))>
                        <span>Remember me</span>
                    </label>
                </div>
                <button class="auth-submit" type="submit">Sign in</button>
            </form>
        </div>
        <footer class="auth-footer">
            <span>New to Singalong? <a href="{{ route('register') }}">Create an account</a></span>
            <span>© 2026 Singalong</span>
        </footer>
    </section>
</div>
@endsection
