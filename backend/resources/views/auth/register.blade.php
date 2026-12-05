@extends('layouts.app')

@section('title', 'Create account')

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
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('register') }}" aria-current="page" class="auth-switch-active">Register</a>
            </nav>
        </div>
        <div class="auth-form-wrap">
            <h1 id="auth-title">Create account</h1>
            <p class="auth-form-intro">Save favorites, create playlists, and sync your queue.</p>
            @if($errors->any())
                <div class="auth-message auth-message-error" role="alert">Please check the highlighted {{ Str::plural('field', $errors->count()) }} below and try again.</div>
            @endif
            <form method="post" action="{{ route('register') }}" class="auth-form">
                @csrf
                <x-form-field
                    label="Name"
                    name="name"
                    id="register-name"
                    type="text"
                    placeholder="Your name"
                    autocomplete="name"
                    minlength="2"
                    maxlength="80"
                    :required="true"
                />
                <x-form-field
                    label="Email address"
                    name="email"
                    id="register-email"
                    type="email"
                    placeholder="you@example.com"
                    autocomplete="email"
                    maxlength="254"
                    :required="true"
                />
                <x-form-field
                    label="Password"
                    name="password"
                    id="register-password"
                    type="password"
                    placeholder="At least 8 characters"
                    hint="Use at least 8 characters."
                    autocomplete="new-password"
                    minlength="8"
                    :password-toggle="true"
                    :required="true"
                />
                <x-form-field
                    label="Confirm password"
                    name="password_confirmation"
                    id="register-password-confirmation"
                    type="password"
                    placeholder="Re-enter your password"
                    autocomplete="new-password"
                    minlength="8"
                    :password-toggle="true"
                    confirm-target="register-password"
                    :required="true"
                />
                <button class="auth-submit" type="submit">Create account</button>
            </form>
        </div>
        <footer class="auth-footer">
            <span>Already have an account? <a href="{{ route('login') }}">Sign in</a></span>
            <span>© 2026 Singalong</span>
        </footer>
    </section>
</div>
@endsection
