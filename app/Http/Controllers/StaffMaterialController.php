<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMaterialRequest;
use App\Models\AcademicYear;
use App\Models\DownloadLog;
use App\Models\Material;
use App\Services\ActivityLogger;
use App\Services\MaterialAlerts;
use App\Services\MaterialStorage;
use App\Services\TeacherScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffMaterialController extends Controller
{
    public function index(Request $request, TeacherScope $scopes): View
    {
        $assignedSubjects = $scopes->subjects($request->user())
            ->with(['majors.faculty'])
            ->orderBy('name_en')
            ->get();
        $subjectOptions = $assignedSubjects->map(fn ($subject) => [
            'value' => (string) $subject->id, 'label' => $subject->code.' · '.$subject->name_en, 'labelKm' => $subject->code.' · '.$subject->name_km,
        ])->all();

        $myMaterialsBase = Material::query()
            ->when(! $request->user()->isAdmin(), fn ($query) => $query->where('uploaded_by', $request->user()->id));
        $teacherStats = [
            'subjects' => $assignedSubjects->count(),
            'published' => (clone $myMaterialsBase)->where('status', 'published')->count(),
            'hidden' => (clone $myMaterialsBase)->where('status', 'hidden')->count(),
            'downloads' => DownloadLog::query()->whereIn('material_id', (clone $myMaterialsBase)->select('id'))->count(),
        ];

        return view('staff.materials', [
            'editing' => null,
            'currentYearId' => AcademicYear::where('is_current', true)->value('id'),
            'subjects' => $subjectOptions,
            'assignedSubjects' => $assignedSubjects,
            'teacherStats' => $teacherStats,
        ] + $this->materialsData($request, $subjectOptions));
    }

    public function edit(Request $request, Material $material, TeacherScope $scopes): View
    {
        Gate::authorize('update', $material);
        $assignedSubjects = $scopes->subjects($request->user())
            ->with(['majors.faculty'])
            ->orderBy('name_en')
            ->get();
        $subjectOptions = $assignedSubjects->map(fn ($subject) => [
            'value' => (string) $subject->id, 'label' => $subject->code.' · '.$subject->name_en, 'labelKm' => $subject->code.' · '.$subject->name_km,
        ])->all();

        $myMaterialsBase = Material::query()
            ->when(! $request->user()->isAdmin(), fn ($query) => $query->where('uploaded_by', $request->user()->id));
        $teacherStats = [
            'subjects' => $assignedSubjects->count(),
            'published' => (clone $myMaterialsBase)->where('status', 'published')->count(),
            'hidden' => (clone $myMaterialsBase)->where('status', 'hidden')->count(),
            'downloads' => DownloadLog::query()->whereIn('material_id', (clone $myMaterialsBase)->select('id'))->count(),
        ];

        return view('staff.materials', [
            'editing' => $material,
            'subjects' => [],
            'assignedSubjects' => $assignedSubjects,
            'teacherStats' => $teacherStats,
            'currentYearId' => AcademicYear::where('is_current', true)->value('id'),
        ] + $this->materialsData($request, $subjectOptions));
    }

    public function toggleStatus(Request $request, Material $material, ActivityLogger $activity): RedirectResponse
    {
        Gate::authorize('update', $material);
        abort_unless(in_array($material->status, ['hidden', 'published'], true), 409);

        $next = $material->status === 'published' ? 'hidden' : 'published';
        $material->update(['status' => $next]);
        $activity->record(
            'material.updated',
            ($next === 'hidden' ? 'Hid' : 'Published').' material: '.$material->title,
            'material',
            $material->id,
            ['subject_id' => $material->subject_id, 'status' => $next],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', __('ui.saved'));
    }

    public function store(StoreMaterialRequest $request, MaterialStorage $storage, MaterialAlerts $alerts, ActivityLogger $activity): RedirectResponse
    {
        $metadata = $request->safe()->only(['subject_id', 'title', 'description', 'week']) + [
            'uploaded_by' => $request->user()->id,
            'only_academic_year_id' => $storage->currentYearId($request->boolean('year_only')),
        ];
        $metadata['week'] = isset($metadata['week']) && $metadata['week'] !== '' ? (int) $metadata['week'] : null;

        if ($request->hasUpload()) {
            $material = $storage->store($request->file('file'), $metadata, $request->materialType());
        } else {
            $material = Material::create($metadata + [
                'type' => 'text',
                'path' => null,
                'original_name' => null,
                'size' => 0,
                'status' => 'published',
            ]);
        }

        $alerts->published($material);
        $activity->record(
            'material.uploaded',
            ($material->type === 'text' ? 'Posted note: ' : 'Uploaded material: ').$material->title,
            'material',
            $material->id,
            [
                'subject_id' => $material->subject_id,
                'type' => $material->type,
                'week' => $material->week,
                'size' => $material->size,
                'year_only' => $material->only_academic_year_id !== null,
            ],
            actor: $request->user(),
            request: $request,
        );

        return redirect()->route('staff.materials.index')->with('status', __('ui.saved'));
    }

    public function update(Request $request, Material $material, MaterialStorage $storage, ActivityLogger $activity): RedirectResponse
    {
        Gate::authorize('update', $material);
        abort_unless(in_array($material->status, ['hidden', 'published'], true), 409);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => [$material->type === 'text' ? 'required' : 'nullable', 'string', 'max:5000'],
            'week' => ['nullable', 'integer', 'between:1,52'],
            'hidden' => ['sometimes', 'boolean'],
            'year_only' => ['sometimes', 'boolean'],
        ]);

        $material->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'week' => isset($data['week']) && $data['week'] !== '' ? (int) $data['week'] : null,
            'status' => $request->boolean('hidden') ? 'hidden' : 'published',
            'only_academic_year_id' => $request->boolean('year_only')
                ? ($material->only_academic_year_id ?? $storage->currentYearId(true))
                : null,
        ]);
        $activity->record(
            'material.updated',
            'Updated material: '.$material->title,
            'material',
            $material->id,
            [
                'subject_id' => $material->subject_id,
                'week' => $material->week,
                'status' => $material->status,
                'year_only' => $material->only_academic_year_id !== null,
            ],
            actor: $request->user(),
            request: $request,
        );

        return redirect()->route('staff.materials.index')->with('status', __('ui.saved'));
    }

    public function destroy(Request $request, Material $material, MaterialStorage $storage, ActivityLogger $activity): RedirectResponse
    {
        Gate::authorize('delete', $material);
        abort_if($material->status === 'processing', 409);
        $material->update(['status' => 'hidden']);
        if ($material->path) {
            $disk = $storage->disk();
            if ($disk->exists($material->path) && ! $disk->delete($material->path)) {
                $activity->record(
                    'material.updated',
                    'Material hidden after file deletion failed: '.$material->title,
                    'material',
                    $material->id,
                    ['status' => 'hidden', 'file_delete_failed' => true],
                    actor: $request->user(),
                    request: $request,
                );

                return back()->withErrors(['file' => __('ui.file_remove_failed')]);
            }
        }

        $details = [
            'title' => $material->title,
            'subject_id' => $material->subject_id,
            'type' => $material->type,
        ];
        $materialId = $material->id;
        $material->delete();
        $activity->record(
            'material.deleted',
            'Deleted material: '.$details['title'],
            'material',
            $materialId,
            $details,
            actor: $request->user(),
            request: $request,
        );

        return redirect()->route('staff.materials.index')->with('status', __('ui.saved'));
    }

    /**
     * @param  list<array{value: string, label: string, labelKm: string}>  $subjectOptions
     * @return array<string, mixed>
     */
    private function materialsData(Request $request, array $subjectOptions): array
    {
        $sortMap = [
            'title' => 'title',
            'week' => 'week',
            'type' => 'type',
            'status' => 'status',
            'size' => 'size',
            'created_at' => 'created_at',
        ];
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'subject_filter' => ['nullable', 'integer', 'min:1'],
            'type_filter' => ['nullable', Rule::in([...array_keys(Material::MIME_TYPES), 'text'])],
            'status_filter' => ['nullable', Rule::in(['published', 'hidden', 'processing', 'failed'])],
            'sort' => ['nullable', Rule::in(array_keys($sortMap))],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);
        $search = trim($filters['q'] ?? '');
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        $sort = $filters['sort'] ?? 'created_at';
        $dir = $filters['dir'] ?? 'desc';
        $perPage = (int) ($filters['per_page'] ?? 25);

        $materials = Material::query()->with(['subject', 'uploader'])->withCount('downloadLogs')
            ->when(! $request->user()->isAdmin(), fn ($query) => $query->where('uploaded_by', $request->user()->id))
            ->when($filters['subject_filter'] ?? null, fn ($query, $id) => $query->where('subject_id', (int) $id))
            ->when($filters['type_filter'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['status_filter'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($sub) use ($term): void {
                $sub->whereRaw("lower(title) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(original_name) like lower(?) escape '!'", [$term])
                    ->orWhereHas('subject', fn ($subject) => $subject->whereRaw("lower(code) like lower(?) escape '!'", [$term]));
            }))
            ->orderBy($sortMap[$sort], $dir)
            ->paginate($perPage)
            ->withQueryString();

        return [
            'materials' => $materials,
            'subjectFilterOptions' => array_merge([['value' => '', 'label' => __('ui.all_subjects', [], 'en'), 'labelKm' => __('ui.all_subjects', [], 'km')]], $subjectOptions),
            'typeFilterOptions' => array_merge(
                [
                    ['value' => '', 'label' => __('ui.all_types', [], 'en'), 'labelKm' => __('ui.all_types', [], 'km')],
                    ['value' => 'text', 'label' => 'TEXT', 'labelKm' => 'TEXT'],
                ],
                array_map(fn (string $type) => ['value' => $type, 'label' => strtoupper($type), 'labelKm' => strtoupper($type)], array_keys(Material::MIME_TYPES)),
            ),
            'statusFilterOptions' => [
                ['value' => '', 'label' => __('ui.all_statuses', [], 'en'), 'labelKm' => __('ui.all_statuses', [], 'km')],
                ['value' => 'published', 'label' => __('ui.published', [], 'en'), 'labelKm' => __('ui.published', [], 'km')],
                ['value' => 'hidden', 'label' => __('ui.hidden', [], 'en'), 'labelKm' => __('ui.hidden', [], 'km')],
                ['value' => 'processing', 'label' => __('ui.processing', [], 'en'), 'labelKm' => __('ui.processing', [], 'km')],
                ['value' => 'failed', 'label' => __('ui.failed', [], 'en'), 'labelKm' => __('ui.failed', [], 'km')],
            ],
            'filters' => $filters,
            'sort' => $sort,
            'dir' => $dir,
            'perPage' => $perPage,
        ];
    }
}
