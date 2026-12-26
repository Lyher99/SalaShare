<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Faculty;
use App\Models\Major;
use App\Models\Material;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'faculty' => ['nullable', 'integer', 'min:1'],
            'major' => ['nullable', 'integer', 'min:1'],
            'year' => ['nullable', 'integer', 'between:1,12'],
            'semester' => ['nullable', 'integer', 'between:1,3'],
            'teacher' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', Rule::in([...array_keys(Material::MIME_TYPES), 'text'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $placements = function ($query) use ($filters): void {
            foreach (['faculty' => 'majors.faculty_id', 'major' => 'major_subject.major_id', 'year' => 'major_subject.year', 'semester' => 'major_subject.semester'] as $key => $column) {
                if (isset($filters[$key])) {
                    $query->where($column, $filters[$key]);
                }
            }
        };
        $isSearch = $search !== '' || collect($filters)->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty();
        $uploads = $request->routeIs('uploads.index');
        if (! $isSearch && ! $uploads) {
            return view('welcome');
        }

        $subjects = ! $uploads ? Subject::query()->with(['majors' => $placements, 'majors.faculty'])
            ->whereHas('majors', $placements)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $sub) => $this->matchSubject($sub, $term)))
            ->orderBy('code')->paginate(18, pageName: 'subjects_page')->withQueryString() : null;

        $materials = Material::query()->visible()->with(['subject', 'uploader'])
            ->whereHas('subject.majors', $placements)
            ->when($filters['teacher'] ?? null, fn (Builder $query, $teacher) => $query->where('uploaded_by', $teacher))
            ->when($filters['type'] ?? null, fn (Builder $query, $type) => $query->where('type', $type))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $sub) use ($term): void {
                $sub->whereRaw("lower(title) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(original_name) like lower(?) escape '!'", [$term])
                    ->orWhereHas('subject', fn (Builder $subject) => $this->matchSubject($subject, $term));
            }))
            ->latest()->paginate(15, pageName: 'materials_page')->withQueryString();

        $teacherOptions = $this->options(User::whereIn('id', Material::query()->visible()->select('uploaded_by'))->orderBy('name')->get(), __('ui.all_teachers'));

        return view($uploads ? 'student.uploads' : 'student.search', compact('subjects', 'materials', 'filters', 'teacherOptions'));
    }

    public function browse(): View
    {
        return view('student.browse', [
            'faculties' => Faculty::orderBy(app()->isLocale('km') ? 'name_km' : 'name_en')->get(),
        ]);
    }

    public function faculty(Faculty $faculty): View
    {
        $title = $this->name($faculty);
        $choices = $faculty->majors()->orderBy(app()->isLocale('km') ? 'name_km' : 'name_en')->get()
            ->map(fn (Major $major) => [$this->name($major), route('browse.major', [$faculty, $major])]);

        return view('student.catalog-step', ['title' => $title, 'prompt' => __('ui.choose_major'), 'choices' => $choices,
            'trail' => $this->trail($faculty)]);
    }

    public function major(Faculty $faculty, Major $major): View
    {
        $choices = $this->years($major)->map(fn (int $year) => [
            __('ui.year').' '.$year, route('browse.year', [$faculty, $major, $year]),
        ]);

        return view('student.catalog-step', ['title' => $this->name($major), 'prompt' => __('ui.choose_year'),
            'choices' => $choices, 'trail' => $this->trail($faculty, $major)]);
    }

    public function year(Faculty $faculty, Major $major, int $year): View
    {
        return view('student.catalog-year', [
            'title' => __('ui.year').' '.$year,
            'faculty' => $faculty,
            'major' => $major,
            'year' => $year,
            'semesters' => $this->yearSubjects($major, $year),
            'trail' => $this->trail($faculty, $major, $year),
            'bookmark' => route('browse.year', [$faculty, $major, $year], false),
            'bookmarkLabel' => $this->name($major).' · '.__('ui.year').' '.$year,
        ]);
    }

    public function semester(Faculty $faculty, Major $major, int $year, int $semester): RedirectResponse
    {
        abort_unless($this->yearSubjects($major, $year)->has($semester), 404);

        return redirect()->to(route('browse.year', [$faculty, $major, $year]).'#semester-'.$semester);
    }

    public function placedSubject(Request $request, Faculty $faculty, Major $major, int $year, int $semester, Subject $subject): View
    {
        abort_unless($major->subjects()->wherePivot('year', $year)->wherePivot('semester', $semester)
            ->whereKey($subject->id)->exists(), 404);

        return $this->subject($request, $subject)->with([
            'trail' => [...$this->trail($faculty, $major, $year, $semester), [$this->name($subject), null]],
            'subjectUrl' => route('browse.subject', [$faculty, $major, $year, $semester, $subject]),
        ]);
    }

    private function years(Major $major)
    {
        return collect(range(1, $major->program_years))
            ->merge($major->subjects()->distinct()->pluck('major_subject.year')->map(fn ($year) => (int) $year))
            ->unique()->sort()->values();
    }

    private function yearSubjects(Major $major, int $year): Collection
    {
        abort_unless($this->years($major)->containsStrict($year), 404);

        $subjects = $major->subjects()->wherePivot('year', $year)->orderBy('code')->get()
            ->groupBy(fn (Subject $subject) => $subject->pivot->semester);

        return collect(range(1, Major::SEMESTERS))->mapWithKeys(fn (int $semester) => [
            $semester => $subjects->get($semester, collect()),
        ])->union($subjects)->sortKeys();
    }

    private function trail(Faculty $faculty, ?Major $major = null, ?int $year = null, ?int $semester = null): array
    {
        $trail = [[__('ui.faculties'), route('browse.index')], [$this->name($faculty), route('browse.faculty', $faculty)]];
        if ($major) {
            $trail[] = [$this->name($major), route('browse.major', [$faculty, $major])];
        }
        if ($year !== null) {
            $trail[] = [__('ui.year').' '.$year, route('browse.year', [$faculty, $major, $year])];
        }
        if ($semester !== null) {
            $trail[] = [__('ui.semester').' '.$semester, route('browse.year', [$faculty, $major, $year]).'#semester-'.$semester];
        }

        return $trail;
    }

    private function name(Faculty|Major|Subject $record): string
    {
        return app()->isLocale('km') ? $record->name_km : $record->name_en;
    }

    public function subject(Request $request, Subject $subject): View
    {
        $data = $request->validate([
            'teacher' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', Rule::in([...array_keys(Material::MIME_TYPES), 'text'])],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $selected = (string) ($data['teacher'] ?? '');
        $selectedType = (string) ($data['type'] ?? '');
        $search = trim($data['q'] ?? '');
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $visible = Material::query()->visible()->where('subject_id', $subject->id);
        $subject->load('majors.faculty');
        $assigned = TeacherAssignment::query()
            ->whereIn('academic_year_id', AcademicYear::query()->where('is_current', true)->select('id'))
            ->where(function (Builder $query) use ($subject): void {
                $query->where(fn (Builder $scope) => $scope->where('scope_type', 'subject')->where('scope_id', $subject->id))
                    ->orWhere(fn (Builder $scope) => $scope->where('scope_type', 'major')->whereIn('scope_id', $subject->majors->modelKeys()))
                    ->orWhere(fn (Builder $scope) => $scope->where('scope_type', 'faculty')->whereIn('scope_id', $subject->majors->pluck('faculty_id')->unique()));
            });
        $teachers = User::query()->where(function (Builder $query) use ($assigned, $visible): void {
            $query->whereIn('id', (clone $visible)->select('uploaded_by'))
                ->orWhere(fn (Builder $active) => $active->where('is_active', true)->where('role', 'teacher')
                    ->whereIn('id', $assigned->select('user_id')));
        })->orderBy('name')->get();
        $teacherOptions = $this->options($teachers, __('ui.all_teachers'));
        $typeOptions = array_merge(
            [
                ['value' => '', 'label' => __('ui.all_types', [], 'en'), 'labelKm' => __('ui.all_types', [], 'km')],
                ['value' => 'text', 'label' => 'TEXT', 'labelKm' => 'TEXT'],
            ],
            array_map(fn (string $type) => ['value' => $type, 'label' => strtoupper($type), 'labelKm' => strtoupper($type)], array_keys(Material::MIME_TYPES)),
        );
        $totalMaterials = (clone $visible)->count();
        $materials = (clone $visible)->with(['subject', 'uploader'])
            ->when($selected !== '', fn (Builder $query) => $query->where('uploaded_by', $selected))
            ->when($selectedType !== '', fn (Builder $query) => $query->where('type', $selectedType))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $sub) use ($term): void {
                $sub->whereRaw("lower(title) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(original_name) like lower(?) escape '!'", [$term]);
            }))
            ->orderBy('week')->latest()->paginate(30)->withQueryString();

        return view('student.subject', compact(
            'subject',
            'teachers',
            'teacherOptions',
            'typeOptions',
            'selected',
            'selectedType',
            'search',
            'totalMaterials',
            'materials',
        ));
    }

    public function watch(int $material): View
    {
        $item = Material::query()->visible()->with(['subject', 'uploader'])->whereIn('type', ['pdf', 'mp4', 'jpg', 'png'])->findOrFail($material);

        return view('student.preview', ['material' => $item]);
    }

    private function matchSubject(Builder $query, string $term): Builder
    {
        return $query->whereRaw("lower(name_en) like lower(?) escape '!'", [$term])
            ->orWhereRaw("lower(name_km) like lower(?) escape '!'", [$term])
            ->orWhereRaw("lower(code) like lower(?) escape '!'", [$term]);
    }

    private function options(iterable $items, string $first): array
    {
        $options = [['value' => '', 'label' => $first, 'labelKm' => $first]];

        foreach ($items as $item) {
            $options[] = [
                'value' => (string) $item->id,
                'label' => $item->name_en ?? $item->name,
                'labelKm' => $item->name_km ?? $item->name,
            ];
        }

        return $options;
    }
}
