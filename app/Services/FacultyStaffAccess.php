<?php

namespace App\Services;

use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class FacultyStaffAccess
{
    public function roles(User $actor): array
    {
        if ($actor->isAdmin()) {
            return [User::TEACHER, User::FACULTY_STAFF, User::FACULTY_ADMIN, User::ADMIN];
        }

        return $actor->role === User::FACULTY_ADMIN
            ? [User::TEACHER, User::FACULTY_STAFF]
            : [User::TEACHER];
    }

    public function accounts(User $actor): Builder
    {
        if ($actor->isAdmin()) {
            return User::query();
        }

        $facultyIds = $actor->managedFacultyIds();
        $outside = TeacherAssignment::query()->whereNot(fn (Builder $query) => $this->localTargets($query, $actor));

        // A manager with password reset access could otherwise act on a teacher's external assignments.
        return User::query()->whereIn('faculty_id', $facultyIds)
            ->whereIn('role', $this->roles($actor))->whereNotIn('id', $outside->select('user_id'));
    }

    public function teachers(User $actor): Builder
    {
        return User::where('role', User::TEACHER);
    }

    public function targets(User $actor, string $scope): Builder
    {
        $model = TeacherAssignment::SCOPES[$scope];
        $query = $model::query();
        if ($actor->isAdmin()) {
            return $query;
        }

        $facultyIds = $actor->managedFacultyIds();

        return match ($scope) {
            'faculty' => $query->whereIn('id', $facultyIds),
            'major' => $query->whereIn('faculty_id', $facultyIds),
            'subject' => $query->whereHas('majors', fn (Builder $major) => $major->whereIn('faculty_id', $facultyIds))
                ->whereDoesntHave('majors', fn (Builder $major) => $major->whereNotIn('faculty_id', $facultyIds)),
        };
    }

    public function assignments(User $actor): Builder
    {
        $query = TeacherAssignment::query();
        if ($actor->isAdmin()) {
            return $query;
        }

        return $query->whereIn('user_id', $this->teachers($actor)->select('users.id'))
            ->where(fn (Builder $scope) => $this->localTargets($scope, $actor));
    }

    private function localTargets(Builder $query, User $actor): void
    {
        foreach (array_keys(TeacherAssignment::SCOPES) as $scope) {
            $query->orWhere(fn (Builder $type) => $type->where('scope_type', $scope)
                ->whereIn('scope_id', $this->targets($actor, $scope)->select('id')));
        }
    }
}
