<?php

namespace App\Jobs;

use App\Models\VideoUpload;
use App\Services\ActivityLogger;
use App\Services\MaterialAlerts;
use App\Services\MaterialStorage;
use App\Services\TeacherScope;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class FinishVideoUpload implements ShouldQueue
{
    use Queueable;

    public int $timeout = 180;

    public function __construct(public string $uploadId) {}

    public function middleware(): array
    {
        return [(new WithoutOverlapping('finish-video:'.$this->uploadId))->dontRelease()->expireAfter(210)];
    }

    public function handle(TeacherScope $scopes, MaterialAlerts $alerts, MaterialStorage $storage, ActivityLogger $activity): void
    {
        $upload = VideoUpload::with(['owner', 'material'])->find($this->uploadId);
        if ($upload?->status !== 'processing' || ! $upload->material) {
            return;
        }

        $disk = Storage::disk('local');
        $temporary = $upload->directory().'/assembled.mp4';

        if (! $scopes->allows($upload->owner, $upload->subject_id)) {
            $this->markFailed($upload, 'scope_denied');

            return;
        }

        $output = fopen($disk->path($temporary), 'wb');
        if ($output === false) {
            throw new RuntimeException('Unable to assemble video.');
        }

        try {
            for ($index = 0; $index < $upload->chunks(); $index++) {
                $input = $disk->readStream($upload->directory().'/'.$index);
                if (! is_resource($input)) {
                    throw new RuntimeException('Video chunk is missing.');
                }
                try {
                    if (stream_copy_to_stream($input, $output) === false) {
                        throw new RuntimeException('Unable to copy video chunk.');
                    }
                } finally {
                    fclose($input);
                }
            }
        } finally {
            fclose($output);
        }

        clearstatcache(true, $disk->path($temporary));
        $size = $disk->size($temporary);
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($disk->path($temporary));
        $allowedMimes = ['video/mp4', 'video/x-m4v', 'video/quicktime', 'application/octet-stream'];
        if ($size !== (int) $upload->size) {
            $this->markFailed($upload, "size_mismatch:{$size}!={$upload->size}");

            return;
        }
        if (! in_array($mime, $allowedMimes, true)) {
            $this->markFailed($upload, "mime_rejected:{$mime}");

            return;
        }

        $probe = new Process([
            config('salashare.ffprobe', 'ffprobe'), '-v', 'error', '-protocol_whitelist', 'file', '-select_streams', 'v:0',
            '-show_entries', 'stream=codec_type', '-of', 'csv=p=0', $disk->path($temporary),
        ]);
        $probe->setTimeout(25)->run();

        if (! $probe->isSuccessful() || ! str_contains($probe->getOutput(), 'video')) {
            $this->markFailed($upload, 'ffprobe_failed:'.trim($probe->getErrorOutput()));

            return;
        }
        if (! $scopes->allows($upload->owner->refresh(), $upload->subject_id)) {
            $this->markFailed($upload, 'scope_denied_after_probe');

            return;
        }

        $uploadedToRemote = false;
        if ($storage->isLocalDisk()) {
            if (! $disk->setVisibility($temporary, 'private') || ! $disk->move($temporary, $upload->material->path)) {
                throw new RuntimeException('Unable to move the processed video.');
            }
        } else {
            $stream = $disk->readStream($temporary);
            if (! is_resource($stream)) {
                throw new RuntimeException('Unable to read assembled video.');
            }
            try {
                if (! $storage->disk()->writeStream($upload->material->path, $stream, ['mimetype' => 'video/mp4', 'ContentType' => 'video/mp4'])) {
                    throw new RuntimeException('Unable to upload the processed video.');
                }
                $uploadedToRemote = true;
            } finally {
                fclose($stream);
            }
        }

        try {
            DB::transaction(function () use ($upload): void {
                $upload->material->update(['status' => 'published']);
                $upload->update(['status' => 'ready']);
            }, 3);
        } catch (Throwable $exception) {
            if ($uploadedToRemote) {
                $storage->disk()->delete($upload->material->path);
            }
            throw $exception;
        }

        try {
            $disk->deleteDirectory($upload->directory());
        } catch (Throwable $exception) {
            report($exception);
        }
        $alerts->published($upload->material);
        $activity->record(
            'video.published',
            'Published video: '.$upload->title,
            'material',
            $upload->material->id,
            ['upload_id' => $upload->id, 'subject_id' => $upload->subject_id, 'size' => $upload->size],
            actor: $upload->owner,
        );
    }

    public function failed(?Throwable $exception): void
    {
        $upload = VideoUpload::with('material')->find($this->uploadId);

        if ($upload?->status === 'processing') {
            $this->markFailed($upload);
        }
    }

    private function markFailed(VideoUpload $upload, ?string $reason = null): void
    {
        DB::transaction(function () use ($upload): void {
            $upload->material?->update(['status' => 'failed']);
            $upload->update(['status' => 'failed']);
        }, 3);
        $disk = Storage::disk('local');
        if ($upload->material) {
            app(MaterialStorage::class)->disk()->delete($upload->material->path);
        }
        $disk->deleteDirectory($upload->directory());
        app(ActivityLogger::class)->record(
            'video.failed',
            'Video processing failed: '.$upload->title,
            'video_upload',
            $upload->id,
            array_filter([
                'material_id' => $upload->material_id,
                'subject_id' => $upload->subject_id,
                'reason' => $reason,
            ], fn ($v) => $v !== null),
            actor: $upload->owner,
        );
    }
}
