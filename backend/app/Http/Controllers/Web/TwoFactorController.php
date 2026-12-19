<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    private const MAX_TRIES = 5;
    private const WINDOW_SECONDS = 600;

    /* ---------- sign-in step ---------- */

    public function challengeForm(Request $request): View|RedirectResponse
    {
        return $this->pendingUser($request) ? view('auth.two-factor') : redirect()->route('login');
    }

    public function challenge(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Your sign-in expired. Please sign in again.']);
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:32']]);

        if (! TwoFactor::verify($user, $data['code'])) {
            $tries = (int) $request->session()->get('two_factor.tries', 0) + 1;
            if ($tries >= self::MAX_TRIES) {
                $this->forget($request);

                return redirect()->route('login')->withErrors(['email' => 'Too many incorrect codes. Please sign in again.']);
            }
            $request->session()->put('two_factor.tries', $tries);

            throw ValidationException::withMessages(['code' => 'That code is not correct. Please try again.']);
        }

        $remember = (bool) $request->session()->get('two_factor.remember', false);
        $this->forget($request);
        Auth::login($user, $remember);
        $request->session()->regenerate();

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('home'));
    }

    /* ---------- account settings ---------- */

    public function enable(Request $request): RedirectResponse
    {
        $request->validate(['two_factor_password' => ['required', 'current_password']], [], ['two_factor_password' => 'password']);

        $user = $request->user();
        if (! $user->two_factor_confirmed_at) {
            $user->forceFill([
                'two_factor_secret' => TwoFactor::newSecret(),
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();
        }

        return back()->with('status', 'Scan the QR code, then enter the 6-digit code to finish.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate(['code' => ['required', 'string', 'max:16']]);

        if ($user->two_factor_confirmed_at || ! $user->two_factor_secret) {
            return back();
        }

        $digits = (string) preg_replace('/\s+/', '', $data['code']);
        if (! preg_match('/^\d{6}$/', $digits) || ! TwoFactor::engine()->verifyKey($user->two_factor_secret, $digits, 1)) {
            throw ValidationException::withMessages(['code' => 'That code is not correct. Check your authenticator app and try again.']);
        }

        $codes = TwoFactor::newRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        return back()->with('status', 'Two-factor authentication is on.')->with('recovery_codes', $codes);
    }

    public function regenerate(Request $request): RedirectResponse
    {
        $request->validate(['two_factor_password' => ['required', 'current_password']], [], ['two_factor_password' => 'password']);

        $user = $request->user();
        if (! $user->two_factor_confirmed_at) {
            return back();
        }

        $codes = TwoFactor::newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return back()->with('status', 'New recovery codes created. The old ones no longer work.')->with('recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Cancelling an unfinished setup needs no password; turning off an active one does.
        if ($user->two_factor_confirmed_at) {
            $request->validate(['two_factor_password' => ['required', 'current_password']], [], ['two_factor_password' => 'password']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return back()->with('status', 'Two-factor authentication is off.');
    }

    /* ---------- helpers ---------- */

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('two_factor.id');
        $at = (int) $request->session()->get('two_factor.at', 0);

        if (! $id || now()->timestamp - $at > self::WINDOW_SECONDS) {
            $this->forget($request);

            return null;
        }

        $user = User::find($id);
        if (! $user || ! $user->is_active || ! $user->two_factor_confirmed_at) {
            $this->forget($request);

            return null;
        }

        return $user;
    }

    private function forget(Request $request): void
    {
        $request->session()->forget(['two_factor.id', 'two_factor.at', 'two_factor.remember', 'two_factor.tries']);
    }
}