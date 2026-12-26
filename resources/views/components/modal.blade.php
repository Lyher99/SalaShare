@props([
    'name',
    'title',
    'open' => false,
    'maxWidth' => 'max-w-2xl',
    'closeUrl' => null,
])

<div x-show="{{ $name }}"
     x-cloak
     x-effect="if ({{ $name }}) { $nextTick(() => $refs.dialog?.focus()); document.documentElement.classList.add('modal-open'); } else { document.documentElement.classList.remove('modal-open'); }"
     @keydown.escape.window="if ({{ $name }}) { @if ($closeUrl) window.location.href = @js($closeUrl); @else {{ $name }} = false; @endif }"
     class="modal-backdrop"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modal-title-{{ $name }}">
    <div class="modal-overlay"
         aria-hidden="true"
         @click="@if ($closeUrl) window.location.href = @js($closeUrl); @else {{ $name }} = false; @endif"></div>

    <div class="modal-panel panel {{ $maxWidth }}"
         tabindex="-1"
         x-ref="dialog">
        <div class="modal-header">
            <h2 id="modal-title-{{ $name }}" class="text-xl font-bold tracking-tight">{{ $title }}</h2>
            @if ($closeUrl)
                <a href="{{ $closeUrl }}" class="control modal-close" aria-label="{{ __('ui.close') }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </a>
            @else
                <button type="button" class="control modal-close" @click="{{ $name }} = false" aria-label="{{ __('ui.close') }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </button>
            @endif
        </div>

        <div class="modal-body">
            {{ $slot }}
        </div>
    </div>
</div>
