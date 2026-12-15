<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (['Pop', 'OPM', 'Rock', 'Classics', 'Jazz', 'Disco', 'R&B'] as $name) {
            Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }

        $this->seedSongs();
        $this->seedYoutubeSongs();
    }

    /** Karaoke videos played through the official YouTube embed. Add one line per song. */
    private function seedYoutubeSongs(): void
    {
        // [title, artist, category, language, YouTube link or ID, length in seconds (or null)]
        $list = [
            ['Mahal Magmahal', 'Esremborak', 'OPM', 'Tagalog', 'sK9eNopeim4', null],
            ["I'll Never Go", 'Erik Santos', 'OPM', 'English', '6FSiaetEdmc', null],
            ['Be My Lady', 'Martin Nievera', 'OPM', 'English', 'UclCZ6Si7kY', null],
            ['Iris', 'Goo Goo Dolls', 'Rock', 'English', 'FejKwi2hWVc', null],
            ['The Day You Said Goodnight', 'Hale', 'OPM', 'English', 'iEHbaTpc19A', null],
            ['How Do You Heal A Broken Heart', 'Chris Walker', 'Pop', 'English', 'j33QgSgB2QE', null],
            ["There's No Easy Way", 'James Ingram', 'R&B', 'English', 'Tr_vcq7kVng', null],
        ];

        foreach ($list as [$title, $artist, $category, $language, $link, $seconds]) {
            $id = \App\Services\YoutubeInfo::extractId($link);
            $info = \App\Services\YoutubeInfo::lookup($id);

            if (in_array($info['status'], ['blocked', 'invalid'], true)) {
                $this->command?->warn("Skipped {$title}: the video cannot be embedded.");

                continue;
            }

            DB::table('songs')->updateOrInsert(
                ['title' => $title, 'artist' => $artist],
                [
                    'category_id' => Category::where('slug', Str::slug($category))->value('id'),
                    'language' => $language,
                    ...($seconds ? ['duration_seconds' => $seconds] : []),
                    'media_provider' => 'youtube',
                    'media_reference' => $id,
                    'license_name' => $info['status'] === 'ok'
                        ? Str::limit(\App\Services\YoutubeInfo::credit($info['channel']), 160, '')
                        : 'Karaoke track on YouTube (official embed). Lyrics not stored.',
                    'license_url' => \App\Services\YoutubeInfo::link($id),
                    'rights_verified_at' => now(),
                    'is_published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        }
    }

    private function seedSongs(): void
    {
        // Paste the YouTube video ID (the part after v=) of a karaoke/instrumental video.
        $videoIds = [
            'Bahay Kubo' => 'TQPc8hjQtR8',
            'Auld Lang Syne' => '',
            'Jingle Bells' => '',
            'Amazing Grace' => '',
        ];

        // Start time of each lyric line in milliseconds, per song (edit after watching the video).
        $times = [
            'Bahay Kubo' => [5000, 9000, 13000, 17000, 21000, 25000, 29000, 33000],
        ];

        // Uploader of each karaoke video, shown as a credit in the player.
        $credits = [
            'Bahay Kubo' => 'Harana Karaoke',
        ];

        // Length in seconds, shown in the Length column.
        $durations = [
            'Bahay Kubo' => 136,
            'Amazing Grace' => 200,
            'Auld Lang Syne' => 150,
            'Jingle Bells' => 130,
        ];

        $songs = [
            ['Bahay Kubo', 'Traditional', 'OPM', 'Tagalog', [
                'Bahay kubo, kahit munti',
                'Ang halaman doon ay sari-sari',
                "Singkamas at talong, sigarilyas at mani",
                'Sitaw, bataw, patani',
                "Kundol, patola, upo't kalabasa",
                'At saka meron pang labanos, mustasa',
                'Sibuyas, kamatis, bawang at luya',
                'Sa paligid-ligid ay puno ng linga',
            ]],
            ['Auld Lang Syne', 'Robert Burns (traditional)', 'Classics', 'English', [
                'Should auld acquaintance be forgot,',
                'and never brought to mind?',
                'Should auld acquaintance be forgot,',
                'and days of auld lang syne?',
                'For auld lang syne, my dear,',
                'for auld lang syne,',
                "we'll take a cup of kindness yet,",
                'for auld lang syne.',
            ]],
            ['Jingle Bells', 'James Lord Pierpont', 'Classics', 'English', [
                'Dashing through the snow',
                'In a one-horse open sleigh',
                "O'er the fields we go",
                'Laughing all the way',
                'Jingle bells, jingle bells,',
                'Jingle all the way',
                'Oh what fun it is to ride',
                'In a one-horse open sleigh',
            ]],
            ['Amazing Grace', 'John Newton', 'Classics', 'English', [
                'Amazing grace, how sweet the sound',
                'That saved a wretch like me',
                'I once was lost, but now am found',
                'Was blind, but now I see',
            ]],
        ];

        foreach ($songs as [$title, $artist, $category, $language, $lines]) {
            $videoId = $videoIds[$title] ?? '';

            DB::table('songs')->updateOrInsert(
                ['title' => $title, 'artist' => $artist],
                [
                    'category_id' => Category::where('slug', Str::slug($category))->value('id'),
                    'language' => $language,
                    'duration_seconds' => $durations[$title] ?? null,
                    'media_provider' => $videoId !== '' ? 'youtube' : null,
                    'media_reference' => $videoId !== '' ? $videoId : null,
                    'license_name' => isset($credits[$title])
                        ? 'Public domain song. Karaoke track by '.$credits[$title].' on YouTube.'
                        : 'Public domain song (traditional/pre-1930)',
                    'license_url' => $videoId !== '' ? 'https://www.youtube.com/watch?v='.$videoId : null,
                    'rights_verified_at' => now(),
                    'is_published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );

            $songId = DB::table('songs')
                ->where('title', $title)->where('artist', $artist)->value('id');

            DB::table('lyric_cues')->where('song_id', $songId)->delete();

            foreach ($lines as $i => $text) {
                DB::table('lyric_cues')->insert([
                    'song_id' => $songId,
                    'time_ms' => ($times[$title][$i] ?? (2000 + $i * 4000)),
                    'text' => $text,
                    'position' => $i + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Third-party karaoke video, played through the official YouTube embed. No lyrics stored.
        DB::table('songs')->updateOrInsert(
            ['title' => 'You And Me', 'artist' => 'Lifehouse'],
            [
                'category_id' => Category::where('slug', Str::slug('Pop'))->value('id'),
                'language' => 'English',
                'media_provider' => 'youtube',
                'media_reference' => 'X-bdC2mfx1I',
                'duration_seconds' => 207,
                'license_name' => 'Karaoke track by Karaoke All-Stars on YouTube. Lyrics not stored.',
                'license_url' => 'https://www.youtube.com/watch?v=X-bdC2mfx1I',
                'rights_verified_at' => now(),
                'is_published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );
    }
}
