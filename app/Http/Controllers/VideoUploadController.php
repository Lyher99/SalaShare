<?php

namespace App\Http\Controllers;

use App\Jobs\FinishVideoUpload;
use App\Models\Material;
use App\Models\VideoUpload;
use App\Services\ActivityLogger;
use App\Services\MaterialStorage;
use App\Services\TeacherScope;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class VideoUploadController extends Controller
{
    public function store(Request $request, TeacherScope $scopes, MaterialStorage $materials, ActivityLogger $activity): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'original_name' => ['required', 'string', 'max:255', 'regex:/\.mp4\z/i'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'week' => ['nullable', 'integer', 'between:1,52'],
            'size' => ['required', 'integer', 'min:1', 'max:'.(config('salashare.video_max_kb') * 1024)],
            'year_only' => ['sometimes', 'boolean'],
        ]);
        abort_unless($scopes->allows($request->user(), (int) $data['subject_id']), 403);
        $data['week'] = isset($data['week']) && $data['week'] !== '' ? (int) $data['week'] : null;

        $upload = VideoUpload::create(collect($data)->except('year_only')->all() + [
            'user_id' => $request->user()->id,
            'only_academic_year_id' => $materials->currentYearId($request->boolean('year_only')),
        ]);
        $activity->record(
            'video.started',
            'Started video upload: '.$upload->title,
            'video_upload',
            $upload->id,
            ['subject_id' => $upload->subject_id, 'size' => $upload->size, 'week' => $upload->week],
            actor: $request->user(),
            request: $request,
        );

        return $this->status($upload, 201);
    }

    public function show(Request $request, VideoUpload $videoUpload, TeacherScope $scopes): JsonResponse
    {
        $this->authorizeUpload($request, $videoUpload, $scopes);

        return $this->status($videoUpload);
    }

    public function chunk(Request $request, VideoUpload $videoUpload, int $index, TeacherScope $scopes): JsonResponse
    {
        $this->authorizeUpload($request, $videoUpload, $scopes);
        $data = $request->validate(['chunk' => ['required', 'file', 'max:4096']]);

        try {
            return Cache::lock("video:{$videoUpload->id}", 120)->block(10, function () use ($videoUpload, $index, $data): JsonResponse {
                $videoUpload->refresh();
                abort_unless($videoUpload->status === 'receiving', 409);
                abort_if($index < 0 || $index >= $videoUpload->chunks() || $index > $videoUpload->received, 409);

                $expected = (int) min(VideoUpload::CHUNK_BYTES, $videoUpload->size - $index * VideoUpload::CHUNK_BYTES);
                if ($data['chunk']->getSize() !== $expected) {
                    throw ValidationException::withMessages(['chunk' => __('ui.video_chunk_invalid')]);
                }

                $disk = Storage::disk('local');
                $destination = $videoUpload->directory().'/'.$index;

                if ($index < $videoUpload->received) {
                    abort_unless($disk->exists($destination) &&
                        hash_file('sha256', $disk->path($destination)) === hash_file('sha256', $data['chunk']->getPathname()), 409);

                    return $this->status($videoUpload);
                }

                if ($disk->putFileAs($videoUpload->directory(), $data['chunk'], (string) $index) === false) {
                    throw new RuntimeException('Unable to store the video chunk.');
                }
                $videoUpload->update(['received' => $index + 1]);

                return $this->status($videoUpload);
            });
        } catch (LockTimeoutException) {
            abort(409);
        }
    }

    public function complete(Request $request, VideoUpload $videoUpload, TeacherScope $scopes, ActivityLogger $activity): JsonResponse
    {
        $this->authorizeUpload($request, $videoUpload, $scopes);

        $transitioned = false;
        $videoUpload = DB::transaction(function () use ($videoUpload, &$transitioned): VideoUpload {
            $upload = VideoUpload::lockForUpdate()->findOrFail($videoUpload->id);
            abort_if($upload->received !== $upload->chunks() || $upload->status === 'failed', 409);

            if ($upload->status === 'receiving') {
                $material = Material::create([
                    'subject_id' => $upload->subject_id, 'uploaded_by' => $upload->user_id,
                    'title' => $upload->title, 'description' => $upload->description, 'week' => $upload->week, 'type' => 'mp4',
                    'path' => 'materials/'.$upload->id.'.mp4', 'original_name' => $upload->original_name,
                    'size' => $upload->size, 'status' => 'processing', 'only_academic_year_id' => $upload->only_academic_year_id,
                ]);
                $upload->update(['material_id' => $material->id, 'status' => 'processing']);
                $transitioned = true;
            }

            return $upload;
        }, 3);

        if ($transitioned) {
            FinishVideoUpload::dispatch($videoUpload->id);
            $activity->record(
                'video.completed',
                'Queued video processing: '.$videoUpload->title,
                'video_upload',
                $videoUpload->id,
                ['material_id' => $videoUpload->material_id, 'subject_id' => $videoUpload->subject_id],
                actor: $request->user(),
                request: $request,
            );
        }

        return $this->status($videoUpload, 202);
    }

    private function authorizeUpload(Request $request, VideoUpload $upload, TeacherScope $scopes): void
    {
        abort_unless($upload->user_id === $request->user()->id, 404);
        abort_unless($scopes->allows($request->user(), $upload->subject_id), 403);
    }

    private function status(VideoUpload $upload, int $code = 200): JsonResponse
    {
        return response()->json([
            'id' => $upload->id, 'received' => $upload->received, 'chunk_bytes' => VideoUpload::CHUNK_BYTES,
            'chunks' => $upload->chunks(), 'status' => $upload->status,
        ], $code);
    }
}
