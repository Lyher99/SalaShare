@extends('layouts.salashare')

@section('title', $material->title)

@section('content')
    @php
        $prev = url()->previous();
        $appPrefix = rtrim(url('/'), '/').'/';
        $backHref = (str_starts_with($prev, $appPrefix) && $prev !== url()->current())
            ? $prev
            : route('subjects.show', $material->subject);
    @endphp
    <div class="viewer-shell {{ $material->type === 'pdf' ? 'is-pdf' : '' }}">
        <div class="viewer-topbar">
            <a href="{{ $backHref }}" class="control viewer-back">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5m6 6-6-6 6-6"/>
                </svg>
                <span>{{ $material->subject->code }} · {{ app()->isLocale('km') ? $material->subject->name_km : $material->subject->name_en }}</span>
            </a>
            <span class="activity-chip">{{ strtoupper($material->type) }}</span>
        </div>

        <section class="panel viewer-media">
            @if ($material->type === 'mp4')
                <video class="viewer-video" controls preload="metadata" src="{{ route('materials.preview', $material) }}">
                    {{ __('ui.preview_unavailable') }}
                </video>
            @elseif ($material->type === 'pdf')
                <object class="viewer-pdf" type="application/pdf" aria-label="{{ $material->title }}" data="{{ route('materials.preview', $material) }}">
                    <p class="muted p-6 text-center text-sm">{{ __('ui.preview_unavailable') }}</p>
                </object>
            @else
                <img class="viewer-image" src="{{ route('materials.preview', $material) }}" alt="{{ $material->title }}">
            @endif
        </section>

        <section class="panel viewer-info">
            <div class="viewer-info-head">
                <div class="grid min-w-0 gap-1">
                    <h1 class="break-words text-xl font-bold tracking-tight sm:text-2xl">{{ $material->title }}</h1>
                    <p class="muted text-xs">
                        {{ $material->uploader?->name }}
                        @if ($material->week) · {{ __('ui.week') }} {{ $material->week }} @endif
                        · {{ number_format($material->size / 1048576, 2) }} MiB
                        · {{ $material->created_at?->format('Y-m-d') }}
                    </p>
                </div>

                @if ($material->type !== 'mp4' || config('salashare.video_downloads'))
                    <a class="action-button shrink-0 gap-2 px-4 text-sm" href="{{ route('materials.download', $material) }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3v12m0 0-4-4m4 4 4-4M4 19h16"/>
                        </svg>
                        <span>{{ __('ui.download') }}</span>
                    </a>
                @endif
            </div>

            @if ($material->description)
                <p class="viewer-description">{{ $material->description }}</p>
            @endif
        </section>
    </div>
@endsection
