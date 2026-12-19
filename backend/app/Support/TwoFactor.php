<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactor
{
    public const ISSUER = 'Awitify';

    public static function engine(): Google2FA
    {
        return new Google2FA();
    }

    public static function newSecret(): string
    {
        return self::engine()->generateSecretKey(32);
    }

    public static function otpAuthUrl(User $user, string $secret): string
    {
        return self::engine()->getQRCodeUrl(self::ISSUER, $user->email, $secret);
    }

    /** SVG markup for the QR code, or null when the optional QR package is not installed. */
    public static function qrSvg(string $text): ?string
    {
        if (! class_exists(\chillerlan\QRCode\QRCode::class)) {
            return null;
        }

        try {
            $options = new \chillerlan\QRCode\QROptions([
                'outputType' => 'svg',
                'outputBase64' => false,
                'imageBase64' => false,
                'addQuietzone' => true,
            ]);
            $out = (string) (new \chillerlan\QRCode\QRCode($options))->render($text);
        } catch (\Throwable) {
            return null;
        }

        if (str_starts_with($out, 'data:')) {
            $out = (string) base64_decode(substr($out, (int) strpos($out, ',') + 1));
        }
        $out = preg_replace('/^<\?xml.*?\?>\s*/s', '', $out) ?? $out;

        return str_starts_with(ltrim($out), '<') ? $out : null;
    }

    /** @return list<string> */
    public static function newRecoveryCodes(): array
    {
        return collect(range(1, 8))
            ->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))
            ->all();
    }

    /** Accepts a 6-digit app code or a one-time recovery code. */
    public static function verify(User $user, string $input): bool
    {
        $input = trim($input);
        if ($input === '' || ! $user->two_factor_secret) {
            return false;
        }

        $digits = preg_replace('/\s+/', '', $input);
        if (preg_match('/^\d{6}$/', (string) $digits)) {
            if (! self::engine()->verifyKey($user->two_factor_secret, $digits, 1)) {
                return false;
            }

            // A code works once (best effort: needs a cache that persists between requests).
            return Cache::add("two_factor_used:{$user->id}:{$digits}", true, 120);
        }

        $candidate = Str::lower($input);
        $codes = $user->two_factor_recovery_codes ?? [];
        foreach ($codes as $i => $code) {
            if (hash_equals((string) $code, $candidate)) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }
}