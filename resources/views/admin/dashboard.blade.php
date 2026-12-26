@extends('layouts.salashare')

@section('content')
    <h1 class="text-3xl font-bold">{{ __('ui.admin') }}</h1>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach (['faculties', 'majors', 'subjects'] as $catalog)
            <a class="panel p-5 font-semibold hover:underline" href="{{ route('admin.catalog.index', $catalog) }}">{{ __('ui.'.$catalog) }}</a>
        @endforeach
        <a class="panel p-5 font-semibold hover:underline" href="{{ route('admin.placements.index') }}">{{ __('ui.placements') }}</a>
        <a class="panel p-5 font-semibold hover:underline" href="{{ route('admin.users.index') }}">{{ __('ui.staff_accounts') }}</a>
        <a class="panel p-5 font-semibold hover:underline" href="{{ route('admin.assignments.index') }}">{{ __('ui.assignments') }}</a>
        <a class="panel p-5 font-semibold hover:underline" href="{{ route('staff.materials.index') }}">{{ __('ui.materials') }}</a>
        <a class="panel p-5 font-semibold hover:underline" href="{{ route('admin.telegram.index') }}">{{ __('ui.telegram') }}</a>
        <a class="panel p-5 font-semibold hover:underline" href="{{ route('admin.activity.index') }}">{{ __('ui.activity_log') }}</a>
    </div>
    <section class="panel p-5">
        <h2 class="mb-3 text-xl font-semibold">{{ __('ui.storage') }}</h2>
        <p>{{ __('ui.stored_materials') }} · {{ number_format($materialBytes / 1048576, 1) }} MiB</p>
        @if ($availableBytes !== false)
            <p>{{ __('ui.available_storage') }} · {{ number_format($availableBytes / 1048576, 1) }} MiB</p>
        @endif
    </section>
    <section class="panel p-5">
        <h2 class="mb-3 text-xl font-semibold">{{ __('ui.download_report') }}</h2>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <h3 class="mb-2 font-semibold">{{ __('ui.by_day') }}</h3>
                @forelse ($downloads as $day)
                    <p>{{ $day->day }} · {{ $day->total }}</p>
                @empty
                    <p class="muted">{{ __('ui.empty') }}</p>
                @endforelse
            </div>
            <div>
                <h3 class="mb-2 font-semibold">{{ __('ui.by_material') }}</h3>
                @forelse ($popular as $material)
                    <p>{{ $material->title }} · {{ $material->recent_downloads }}</p>
                @empty
                    <p class="muted">{{ __('ui.empty') }}</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection
