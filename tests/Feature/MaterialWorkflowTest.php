<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Faculty;
use App\Models\Material;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use Database\Seeders\CatalogDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaterialWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_upload_search_download_and_rollover(): void
    {
        Storage::fake('local');
        $this->seed(CatalogDemoSeeder::class);
        $subject = Subject::whereCode('CS101')->sole();
        $unassigned = Subject::whereCode('BUS101')->sole();
        $faculty = Faculty::whereNameEn('Technology')->sole();
        $year = AcademicYear::create(['name' => '2026–2027', 'is_current' => true]);
        $teacher = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        TeacherAssignment::create([
            'academic_year_id' => $year->id, 'user_id' => $teacher->id, 'scope_type' => 'faculty', 'scope_id' => $faculty->id,
        ]);
        $pdf = fn () => UploadedFile::fake()->createWithContent('មេរៀន.pdf', "%PDF-1.7\n%%EOF");
        $data = ['subject_id' => $subject->id, 'title' => 'Pointers worksheet', 'week' => 2, 'file' => $pdf()];

        $this->actingAs($teacher)->post(route('staff.materials.store'), $data)->assertRedirect(route('staff.materials.index'));
        $this->post(route('staff.materials.store'), array_replace($data, ['subject_id' => $unassigned->id, 'file' => $pdf()]))->assertForbidden();
        $this->post(route('staff.materials.store'), array_replace($data, [
            'title' => 'Exam schedule', 'year_only' => '1', 'file' => $pdf(),
        ]))->assertRedirect(route('staff.materials.index'));
        $worksheet = Material::whereTitle('Pointers worksheet')->sole();
        $exam = Material::whereTitle('Exam schedule')->sole();
        Storage::disk('local')->assertExists($worksheet->path);

        $this->actingAs($other)->delete(route('staff.materials.destroy', $worksheet))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.years.store'), ['name' => '2027–2028', 'previous_year_id' => $year->id])->assertSessionHasNoErrors();
        $this->post(route('admin.years.store'), ['name' => '2027–2028', 'previous_year_id' => $year->id])->assertSessionHasNoErrors();
        $this->assertSame(1, AcademicYear::where('is_current', true)->count());
        $this->assertDatabaseCount('teacher_assignments', 2);

        auth()->logout();
        $this->get(route('subjects.show', $subject))->assertOk()->assertSee('Pointers worksheet')->assertDontSee('Exam schedule');
        $this->get(route('home'))->assertOk()->assertDontSee('Pointers worksheet');
        $this->get(route('uploads.index'))->assertOk()->assertSee('Pointers worksheet')->assertDontSee('Exam schedule');
        $this->get(route('home', ['q' => 'pointers']))->assertOk()->assertSee('Pointers worksheet')->assertDontSee('Exam schedule');
        $this->get(route('materials.download', $worksheet))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('materials.download', $exam))->assertNotFound();
        $this->head(route('materials.download', $worksheet))->assertOk();
        $this->get(route('materials.preview', $worksheet))->assertOk();
        $this->get(route('materials.download', $worksheet), ['Range' => 'bytes=0-3']);
        $this->assertDatabaseCount('download_logs', 1);

        $this->actingAs($teacher)->patch(route('staff.materials.update', $worksheet), [
            'title' => $worksheet->title, 'week' => 2, 'hidden' => '1',
        ])->assertRedirect();
        $this->get(route('materials.preview', $worksheet))->assertNotFound();
        $this->get(route('materials.download', $worksheet))->assertNotFound();
    }

    public function test_a_document_with_mismatched_contents_is_rejected(): void
    {
        Storage::fake('local');
        $this->seed(CatalogDemoSeeder::class);
        $subject = Subject::whereCode('CS101')->sole();
        $admin = User::factory()->create(['role' => 'admin']);
        $path = tempnam(sys_get_temp_dir(), 'salashare-test-');
        file_put_contents($path, 'plain text');

        try {
            $this->actingAs($admin)->post(route('staff.materials.store'), [
                'subject_id' => $subject->id, 'title' => 'Wrong contents', 'week' => 1,
                'file' => new UploadedFile($path, 'example.pdf', 'application/pdf', UPLOAD_ERR_OK, true),
            ])->assertSessionHasErrors('file');
        } finally {
            unlink($path);
        }
        $this->assertDatabaseCount('materials', 0);
    }

    public function test_teacher_sees_assigned_subjects_and_can_quick_toggle_own_material(): void
    {
        $this->seed(CatalogDemoSeeder::class);
        $subject = Subject::whereCode('CS101')->sole();
        $year = AcademicYear::create(['name' => '2026', 'is_current' => true]);
        $teacher = User::factory()->create(['role' => User::TEACHER]);
        $other = User::factory()->create(['role' => User::TEACHER]);
        TeacherAssignment::create(['user_id' => $teacher->id, 'academic_year_id' => $year->id, 'scope_type' => 'subject', 'scope_id' => $subject->id]);

        $material = Material::create([
            'subject_id' => $subject->id,
            'uploaded_by' => $teacher->id,
            'title' => 'Week 1 Slides',
            'type' => 'pdf',
            'week' => 1,
            'path' => 'materials/slides.pdf',
            'original_name' => 'slides.pdf',
            'size' => 2048,
            'status' => 'published',
        ]);

        $this->actingAs($teacher)->get(route('staff.materials.index'))
            ->assertOk()
            ->assertSee(__('ui.my_subjects'))
            ->assertSee('CS101')
            ->assertSee('Week 1 Slides')
            ->assertSee(__('ui.hide_material'));

        $this->actingAs($other)->patch(route('staff.materials.toggle', $material))->assertForbidden();

        $this->actingAs($teacher)->patch(route('staff.materials.toggle', $material))->assertRedirect();
        $this->assertSame('hidden', $material->refresh()->status);

        $this->actingAs($teacher)->patch(route('staff.materials.toggle', $material))->assertRedirect();
        $this->assertSame('published', $material->refresh()->status);
    }

    public function test_teacher_can_post_text_only_material_with_description_and_no_week(): void
    {
        $this->seed(CatalogDemoSeeder::class);
        $subject = Subject::whereCode('CS101')->sole();
        $year = AcademicYear::create(['name' => '2026', 'is_current' => true]);
        $teacher = User::factory()->create(['role' => User::TEACHER]);
        TeacherAssignment::create(['user_id' => $teacher->id, 'academic_year_id' => $year->id, 'scope_type' => 'subject', 'scope_id' => $subject->id]);

        $this->actingAs($teacher)->post(route('staff.materials.store'), [
            'subject_id' => $subject->id,
            'title' => 'Class announcement',
            'description' => 'Bring your laptop tomorrow.',
        ])->assertRedirect(route('staff.materials.index'));

        $post = Material::where('title', 'Class announcement')->firstOrFail();
        $this->assertSame('text', $post->type);
        $this->assertNull($post->week);
        $this->assertNull($post->path);
        $this->assertSame('Bring your laptop tomorrow.', $post->description);

        $this->get(route('subjects.show', $subject))
            ->assertOk()
            ->assertSee('Class announcement')
            ->assertSee('Bring your laptop tomorrow.')
            ->assertSee(__('ui.general_posts'));

        $this->get(route('materials.download', $post))->assertNotFound();

        $this->actingAs($teacher)->delete(route('staff.materials.destroy', $post))
            ->assertRedirect(route('staff.materials.index'));
        $this->assertDatabaseMissing('materials', ['id' => $post->id]);
    }
}
