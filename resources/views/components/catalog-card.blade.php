@props(['title', 'href', 'code' => null])

<a class="panel catalog-card flex min-h-24 items-center justify-between gap-4 p-5" href="{{ $href }}">
    <div class="flex min-w-0 items-center gap-4">
        {{ $icon ?? '' }}
        <div class="min-w-0">
            @if ($code)
                <p class="accent mb-1 text-xs font-bold tracking-wider">{{ $code }}</p>
            @endif
            <span class="break-words text-lg font-semibold">{{ $title }}</span>
        </div>
    </div>
    <span class="accent" aria-hidden="true">→</span>
</a>
