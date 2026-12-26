<?php

namespace App\Console\Commands;

use App\Models\VideoUpload;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class PruneVideoUploads extends Command
{
    protected $signature = 'salashare:prune-video-uploads';

    protected $description = 'Remove expired incomplete video uploads';

    public function handle(): int
    {
        $cutoff = now()->subDay();
        VideoUpload::query()->where('status', 'receiving')->where('updated_at', '<', $cutoff)
            ->eachById(function (VideoUpload $upload) use ($cutoff): void {
                Cache::lock("video:{$upload->id}", 120)->get(function () use ($upload, $cutoff): void {
                    if ($upload->refresh()->status === 'receiving' && $upload->updated_at->lt($cutoff)) {
                        Storage::disk('local')->deleteDirectory($upload->directory());
                        $upload->delete();
                    }
                });
            });

        return self::SUCCESS;
    }
}
