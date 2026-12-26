@extends('layouts.salashare')

@section('title', __('ui.browse'))

@section('content')
    <header class="hero">
        <p class="accent mb-2 text-sm font-semibold">{{ __('ui.browse_faculties') }}</p>
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ __('ui.browse') }}</h1>
    </header>

    <div x-data="browsePreference()" x-show="saved" x-cloak class="flex flex-wrap items-center gap-3">
        <a class="action-button" :href="saved">{{ __('ui.continue_browsing') }} <span class="ml-2" x-text="label"></span></a>
        <button type="button" class="control" @click="clear()">{{ __('ui.reset') }}</button>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($faculties as $faculty)
            <x-catalog-card :title="app()->isLocale('km') ? $faculty->name_km : $faculty->name_en" :href="route('browse.faculty', $faculty)">
                <x-slot:icon><x-faculty-icon :faculty="$faculty->name_en" /></x-slot:icon>
            </x-catalog-card>
        @empty
            <p class="muted">{{ __('ui.empty') }}</p>
        @endforelse
    </div>
@endsection
