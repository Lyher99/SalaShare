@props(['label', 'labelKm', 'options', 'name' => null])

<div {{ $attributes->class('select-dropdown') }}
     x-data="selectDropdown(@js($options))"
     x-modelable="value"
     x-id="['select-label', 'select-value', 'select-options', 'select-option']"
     @click.outside="close()">
    <span class="select-label" :id="$id('select-label')" x-text="km ? @js($labelKm) : @js($label)">{{ $label }}</span>

    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="value">
    @endif

    <button type="button" class="select-trigger" x-ref="trigger" role="combobox"
            :aria-labelledby="$id('select-label') + ' ' + $id('select-value')"
            :aria-expanded="open" :aria-controls="$id('select-options')"
            :aria-activedescendant="open ? $id('select-option', activeIndex) : null"
            @click="open ? close() : show()" @keydown="handleKey($event)">
        <span :id="$id('select-value')" x-text="optionLabel(selected, km)">{{ $options[0]['label'] }}</span>
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m6 9 6 6 6-6"/>
        </svg>
    </button>

    <ul class="select-options" :id="$id('select-options')" :aria-labelledby="$id('select-label')"
        role="listbox" x-ref="options" x-show="open" x-cloak>
        <template x-for="(option, index) in options" :key="option.value">
            <li class="select-option" role="option" :id="$id('select-option', index)"
                :aria-selected="value === option.value" :data-active="activeIndex === index"
                @pointermove="activeIndex = index" @mousedown.prevent @click="choose(index)">
                <span x-text="optionLabel(option, km)"></span>
                <svg x-show="value === option.value" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m5 12 4 4L19 6"/>
                </svg>
            </li>
        </template>
    </ul>
</div>
