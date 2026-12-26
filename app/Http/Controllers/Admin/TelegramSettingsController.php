<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendTelegramAlert;
use App\Models\Major;
use App\Models\Setting;
use App\Models\Subject;
use App\Models\TelegramTarget;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class TelegramSettingsController extends Controller
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function index(Request $request): View
    {
        $options = [];
        foreach (['major' => Major::class, 'subject' => Subject::class] as $scope => $model) {
            foreach ($model::orderBy('name_en')->get() as $item) {
                $options[] = [
                    'value' => $scope.':'.$item->id,
                    'label' => __("ui.scope_$scope", [], 'en').' · '.$item->name_en,
                    'labelKm' => __("ui.scope_$scope", [], 'km').' · '.$item->name_km,
                ];
            }
        }

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'scope_type' => ['nullable', Rule::in(['major', 'subject'])],
            'sort' => ['nullable', Rule::in(['scope_type', 'chat_id', 'id'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50, 100])],
        ]);
        $search = trim($filters['q'] ?? '');
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        $sort = $filters['sort'] ?? 'scope_type';
        $dir = $filters['dir'] ?? 'asc';
        $perPage = (int) ($filters['per_page'] ?? 25);

        $targets = TelegramTarget::with('scopeTarget')
            ->when($filters['scope_type'] ?? null, fn ($q, $type) => $q->where('scope_type', $type))
            ->when($search !== '', fn ($q) => $q->whereRaw("lower(chat_id) like lower(?) escape '!'", [$term]))
            ->orderBy($sort, $dir)
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.telegram', [
            'enabled' => Setting::find('telegram_enabled')?->value === '1',
            'hasToken' => Setting::whereKey('telegram_token')->exists(),
            'options' => $options,
            'scopeFilterOptions' => [
                ['value' => '', 'label' => __('ui.all_scopes', [], 'en'), 'labelKm' => __('ui.all_scopes', [], 'km')],
                ['value' => 'major', 'label' => __('ui.scope_major', [], 'en'), 'labelKm' => __('ui.scope_major', [], 'km')],
                ['value' => 'subject', 'label' => __('ui.scope_subject', [], 'en'), 'labelKm' => __('ui.scope_subject', [], 'km')],
            ],
            'targets' => $targets,
            'filters' => $filters,
            'sort' => $sort,
            'dir' => $dir,
            'perPage' => $perPage,
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'bot_token' => ['nullable', 'string', 'max:150', 'regex:/\A[0-9]+:[A-Za-z0-9_-]+\z/'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            if (! empty($data['bot_token'])) {
                Setting::updateOrCreate(['key' => 'telegram_token'], ['value' => $data['bot_token']]);
            }
            Setting::updateOrCreate(['key' => 'telegram_enabled'], ['value' => $request->boolean('enabled') ? '1' : '0']);
        });
        $this->activity->record(
            'telegram.settings_updated',
            'Updated Telegram settings',
            'telegram_settings',
            null,
            ['enabled' => $request->boolean('enabled'), 'token_updated' => ! empty($data['bot_token'])],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', __('ui.saved'));
    }

    public function target(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'scope' => ['required', 'regex:/\A(major|subject):[1-9][0-9]*\z/'],
            'chat_id' => ['required', 'string', 'max:100', 'regex:/\A(?:-?[0-9]+|@[A-Za-z0-9_]+)\z/'],
        ]);
        [$scope, $id] = explode(':', $data['scope'], 2);

        $saved = DB::transaction(function () use ($scope, $id, $data): TelegramTarget {
            ($scope === 'major' ? Major::query() : Subject::query())->lockForUpdate()->findOrFail($id);

            return TelegramTarget::updateOrCreate(['scope_type' => $scope, 'scope_id' => $id], ['chat_id' => $data['chat_id']]);
        }, 3);
        $this->activity->record(
            'telegram.target_saved',
            "Saved Telegram target for {$scope} #{$id}",
            'telegram_target',
            $saved->id,
            ['scope_type' => $scope, 'scope_id' => (int) $id, 'chat_id' => $data['chat_id']],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', __('ui.saved'));
    }

    public function destroy(Request $request, TelegramTarget $target): RedirectResponse
    {
        $details = ['scope_type' => $target->scope_type, 'scope_id' => $target->scope_id, 'chat_id' => $target->chat_id];
        $targetId = $target->id;
        $target->delete();
        $this->activity->record(
            'telegram.target_deleted',
            "Removed Telegram target for {$details['scope_type']} #{$details['scope_id']}",
            'telegram_target',
            $targetId,
            $details,
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', __('ui.saved'));
    }

    public function test(Request $request, TelegramTarget $target): RedirectResponse
    {
        if (Setting::find('telegram_enabled')?->value !== '1' || ! Setting::whereKey('telegram_token')->exists()) {
            return back()->withErrors(['telegram' => __('ui.telegram_configure')]);
        }

        try {
            Cache::put('telegram:test:'.$target->id, 'telegram_test_queued', now()->addDay());
            SendTelegramAlert::dispatch($target->id);
        } catch (Throwable) {
            Cache::put('telegram:test:'.$target->id, 'telegram_test_failed', now()->addDay());

            return back()->withErrors(['telegram' => __('ui.telegram_test_failed')]);
        }

        $this->activity->record(
            'telegram.test_sent',
            "Queued Telegram test for {$target->scope_type} #{$target->scope_id}",
            'telegram_target',
            $target->id,
            ['scope_type' => $target->scope_type, 'scope_id' => $target->scope_id],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', __('ui.telegram_test_queued'));
    }
}
