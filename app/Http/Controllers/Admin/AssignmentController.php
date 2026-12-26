<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Services\AcademicCalendar;
use App\Services\ActivityLogger;
use App\Services\FacultyStaffAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function __construct(private readonly FacultyStaffAccess $access, private readonly ActivityLogger $activity) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $year = $this->currentYear();
        $targets = [];
        $targetGroups = [];

        foreach (array_keys(TeacherAssignment::SCOPES) as $scope) {
            $query = $this->access->targets($actor, $scope)->orderBy('name_en');
            if ($scope === 'subject') {
                $query->with('majors:id,faculty_id');
            }
            $items = $query->get();
            $targets[$scope] = $items->map(fn ($item) => [
                'value' => $scope.':'.$item->id,
                'label' => __("ui.scope_$scope", [], 'en').': '.$item->name_en,
                'labelKm' => __("ui.scope_$scope", [], 'km').' · '.$item->name_km,
            ])->all();
            $targetGroups[$scope] = $items->map(fn ($item) => [
                'value' => $scope.':'.$item->id,
                'code' => $item->code ?? '',
                'label' => $item->name_en,
                'labelKm' => $item->name_km,
                'faculty_id' => $scope === 'major' ? (string) $item->faculty_id : '',
                'faculty_ids' => $scope === 'subject' ? $item->majors->pluck('faculty_id')->unique()->map(fn ($id) => (string) $id)->values()->all() : [],
                'major_ids' => $scope === 'subject' ? $item->majors->pluck('id')->unique()->map(fn ($id) => (string) $id)->values()->all() : [],
            ])->all();
        }

        $modalFaculties = array_merge(
            [['value' => '', 'label' => __('ui.all_faculties', [], 'en'), 'labelKm' => __('ui.all_faculties', [], 'km')]],
            $targetGroups['faculty'] ?? [],
        );
        $modalMajors = array_merge(
            [['value' => '', 'label' => __('ui.all_majors', [], 'en'), 'labelKm' => __('ui.all_majors', [], 'km'), 'faculty_id' => '']],
            $targetGroups['major'] ?? [],
        );

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'teacher_id' => ['nullable', 'integer', 'min:1'],
            'scope_type' => ['nullable', Rule::in(array_keys(TeacherAssignment::SCOPES))],
            'sort' => ['nullable', Rule::in(['id', 'scope_type'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);
        $search = trim($filters['q'] ?? '');
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        $sort = $filters['sort'] ?? 'id';
        $dir = $filters['dir'] ?? 'desc';
        $perPage = (int) ($filters['per_page'] ?? 25);

        $teacherOptions = $this->access->teachers($actor)->where('is_active', true)->orderBy('name')->orderBy('email')->get()->map(fn (User $teacher) => [
            'value' => (string) $teacher->id,
            'name' => $teacher->name,
            'email' => $teacher->email,
            'label' => $teacher->name.' ('.$teacher->email.')',
            'labelKm' => $teacher->name.' ('.$teacher->email.')',
        ])->all();

        $matchingAssignments = $this->access->assignments($actor)
            ->where('academic_year_id', $year?->id)
            ->with(['scopeTarget'])
            ->when($filters['teacher_id'] ?? null, fn ($q, $id) => $q->where('user_id', (int) $id))
            ->when($filters['scope_type'] ?? null, fn ($q, $type) => $q->where('scope_type', $type))
            ->when($search !== '', fn ($q) => $q->whereHas('teacher', fn ($sub) => $sub
                ->whereRaw("lower(name) like lower(?) escape '!'", [$term])
                ->orWhereRaw("lower(email) like lower(?) escape '!'", [$term])));

        $teachersWithAssignments = User::query()
            ->whereIn('id', (clone $matchingAssignments)->select('user_id'))
            ->orderBy('name')
            ->orderBy('email')
            ->paginate($perPage)
            ->withQueryString();

        $groupedAssignments = (clone $matchingAssignments)
            ->whereIn('user_id', $teachersWithAssignments->pluck('id'))
            ->orderBy('scope_type')
            ->orderBy('id')
            ->get()
            ->groupBy('user_id');

        $existingByTeacher = $this->access->assignments($actor)
            ->where('academic_year_id', $year?->id)
            ->get(['user_id', 'scope_type', 'scope_id'])
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->map(fn ($row) => $row->scope_type.':'.$row->scope_id)->values()->all())
            ->all();

        return view('admin.assignments', [
            'year' => $year,
            'targets' => array_merge(...array_values($targets)),
            'targetGroups' => $targetGroups,
            'modalFaculties' => $modalFaculties,
            'modalMajors' => $modalMajors,
            'teachers' => $teacherOptions,
            'teacherFilterOptions' => array_merge([['value' => '', 'label' => __('ui.all_teachers', [], 'en'), 'labelKm' => __('ui.all_teachers', [], 'km')]], $teacherOptions),
            'scopeFilterOptions' => [
                ['value' => '', 'label' => __('ui.all_scopes', [], 'en'), 'labelKm' => __('ui.all_scopes', [], 'km')],
                ['value' => 'faculty', 'label' => __('ui.scope_faculty', [], 'en'), 'labelKm' => __('ui.scope_faculty', [], 'km')],
                ['value' => 'major', 'label' => __('ui.scope_major', [], 'en'), 'labelKm' => __('ui.scope_major', [], 'km')],
                ['value' => 'subject', 'label' => __('ui.scope_subject', [], 'en'), 'labelKm' => __('ui.scope_subject', [], 'km')],
            ],
            'assignments' => $teachersWithAssignments,
            'groupedAssignments' => $groupedAssignments,
            'existingByTeacher' => $existingByTeacher,
            'filters' => $filters,
            'sort' => $sort,
            'dir' => $dir,
            'perPage' => $perPage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'scope' => ['required_without:scopes', 'nullable', 'regex:/\A(faculty|major|subject):[1-9][0-9]*\z/'],
            'scopes' => ['required_without:scope', 'nullable', 'array', 'min:1', 'max:100'],
            'scopes.*' => ['required', 'regex:/\A(faculty|major|subject):[1-9][0-9]*\z/'],
        ]);
        $scopeList = array_values(array_unique(
            ! empty($data['scopes']) ? $data['scopes'] : [$data['scope']]
        ));

        $actor = $request->user();
        $created = DB::transaction(function () use ($actor, $data, $scopeList): array {
            $year = AcademicYear::where('is_current', true)->lockForUpdate()->first()
                ?? $this->currentYear();
            $teacher = $this->access->teachers($actor)->where('is_active', true)->lockForUpdate()->findOrFail($data['user_id']);
            $saved = [];

            foreach ($scopeList as $entry) {
                [$scope, $target] = explode(':', $entry, 2);
                $record = $this->access->targets($actor, $scope)->lockForUpdate()->findOrFail($target);
                $saved[] = TeacherAssignment::firstOrCreate([
                    'academic_year_id' => $year->id, 'user_id' => $teacher->id,
                    'scope_type' => $scope, 'scope_id' => $record->id,
                ]);
            }

            return $saved;
        }, 3);

        foreach ($created as $assignment) {
            if ($assignment->wasRecentlyCreated) {
                $this->activity->record(
                    'assignment.created',
                    "Assigned teacher #{$assignment->user_id} to {$assignment->scope_type} #{$assignment->scope_id}",
                    'assignment',
                    $assignment->id,
                    [
                        'teacher_id' => $assignment->user_id,
                        'scope_type' => $assignment->scope_type,
                        'scope_id' => $assignment->scope_id,
                        'academic_year_id' => $assignment->academic_year_id,
                    ],
                    actor: $actor,
                    request: $request,
                );
            }
        }

        return back()->with('status', __('ui.saved'));
    }

    public function destroy(Request $request, TeacherAssignment $assignment): RedirectResponse
    {
        $details = [];
        DB::transaction(function () use ($request, $assignment, &$details): void {
            $year = AcademicYear::where('is_current', true)->lockForUpdate()->firstOrFail();
            $target = $this->access->assignments($request->user())->where('academic_year_id', $year->id)
                ->lockForUpdate()->findOrFail($assignment->id);
            $details = [
                'teacher_id' => $target->user_id,
                'scope_type' => $target->scope_type,
                'scope_id' => $target->scope_id,
                'academic_year_id' => $target->academic_year_id,
            ];
            $target->delete();
        }, 3);

        $this->activity->record(
            'assignment.deleted',
            "Removed teacher #{$details['teacher_id']} from {$details['scope_type']} #{$details['scope_id']}",
            'assignment',
            $assignment->id,
            $details,
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', __('ui.saved'));
    }

    public function startYear(Request $request, AcademicCalendar $calendar): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60'], 'previous_year_id' => ['nullable', 'integer']]);
        $previousId = $request->filled('previous_year_id') ? $request->integer('previous_year_id') : null;
        $calendar->start($data['name'], $previousId);
        $this->activity->record(
            'academic_year.started',
            'Started academic year: '.$data['name'],
            'academic_year',
            AcademicYear::whereName($data['name'])->value('id'),
            ['name' => $data['name'], 'previous_year_id' => $previousId],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', __('ui.saved'));
    }

    private function currentYear(): AcademicYear
    {
        $existing = AcademicYear::where('is_current', true)->first();
        if ($existing) {
            return $existing;
        }

        $name = now()->year.'–'.(now()->year + 1);

        return AcademicYear::firstOrCreate(['name' => $name], ['is_current' => true]);
    }
}
