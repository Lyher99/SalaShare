@extends('layouts.salashare')

@section('title', $title)

@section('content')
    <x-breadcrumbs :$trail />
    <header class="hero">
        <p class="accent mb-2 text-sm font-semibold">{{ $prompt }}</p>
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $title }}</h1>
    </header>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($choices as $choice)
            <x-catalog-card :title="$choice[0]" :href="$choice[1]" :code="$choice[2] ?? null" />
        @empty
            <p class="panel muted col-span-full p-5">{{ __('ui.empty') }}</p>
        @endforelse
    </div>
@endsection
