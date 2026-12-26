<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaterialDiskTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_preview_download_and_delete_material_on_s3_disk(): void
    {
        Storage::fake('s3');
        config([
            'salashare.materials_disk' => 's3',
            'salashare.accel_redirect' => true,
        ]);

        $admin = User::factory()->create(['role' => User::ADMIN]);
        $subject = Subject::create(['code' => 'CS201', 'name_en' => 'Algorithms', 'name_km' => 'ក្បួនដោះស្រាយ']);
        $pdf = UploadedFile::fake()->createWithContent('lecture.pdf', "%PDF-1.4\n%SalaShare S3\n%%EOF");

        $this->actingAs($admin)->post(route('staff.materials.store'), [
            'subject_id' => $subject->id,
            'title' => 'Lecture 1',
            'week' => 1,
            'file' => $pdf,
        ])->assertRedirect(route('staff.materials.index'));

        $material = Material::firstOrFail();
        Storage::disk('s3')->assertExists($material->path);

        $preview = $this->get(route('materials.preview', $material))->assertOk();
        $this->assertFalse($preview->headers->has('X-Accel-Redirect'));
        $this->assertStringContainsString('inline', (string) $preview->headers->get('Content-Disposition'));

        $download = $this->get(route('materials.download', $material))->assertOk();
        $this->assertFalse($download->headers->has('X-Accel-Redirect'));
        $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));
        $this->assertDatabaseHas('download_logs', ['material_id' => $material->id]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $this->actingAs($admin)->delete(route('staff.materials.destroy', $material))
            ->assertRedirect(route('staff.materials.index'));
        Storage::disk('s3')->assertMissing($material->path);
        $this->assertDatabaseMissing('materials', ['id' => $material->id]);
    }
}
