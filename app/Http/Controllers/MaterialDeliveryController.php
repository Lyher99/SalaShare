<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Services\MaterialStorage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

class MaterialDeliveryController extends Controller
{
    public function __construct(private readonly MaterialStorage $storage) {}

    public function download(int $material): Response
    {
        return $this->deliver($material, false);
    }

    public function preview(int $material): Response
    {
        return $this->deliver($material, true);
    }

    private function deliver(int $id, bool $inline): Response
    {
        $material = Material::query()->visible()->findOrFail($id);
        abort_if($material->type === 'text' || ! $material->path, 404);
        abort_if($inline && ! in_array($material->type, ['pdf', 'mp4', 'jpg', 'png'], true), 404);
        abort_if(! $inline && $material->type === 'mp4' && ! config('salashare.video_downloads'), 404);

        $disk = $this->storage->disk();
        abort_unless($disk->exists($material->path), 404);

        $original = str_replace(['/', '\\', "\r", "\n", "\0"], '_', $material->original_name ?? ('material.'.$material->type));
        $fallback = str_replace(['%', '/', '\\'], '_', Str::ascii($original));
        $disposition = HeaderUtils::makeDisposition($inline ? 'inline' : 'attachment', $original, $fallback ?: 'material.'.$material->type);
        $headers = [
            'Content-Disposition' => $disposition,
            'Content-Type' => Material::MIME_TYPES[$material->type],
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        $hasRange = request()->headers->has('Range');
        if (! $inline && request()->isMethod('GET') && ! $hasRange) {
            $material->downloadLogs()->create(['created_at' => now()]);
        }

        if ($this->storage->isLocalDisk()) {
            if (config('salashare.accel_redirect')) {
                return response('', 200, $headers + ['X-Accel-Redirect' => '/_private_uploads/'.implode('/', array_map('rawurlencode', explode('/', $material->path)))]);
            }

            return response()->file($disk->path($material->path), $headers);
        }

        $totalSize = (int) ($material->size ?: $disk->size($material->path));
        if ($inline && $hasRange && $totalSize > 0 && preg_match('/\Abytes=(\d*)-(\d*)\z/', (string) request()->header('Range'), $matches)) {
            $start = $matches[1] === '' ? 0 : (int) $matches[1];
            $end = $matches[2] === '' ? $totalSize - 1 : min((int) $matches[2], $totalSize - 1);

            if ($matches[1] === '' && $matches[2] !== '') {
                $suffix = (int) $matches[2];
                $start = max(0, $totalSize - $suffix);
                $end = $totalSize - 1;
            }

            if ($start >= $totalSize || $start > $end) {
                return response('', 416, ['Content-Range' => "bytes */{$totalSize}"]);
            }

            $length = $end - $start + 1;
            $streamHeaders = $headers + [
                'Accept-Ranges' => 'bytes',
                'Content-Range' => "bytes {$start}-{$end}/{$totalSize}",
                'Content-Length' => (string) $length,
            ];

            if (method_exists($disk, 'getClient')) {
                $bucket = config("filesystems.disks.{$this->storage->diskName()}.bucket");
                $result = $disk->getClient()->getObject([
                    'Bucket' => $bucket,
                    'Key' => $material->path,
                    'Range' => "bytes={$start}-{$end}",
                ]);
                $body = $result['Body'];

                return response()->stream(function () use ($body): void {
                    while (! $body->eof()) {
                        echo $body->read(65536);
                    }
                }, 206, $streamHeaders);
            }

            $stream = $disk->readStream($material->path);
            if (is_resource($stream)) {
                return response()->stream(function () use ($stream, $start, $length): void {
                    try {
                        $remainingToSkip = $start;
                        while ($remainingToSkip > 0 && ! feof($stream)) {
                            $chunk = fread($stream, min(65536, $remainingToSkip));
                            if ($chunk === false || $chunk === '') {
                                break;
                            }
                            $remainingToSkip -= strlen($chunk);
                        }
                        $remaining = $length;
                        while ($remaining > 0 && ! feof($stream)) {
                            $chunk = fread($stream, min(65536, $remaining));
                            if ($chunk === false || $chunk === '') {
                                break;
                            }
                            echo $chunk;
                            $remaining -= strlen($chunk);
                        }
                    } finally {
                        fclose($stream);
                    }
                }, 206, $streamHeaders);
            }
        }

        return $disk->response($material->path, $original, $headers + ['Accept-Ranges' => 'bytes'], $inline ? 'inline' : 'attachment');
    }
}
