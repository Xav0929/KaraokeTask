@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<div class="auth-shell">
    @include('auth.partials.stage')
    <section class="auth-panel" aria-labelledby="auth-title">
        <div class="auth-panel-top">
            <a href="{{ route('home') }}" class="auth-back-link"><span aria-hidden="true">←</span> Back to karaoke</a>
            <nav class="auth-switcher" aria-label="Account access">
                <a href="{{ route('login') }}" aria-current="page" class="auth-switch-active">Sign in</a>
                <a href="{{ route('register') }}">Create account</a>
            </nav>
        </div>
        <div class="auth-form-wrap">
            <div class="auth-form-kicker">WELCOME BACK</div>
            <h2 id="auth-title">Come on in.</h2>
            <p class="auth-form-intro">Your next favorite song is right where you left it.</p>
            @if(session('status'))
                <div class="auth-message" role="status">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="auth-message auth-message-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="post" action="{{ route('login') }}" class="auth-form">
                @csrf
                <label class="auth-field"><span>Email address</span><input name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="you@example.com" required></label>
                <label class="auth-field"><span>Password</span><span class="auth-password-control"><input name="password" type="password" autocomplete="current-password" placeholder="Enter your password" data-password-input required><button class="auth-password-toggle" type="button" aria-label="Show password" data-password-toggle>Show</button></span></label>
                <div class="auth-form-options"><label class="auth-check-label"><input name="remember" type="checkbox" value="1"><span>Remember me</span></label></div>
                <button class="auth-submit" type="submit">Sign in <span aria-hidden="true">→</span></button>
            </form>
            <div class="auth-account-note"><span class="auth-note-icon">✓</span><p><strong>Your account, across devices</strong><br>Playlists, favorites, and your queue are shared with the mobile app.</p></div>
        </div>
        <footer class="auth-footer"><span>© 2026 Singalong Karaoke</span><a href="{{ route('home') }}">Explore the song library <span aria-hidden="true">→</span></a></footer>
    </section>
</div>
@push('scripts')
<script>
document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    toggle.addEventListener('click', () => {
        const input = toggle.closest('.auth-password-control').querySelector('[data-password-input]');
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        toggle.textContent = visible ? 'Hide' : 'Show';
        toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    });
});
</script>
@endpush
@endsection
