<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Faculty;
use App\Models\Major;
use App\Models\Material;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Policies\MaterialPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BusinessLogicAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_material_policy_enforces_complete_role_and_ownership_matrix(): void
    {
        $policy = new MaterialPolicy;
        $subject = Subject::create(['code' => 'CS100', 'name_en' => 'Intro', 'name_km' => 'សេចក្តីផ្តើម']);
        $owner = User::factory()->create(['role' => User::TEACHER, 'is_active' => true]);
        $otherTeacher = User::factory()->create(['role' => User::TEACHER, 'is_active' => true]);
        $inactiveTeacher = User::factory()->create(['role' => User::TEACHER, 'is_active' => false]);
        $admin = User::factory()->create(['role' => User::ADMIN, 'is_active' => true]);
        $inactiveAdmin = User::factory()->create(['role' => User::ADMIN, 'is_active' => false]);
        $facultyAdmin = User::factory()->create(['role' => User::FACULTY_ADMIN, 'is_active' => true]);
        $facultyStaff = User::factory()->create(['role' => User::FACULTY_STAFF, 'is_active' => true]);

        $material = Material::create([
            'subject_id' => $subject->id,
            'uploaded_by' => $owner->id,
            'title' => 'Owned note',
            'type' => 'text',
            'description' => 'Body',
            'size' => 0,
            'status' => 'published',
        ]);

        $this->assertTrue($policy->update($admin, $material));
        $this->assertTrue($policy->delete($admin, $material));
        $this->assertTrue($policy->update($owner, $material));
        $this->assertTrue($policy->delete($owner, $material));

        $this->assertFalse($policy->update($otherTeacher, $material));
        $this->assertFalse($policy->delete($otherTeacher, $material));
        $this->assertFalse($policy->update($inactiveTeacher, $material));
        $this->assertFalse($policy->update($inactiveAdmin, $material));
        $this->assertFalse($policy->update($facultyAdmin, $material));
        $this->assertFalse($policy->update($facultyStaff, $material));
    }

    #[TestWith(['admin.catalog.index', ['catalog' => 'subjects'], 'invalid_sort'])]
    #[TestWith(['admin.users.index', [], 'password'])]
    #[TestWith(['admin.activity.index', [], 'metadata'])]
    public function test_datatable_endpoints_reject_non_allowlisted_sort_direction_and_per_page(string $route, array $params, string $badSort): void
    {
        $admin = User::factory()->create(['role' => User::ADMIN]);

        $this->actingAs($admin)->get(route($route, $params + [
            'sort' => $badSort,
            'dir' => 'sideways',
            'per_page' => 9999,
        ]))->assertSessionHasErrors(['sort', 'dir', 'per_page']);
    }

    public function test_subject_and_preview_escape_user_content_and_reject_off_origin_back_links(): void
    {
        $subject = Subject::create(['code' => 'SEC101', 'name_en' => 'Security', 'name_km' => 'សុវត្ថិភាព']);
        $teacher = User::factory()->create(['role' => User::TEACHER]);
        $xss = "Note <script>alert('xss')</script>";

        $material = Material::create([
            'subject_id' => $subject->id,
            'uploaded_by' => $teacher->id,
            'title' => $xss,
            'description' => $xss,
            'type' => 'pdf',
            'path' => 'materials/safe.pdf',
            'original_name' => 'safe.pdf',
            'size' => 100,
            'status' => 'published',
        ]);

        $subjectResponse = $this->get(route('subjects.show', $subject))->assertOk();
        $subjectResponse->assertSee('&lt;script&gt;', false);
        $subjectResponse->assertDontSee("<script>alert('xss')</script>", false);

        $evilBack = 'http://localhost:8000.evil.test/phish';
        $previewResponse = $this->from($evilBack)->get(route('materials.watch', $material))->assertOk();
        $previewResponse->assertSee('&lt;script&gt;', false);
        $previewResponse->assertDontSee("<script>alert('xss')</script>", false);
        $previewResponse->assertDontSee($evilBack, false);
        $previewResponse->assertSee(route('subjects.show', $subject), false);
    }

    public function test_multi_placement_subject_creation_saves_all_and_rolls_back_invalid_year(): void
    {
        $admin = User::factory()->create(['role' => User::ADMIN]);
        $faculty = Faculty::create(['name_en' => 'IT', 'name_km' => 'ព័ត៌មានវិទ្យា']);
        $se = Major::create(['faculty_id' => $faculty->id, 'name_en' => 'Software', 'name_km' => 'សូហ្វវែរ', 'program_years' => 4]);
        $net = Major::create(['faculty_id' => $faculty->id, 'name_en' => 'Network', 'name_km' => 'បណ្តាញ', 'program_years' => 2]);

        $this->actingAs($admin)->post(route('admin.catalog.save', 'subjects'), [
            'name_en' => 'Web Basics',
            'name_km' => 'មូលដ្ឋានវេប',
            'placements' => [
                ['major_id' => $se->id, 'year' => 1, 'semester' => 1],
                ['major_id' => $net->id, 'year' => 2, 'semester' => 2],
            ],
        ])->assertRedirect(route('admin.catalog.index', 'subjects'));

        $subject = Subject::where('name_en', 'Web Basics')->firstOrFail();
        $this->assertSame(2, $subject->majors()->count());

        $this->post(route('admin.catalog.save', 'subjects'), [
            'name_en' => 'Invalid Year Subject',
            'name_km' => 'មុខវិជ្ជាខុស',
            'placements' => [
                ['major_id' => $net->id, 'year' => 3, 'semester' => 1],
            ],
        ])->assertSessionHasErrors('year');

        $this->assertDatabaseMissing('subjects', ['name_en' => 'Invalid Year Subject']);
    }

    public function test_batch_assignment_deduplicates_and_rolls_back_on_unauthorized_scope(): void
    {
        $it = Faculty::create(['name_en' => 'IT', 'name_km' => 'ព័ត៌មានវិទ្យា']);
        $business = Faculty::create(['name_en' => 'Business', 'name_km' => 'ពាណិជ្ជកម្ម']);
        $manager = User::factory()->create(['role' => User::FACULTY_ADMIN, 'faculty_id' => $it->id]);
        $teacher = User::factory()->create(['role' => User::TEACHER]);
        $year = AcademicYear::create(['name' => '2026', 'is_current' => true]);

        $major = Major::create(['faculty_id' => $it->id, 'name_en' => 'SE', 'name_km' => 'SE', 'program_years' => 4]);

        // Batch assign 2 valid scopes inside manager's faculty
        $this->actingAs($manager)->post(route('admin.assignments.store'), [
            'user_id' => $teacher->id,
            'scopes' => ['faculty:'.$it->id, 'major:'.$major->id, 'faculty:'.$it->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, TeacherAssignment::where('user_id', $teacher->id)->where('academic_year_id', $year->id)->count());
        $this->assertSame(2, ActivityLog::where('action', 'assignment.created')->count());

        // Re-submitting same scopes does not duplicate rows or logs
        $this->post(route('admin.assignments.store'), [
            'user_id' => $teacher->id,
            'scopes' => ['faculty:'.$it->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, TeacherAssignment::where('user_id', $teacher->id)->count());
        $this->assertSame(2, ActivityLog::where('action', 'assignment.created')->count());

        // Mixed batch with 1 allowed + 1 forbidden scope rolls back completely
        $otherMajor = Major::create(['faculty_id' => $business->id, 'name_en' => 'Accounting', 'name_km' => 'គណនេយ្យ', 'program_years' => 4]);
        $otherTeacher = User::factory()->create(['role' => User::TEACHER]);
        $this->post(route('admin.assignments.store'), [
            'user_id' => $otherTeacher->id,
            'scopes' => ['faculty:'.$it->id, 'major:'.$otherMajor->id],
        ])->assertNotFound();

        $this->assertSame(0, TeacherAssignment::where('user_id', $otherTeacher->id)->count());
    }

    public function test_login_rate_limiting_locks_out_and_logs_throttled_event(): void
    {
        $admin = User::factory()->create(['role' => User::ADMIN]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'wrong-pass'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login_throttled']);
    }

    public function test_s3_video_preview_supports_http_range_and_respects_video_download_flag(): void
    {
        Storage::fake('s3');
        config(['salashare.materials_disk' => 's3', 'salashare.video_downloads' => false]);

        $subject = Subject::create(['code' => 'VID101', 'name_en' => 'Video', 'name_km' => 'វីដេអូ']);
        $teacher = User::factory()->create(['role' => User::TEACHER]);
        Storage::disk('s3')->put('materials/demo.mp4', '0123456789ABCDEF');

        $video = Material::create([
            'subject_id' => $subject->id,
            'uploaded_by' => $teacher->id,
            'title' => 'Range demo',
            'type' => 'mp4',
            'path' => 'materials/demo.mp4',
            'original_name' => 'demo.mp4',
            'size' => 16,
            'status' => 'published',
        ]);

        $rangeResponse = $this->get(route('materials.preview', $video), ['Range' => 'bytes=0-3']);
        $rangeResponse->assertStatus(206);
        $rangeResponse->assertHeader('Content-Range', 'bytes 0-3/16');
        $rangeResponse->assertHeader('Accept-Ranges', 'bytes');
        $this->assertSame('0123', $rangeResponse->streamedContent());

        $this->get(route('materials.download', $video))->assertNotFound();
    }
}
