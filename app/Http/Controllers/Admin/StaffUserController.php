<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\FacultyStaffAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffUserController extends Controller
{
    public function __construct(private readonly FacultyStaffAccess $access, private readonly ActivityLogger $activity) {}

    public function index(Request $request): View
    {
        return $this->view($request, $request->user());
    }

    public function edit(Request $request, User $user): View
    {
        $actor = $request->user();
        $editing = $this->access->accounts($actor)->findOrFail($user->id);

        return $this->view($request, $actor, $editing);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $created = DB::transaction(function () use ($request): User {
            [$data, $facultyIds] = $this->validated($request);
            $user = User::create($data);
            $user->managedFaculties()->sync($facultyIds);

            return $user;
        }, 3);

        $this->activity->record(
            'user.created',
            'Created staff account: '.$created->email,
            'user',
            $created->id,
            [
                'email' => $created->email,
                'name' => $created->name,
                'role' => $created->role,
                'faculty_id' => $created->faculty_id,
                'faculty_ids' => $created->managedFaculties()->pluck('faculties.id')->all(),
                'is_active' => $created->is_active,
            ],
            actor: $actor,
            request: $request,
        );

        return redirect()->route('admin.users.index')->with('status', __('ui.saved'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $changes = [];
        $updated = DB::transaction(function () use ($request, $actor, $user, &$changes): User {
            $account = $this->access->accounts($actor)->lockForUpdate()->findOrFail($user->id);
            [$data, $facultyIds] = $this->validated($request, $account);

            if ($actor->is($account)) {
                $data['role'] = User::ADMIN;
                $data['is_active'] = true;
                $data['faculty_id'] = null;
                $facultyIds = [];
            }

            $passwordChanged = isset($data['password']);
            $account->update($data);
            $account->managedFaculties()->sync($facultyIds);
            $changes = [
                'email' => $account->email,
                'role' => $account->role,
                'faculty_id' => $account->faculty_id,
                'faculty_ids' => $facultyIds,
                'is_active' => $account->is_active,
                'password_changed' => $passwordChanged,
            ];

            return $account;
        }, 3);
        $this->activity->record(
            'user.updated',
            'Updated staff account: '.$updated->email,
            'user',
            $updated->id,
            $changes,
            actor: $actor,
            request: $request,
        );

        return redirect()->route('admin.users.index')->with('status', __('ui.saved'));
    }

    private function view(Request $request, User $actor, ?User $editing = null): View
    {
        $sortMap = ['name' => 'name', 'email' => 'email', 'role' => 'role', 'is_active' => 'is_active', 'created_at' => 'created_at'];
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'role_filter' => ['nullable', Rule::in($this->access->roles($actor))],
            'status_filter' => ['nullable', Rule::in(['1', '0'])],
            'faculty_filter' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', Rule::in(array_keys($sortMap))],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);
        $search = trim($filters['q'] ?? '');
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        $sort = $filters['sort'] ?? 'name';
        $dir = $filters['dir'] ?? 'asc';
        $perPage = (int) ($filters['per_page'] ?? 25);

        $faculties = [];
        $facultyFilterOptions = [];
        if ($actor->isAdmin()) {
            $facultyList = Faculty::orderBy('name_en')->get()->map(fn (Faculty $faculty) => [
                'value' => (string) $faculty->id, 'label' => $faculty->name_en, 'labelKm' => $faculty->name_km,
            ]);
            $faculties = $facultyList->prepend([
                'value' => '', 'label' => __('ui.university_wide', [], 'en'), 'labelKm' => __('ui.university_wide', [], 'km'),
            ])->all();
            $facultyFilterOptions = $facultyList->prepend([
                'value' => '', 'label' => __('ui.all_faculties', [], 'en'), 'labelKm' => __('ui.all_faculties', [], 'km'),
            ])->all();
        }

        $roles = array_map(fn (string $role) => [
            'value' => $role, 'label' => __("ui.role_$role", [], 'en'), 'labelKm' => __("ui.role_$role", [], 'km'),
        ], $this->access->roles($actor));

        $users = $this->access->accounts($actor)->with(['faculty', 'managedFaculties'])
            ->when($filters['role_filter'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when(isset($filters['status_filter']) && $filters['status_filter'] !== '', fn ($q) => $q->where('is_active', $filters['status_filter'] === '1'))
            ->when($actor->isAdmin() && ! empty($filters['faculty_filter']), fn ($q) => $q->where(function ($sub) use ($filters): void {
                $fid = (int) $filters['faculty_filter'];
                $sub->where('faculty_id', $fid)
                    ->orWhereHas('managedFaculties', fn ($mq) => $mq->where('faculties.id', $fid));
            }))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($term): void {
                $sub->whereRaw("lower(name) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(email) like lower(?) escape '!'", [$term]);
            }))
            ->orderBy($sortMap[$sort], $dir)
            ->paginate($perPage)
            ->withQueryString();

        $facultyChoices = $actor->isAdmin()
            ? Faculty::orderBy('name_en')->get(['id', 'name_en', 'name_km'])->map(fn (Faculty $f) => [
                'id' => $f->id, 'name_en' => $f->name_en, 'name_km' => $f->name_km,
            ])->all()
            : [];

        return view('admin.users', [
            'users' => $users,
            'editing' => $editing,
            'roles' => $roles,
            'roleFilterOptions' => array_merge([['value' => '', 'label' => __('ui.all_roles', [], 'en'), 'labelKm' => __('ui.all_roles', [], 'km')]], $roles),
            'statusFilterOptions' => [
                ['value' => '', 'label' => __('ui.all_statuses', [], 'en'), 'labelKm' => __('ui.all_statuses', [], 'km')],
                ['value' => '1', 'label' => 'Active', 'labelKm' => 'សកម្ម'],
                ['value' => '0', 'label' => 'Disabled', 'labelKm' => 'បានបិទ'],
            ],
            'faculties' => $faculties,
            'facultyChoices' => $facultyChoices,
            'facultyFilterOptions' => $facultyFilterOptions,
            'filters' => $filters,
            'sort' => $sort,
            'dir' => $dir,
            'perPage' => $perPage,
        ]);
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<int>}
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $actor = $request->user();
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);
        $email = Rule::unique('users');

        if ($user) {
            $email->ignore($user);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $email],
            'role' => ['required', Rule::in($this->access->roles($actor))],
            'is_active' => ['required', 'boolean'],
            'password' => [$user ? 'nullable' : 'required', Password::min(12)],
        ];
        if ($actor->isAdmin()) {
            $rules['faculty_id'] = [
                Rule::requiredIf(fn () => in_array($request->input('role'), [User::FACULTY_ADMIN, User::FACULTY_STAFF], true) && empty($request->input('faculty_ids'))),
                'nullable', 'integer', 'exists:faculties,id',
            ];
            $rules['faculty_ids'] = ['nullable', 'array'];
            $rules['faculty_ids.*'] = ['integer', 'exists:faculties,id'];
        } else {
            $rules['faculty_id'] = ['nullable', 'integer'];
        }

        $data = $request->validate($rules);
        $rawFacultyIds = array_values(array_unique(array_map('intval', $data['faculty_ids'] ?? [])));
        unset($data['faculty_ids']);

        if (! $actor->isAdmin()) {
            $managed = $actor->managedFacultyIds();
            $requested = isset($data['faculty_id']) ? (int) $data['faculty_id'] : null;
            $chosen = ($requested !== null && in_array($requested, $managed, true)) ? $requested : $managed[0];
            $data['faculty_id'] = $chosen;
            $facultyIds = [$chosen];
        } elseif ($data['role'] === User::ADMIN) {
            $data['faculty_id'] = null;
            $facultyIds = [];
        } elseif ($data['role'] === User::FACULTY_ADMIN && $rawFacultyIds !== []) {
            $data['faculty_id'] = $rawFacultyIds[0];
            $facultyIds = $rawFacultyIds;
        } else {
            $single = ! empty($data['faculty_id']) ? (int) $data['faculty_id'] : $user?->faculty_id;
            $data['faculty_id'] = $single;
            $facultyIds = $single !== null ? [$single] : [];
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        return [$data, $facultyIds];
    }
}
