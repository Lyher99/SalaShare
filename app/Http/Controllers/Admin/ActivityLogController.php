<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $sortMap = [
            'created_at' => 'created_at',
            'actor_name' => 'actor_name',
            'action' => 'action',
            'ip_address' => 'ip_address',
        ];
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'group' => ['nullable', Rule::in(ActivityLog::GROUPS)],
            'user' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'sort' => ['nullable', Rule::in(array_keys($sortMap))],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);

        $search = trim($filters['q'] ?? '');
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        $sort = $filters['sort'] ?? 'created_at';
        $dir = $filters['dir'] ?? 'desc';
        $perPage = (int) ($filters['per_page'] ?? 25);

        $logs = ActivityLog::query()
            ->with('user:id,name,email')
            ->when($filters['group'] ?? null, fn (Builder $query, string $group) => $query->where('action', 'like', $group.'.%'))
            ->when($filters['user'] ?? null, fn (Builder $query, int $userId) => $query->where('user_id', $userId))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $sub) use ($term): void {
                $sub->whereRaw("lower(summary) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(action) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(actor_name) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(ip_address) like lower(?) escape '!'", [$term])
                    ->orWhereRaw("lower(target_id) like lower(?) escape '!'", [$term]);
            }))
            ->orderBy($sortMap[$sort], $dir)
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $groupOptions = array_merge(
            [['value' => '', 'label' => __('ui.all_actions', [], 'en'), 'labelKm' => __('ui.all_actions', [], 'km')]],
            array_map(fn (string $group) => [
                'value' => $group,
                'label' => __('ui.activity_group_'.$group, [], 'en'),
                'labelKm' => __('ui.activity_group_'.$group, [], 'km'),
            ], ActivityLog::GROUPS),
        );

        $userOptions = array_merge(
            [['value' => '', 'label' => __('ui.all_users', [], 'en'), 'labelKm' => __('ui.all_users', [], 'km')]],
            User::orderBy('name')->get(['id', 'name'])->map(fn (User $user) => [
                'value' => (string) $user->id,
                'label' => $user->name,
                'labelKm' => $user->name,
            ])->all(),
        );

        return view('admin.activity', compact('logs', 'filters', 'groupOptions', 'userOptions', 'sort', 'dir', 'perPage'));
    }
}
