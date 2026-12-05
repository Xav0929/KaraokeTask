@extends('layouts.app')

@section('title', 'Account settings')

@section('content')
<section class="page-heading">
    <div class="eyebrow eyebrow-dark">YOUR ACCOUNT</div>
    <h1>Account settings</h1>
    <p>Update your profile details or change your password. Account changes sync automatically with the mobile app.</p>
</section>

<div class="settings-layout">
    <section class="panel settings-panel" aria-labelledby="profile-settings-title">
        <div class="settings-panel-header">
            <div class="eyebrow eyebrow-dark">PROFILE</div>
            <h2 id="profile-settings-title">Profile information</h2>
            <p class="settings-intro">Update the display name and email address associated with your Singalong account.</p>
        </div>

        <form method="post" action="{{ route('account.update') }}" class="stack-form">
            @csrf
            @method('PUT')
            <x-form-field
                label="Your name"
                name="name"
                id="account-name"
                type="text"
                :value="auth()->user()->name"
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
                :value="auth()->user()->email"
                placeholder="you@example.com"
                autocomplete="email"
                maxlength="254"
                :required="true"
            />
            <div class="form-actions">
                <button class="button" type="submit">Update profile</button>
            </div>
        </form>
    </section>

    <section class="panel settings-panel" aria-labelledby="password-settings-title">
        <div class="settings-panel-header">
            <div class="eyebrow eyebrow-dark">SECURITY</div>
            <h2 id="password-settings-title">Change password</h2>
            <p class="settings-intro">Choose a strong password to keep your playlists, favorites, and queue protected.</p>
        </div>

        <div class="settings-note">
            Your current password is only required when setting a new password. Leave this section untouched if you are only updating your profile information.
        </div>

        <form method="post" action="{{ route('account.update') }}" class="stack-form">
            @csrf
            @method('PUT')
            <input type="hidden" name="name" value="{{ auth()->user()->name }}">
            <input type="hidden" name="email" value="{{ auth()->user()->email }}">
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
            <div class="form-actions">
                <button class="button" type="submit">Update password</button>
            </div>
        </form>
    </section>
</div>
@endsection
