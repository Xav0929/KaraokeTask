@extends('layouts.app')

@section('title', 'Create account')

@section('content')
<div class="auth-shell">
    @include('auth.partials.stage')
    <section class="auth-panel" aria-labelledby="auth-title">
        <div class="auth-panel-top">
            <a href="{{ route('home') }}" class="auth-back-link"><span aria-hidden="true">←</span> Back to karaoke</a>
            <nav class="auth-switcher" aria-label="Account access">
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('register') }}" aria-current="page" class="auth-switch-active">Create account</a>
            </nav>
        </div>
        <div class="auth-form-wrap">
            <div class="auth-form-kicker">MAKE IT YOURS</div>
            <h2 id="auth-title">Create your account</h2>
            <p class="auth-form-intro">Save your favorites and keep your karaoke night in tune.</p>
            @if($errors->any())
                <div class="auth-message auth-message-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="post" action="{{ route('register') }}" class="auth-form">
                @csrf
                <label class="auth-field"><span>Your name</span><input name="name" type="text" value="{{ old('name') }}" autocomplete="name" minlength="2" maxlength="80" placeholder="How should we call you?" required></label>
                <label class="auth-field"><span>Email address</span><input name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="you@example.com" required></label>
                <label class="auth-field"><span>Password</span><span class="auth-password-control"><input name="password" type="password" autocomplete="new-password" minlength="8" placeholder="At least 8 characters" data-password-input required><button class="auth-password-toggle" type="button" aria-label="Show password" data-password-toggle>Show</button></span></label>
                <label class="auth-field"><span>Confirm password</span><input name="password_confirmation" type="password" autocomplete="new-password" minlength="8" placeholder="Enter your password again" data-password-input required></label>
                <button class="auth-submit" type="submit">Create account <span aria-hidden="true">→</span></button>
            </form>
            <div class="auth-account-note"><span class="auth-note-icon">✓</span><p><strong>Made for your karaoke night</strong><br>One account keeps your songs and setlists in sync across web and mobile.</p></div>
        </div>
        <footer class="auth-footer"><span>© 2026 Singalong Karaoke</span><a href="{{ route('home') }}">Explore the song library <span aria-hidden="true">→</span></a></footer>
    </section>
</div>
@push('scripts')
<script>
document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    toggle.addEventListener('click', () => {
        const inputs = toggle.closest('form').querySelectorAll('[data-password-input]');
        const visible = inputs[0].type === 'password';
        inputs.forEach((input) => { input.type = visible ? 'text' : 'password'; });
        toggle.textContent = visible ? 'Hide' : 'Show';
        toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    });
});
</script>
@endpush
@endsection
