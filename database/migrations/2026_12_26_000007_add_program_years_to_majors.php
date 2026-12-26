<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('majors', function (Blueprint $table): void {
            $table->unsignedTinyInteger('program_years')->default(4);
        });

        $longerPrograms = DB::table('major_subject')
            ->selectRaw('major_id, max(year) as last_year')
            ->groupBy('major_id')->havingRaw('max(year) > 4')->get();

        foreach ($longerPrograms as $program) {
            DB::table('majors')->where('id', $program->major_id)->update(['program_years' => $program->last_year]);
        }
    }

    public function down(): void
    {
        Schema::table('majors', fn (Blueprint $table) => $table->dropColumn('program_years'));
    }
};
