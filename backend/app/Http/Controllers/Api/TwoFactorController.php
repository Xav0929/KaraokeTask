<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\TwoFactor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    /** Start setup: needs the password, returns the setup key for the authenticator app. */
    public function enable(Request $request): JsonResponse
    {
        $this->checkPassword($request);
        $user = $request->user();
        abort_if($user->two_factor_confirmed_at, 409, 'Two-factor authentication is already on.');

        $secret = TwoFactor::newSecret();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return response()->json([
            'secret' => $secret,
            'otpauth_url' => TwoFactor::otpAuthUrl($user, $secret),
        ]);
    }

    /** Finish setup with a 6-digit code; returns the one-time recovery codes. */
    public function confirm(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['code' => ['required', 'string', 'max:16']]);
        abort_if($user->two_factor_confirmed_at || ! $user->two_factor_secret, 409, 'Start setup first.');

        $digits = (string) preg_replace('/\s+/', '', $data['code']);
        if (! preg_match('/^\d{6}$/', $digits) || ! TwoFactor::engine()->verifyKey($user->two_factor_secret, $digits, 1)) {
            throw ValidationException::withMessages(['code' => ['That code is not correct. Check your authenticator app and try again.']]);
        }

        $codes = TwoFactor::newRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        return response()->json(['recovery_codes' => $codes, 'two_factor_enabled' => true]);
    }

    public function regenerate(Request $request): JsonResponse
    {
        $this->checkPassword($request);
        $user = $request->user();
        abort_unless($user->two_factor_confirmed_at, 409, 'Two-factor authentication is not on.');

        $codes = TwoFactor::newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return response()->json(['recovery_codes' => $codes]);
    }

    /** Turn off. An active setup needs the password; cancelling an unfinished setup does not. */
    public function disable(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->two_factor_confirmed_at) {
            $this->checkPassword($request);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return response()->json(['two_factor_enabled' => false]);
    }

    private function checkPassword(Request $request): void
    {
        $data = $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => ['That password is not correct.']]);
        }
    }
}