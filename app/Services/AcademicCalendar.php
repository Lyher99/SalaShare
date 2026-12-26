<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\TeacherAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicCalendar
{
    public function start(string $name, ?int $expectedPreviousId): void
    {
        DB::transaction(function () use ($name, $expectedPreviousId): void {
            $current = AcademicYear::query()->where('is_current', true)->lockForUpdate()->first();
            if ($current?->name === $name) {
                return;
            }
            if ($current?->id !== $expectedPreviousId || AcademicYear::whereName($name)->exists()) {
                throw ValidationException::withMessages(['name' => __('ui.year_changed')]);
            }

            $current?->update(['is_current' => null]);
            $next = AcademicYear::create(['name' => $name, 'is_current' => true]);

            if ($current) {
                TeacherAssignment::query()->insertUsing(
                    ['user_id', 'academic_year_id', 'scope_type', 'scope_id'],
                    TeacherAssignment::query()->where('academic_year_id', $current->id)
                        ->select('user_id')->selectRaw('? as academic_year_id', [$next->id])
                        ->addSelect('scope_type', 'scope_id'),
                );
            }
        }, 3);
    }
}
