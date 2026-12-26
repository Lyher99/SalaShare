<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Subject;
use App\Models\User;
use App\Models\VideoUpload;
use Database\Seeders\CatalogDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class VideoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_video_chunks_can_retry_and_only_one_processed_video_is_published(): void
    {
        Storage::fake('local');
        $this->seed(CatalogDemoSeeder::class);
        $subject = Subject::whereCode('CS101')->sole();
        $admin = User::factory()->create(['role' => 'admin']);
        $other = User::factory()->create(['role' => 'admin']);
        $fixture = tempnam(sys_get_temp_dir(), 'salashare-video-test-');

        try {
            (new Process(['ffmpeg', '-hide_banner', '-loglevel', 'error', '-f', 'lavfi', '-i', 'color=c=black:s=32x32:r=2', '-t', '1', '-an', '-f', 'mp4', '-y', $fixture]))->mustRun();
            $bytes = file_get_contents($fixture);
            $padding = VideoUpload::CHUNK_BYTES + 32 - strlen($bytes);
            $bytes .= pack('N', $padding).'free'.str_repeat("\0", $padding - 8);
            $first = substr($bytes, 0, VideoUpload::CHUNK_BYTES);
            $last = substr($bytes, VideoUpload::CHUNK_BYTES);
            $session = $this->actingAs($admin)->postJson(route('staff.videos.store'), [
                'title' => 'Demo video', 'original_name' => 'demo.mp4', 'subject_id' => $subject->id, 'week' => 2, 'size' => strlen($bytes),
            ])->assertCreated()->json('id');
            $chunkUrl = route('staff.videos.chunk', ['videoUpload' => $session, 'index' => 0]);
            $lastChunk = route('staff.videos.chunk', ['videoUpload' => $session, 'index' => 1]);
            $completeUrl = route('staff.videos.complete', $session);
            $this->actingAs($other)->postJson($completeUrl)->assertNotFound();
            $this->actingAs($admin)->postJson($completeUrl)->assertConflict();
            $this->postJson($lastChunk, ['chunk' => UploadedFile::fake()->createWithContent('part', $last)])->assertConflict();
            $this->postJson($chunkUrl, ['chunk' => UploadedFile::fake()->createWithContent('part', $first)])->assertOk()->assertJsonPath('received', 1);
            $this->getJson(route('staff.videos.show', $session))->assertOk()->assertJsonPath('received', 1);
            $this->postJson($chunkUrl, ['chunk' => UploadedFile::fake()->createWithContent('part', $first)])->assertOk()->assertJsonPath('received', 1);
            $this->postJson($lastChunk, ['chunk' => UploadedFile::fake()->createWithContent('part', $last)])->assertOk()->assertJsonPath('received', 2);

            $this->postJson($completeUrl)->assertAccepted();
            $this->postJson($completeUrl)->assertAccepted()->assertJsonPath('status', 'ready');
            $this->assertDatabaseCount('materials', 1);
            $material = Material::sole();
            $this->assertSame('published', $material->status);
            Storage::disk('local')->assertExists($material->path);
            $this->get(route('materials.preview', $material))->assertOk()->assertHeader('Content-Type', 'video/mp4');
        } finally {
            unlink($fixture);
        }
    }
}
