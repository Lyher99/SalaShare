<?php

namespace Database\Seeders;

use App\Models\Faculty;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $technology = Faculty::firstOrCreate(['name_en' => 'Technology'], ['name_km' => 'បច្ចេកវិទ្យា']);
            $computerScience = $technology->majors()->firstOrCreate(['name_en' => 'Computer Science'], ['name_km' => 'វិទ្យាសាស្ត្រកុំព្យូទ័រ']);
            $software = $technology->majors()->firstOrCreate(['name_en' => 'Software Engineering'], ['name_km' => 'វិស្វកម្មកម្មវិធី']);
            $business = Faculty::firstOrCreate(['name_en' => 'Business'], ['name_km' => 'ធុរកិច្ច']);
            $management = $business->majors()->firstOrCreate(['name_en' => 'Management'], ['name_km' => 'ការគ្រប់គ្រង']);

            $design = Faculty::firstOrCreate(['name_en' => 'Architecture and Design'], ['name_km' => 'ស្ថាបត្យកម្ម និងរចនា']);
            $architecture = $design->majors()->firstOrCreate(['name_en' => 'Architecture'], ['name_km' => 'ស្ថាបត្យកម្ម', 'program_years' => 5]);

            $studio = Subject::firstOrCreate(['code' => 'ARC501'], ['name_en' => 'Architecture Design Studio', 'name_km' => 'ស្ទូឌីយោរចនាស្ថាបត្យកម្ម']);
            $programming = Subject::firstOrCreate(['code' => 'CS101'], ['name_en' => 'Introduction to Programming', 'name_km' => 'មូលដ្ឋានគ្រឹះនៃការសរសេរកម្មវិធី']);
            $databases = Subject::firstOrCreate(['code' => 'CS202'], ['name_en' => 'Database Systems', 'name_km' => 'ប្រព័ន្ធមូលដ្ឋានទិន្នន័យ']);
            $principles = Subject::firstOrCreate(['code' => 'BUS101'], ['name_en' => 'Principles of Management', 'name_km' => 'គោលការណ៍គ្រប់គ្រង']);

            foreach ([[$computerScience, $programming, 1], [$software, $programming, 1], [$computerScience, $databases, 2], [$management, $principles, 1], [$architecture, $studio, 5]] as [$major, $subject, $year]) {
                DB::table('major_subject')->insertOrIgnore([
                    'major_id' => $major->id,
                    'subject_id' => $subject->id,
                    'year' => $year,
                    'semester' => 1,
                ]);
            }
        });
    }
}
