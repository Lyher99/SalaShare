<div class="row-actions"
     x-data="{ open: false }"
     @click.outside="open = false"
     @keydown.escape.window="open = false">
    <button type="button"
            class="control row-actions-trigger"
            @click="open = !open"
            :aria-expanded="open"
            aria-haspopup="menu"
            aria-label="{{ __('ui.actions') }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <circle cx="5" cy="12" r="1.8"/>
            <circle cx="12" cy="12" r="1.8"/>
            <circle cx="19" cy="12" r="1.8"/>
        </svg>
    </button>

    <div class="row-actions-menu"
         role="menu"
         x-show="open"
         x-cloak
         @click="if ($event.target.closest('a, button')) open = false">
        {{ $slot }}
    </div>
</div>
