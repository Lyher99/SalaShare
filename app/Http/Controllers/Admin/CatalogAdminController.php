<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\Major;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\TelegramTarget;
use App\Services\ActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CatalogAdminController extends Controller
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function index(Request $request, string $catalog): View
    {
        $model = $this->model($catalog);
        $editing = $request->filled('edit') ? $model::findOrFail($request->integer('edit')) : null;
        if ($catalog === 'subjects' && $editing) {
            $editing->load(['majors' => fn ($mq) => $mq->with('faculty:id,name_en,name_km')->orderBy('name_en')]);
        }
        $sortMap = match ($catalog) {
            'majors' => ['name_en' => 'name_en', 'name_km' => 'name_km', 'program_years' => 'program_years', 'created_at' => 'created_at'],
            'subjects' => ['code' => 'code', 'name_en' => 'name_en', 'name_km' => 'name_km', 'created_at' => 'created_at'],
            default => ['name_en' => 'name_en', 'name_km' => 'name_km', 'created_at' => 'created_at'],
        };

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'faculty_id' => ['nullable', 'integer', 'min:1'],
            'major_id' => ['nullable', 'integer', 'min:1'],
            'year' => ['nullable', 'integer', 'between:1,'.Major::MAX_YEARS],
            'semester' => ['nullable', 'integer', 'between:1,'.Major::SEMESTERS],
            'program_years' => ['nullable', 'integer', 'between:1,'.Major::MAX_YEARS],
            'sort' => ['nullable', Rule::in(array_keys($sortMap))],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);

        $search = trim($filters['q'] ?? '');
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        $sort = $filters['sort'] ?? 'name_en';
        $dir = $filters['dir'] ?? 'asc';
        $perPage = (int) ($filters['per_page'] ?? 25);

        $query = $model::query();
        if ($catalog === 'majors') {
            $query->with('faculty:id,name_en,name_km');
            if (! empty($filters['faculty_id'])) {
                $query->where('faculty_id', (int) $filters['faculty_id']);
            }
            if (! empty($filters['program_years'])) {
                $query->where('program_years', (int) $filters['program_years']);
            }
        }
        if ($catalog === 'subjects') {
            $query->with(['majors' => fn ($mq) => $mq->with('faculty:id,name_en,name_km')->orderBy('name_en')]);
            if (! empty($filters['faculty_id']) || ! empty($filters['major_id']) || ! empty($filters['year']) || ! empty($filters['semester'])) {
                $query->whereHas('majors', function ($mq) use ($filters): void {
                    if (! empty($filters['faculty_id'])) {
                        $mq->where('majors.faculty_id', (int) $filters['faculty_id']);
                    }
                    if (! empty($filters['major_id'])) {
                        $mq->where('major_subject.major_id', (int) $filters['major_id']);
                    }
                    if (! empty($filters['year'])) {
                        $mq->where('major_subject.year', (int) $filters['year']);
                    }
                    if (! empty($filters['semester'])) {
                        $mq->where('major_subject.semester', (int) $filters['semester']);
                    }
                });
            }
        }
        if ($search !== '') {
            $query->where(function ($sub) use ($term, $catalog): void {
                $sub->whereRaw("lower(name_en) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(name_km) like lower(?) escape '!'", [$term]);
                if ($catalog === 'subjects') {
                    $sub->orWhereRaw("lower(code) like lower(?) escape '!'", [$term]);
                }
            });
        }

        $facultyOptions = in_array($catalog, ['majors', 'subjects'], true) ? $this->options(Faculty::class) : [];
        $facultyFilterOptions = in_array($catalog, ['majors', 'subjects'], true)
            ? array_merge([['value' => '', 'label' => __('ui.all_faculties', [], 'en'), 'labelKm' => __('ui.all_faculties', [], 'km')]], $facultyOptions)
            : [];
        $allMajors = $catalog === 'subjects' ? Major::orderBy('name_en')->get() : collect();
        $majorOptions = $allMajors->map(fn (Major $m) => [
            'value' => (string) $m->id,
            'faculty_id' => (string) $m->faculty_id,
            'program_years' => (int) $m->program_years,
            'label' => $m->name_en,
            'labelKm' => $m->name_km,
        ])->all();
        $majorFilterOptions = $catalog === 'subjects'
            ? array_merge([['value' => '', 'label' => __('ui.all_majors', [], 'en'), 'labelKm' => __('ui.all_majors', [], 'km')]], $allMajors->map(fn (Major $m) => $this->option($m))->all())
            : [];
        $yearFilterOptions = in_array($catalog, ['majors', 'subjects'], true)
            ? array_merge(
                [['value' => '', 'label' => __('ui.all_years', [], 'en'), 'labelKm' => __('ui.all_years', [], 'km')]],
                array_map(fn (int $y) => ['value' => (string) $y, 'label' => 'Year '.$y, 'labelKm' => 'ឆ្នាំទី '.$y], range(1, Major::MAX_YEARS)),
            )
            : [];
        $semesterFilterOptions = $catalog === 'subjects'
            ? array_merge(
                [['value' => '', 'label' => __('ui.all_semesters', [], 'en'), 'labelKm' => __('ui.all_semesters', [], 'km')]],
                array_map(fn (int $s) => ['value' => (string) $s, 'label' => 'Semester '.$s, 'labelKm' => 'ឆមាសទី '.$s], range(1, Major::SEMESTERS)),
            )
            : [];

        return view('admin.catalog', [
            'catalog' => $catalog,
            'records' => $query->orderBy($sortMap[$sort], $dir)->paginate($perPage)->withQueryString(),
            'editing' => $editing,
            'facultyOptions' => $facultyOptions,
            'facultyFilterOptions' => $facultyFilterOptions,
            'majorOptions' => $majorOptions,
            'majorFilterOptions' => $majorFilterOptions,
            'yearFilterOptions' => $yearFilterOptions,
            'semesterFilterOptions' => $semesterFilterOptions,
            'filters' => $filters,
            'sort' => $sort,
            'dir' => $dir,
            'perPage' => $perPage,
        ]);
    }

    public function save(Request $request, string $catalog, ?int $record = null): RedirectResponse
    {
        $model = $this->model($catalog);
        $item = $record ? $model::findOrFail($record) : new $model;
        $name = match ($catalog) {
            'faculties' => Rule::unique('faculties')->ignore($item->id),
            'majors' => Rule::unique('majors')->where('faculty_id', $request->integer('faculty_id'))->ignore($item->id),
            default => null,
        };
        $rules = [
            'name_en' => array_filter(['required', 'string', 'max:255', $name]),
            'name_km' => ['required', 'string', 'max:255'],
        ];

        if ($catalog === 'majors') {
            $rules['faculty_id'] = ['required', 'integer', 'exists:faculties,id'];
            $rules['program_years'] = ['sometimes', 'required', 'integer', 'between:1,'.Major::MAX_YEARS];
        }
        if ($catalog === 'subjects') {
            $rules['code'] = ['nullable', 'string', 'max:30', Rule::unique('subjects')->ignore($item->id)];
            $rules['major_id'] = ['nullable', 'integer', 'exists:majors,id'];
            $rules['year'] = ['nullable', 'integer', 'between:1,'.Major::MAX_YEARS];
            $rules['semester'] = ['nullable', 'integer', 'between:1,'.Major::SEMESTERS];
            $rules['placements'] = ['nullable', 'array', 'max:50'];
            $rules['placements.*.major_id'] = ['required', 'integer', 'exists:majors,id'];
            $rules['placements.*.year'] = ['required', 'integer', 'between:1,'.Major::MAX_YEARS];
            $rules['placements.*.semester'] = ['required', 'integer', 'between:1,'.Major::SEMESTERS];
        }

        $data = $request->validate($rules);
        $placements = [];
        if ($catalog === 'subjects') {
            foreach ($data['placements'] ?? [] as $row) {
                $key = $row['major_id'].':'.$row['year'].':'.$row['semester'];
                $placements[$key] = [
                    'major_id' => (int) $row['major_id'],
                    'year' => (int) $row['year'],
                    'semester' => (int) $row['semester'],
                ];
            }
            if (! empty($data['major_id']) && ! empty($data['year']) && ! empty($data['semester'])) {
                $key = $data['major_id'].':'.$data['year'].':'.$data['semester'];
                $placements[$key] = [
                    'major_id' => (int) $data['major_id'],
                    'year' => (int) $data['year'],
                    'semester' => (int) $data['semester'],
                ];
            }
            unset($data['major_id'], $data['year'], $data['semester'], $data['placements']);

            $suppliedCode = trim((string) ($data['code'] ?? ''));
            if ($suppliedCode !== '') {
                $data['code'] = $suppliedCode;
            } elseif ($item->exists && $item->code) {
                $data['code'] = $item->code;
            } else {
                $data['code'] = $this->generateSubjectCode();
            }
        }
        $isUpdate = $item->exists;

        if ($item instanceof Major && $item->exists && isset($data['program_years'])) {
            DB::transaction(function () use ($item, $data): void {
                $major = Major::lockForUpdate()->findOrFail($item->id);
                if ($major->subjects()->wherePivot('year', '>', $data['program_years'])->exists()) {
                    throw ValidationException::withMessages(['program_years' => __('ui.program_years_in_use')]);
                }

                $major->update($data);
            }, 3);
        } else {
            DB::transaction(function () use ($item, $data, $placements): void {
                $item->fill($data)->save();

                foreach ($placements as $placement) {
                    $major = Major::lockForUpdate()->findOrFail($placement['major_id']);
                    if ($placement['year'] > $major->program_years) {
                        throw ValidationException::withMessages(['year' => __('ui.year_exceeds_program')]);
                    }

                    DB::table('major_subject')->insertOrIgnore([
                        'major_id' => $major->id,
                        'subject_id' => $item->id,
                        'year' => $placement['year'],
                        'semester' => $placement['semester'],
                    ]);
                }
            }, 3);
        }

        $targetType = array_search($model, TeacherAssignment::SCOPES, true) ?: $catalog;
        $this->activity->record(
            $isUpdate ? 'catalog.updated' : 'catalog.created',
            ($isUpdate ? 'Updated ' : 'Created ').$targetType.': '.$data['name_en'],
            $targetType,
            $item->id,
            $data,
            actor: $request->user(),
            request: $request,
        );

        return redirect()->route('admin.catalog.index', $catalog)->with('status', __('ui.saved'));
    }

    public function destroy(Request $request, string $catalog, int $record): RedirectResponse
    {
        $model = $this->model($catalog);
        $name = '';
        $scope = array_search($model, TeacherAssignment::SCOPES, true) ?: $catalog;

        try {
            DB::transaction(function () use ($model, $record, &$name, $scope): void {
                $item = $model::lockForUpdate()->findOrFail($record);
                if (TeacherAssignment::where('scope_type', $scope)->where('scope_id', $record)->exists()
                    || TelegramTarget::where('scope_type', $scope)->where('scope_id', $record)->exists()) {
                    throw ValidationException::withMessages(['catalog' => __('ui.in_use')]);
                }
                $name = $item->name_en;
                $item->delete();
            }, 3);
        } catch (QueryException $exception) {
            if (! in_array($exception->getCode(), ['23000', '23503'], true)) {
                throw $exception;
            }

            return back()->withErrors(['catalog' => __('ui.in_use')]);
        }

        $this->activity->record(
            'catalog.deleted',
            'Deleted '.$scope.': '.$name,
            $scope,
            $record,
            ['name_en' => $name],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', __('ui.saved'));
    }

    public function placements(Request $request): View
    {
        $sortMap = [
            'code' => 'subjects.code',
            'major' => 'majors.name_en',
            'year' => 'major_subject.year',
            'semester' => 'major_subject.semester',
        ];
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'major_id' => ['nullable', 'integer', 'min:1'],
            'year' => ['nullable', 'integer', 'between:1,'.Major::MAX_YEARS],
            'semester' => ['nullable', 'integer', 'between:1,'.Major::SEMESTERS],
            'sort' => ['nullable', Rule::in(array_keys($sortMap))],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);
        $search = trim($filters['q'] ?? '');
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        $sort = $filters['sort'] ?? 'major';
        $dir = $filters['dir'] ?? 'asc';
        $perPage = (int) ($filters['per_page'] ?? 25);

        $majors = Major::orderBy('name_en')->get();
        $majorOptions = $majors->map(fn (Major $major) => $this->option($major))->all();

        $query = DB::table('major_subject')
            ->join('majors', 'major_subject.major_id', '=', 'majors.id')
            ->join('subjects', 'major_subject.subject_id', '=', 'subjects.id')
            ->select(
                'major_subject.*',
                'subjects.code',
                'subjects.name_en as subject_en',
                'subjects.name_km as subject_km',
                'majors.name_en as major_en',
                'majors.name_km as major_km',
            )
            ->when($filters['major_id'] ?? null, fn ($q, $id) => $q->where('major_subject.major_id', (int) $id))
            ->when($filters['year'] ?? null, fn ($q, $year) => $q->where('major_subject.year', (int) $year))
            ->when($filters['semester'] ?? null, fn ($q, $sem) => $q->where('major_subject.semester', (int) $sem))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($term): void {
                $sub->whereRaw("lower(subjects.code) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(subjects.name_en) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(subjects.name_km) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(majors.name_en) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(majors.name_km) like lower(?) escape '!'", [$term]);
            }));

        return view('admin.placements', [
            'majors' => $majorOptions,
            'majorFilterOptions' => array_merge([['value' => '', 'label' => __('ui.all_majors', [], 'en'), 'labelKm' => __('ui.all_majors', [], 'km')]], $majorOptions),
            'yearFilterOptions' => array_merge(
                [['value' => '', 'label' => __('ui.all_years', [], 'en'), 'labelKm' => __('ui.all_years', [], 'km')]],
                array_map(fn (int $y) => ['value' => (string) $y, 'label' => 'Year '.$y, 'labelKm' => 'ឆ្នាំទី '.$y], range(1, Major::MAX_YEARS)),
            ),
            'semesterFilterOptions' => array_merge(
                [['value' => '', 'label' => __('ui.all_semesters', [], 'en'), 'labelKm' => __('ui.all_semesters', [], 'km')]],
                array_map(fn (int $s) => ['value' => (string) $s, 'label' => 'Semester '.$s, 'labelKm' => 'ឆមាសទី '.$s], range(1, Major::SEMESTERS)),
            ),
            'programLengths' => $majors->pluck('program_years', 'id')->all(),
            'subjects' => $this->options(Subject::class),
            'placements' => $query->orderBy($sortMap[$sort], $dir)->orderBy('major_subject.year')->orderBy('major_subject.semester')->paginate($perPage)->withQueryString(),
            'filters' => $filters,
            'sort' => $sort,
            'dir' => $dir,
            'perPage' => $perPage,
        ]);
    }

    public function place(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'major_id' => ['required', 'integer', 'exists:majors,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'year' => ['required', 'integer', 'between:1,'.Major::MAX_YEARS],
            'semester' => ['required', 'integer', 'between:1,'.Major::SEMESTERS],
        ]);

        $inserted = DB::transaction(function () use ($data): int {
            $major = Major::lockForUpdate()->findOrFail($data['major_id']);
            if ($data['year'] > $major->program_years) {
                throw ValidationException::withMessages(['year' => __('ui.year_exceeds_program')]);
            }

            return DB::table('major_subject')->insertOrIgnore($data);
        }, 3);
        if ($inserted > 0) {
            $this->activity->record(
                'placement.created',
                "Placed subject #{$data['subject_id']} in major #{$data['major_id']} (Y{$data['year']} S{$data['semester']})",
                'placement',
                null,
                $data,
                actor: $request->user(),
                request: $request,
            );
        }

        return back()->with('status', __('ui.saved'));
    }

    public function unplace(Request $request, int $record): RedirectResponse
    {
        $existing = DB::table('major_subject')->where('id', $record)->first();
        if ($existing) {
            DB::table('major_subject')->where('id', $record)->delete();
            $this->activity->record(
                'placement.deleted',
                "Removed subject #{$existing->subject_id} from major #{$existing->major_id} (Y{$existing->year} S{$existing->semester})",
                'placement',
                $record,
                [
                    'major_id' => $existing->major_id,
                    'subject_id' => $existing->subject_id,
                    'year' => $existing->year,
                    'semester' => $existing->semester,
                ],
                actor: $request->user(),
                request: $request,
            );
        }

        return back()->with('status', __('ui.saved'));
    }

    private function model(string $catalog): string
    {
        return match ($catalog) {
            'faculties' => Faculty::class,
            'majors' => Major::class,
            'subjects' => Subject::class,
        };
    }

    private function options(string $model): array
    {
        return $model::orderBy('name_en')->get()->map(fn ($item) => $this->option($item))->all();
    }

    private function generateSubjectCode(): string
    {
        $max = 0;
        foreach (Subject::query()->where('code', 'like', 'SUB-%')->pluck('code') as $code) {
            if (preg_match('/\ASUB-(\d+)\z/', (string) $code, $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        $next = max($max + 1, (int) Subject::query()->max('id') + 1);
        do {
            $candidate = sprintf('SUB-%03d', $next);
            $next++;
        } while (Subject::query()->where('code', $candidate)->exists());

        return $candidate;
    }

    private function option(Faculty|Major|Subject $item): array
    {
        return ['value' => (string) $item->id, 'label' => $item->name_en, 'labelKm' => $item->name_km];
    }
}
