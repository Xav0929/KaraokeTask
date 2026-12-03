@extends('layouts.app')

@section('title', 'Account settings')

@section('content')
<section class="auth-card">
    <div class="eyebrow eyebrow-dark">YOUR ACCOUNT</div>
    <h1>Account settings</h1>
    <p>Update your profile. Use your current password only when setting a new password.</p>
    <form method="post" action="{{ route('account.update') }}" class="stack-form">
        @csrf @method('PUT')
        <label>Your name<input name="name" type="text" value="{{ old('name', auth()->user()->name) }}" minlength="2" maxlength="80" required></label>
        <label>Email address<input name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required></label>
        <label>Current password<input name="current_password" type="password" autocomplete="current-password"></label>
        <label>New password<input name="password" type="password" autocomplete="new-password" minlength="8"></label>
        <label>Confirm new password<input name="password_confirmation" type="password" autocomplete="new-password"></label>
        <button class="button" type="submit">Save changes</button>
    </form>
</section>
@endsection
