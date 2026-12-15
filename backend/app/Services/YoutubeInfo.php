<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class YoutubeInfo
{
    /** Accepts an 11-character ID or a youtube.com / youtu.be link and returns the ID. */
    public static function extractId(string $input): string
    {
        $input = trim($input);
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $input)) {
            return $input;
        }

        $parts = parse_url($input);
        if (! $parts || empty($parts['host'])) {
            return $input;
        }

        $host = strtolower($parts['host']);
        if (str_contains($host, 'youtu.be')) {
            return substr(trim($parts['path'] ?? '', '/'), 0, 11);
        }
        if (str_contains($host, 'youtube.com')) {
            parse_str($parts['query'] ?? '', $query);
            if (! empty($query['v'])) {
                return (string) $query['v'];
            }
            if (preg_match('#/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})#', $parts['path'] ?? '', $m)) {
                return $m[1];
            }
        }

        return $input;
    }

    /** status: ok | blocked (private, removed or embedding off) | offline | invalid */
    public static function lookup(string $videoId): array
    {
        if (! preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId)) {
            return ['status' => 'invalid'];
        }

        try {
            $res = Http::timeout(6)->get('https://www.youtube.com/oembed', [
                'url' => self::link($videoId),
                'format' => 'json',
            ]);
        } catch (\Throwable $e) {
            return ['status' => 'offline', 'error' => $e->getMessage()];
        }

        if (in_array($res->status(), [401, 403, 404], true)) {
            return ['status' => 'blocked'];
        }
        if (! $res->ok()) {
            return ['status' => 'offline'];
        }

        return ['status' => 'ok', 'title' => $res->json('title'), 'channel' => $res->json('author_name')];
    }

    public static function credit(string $channel): string
    {
        return 'Karaoke track by '.$channel.' on YouTube. Lyrics not stored.';
    }

    public static function link(string $videoId): string
    {
        return 'https://www.youtube.com/watch?v='.$videoId;
    }
}