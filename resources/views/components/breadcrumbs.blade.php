@props(['trail'])

<nav aria-label="{{ __('ui.breadcrumbs') }}">
    <ol class="muted flex flex-wrap items-center gap-2 text-sm">
        @foreach ($trail as [$label, $url])
            <li class="flex items-center gap-2">
                @unless ($loop->first)
                    <span aria-hidden="true">/</span>
                @endunless
                @if ($loop->last)
                    <span class="font-semibold" aria-current="page">{{ $label }}</span>
                @else
                    <a class="accent hover:underline" href="{{ $url }}">{{ $label }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
