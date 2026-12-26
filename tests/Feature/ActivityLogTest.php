<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Faculty;
use App\Models\Major;
use App\Models\Subject;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_university_admin_can_view_activity_logs(): void
    {
        $faculty = Faculty::create(['name_en' => 'Engineering', 'name_km' => 'វិស្វកម្ម']);
        $teacher = User::factory()->create(['role' => User::TEACHER]);
        $facultyStaff = User::factory()->create(['role' => User::FACULTY_STAFF, 'faculty_id' => $faculty->id]);
        $facultyAdmin = User::factory()->create(['role' => User::FACULTY_ADMIN, 'faculty_id' => $faculty->id]);
        $admin = User::factory()->create(['role' => User::ADMIN]);

        $this->get(route('admin.activity.index'))->assertRedirect(route('login'));
        $this->actingAs($teacher)->get(route('admin.activity.index'))->assertForbidden();
        $this->actingAs($facultyStaff)->get(route('admin.activity.index'))->assertForbidden();
        $this->actingAs($facultyAdmin)->get(route('admin.activity.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.activity.index'))->assertOk();
    }

    public function test_authentication_events_are_logged_without_storing_passwords(): void
    {
        $admin = User::factory()->create(['role' => User::ADMIN]);

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'wrong-secret-password'])
            ->assertSessionHasErrors('email');

        $failed = ActivityLog::where('action', 'auth.login_failed')->first();
        $this->assertNotNull($failed);
        $this->assertSame($admin->email, $failed->metadata['email']);
        $this->assertStringNotContainsString('wrong-secret-password', json_encode($failed->toArray()));

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('staff'));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'auth.login',
            'user_id' => $admin->id,
        ]);

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'auth.logout',
            'user_id' => $admin->id,
        ]);
    }

    public function test_admin_actions_are_logged_and_secrets_are_redacted(): void
    {
        $admin = User::factory()->create(['role' => User::ADMIN]);
        $this->actingAs($admin);

        $this->post(route('admin.catalog.save', 'faculties'), ['name_en' => 'Science', 'name_km' => 'វិទ្យាសាស្ត្រ'])
            ->assertRedirect(route('admin.catalog.index', 'faculties'));
        $faculty = Faculty::where('name_en', 'Science')->firstOrFail();

        $this->post(route('admin.catalog.save', 'majors'), [
            'name_en' => 'Physics',
            'name_km' => 'រូបវិទ្យា',
            'faculty_id' => $faculty->id,
            'program_years' => 4,
        ])->assertRedirect(route('admin.catalog.index', 'majors'));
        $major = Major::where('name_en', 'Physics')->firstOrFail();

        $this->post(route('admin.catalog.save', 'subjects'), [
            'code' => 'PHY101',
            'name_en' => 'Mechanics',
            'name_km' => 'មេកានិច',
        ])->assertRedirect(route('admin.catalog.index', 'subjects'));
        $subject = Subject::where('code', 'PHY101')->firstOrFail();

        $this->post(route('admin.placements.store'), [
            'major_id' => $major->id,
            'subject_id' => $subject->id,
            'year' => 1,
            'semester' => 1,
        ])->assertSessionHasNoErrors();

        $this->post(route('admin.users.store'), [
            'name' => 'Teacher One',
            'email' => 'teacher1@example.edu',
            'role' => User::TEACHER,
            'is_active' => '1',
            'password' => 'super-secret-pass-123',
        ])->assertRedirect(route('admin.users.index'));

        $this->post(route('admin.telegram.save'), [
            'enabled' => '1',
            'bot_token' => '123456:ABC-DEF_secret_token',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activity_logs', ['action' => 'catalog.created', 'target_type' => 'faculty']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'placement.created', 'target_type' => 'placement']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.created', 'target_type' => 'user']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'telegram.settings_updated']);

        $allLogs = ActivityLog::all()->toJson();
        $this->assertStringNotContainsString('super-secret-pass-123', $allLogs);
        $this->assertStringNotContainsString('123456:ABC-DEF_secret_token', $allLogs);

        $this->get(route('admin.activity.index', ['group' => 'telegram']))
            ->assertOk()
            ->assertSee('telegram.settings_updated')
            ->assertDontSee('catalog.created');
    }

    public function test_logger_redacts_nested_sensitive_keys(): void
    {
        app(ActivityLogger::class)->record('telegram.settings_updated', 'Test redaction', metadata: [
            'bot_token' => 'raw-token',
            'nested' => ['password' => 'raw-password', 'note' => 'ok'],
        ]);

        $log = ActivityLog::firstOrFail();
        $this->assertSame('[redacted]', $log->metadata['bot_token']);
        $this->assertSame('[redacted]', $log->metadata['nested']['password']);
        $this->assertSame('ok', $log->metadata['nested']['note']);
    }
}
