@props(['material'])

<article class="flex flex-col gap-3 py-4 sm:flex-row sm:items-start">
    <div class="flex min-w-0 flex-1 items-start gap-3">
        <span class="file-type">{{ strtoupper($material->type) }}</span>
        <div class="min-w-0 flex-1">
            <h3 class="break-words font-semibold">{{ $material->title }}</h3>
            @if ($material->description)
                <p class="mt-1 whitespace-pre-line break-words text-sm leading-relaxed">{{ $material->description }}</p>
            @endif
            <p class="muted mt-1.5 text-xs">
                {{ $material->uploader->name }}
                @if ($material->week) · {{ __('ui.week') }} {{ $material->week }} @endif
                @if ($material->type !== 'text') · {{ number_format($material->size / 1048576, 2) }} MiB @endif
                · {{ $material->created_at?->format('Y-m-d') }}
            </p>
        </div>
    </div>
    @if ($material->type !== 'text' && $material->path)
        <div class="flex w-full gap-2 sm:w-auto sm:flex-none sm:self-center">
            @if (in_array($material->type, ['pdf', 'mp4', 'jpg', 'png'], true))
                <a class="control inline-grid flex-1 place-items-center px-3 text-sm font-semibold sm:flex-none" href="{{ route('materials.watch', $material) }}">{{ __('ui.preview') }}</a>
            @endif
            @if ($material->type !== 'mp4' || config('salashare.video_downloads'))
                <a class="action-button flex-1 px-4 text-sm sm:flex-none" href="{{ route('materials.download', $material) }}">{{ __('ui.download') }}</a>
            @endif
        </div>
    @endif
</article>
