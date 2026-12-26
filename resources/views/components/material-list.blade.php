@props(['materials'])

        <div class="panel divide-y divide-current/10 px-4 sm:px-6">
            @forelse ($materials as $material)
                <x-material-row :$material />
            @empty
                <p class="muted py-4">{{ __('ui.empty') }}</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $materials->fragment('materials')->links('components.pagination') }}</div>
