<?php

namespace App\Console\Commands;

use App\Services\YoutubeInfo;
use Illuminate\Console\Command;

class PeekYoutube extends Command
{
    protected $signature = 'youtube:peek {ids* : YouTube links or video IDs}';

    protected $description = 'Show the title, channel and embed status of YouTube videos';

    public function handle(): int
    {
        $rows = [];

        foreach ($this->argument('ids') as $input) {
            $id = YoutubeInfo::extractId($input);
            $info = YoutubeInfo::lookup($id);
            $rows[] = [$id, $info['status'], $info['title'] ?? '', $info['channel'] ?? ''];
            $error ??= $info['error'] ?? null;
        }

        $this->table(['ID', 'Status', 'Title', 'Channel'], $rows);

        if (! empty($error)) {
            $this->error($error);
        }

        return self::SUCCESS;
    }
}