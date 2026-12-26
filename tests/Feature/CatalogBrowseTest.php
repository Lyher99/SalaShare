<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\Major;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\CatalogDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogBrowseTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_navigate_each_catalog_level_including_empty_terms(): void
    {
        $this->seed(CatalogDemoSeeder::class);
        $faculty = Faculty::whereNameEn('Technology')->sole();
        $major = Major::whereNameEn('Computer Science')->sole();
        $subject = Subject::whereCode('CS101')->sole();

        $this->get(route('home'))->assertOk()->assertSee(route('browse.index'))->assertSee(route('uploads.index'))->assertDontSee(route('browse.faculty', $faculty));
        $this->get(route('browse.index'))->assertOk()->assertSee(route('browse.faculty', $faculty))->assertDontSee('Introduction to Programming');
        $this->get(route('browse.faculty', $faculty))->assertOk()->assertSee(route('browse.major', [$faculty, $major]));
        $years = $this->get(route('browse.major', [$faculty, $major]))->assertOk();
        foreach (range(1, 4) as $year) {
            $years->assertSee(route('browse.year', [$faculty, $major, $year]));
        }
        $years->assertDontSee('Year 5');
        $this->get(route('browse.year', [$faculty, $major, 4]))->assertOk()->assertSee('Semester 1')->assertSee('Semester 2')->assertDontSee('Semester 3');
        $this->get(route('browse.semester', [$faculty, $major, 4, 2]))->assertRedirect(route('browse.year', [$faculty, $major, 4]).'#semester-2');
        $subjectPath = route('browse.subject', [$faculty, $major, 1, 1, $subject]);
        $secondSemester = Subject::create([
            'code' => 'CS102', 'name_en' => 'Programming Lab', 'name_km' => 'មន្ទីរពិសោធន៍កម្មវិធី',
        ]);
        $major->subjects()->attach($secondSemester, ['year' => 1, 'semester' => 2]);
        $secondPath = route('browse.subject', [$faculty, $major, 1, 2, $secondSemester]);
        $yearPath = route('browse.year', [$faculty, $major, 1]);
        $this->get($yearPath)->assertOk()->assertSeeInOrder(['Semester 1', $subjectPath, 'Semester 2', $secondPath])
            ->assertDontSee('Database Systems');
        $this->get(route('browse.semester', [$faculty, $major, 1, 1]))->assertRedirect($yearPath.'#semester-1');
        $this->get($subjectPath)->assertOk()->assertSee('Introduction to Programming')
            ->assertSee($yearPath.'#semester-1');
        $this->get(route('browse.subject', [$faculty, $major, 2, 1, $subject]))->assertNotFound();
        $this->get(route('browse.major', [Faculty::whereNameEn('Business')->sole(), $major]))->assertNotFound();
        $this->get(route('home', ['q' => 'CS101']))->assertOk()->assertSee('Introduction to Programming');
    }

    public function test_five_year_programs_allow_year_five_while_default_programs_stop_at_four(): void
    {
        $this->seed(CatalogDemoSeeder::class);
        $architecture = Major::whereNameEn('Architecture')->sole();
        $default = Major::whereNameEn('Computer Science')->sole();
        $subject = Subject::whereCode('ARC501')->sole();

        $this->assertSame(5, $architecture->program_years);
        $this->assertSame(4, $default->program_years);
        $this->get(route('browse.major', [$architecture->faculty, $architecture]))
            ->assertSee('Year 5')->assertDontSee('Year 6');
        $this->get(route('browse.year', [$architecture->faculty, $architecture, 5]))
            ->assertOk()->assertSee('Semester 1')->assertSee('Semester 2');
        $this->get(route('browse.year', [$default->faculty, $default, 5]))->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.placements.index'))->assertOk();
        $data = ['subject_id' => $subject->id, 'year' => 5, 'semester' => 2];
        $this->post(route('admin.placements.store'), $data + ['major_id' => $default->id])
            ->assertSessionHasErrors('year');
        $this->post(route('admin.placements.store'), $data + ['major_id' => $architecture->id])
            ->assertSessionHasNoErrors();
        $this->get(route('browse.year', [$architecture->faculty, $architecture, 5]))
            ->assertSee(route('browse.subject', [$architecture->faculty, $architecture, 5, 2, $subject]));
        $this->post(route('admin.catalog.save', ['majors', $architecture]), [
            'name_en' => $architecture->name_en, 'name_km' => $architecture->name_km,
            'faculty_id' => $architecture->faculty_id, 'program_years' => 4,
        ])->assertSessionHasErrors('program_years');
        $this->assertSame(5, $architecture->refresh()->program_years);
    }
}
