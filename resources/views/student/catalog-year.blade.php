@extends('layouts.salashare')

@section('title', $title)

@section('content')
    <x-breadcrumbs :$trail />
    <header class="hero">
        <p class="accent mb-2 text-sm font-semibold">{{ app()->isLocale('km') ? $major->name_km : $major->name_en }}</p>
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $title }}</h1>
    </header>

    @foreach ($semesters as $semester => $subjects)
        <section id="semester-{{ $semester }}" class="scroll-mt-6" aria-labelledby="semester-{{ $semester }}-title">
            <h2 id="semester-{{ $semester }}-title" class="mb-3 text-xl font-semibold">{{ __('ui.semester') }} {{ $semester }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($subjects as $subject)
                    <x-catalog-card
                        :title="app()->isLocale('km') ? $subject->name_km : $subject->name_en"
                        :href="route('browse.subject', [$faculty, $major, $year, $semester, $subject])"
                        :code="$subject->code"
                    />
                @empty
                    <p class="panel muted col-span-full p-5">{{ __('ui.no_semester_subjects') }}</p>
                @endforelse
            </div>
        </section>
    @endforeach

    <div x-data="browsePreference(@js($bookmark), @js($bookmarkLabel))" class="flex flex-wrap gap-3">
        <button type="button" class="control" :aria-pressed="saved === path" @click="toggle()"
                x-text="saved === path ? @js(__('ui.forget_browse')) : @js(__('ui.remember'))">{{ __('ui.remember') }}</button>
    </div>
@endsection
