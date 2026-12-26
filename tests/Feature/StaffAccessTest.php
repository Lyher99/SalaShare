<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_sign_in_and_manage_catalog_but_teacher_cannot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('staff'));
        $this->get(route('admin.dashboard'))->assertOk();
        $this->post(route('admin.catalog.save', 'faculties'), ['name_en' => 'Technology', 'name_km' => 'បច្ចេកវិទ្យា'])
            ->assertRedirect(route('admin.catalog.index', 'faculties'));
        $this->assertDatabaseHas('faculties', ['name_en' => 'Technology']);

        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_deactivated_staff_cannot_sign_in_or_reuse_their_session(): void
    {
        $teacher = User::factory()->create(['is_active' => false]);
        $this->post(route('login.store'), ['email' => $teacher->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($teacher)->get(route('staff'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('home'))->assertOk();
    }

    public function test_admin_seeder_creates_active_admin_idempotently(): void
    {
        $expectedEmail = strtolower((string) (env('SALASHARE_ADMIN_EMAIL') ?: 'admin@salashare.local'));
        $expectedPassword = (string) (env('SALASHARE_ADMIN_PASSWORD') ?: 'Admin@123456');

        $this->seed(AdminUserSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', [
            'email' => $expectedEmail,
            'role' => User::ADMIN,
            'is_active' => true,
        ]);

        $this->post(route('login.store'), [
            'email' => $expectedEmail,
            'password' => $expectedPassword,
        ])->assertRedirect(route('staff'));
    }

    public function test_staff_pages_hide_student_sidebar_and_admin_loads_at_staff_url(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee(__('ui.browse'))
            ->assertDontSee(__('ui.latest'));

        $admin = User::factory()->create(['role' => User::ADMIN]);
        $this->actingAs($admin)->get(route('staff'))
            ->assertOk()
            ->assertSee(__('ui.activity_log'))
            ->assertSee(__('ui.staff_accounts'))
            ->assertDontSee(__('ui.browse'))
            ->assertDontSee(__('ui.latest'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(__('ui.browse'))
            ->assertSee(__('ui.latest'));
    }
}
