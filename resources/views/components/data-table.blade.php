@props([
    'action',
    'paginator',
    'search' => '',
    'searchPlaceholder' => null,
    'perPage' => 25,
    'sort' => '',
    'dir' => 'desc',
    'filterState' => [],
    'filterLabels' => [],
    'resetUrl' => null,
])

@php
    $perPageOptions = [
        ['value' => '10', 'label' => '10 / page', 'labelKm' => '10 / ទំព័រ'],
        ['value' => '25', 'label' => '25 / page', 'labelKm' => '25 / ទំព័រ'],
        ['value' => '50', 'label' => '50 / page', 'labelKm' => '50 / ទំព័រ'],
        ['value' => '100', 'label' => '100 / page', 'labelKm' => '100 / ទំព័រ'],
    ];
    $alpineData = array_merge(['perPage' => (string) $perPage], $filterState);
    $resetHref = $resetUrl ?? $action;
    $fromItem = $paginator->firstItem();
    $toItem = $paginator->lastItem();
    $totalItems = $paginator->total();

    $ignoredKeys = ['sort', 'dir', 'page', 'per_page', 'edit'];
    $activeChips = [];
    foreach (request()->query() as $key => $value) {
        if (in_array($key, $ignoredKeys, true) || is_array($value) || trim((string) $value) === '') {
            continue;
        }
        $label = $filterLabels[$key] ?? match ($key) {
            'q' => __('ui.search'),
            'from' => __('ui.date_from'),
            'to' => __('ui.date_to'),
            'group' => __('ui.action_group'),
            'user' => __('ui.actor'),
            'faculty_id', 'faculty_filter' => __('ui.scope_faculty'),
            'major_id' => __('ui.scope_major'),
            'subject_filter' => __('ui.scope_subject'),
            'year' => __('ui.year'),
            'program_years' => __('ui.program_years'),
            'semester' => __('ui.semester'),
            'role_filter' => __('ui.role'),
            'status_filter' => __('ui.status'),
            'teacher_id' => __('ui.teacher'),
            'scope_type' => __('ui.scope'),
            'type_filter' => __('ui.file_type'),
            default => str_replace('_', ' ', ucfirst($key)),
        };
        $displayValue = (string) $value;
        if ($key === 'status_filter') {
            $displayValue = match ($displayValue) {
                '1' => __('ui.status_active'),
                '0' => __('ui.status_disabled'),
                default => __('ui.'.$displayValue),
            };
        } elseif ($key === 'role_filter') {
            $displayValue = __('ui.role_'.$displayValue);
        } elseif ($key === 'scope_type') {
            $displayValue = __('ui.scope_'.$displayValue);
        } elseif ($key === 'type_filter') {
            $displayValue = strtoupper($displayValue);
        } elseif ($key === 'group') {
            $displayValue = __('ui.activity_group_'.$displayValue);
        }
        $activeChips[] = [
            'label' => $label,
            'value' => $displayValue,
            'removeUrl' => request()->fullUrlWithQuery([$key => null, 'page' => null]),
        ];
    }
@endphp

<div class="panel datatable-shell">
    <form method="GET"
          action="{{ $action }}"
          class="datatable-toolbar"
          x-data="{{ json_encode($alpineData, JSON_UNESCAPED_UNICODE) }}"
          @select-changed="$el.submit()"
          @change="if ($event.target.matches('input[type=date]')) $el.submit()">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">

        <div class="datatable-filters">
            <label class="datatable-search">
                <span class="select-label">{{ __('ui.search') }}</span>
                <input type="search"
                       name="q"
                       value="{{ $search }}"
                       maxlength="120"
                       placeholder="{{ $searchPlaceholder ?? __('ui.search') }}"
                       @input.debounce.400ms="$el.form.submit()">
            </label>

            {{ $filters ?? '' }}

            <x-select-dropdown
                name="per_page"
                :label="__('ui.rows_per_page', [], 'en')"
                :label-km="__('ui.rows_per_page', [], 'km')"
                :options="$perPageOptions"
                x-model="perPage"
            />
        </div>

        @if ($activeChips)
            <div class="filter-chips" aria-label="{{ __('ui.filters') }}">
                @foreach ($activeChips as $chip)
                    <a href="{{ $chip['removeUrl'] }}"
                       class="filter-chip"
                       aria-label="{{ __('ui.remove') }} {{ $chip['label'] }}: {{ $chip['value'] }}">
                        <span class="muted">{{ $chip['label'] }}:</span>
                        <span class="font-semibold">{{ $chip['value'] }}</span>
                        <span class="filter-chip-close" aria-hidden="true">&times;</span>
                    </a>
                @endforeach
                @if (count($activeChips) > 1)
                    <a href="{{ $resetHref }}" class="filter-chip-reset">{{ __('ui.reset') }}</a>
                @endif
            </div>
        @endif
    </form>

    @if ($paginator->isEmpty())
        <p class="muted p-6">{{ __('ui.empty') }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="data-table w-full text-left text-sm">
                <thead>
                    <tr>{{ $headers ?? '' }}</tr>
                </thead>
                <tbody>
                    {{ $slot }}
                </tbody>
            </table>
        </div>

        <div class="datatable-footer">
            <p class="muted text-xs">
                {{ __('ui.showing_entries', ['from' => $fromItem, 'to' => $toItem, 'total' => $totalItems]) }}
            </p>
            <div>{{ $paginator->links('components.pagination') }}</div>
        </div>
    @endif
</div>
