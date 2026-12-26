@extends('layouts.salashare')

@section('title', __('ui.activity_log'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="grid gap-1">
            <h1 class="text-3xl font-bold tracking-tight">{{ __('ui.activity_log') }}</h1>
            <p class="muted text-sm">{{ __('ui.activity_log_intro') }}</p>
        </div>
        <a href="{{ route('staff') }}" class="control px-4 text-sm font-semibold">{{ __('ui.admin') }}</a>
    </div>

    <x-data-table
        :action="route('admin.activity.index')"
        :paginator="$logs"
        :search="$filters['q'] ?? ''"
        :search-placeholder="__('ui.activity_search_placeholder')"
        :per-page="$perPage"
        :sort="$sort"
        :dir="$dir"
        :filter-state="[
            'group' => (string) ($filters['group'] ?? ''),
            'user' => (string) ($filters['user'] ?? ''),
        ]"
    >
        <x-slot:filters>
            <x-select-dropdown name="group" :label="__('ui.action_group', [], 'en')" :label-km="__('ui.action_group', [], 'km')" :options="$groupOptions" x-model="group"/>
            <x-select-dropdown name="user" :label="__('ui.actor', [], 'en')" :label-km="__('ui.actor', [], 'km')" :options="$userOptions" x-model="user"/>
            <label class="datatable-search">
                <span class="select-label">{{ __('ui.date_from') }}</span>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}">
            </label>
            <label class="datatable-search">
                <span class="select-label">{{ __('ui.date_to') }}</span>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}">
            </label>
        </x-slot:filters>

        <x-slot:headers>
            <th class="datatable-col-no">{{ __('ui.row_no') }}</th>
            <x-sort-th column="created_at" :label="__('ui.time')" :sort="$sort" :dir="$dir"/>
            <x-sort-th column="actor_name" :label="__('ui.actor')" :sort="$sort" :dir="$dir"/>
            <x-sort-th column="action" :label="__('ui.action')" :sort="$sort" :dir="$dir"/>
            <th>{{ __('ui.details') }}</th>
            <x-sort-th column="ip_address" :label="__('ui.ip_address')" :sort="$sort" :dir="$dir"/>
        </x-slot:headers>

        @foreach ($logs as $log)
            <tr>
                <td class="datatable-col-no whitespace-nowrap align-top">{{ $logs->firstItem() + $loop->index }}</td>
                <td class="whitespace-nowrap align-top">
                    <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('Y-m-d H:i:s') }}</time>
                </td>
                <td class="align-top">
                    <div class="font-semibold">{{ $log->actor_name ?? $log->user?->name ?? __('ui.system_actor') }}</div>
                    @if ($log->actor_role)
                        <div class="muted text-xs">{{ __('ui.role_'.$log->actor_role) }}</div>
                    @endif
                </td>
                <td class="whitespace-nowrap align-top">
                    <span class="activity-chip">{{ $log->action }}</span>
                </td>
                <td class="align-top">
                    <div>{{ $log->summary }}</div>
                    @if ($log->metadata)
                        <details class="mt-1">
                            <summary class="muted cursor-pointer text-xs font-semibold">{{ __('ui.metadata') }}</summary>
                            <pre class="activity-meta mt-2 overflow-x-auto rounded-lg p-2 text-xs">{{ json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </details>
                    @endif
                </td>
                <td class="muted whitespace-nowrap align-top text-xs" data-label="{{ __('ui.ip_address') }}">{{ $log->ip_address ?? '—' }}</td>
            </tr>
        @endforeach
    </x-data-table>
@endsection
