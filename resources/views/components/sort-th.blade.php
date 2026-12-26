@props([
    'column',
    'label',
    'sort' => '',
    'dir' => 'asc',
])

@php
    $active = $sort === $column;
    $nextDir = $active && $dir === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $nextDir, 'page' => 1]);
@endphp

<th @if ($active) aria-sort="{{ $dir === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ $url }}" class="sort-link @if ($active) is-sorted @endif">
        <span>{{ $label }}</span>
        <span class="sort-indicator" aria-hidden="true">
            @if ($active)
                {{ $dir === 'asc' ? '▲' : '▼' }}
            @else
                ⇅
            @endif
        </span>
    </a>
</th>
