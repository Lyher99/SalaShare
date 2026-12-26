@extends('layouts.salashare')

@section('title', __('ui.overview'))

@section('content')
    <section class="hero relative isolate overflow-hidden">
        <div class="hero-art" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="relative max-w-2xl">
            <p class="accent mb-4 text-sm font-semibold tracking-wide">{{ __('ui.library') }}</p>
            <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">{{ __('ui.hero') }}</h1>
            <p class="muted mt-4 max-w-lg text-base leading-relaxed">{{ __('ui.intro') }}</p>
        </div>
    </section>

    <div class="grid gap-3 sm:grid-cols-2">
        <x-catalog-card :title="__('ui.browse')" :href="route('browse.index')" />
        <x-catalog-card :title="__('ui.latest')" :href="route('uploads.index')" />
    </div>
@endsection

@section('discovery')
    <aside class="discovery panel p-5" aria-labelledby="discovery-title">
        <h2 id="discovery-title" class="mb-4 text-xl font-bold tracking-tight">{{ __('ui.search_title') }}</h2>
        <form action="{{ route('home') }}" method="GET" class="form-grid">
            <label>{{ __('ui.search') }}<input type="search" name="q" maxlength="120" required></label>
            <button class="action-button justify-self-start">{{ __('ui.search_button') }}</button>
        </form>
    </aside>
@endsection
