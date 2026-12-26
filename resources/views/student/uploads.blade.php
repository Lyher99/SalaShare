@extends('layouts.salashare')

@section('title', __('ui.latest'))

@section('content')
    <header class="hero">
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ __('ui.latest') }}</h1>
    </header>
    <x-material-list :$materials />
@endsection

@section('discovery')
    <x-library-search destination="uploads.index" :$filters :$teacherOptions />
@endsection
