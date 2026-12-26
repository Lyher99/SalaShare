<?php

namespace App\Services;

use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TeacherScope
{
    public function subjects(User $user): Builder
    {
        $subjects = Subject::query();

        if (! $user->is_active) {
            return $subjects->whereRaw('1 = 0');
        }
        if ($user->isAdmin()) {
            return $subjects;
        }

        if (! $user->isTeacher()) {
            return $subjects->whereRaw('1 = 0');
        }

        $assignments = TeacherAssignment::query()
            ->join('academic_years', 'academic_years.id', '=', 'teacher_assignments.academic_year_id')
            ->where('academic_years.is_current', true)
            ->where('user_id', $user->id);

        $subjectsByScope = (clone $assignments)->where('scope_type', 'subject')->select('scope_id');
        $majorsByScope = (clone $assignments)->where('scope_type', 'major')->select('scope_id');
        $facultiesByScope = (clone $assignments)->where('scope_type', 'faculty')->select('scope_id');

        return $subjects->where(function (Builder $query) use ($subjectsByScope, $majorsByScope, $facultiesByScope): void {
            $query->whereIn('subjects.id', $subjectsByScope)
                ->orWhereHas('majors', fn (Builder $majors) => $majors->whereIn('majors.id', $majorsByScope))
                ->orWhereHas('majors', fn (Builder $majors) => $majors->whereIn('majors.faculty_id', $facultiesByScope));
        });
    }

    public function allows(User $user, int $subjectId): bool
    {
        return $this->subjects($user)->whereKey($subjectId)->exists();
    }
}
