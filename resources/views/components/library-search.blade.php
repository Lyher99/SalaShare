@props(['destination', 'filters', 'teacherOptions'])

    <aside class="discovery panel p-5" aria-labelledby="discovery-title">
        <h2 id="discovery-title" class="mb-4 text-xl font-bold tracking-tight">{{ __('ui.search_title') }}</h2>
        @php
            $typeOptions = [['value' => '', 'label' => __('ui.all_types'), 'labelKm' => __('ui.all_types')]];
            foreach (array_keys(\App\Models\Material::MIME_TYPES) as $type) {
                $typeOptions[] = ['value' => $type, 'label' => strtoupper($type), 'labelKm' => strtoupper($type)];
            }
        @endphp
        <form method="GET" action="{{ route($destination) }}" class="form-grid"
              x-data="{ teacher: @js((string) ($filters['teacher'] ?? '')), type: @js($filters['type'] ?? '') }">
            <label>{{ __('ui.search') }}<input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120"></label>
            <details @if (!empty($filters['teacher']) || !empty($filters['type'])) open @endif>
                <summary class="cursor-pointer text-sm font-medium">{{ __('ui.more_filters') }}</summary>
                <div class="mt-3 grid gap-3">
                    <x-select-dropdown name="teacher" x-model="teacher" label="Teacher" label-km="គ្រូ" :options="$teacherOptions"/>
                    <x-select-dropdown name="type" x-model="type" label="File type" label-km="ប្រភេទឯកសារ" :options="$typeOptions"/>
                </div>
            </details>
            <div class="flex flex-wrap items-center gap-3">
                <button class="action-button">{{ __('ui.search_button') }}</button>
                <a href="{{ route($destination) }}" class="accent underline">{{ __('ui.reset') }}</a>
            </div>
        </form>
    </aside>
