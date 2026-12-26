<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Faculty;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacultyDelegationTest extends TestCase
{
    use RefreshDatabase;

    public function test_university_admin_can_delegate_a_faculty_without_granting_university_access(): void
    {
        $faculty = $this->faculty('IT');
        $root = User::factory()->create(['role' => User::ADMIN]);
        $data = $this->account('faculty-admin@example.test', User::FACULTY_ADMIN);
        $this->actingAs($root)->post(route('admin.users.store'), $data)->assertSessionHasErrors('faculty_id');
        $this->post(route('admin.users.store'), $data + ['faculty_id' => $faculty->id])->assertSessionHasNoErrors();
        $manager = User::whereEmail($data['email'])->sole();

        $this->actingAs($manager)->get(route('staff'))->assertRedirect(route('admin.users.index'));
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Faculty Staff')->assertDontSee('University Admin');
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->post(route('admin.years.store'), ['name' => '2027'])->assertForbidden();
        $this->get(route('admin.telegram.index'))->assertForbidden();
        $this->get(route('staff.materials.index'))->assertForbidden();
    }

    public function test_faculty_admin_can_delegate_local_staff_but_cannot_grant_higher_or_external_privileges(): void
    {
        $it = $this->faculty('IT');
        $business = $this->faculty('Business');
        $manager = User::factory()->create(['role' => User::FACULTY_ADMIN, 'faculty_id' => $it->id]);
        $external = User::factory()->create(['name' => 'External teacher', 'faculty_id' => $business->id]);
        $local = User::factory()->create(['name' => 'IT teacher', 'faculty_id' => $it->id]);
        $peer = User::factory()->create(['role' => User::FACULTY_ADMIN, 'faculty_id' => $it->id]);

        $this->actingAs($manager)->get(route('admin.users.index'))->assertOk()->assertSee('IT teacher')->assertDontSee('External teacher');
        $this->get(route('admin.users.edit', $peer))->assertNotFound();
        $this->patch(route('admin.users.update', $external), $this->account('forged@example.test', User::TEACHER))->assertNotFound();

        $this->post(route('admin.users.store'), $this->account('bad@example.test', User::ADMIN))->assertSessionHasErrors('role');
        $this->post(route('admin.users.store'), $this->account('bad@example.test', User::FACULTY_ADMIN))->assertSessionHasErrors('role');
        $staffData = $this->account('faculty-staff@example.test', User::FACULTY_STAFF);
        $this->post(route('admin.users.store'), $staffData + ['faculty_id' => $business->id])->assertSessionHasNoErrors();
        $staff = User::whereEmail($staffData['email'])->sole();
        $this->assertEquals($it->id, $staff->faculty_id);

        $this->actingAs($staff)->get(route('admin.users.edit', $local))->assertOk();
        $this->post(route('admin.users.store'), $this->account('new-teacher@example.test', User::TEACHER))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'new-teacher@example.test', 'faculty_id' => $it->id, 'role' => User::TEACHER]);
        $this->post(route('admin.users.store'), $this->account('bad@example.test', User::FACULTY_STAFF))->assertSessionHasErrors('role');
        $this->get(route('admin.users.edit', $staff))->assertNotFound();
        $this->actingAs($local)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_faculty_staff_can_assign_only_their_teachers_to_their_facultys_scopes(): void
    {
        $it = $this->faculty('IT');
        $business = $this->faculty('Business');
        $staff = User::factory()->create(['role' => User::FACULTY_STAFF, 'faculty_id' => $it->id]);
        $teacher = User::factory()->create(['faculty_id' => $it->id]);
        $external = User::factory()->create(['faculty_id' => $business->id]);
        $year = AcademicYear::create(['name' => '2027', 'is_current' => true]);
        $foreign = TeacherAssignment::create(['user_id' => $teacher->id, 'academic_year_id' => $year->id, 'scope_type' => 'faculty', 'scope_id' => $business->id]);

        $this->actingAs($staff)->post(route('admin.assignments.store'), ['user_id' => $teacher->id, 'scope' => 'faculty:'.$it->id])
            ->assertSessionHasNoErrors();
        $local = TeacherAssignment::where('user_id', $teacher->id)->where('scope_id', $it->id)->sole();
        $this->post(route('admin.assignments.store'), ['user_id' => $external->id, 'scope' => 'faculty:'.$it->id])->assertSessionHasNoErrors();
        $this->post(route('admin.assignments.store'), ['user_id' => $teacher->id, 'scope' => 'faculty:'.$business->id])->assertNotFound();
        $this->delete(route('admin.assignments.destroy', $foreign))->assertNotFound();
        $this->patch(route('admin.users.update', $teacher), $this->account($teacher->email, User::TEACHER))->assertNotFound();
        $this->get(route('admin.assignments.index'))->assertOk()->assertDontSee(route('admin.years.store'));
        $this->delete(route('admin.assignments.destroy', $local))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('teacher_assignments', ['id' => $foreign->id]);
    }

    public function test_faculty_staff_can_assign_local_majors_and_subjects_but_not_shared_subject_scope(): void
    {
        $it = $this->faculty('IT');
        $business = $this->faculty('Business');
        $staff = User::factory()->create(['role' => User::FACULTY_STAFF, 'faculty_id' => $it->id]);
        $teacher = User::factory()->create(['faculty_id' => $it->id]);
        $localMajor = $it->majors()->create(['name_en' => 'Computing', 'name_km' => 'Computing']);
        $otherMajor = $business->majors()->create(['name_en' => 'Management', 'name_km' => 'Management']);
        $local = Subject::create(['code' => 'IT101', 'name_en' => 'Programming', 'name_km' => 'Programming']);
        $shared = Subject::create(['code' => 'GEN101', 'name_en' => 'Statistics', 'name_km' => 'Statistics']);
        $localMajor->subjects()->attach([$local->id, $shared->id], ['year' => 1, 'semester' => 1]);
        $otherMajor->subjects()->attach($shared->id, ['year' => 1, 'semester' => 1]);
        AcademicYear::create(['name' => '2027', 'is_current' => true]);

        $this->actingAs($staff)->post(route('admin.assignments.store'), ['user_id' => $teacher->id, 'scope' => 'major:'.$localMajor->id])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.assignments.store'), ['user_id' => $teacher->id, 'scope' => 'subject:'.$local->id])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.assignments.store'), ['user_id' => $teacher->id, 'scope' => 'subject:'.$shared->id])
            ->assertNotFound();
        $this->assertDatabaseCount('teacher_assignments', 2);
    }

    public function test_faculty_admin_can_manage_multiple_assigned_faculties_only(): void
    {
        $it = $this->faculty('IT');
        $digital = $this->faculty('Digital');
        $business = $this->faculty('Business');
        AcademicYear::create(['name' => '2026', 'is_current' => true]);

        $admin = User::factory()->create(['role' => User::ADMIN]);
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Vice Dean',
            'email' => 'vicedean@example.test',
            'role' => User::FACULTY_ADMIN,
            'is_active' => '1',
            'password' => 'strong-password-123',
            'faculty_ids' => [$it->id, $digital->id],
        ])->assertSessionHasNoErrors();

        $viceDean = User::where('email', 'vicedean@example.test')->firstOrFail();
        $this->assertEqualsCanonicalizing([$it->id, $digital->id], $viceDean->managedFacultyIds());

        $itTeacher = User::factory()->create(['faculty_id' => $it->id]);
        $digitalTeacher = User::factory()->create(['faculty_id' => $digital->id]);
        $businessTeacher = User::factory()->create(['faculty_id' => $business->id]);

        $this->actingAs($viceDean)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($itTeacher->name)
            ->assertSee($digitalTeacher->name)
            ->assertDontSee($businessTeacher->name);

        $this->post(route('admin.assignments.store'), [
            'user_id' => $digitalTeacher->id,
            'scopes' => ['faculty:'.$digital->id],
        ])->assertSessionHasNoErrors();

        $this->post(route('admin.assignments.store'), [
            'user_id' => $businessTeacher->id,
            'scopes' => ['faculty:'.$business->id],
        ])->assertNotFound();
    }

    private function faculty(string $name): Faculty
    {
        return Faculty::create(['name_en' => $name, 'name_km' => $name]);
    }

    private function account(string $email, string $role): array
    {
        return ['name' => 'Staff member', 'email' => $email, 'role' => $role, 'password' => 'test-only-password', 'is_active' => '1'];
    }
}
