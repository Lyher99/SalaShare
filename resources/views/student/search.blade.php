@extends('layouts.salashare')

@section('title', __('ui.search_title'))

@section('content')
    <h1 class="text-3xl font-bold tracking-tight">{{ __('ui.search_title') }}</h1>

    <section id="subjects" class="scroll-mt-6">
        <h2 class="mb-4 text-2xl font-bold tracking-tight">{{ __('ui.subjects') }}</h2>
        <div class="grid gap-3 sm:grid-cols-2 min-[1280px]:grid-cols-3">
            @forelse ($subjects as $subject)
                <a class="panel p-5 hover:underline" href="{{ route('subjects.show', $subject) }}">
                    <p class="accent text-xs font-bold tracking-wider">{{ $subject->code }}</p>
                    <h3 class="mt-2 text-lg font-semibold">{{ app()->isLocale('km') ? $subject->name_km : $subject->name_en }}</h3>
                    @foreach ($subject->majors as $major)
                        <p class="muted mt-2 text-sm leading-relaxed">
                            {{ app()->isLocale('km') ? $major->faculty->name_km.' · '.$major->name_km : $major->faculty->name_en.' · '.$major->name_en }}
                            · {{ __('ui.year') }} {{ $major->pivot->year }} · {{ __('ui.semester') }} {{ $major->pivot->semester }}
                        </p>
                    @endforeach
                </a>
            @empty
                <p class="muted">{{ __('ui.empty') }}</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $subjects->fragment('subjects')->links('components.pagination') }}</div>
    </section>

    <section id="materials" class="scroll-mt-6">
        <h2 class="mb-4 text-2xl font-bold tracking-tight">{{ __('ui.materials') }}</h2>
        <x-material-list :$materials />
    </section>
@endsection

@section('discovery')
    <x-library-search destination="home" :$filters :$teacherOptions />
@endsection
