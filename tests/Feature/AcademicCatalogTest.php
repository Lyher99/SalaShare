<?php

namespace Tests\Feature;

use App\Models\Major;
use App\Models\Subject;
use Database\Seeders\CatalogDemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_majors_share_the_same_subject_and_an_exact_placement_is_unique(): void
    {
        $this->seed(CatalogDemoSeeder::class);
        $this->seed(CatalogDemoSeeder::class);

        $subject = Subject::whereCode('CS101')->sole();
        $majors = Major::whereIn('name_en', ['Computer Science', 'Software Engineering'])->get();
        $this->assertCount(2, $majors);

        foreach ($majors as $major) {
            $placement = $major->subjects()->wherePivot('year', 1)->wherePivot('semester', 1)->sole();
            $this->assertTrue($placement->is($subject));
        }

        $this->expectException(QueryException::class);
        $majors->first()->subjects()->attach($subject, ['year' => 1, 'semester' => 1]);
    }
}
