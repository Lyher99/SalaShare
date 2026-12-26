<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\Major;
use App\Models\Material;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataTableFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_catalog_users_placements_and_materials_support_filters_and_sorting(): void
    {
        $admin = User::factory()->create(['role' => User::ADMIN, 'name' => 'Alpha Admin']);
        $teacher = User::factory()->create(['role' => User::TEACHER, 'name' => 'Beta Teacher', 'is_active' => false]);

        $it = Faculty::create(['name_en' => 'Information Technology', 'name_km' => 'បច្ចេកវិទ្យាព័ត៌មាន']);
        $biz = Faculty::create(['name_en' => 'Business', 'name_km' => 'ពាណិជ្ជកម្ម']);

        $cs = Major::create(['faculty_id' => $it->id, 'name_en' => 'Computer Science', 'name_km' => 'វិទ្យាសាស្ត្រកុំព្យូទ័រ', 'program_years' => 4]);
        $acc = Major::create(['faculty_id' => $biz->id, 'name_en' => 'Accounting', 'name_km' => 'គណនេយ្យ', 'program_years' => 4]);

        $algo = Subject::create(['code' => 'CS301', 'name_en' => 'Algorithms', 'name_km' => 'ក្បួនដោះស្រាយ']);
        $cs->subjects()->attach($algo->id, ['year' => 3, 'semester' => 1]);
        $acc->subjects()->attach($algo->id, ['year' => 1, 'semester' => 2]);

        Material::create([
            'subject_id' => $algo->id,
            'uploaded_by' => $teacher->id,
            'title' => 'Sorting Slides',
            'type' => 'pdf',
            'week' => 2,
            'path' => 'materials/a.pdf',
            'original_name' => 'sorting.pdf',
            'size' => 1024,
            'status' => 'published',
        ]);
        Material::create([
            'subject_id' => $algo->id,
            'uploaded_by' => $admin->id,
            'title' => 'Draft Video',
            'type' => 'mp4',
            'week' => 4,
            'path' => 'materials/b.mp4',
            'original_name' => 'draft.mp4',
            'size' => 2048,
            'status' => 'hidden',
        ]);

        $this->actingAs($admin);

        // Majors filtered by faculty
        $majorsHtml = $this->get(route('admin.catalog.index', ['catalog' => 'majors', 'faculty_id' => $it->id, 'sort' => 'name_en', 'dir' => 'asc', 'per_page' => 10]))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Showing 1–1 of 1', $majorsHtml);
        $this->assertStringContainsString('>Computer Science</td>', $majorsHtml);

        // Placements filtered by year & semester
        $placementsHtml = $this->get(route('admin.placements.index', ['year' => 3, 'semester' => 1, 'sort' => 'code', 'dir' => 'asc']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Showing 1–1 of 1', $placementsHtml);
        $this->assertStringContainsString('<td>Computer Science</td>', $placementsHtml);
        $this->assertStringNotContainsString('<td>Accounting</td>', $placementsHtml);

        // Users filtered by role & status
        $usersHtml = $this->get(route('admin.users.index', ['role_filter' => User::TEACHER, 'status_filter' => '0', 'sort' => 'email', 'dir' => 'desc']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Showing 1–1 of 1', $usersHtml);
        $this->assertStringContainsString('Beta Teacher', $usersHtml);
        $this->assertStringNotContainsString('Alpha Admin', $usersHtml);

        // Materials filtered by type & status
        $materialsHtml = $this->get(route('staff.materials.index', ['type_filter' => 'pdf', 'status_filter' => 'published', 'sort' => 'week', 'dir' => 'asc']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Showing 1–1 of 1', $materialsHtml);
        $this->assertStringContainsString('Sorting Slides', $materialsHtml);
        $this->assertStringNotContainsString('Draft Video', $materialsHtml);
    }

    public function test_subject_code_auto_generates_and_permissions_guide_is_available_to_staff(): void
    {
        $admin = User::factory()->create(['role' => User::ADMIN]);
        $teacher = User::factory()->create(['role' => User::TEACHER]);

        $this->actingAs($admin)->post(route('admin.catalog.save', 'subjects'), [
            'name_en' => 'Databases',
            'name_km' => 'មូលដ្ឋានទិន្នន័យ',
        ])->assertRedirect(route('admin.catalog.index', 'subjects'));

        $subject = Subject::where('name_en', 'Databases')->firstOrFail();
        $this->assertMatchesRegularExpression('/\ASUB-\d{3}\z/', $subject->code);

        $this->get(route('admin.catalog.index', 'subjects'))
            ->assertOk()
            ->assertSee('row-actions')
            ->assertSee(__('ui.row_no'))
            ->assertSee($subject->code);

        $this->actingAs($teacher)->get(route('staff.permissions'))
            ->assertOk()
            ->assertSee(__('ui.permissions_guide'))
            ->assertSee(__('ui.role_teacher'));
    }
}
