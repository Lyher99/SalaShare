@extends('layouts.salashare')

@section('title', app()->isLocale('km') ? $subject->name_km : $subject->name_en)

@section('content')
    @isset($trail)
        <x-breadcrumbs :$trail />
    @else
        @php
            $firstMajor = $subject->majors->first();
            $backUrl = $firstMajor
                ? route('browse.year', [$firstMajor->faculty, $firstMajor, $firstMajor->pivot->year]).'#semester-'.$firstMajor->pivot->semester
                : route('browse.index');
            $backLabel = $firstMajor
                ? (app()->isLocale('km') ? $firstMajor->name_km : $firstMajor->name_en).' · '.__('ui.year').' '.$firstMajor->pivot->year
                : __('ui.browse');
        @endphp
        <div>
            <a href="{{ $backUrl }}" class="control viewer-back">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5m6 6-6-6 6-6"/>
                </svg>
                <span>{{ $backLabel }}</span>
            </a>
        </div>
    @endisset

    <section class="hero relative isolate overflow-hidden">
        <div class="hero-art" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="relative z-10 grid gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="login-badge">{{ $subject->code }}</span>
                <span class="activity-chip">{{ trans_choice('ui.material_count', $totalMaterials, ['count' => $totalMaterials]) }}</span>
                <span class="activity-chip">{{ trans_choice('ui.teacher_count', $teachers->count(), ['count' => $teachers->count()]) }}</span>
            </div>
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ app()->isLocale('km') ? $subject->name_km : $subject->name_en }}</h1>
            <p class="muted text-sm">{{ app()->isLocale('km') ? $subject->name_en : $subject->name_km }}</p>

            @if ($subject->majors->isNotEmpty())
                <div class="assignment-chips mt-1">
                    @foreach ($subject->majors as $m)
                        <a href="{{ route('browse.year', [$m->faculty, $m, $m->pivot->year]) }}#semester-{{ $m->pivot->semester }}" class="assignment-chip no-underline hover:border-[var(--accent)]">
                            <span class="assignment-chip-scope">Y{{ $m->pivot->year }}·S{{ $m->pivot->semester }}</span>
                            <span class="assignment-chip-name">{{ app()->isLocale('km') ? $m->name_km : $m->name_en }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <form action="{{ $subjectUrl ?? route('subjects.show', $subject) }}"
          method="GET"
          class="panel datatable-toolbar rounded-2xl border border-[var(--border)]"
          x-data="{ teacher: @js($selected), type: @js($selectedType) }"
          @select-changed="$el.submit()">
        @if ($teachers->isNotEmpty() && $teachers->count() <= 8)
            <div class="flex flex-wrap items-center gap-2">
                <span class="select-label mr-1 font-semibold">{{ __('ui.teacher') }}:</span>
                <a href="{{ request()->fullUrlWithQuery(['teacher' => null, 'page' => null]) }}"
                   class="filter-chip @if ($selected === '') is-active-pill @endif">{{ __('ui.all_teachers') }}</a>
                @foreach ($teachers as $t)
                    <a href="{{ request()->fullUrlWithQuery(['teacher' => $t->id, 'page' => null]) }}"
                       class="filter-chip @if ($selected === (string) $t->id) is-active-pill @endif">{{ $t->name }}</a>
                @endforeach
            </div>
        @endif

        <div class="datatable-filters">
            <label class="datatable-search">
                <span class="select-label">{{ __('ui.search') }}</span>
                <input type="search"
                       name="q"
                       value="{{ $search }}"
                       maxlength="120"
                       placeholder="{{ __('ui.search') }}"
                       @input.debounce.400ms="$el.form.submit()">
            </label>

            <x-select-dropdown name="teacher" x-model="teacher" label="Teacher" label-km="គ្រូ" :options="$teacherOptions"/>

            <x-select-dropdown name="type" x-model="type" label="File type" label-km="ប្រភេទឯកសារ" :options="$typeOptions"/>
        </div>

        @if ($search !== '' || $selected !== '' || $selectedType !== '')
            <div class="filter-chips" aria-label="{{ __('ui.filters') }}">
                @if ($search !== '')
                    <a href="{{ request()->fullUrlWithQuery(['q' => null, 'page' => null]) }}" class="filter-chip">
                        <span class="muted">{{ __('ui.search') }}:</span>
                        <span class="font-semibold">{{ $search }}</span>
                        <span class="filter-chip-close" aria-hidden="true">&times;</span>
                    </a>
                @endif
                @if ($selectedType !== '')
                    <a href="{{ request()->fullUrlWithQuery(['type' => null, 'page' => null]) }}" class="filter-chip">
                        <span class="muted">{{ __('ui.file_type') }}:</span>
                        <span class="font-semibold">{{ strtoupper($selectedType) }}</span>
                        <span class="filter-chip-close" aria-hidden="true">&times;</span>
                    </a>
                @endif
                @if ($selected !== '')
                    <a href="{{ request()->fullUrlWithQuery(['teacher' => null, 'page' => null]) }}" class="filter-chip">
                        <span class="muted">{{ __('ui.teacher') }}:</span>
                        <span class="font-semibold">{{ $teachers->firstWhere('id', (int) $selected)?->name ?? $selected }}</span>
                        <span class="filter-chip-close" aria-hidden="true">&times;</span>
                    </a>
                @endif
                <a href="{{ $subjectUrl ?? route('subjects.show', $subject) }}" class="filter-chip-reset">{{ __('ui.reset') }}</a>
            </div>
        @endif
    </form>

    @forelse ($materials->getCollection()->groupBy(fn ($item) => $item->week ?? 'general') as $week => $files)
        <section class="grid gap-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-xl font-bold">{{ $week === 'general' ? __('ui.general_posts') : __('ui.week').' '.$week }}</h2>
                <span class="activity-chip">{{ trans_choice('ui.material_count', $files->count(), ['count' => $files->count()]) }}</span>
            </div>
            <div class="panel divide-y divide-[var(--border)] px-4 sm:px-5">
                @foreach ($files as $material)
                    <x-material-row :$material />
                @endforeach
            </div>
        </section>
    @empty
        <section class="panel grid place-items-center gap-2 p-10 text-center">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" class="muted" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6"/>
            </svg>
            <p class="font-semibold">{{ __('ui.empty') }}</p>
            <p class="muted text-sm">{{ __('ui.intro') }}</p>
        </section>
    @endforelse

    @if ($materials->hasPages())
        <div class="flex justify-center">{{ $materials->links('components.pagination') }}</div>
    @endif
@endsection
