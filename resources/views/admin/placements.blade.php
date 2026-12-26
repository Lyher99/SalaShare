@extends('layouts.salashare')

@section('content')
    <div x-data="{ formOpen: @js($errors->hasAny(['major_id', 'subject_id', 'year', 'semester'])) }" class="grid gap-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-bold">{{ __('ui.placements') }}</h1>
            @if ($majors && $subjects)
                <button type="button" class="action-button" @click="formOpen = true">{{ __('ui.add') }}</button>
            @endif
        </div>

        <x-form-errors />

        @if ($majors && $subjects)
            @php
                $numberOptions = fn ($limit) => array_map(fn ($value) => ['value' => (string) $value, 'label' => (string) $value, 'labelKm' => (string) $value], range(1, $limit));
                $placementYears = array_map($numberOptions, $programLengths);
                $initialMajor = (string) old('major_id', $majors[0]['value']);
                if (!isset($placementYears[$initialMajor])) {
                    $initialMajor = $majors[0]['value'];
                }
            @endphp
            <x-modal name="formOpen" :title="__('ui.add').' · '.__('ui.placements')">
                <x-form-errors />
                <form method="POST" action="{{ route('admin.placements.store') }}" class="form-grid sm:grid-cols-2"
                      x-data="{ placementMajor: @js($initialMajor), placementYears: @js($placementYears), year: @js((string) old('year', 1)), semester: @js((string) old('semester', 1)) }">
                    @csrf
                    <x-select-dropdown name="major_id" x-model="placementMajor" label="Major" label-km="ជំនាញ" :options="$majors"/>
                    <x-select-dropdown name="subject_id" label="Subject" label-km="មុខវិជ្ជា" :options="$subjects"/>
                    <x-select-dropdown name="year" x-model="year" x-effect="replaceOptions(placementYears[placementMajor])" label="Year" label-km="ឆ្នាំទី" :options="$placementYears[$initialMajor]"/>
                    <x-select-dropdown name="semester" x-model="semester" label="Semester" label-km="ឆមាសទី" :options="$numberOptions(\App\Models\Major::SEMESTERS)"/>
                    <div class="flex flex-wrap gap-2 sm:col-span-2">
                        <button class="action-button">{{ __('ui.save') }}</button>
                        <button type="button" class="control px-4 text-sm font-semibold" @click="formOpen = false">{{ __('ui.cancel') }}</button>
                    </div>
                </form>
            </x-modal>
        @endif

        <x-data-table
            :action="route('admin.placements.index')"
            :paginator="$placements"
            :search="$filters['q'] ?? ''"
            :per-page="$perPage"
            :sort="$sort"
            :dir="$dir"
            :filter-state="[
                'majorFilter' => (string) ($filters['major_id'] ?? ''),
                'yearFilter' => (string) ($filters['year'] ?? ''),
                'semesterFilter' => (string) ($filters['semester'] ?? ''),
            ]"
        >
            <x-slot:filters>
                <x-select-dropdown name="major_id" x-model="majorFilter" label="Major" label-km="ជំនាញ" :options="$majorFilterOptions"/>
                <x-select-dropdown name="year" x-model="yearFilter" label="Year" label-km="ឆ្នាំទី" :options="$yearFilterOptions"/>
                <x-select-dropdown name="semester" x-model="semesterFilter" label="Semester" label-km="ឆមាសទី" :options="$semesterFilterOptions"/>
            </x-slot:filters>

            <x-slot:headers>
                <th class="datatable-col-no">{{ __('ui.row_no') }}</th>
                <x-sort-th column="code" :label="__('ui.code')" :sort="$sort" :dir="$dir"/>
                <th>{{ __('ui.scope_subject') }}</th>
                <x-sort-th column="major" :label="__('ui.scope_major')" :sort="$sort" :dir="$dir"/>
                <x-sort-th column="year" :label="__('ui.year')" :sort="$sort" :dir="$dir"/>
                <x-sort-th column="semester" :label="__('ui.semester')" :sort="$sort" :dir="$dir"/>
                <th class="text-right">{{ __('ui.actions') }}</th>
            </x-slot:headers>

            @foreach ($placements as $placement)
                <tr>
                    <td class="datatable-col-no whitespace-nowrap">{{ $placements->firstItem() + $loop->index }}</td>
                    <td class="whitespace-nowrap font-semibold">{{ $placement->code }}</td>
                    <td>{{ app()->isLocale('km') ? $placement->subject_km : $placement->subject_en }}</td>
                    <td>{{ app()->isLocale('km') ? $placement->major_km : $placement->major_en }}</td>
                    <td class="whitespace-nowrap">{{ __('ui.year') }} {{ $placement->year }}</td>
                    <td class="whitespace-nowrap">{{ __('ui.semester') }} {{ $placement->semester }}</td>
                    <td class="whitespace-nowrap text-right">
                        <x-row-actions>
                            <form action="{{ route('admin.placements.destroy', $placement->id) }}" method="POST" @submit.prevent="$dispatch('confirm-action', { form: $el, message: @js($placement->code.' · '.(app()->isLocale('km') ? $placement->major_km : $placement->major_en)) })">
                                @csrf @method('DELETE')
                                <button type="submit" role="menuitem" class="row-actions-item is-danger">{{ __('ui.remove') }}</button>
                            </form>
                        </x-row-actions>
                    </td>
                </tr>
            @endforeach
        </x-data-table>
    </div>
@endsection
