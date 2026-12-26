@extends('layouts.salashare')

@section('content')
    <div x-data="{ formOpen: @js((bool) $editing || $errors->hasAny(['name_en', 'name_km', 'code', 'faculty_id', 'program_years', 'major_id', 'year', 'semester'])) }" class="grid gap-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-bold">{{ __('ui.'.$catalog) }}</h1>
            @if ($catalog !== 'majors' || $facultyOptions)
                <button type="button" class="action-button" @click="formOpen = true">{{ __('ui.add') }}</button>
            @endif
        </div>

        <x-form-errors />

        @if ($catalog !== 'majors' || $facultyOptions)
            <x-modal name="formOpen"
                     :title="($editing ? __('ui.edit') : __('ui.add')).' · '.__('ui.'.$catalog)"
                     :close-url="$editing ? route('admin.catalog.index', $catalog) : null"
                     max-width="max-w-2xl">
                <x-form-errors />
                <form method="POST" action="{{ route('admin.catalog.save', [$catalog, $editing?->id]) }}" class="form-grid sm:grid-cols-2"
                      x-data="{
                          selectedFaculty: @js((string) old('faculty_id', $editing?->faculty_id ?? ($facultyOptions[0]['value'] ?? ''))),
                          subjectFaculty: @js((string) old('faculty_id', '')),
                          subjectMajor: @js((string) old('major_id', '')),
                          subjectYear: @js((string) old('year', '1')),
                          subjectSemester: @js((string) old('semester', '1')),
                          allMajors: @js($majorOptions),
                          get filteredMajors() {
                              if (!this.subjectFaculty) return this.allMajors;
                              return this.allMajors.filter(m => m.faculty_id === this.subjectFaculty);
                          },
                          get maxYears() {
                              const found = this.allMajors.find(m => m.value === this.subjectMajor);
                              return found ? found.program_years : {{ \App\Models\Major::DEFAULT_YEARS }};
                          }
                      }">
                    @csrf
                    <label>{{ __('ui.name_en') }}<input name="name_en" required value="{{ old('name_en', $editing?->name_en) }}"></label>
                    <label>{{ __('ui.name_km') }}<input name="name_km" required value="{{ old('name_km', $editing?->name_km) }}"></label>
                    @if ($catalog === 'majors')
                        <label>{{ __('ui.program_years') }}
                            <input name="program_years" type="number" min="1" max="{{ \App\Models\Major::MAX_YEARS }}" required value="{{ old('program_years', $editing?->program_years ?? \App\Models\Major::DEFAULT_YEARS) }}">
                        </label>
                        <x-select-dropdown name="faculty_id" x-model="selectedFaculty" label="Faculty" label-km="មហាវិទ្យាល័យ" :options="$facultyOptions"/>
                    @elseif ($catalog === 'subjects')
                        @if ($editing)
                            <p class="muted text-sm sm:col-span-2">{{ __('ui.code') }}: <strong class="font-semibold">{{ $editing->code }}</strong></p>
                        @else
                            <p class="muted text-xs sm:col-span-2">{{ __('ui.subject_code_auto') }}</p>
                        @endif

                        @if ($majorOptions)
                            @php
                                $subjectFacultyOpts = array_merge(
                                    [['value' => '', 'label' => __('ui.all_faculties', [], 'en'), 'labelKm' => __('ui.all_faculties', [], 'km')]],
                                    $facultyOptions,
                                );
                                $noneMajor = ['value' => '', 'label' => '—', 'labelKm' => '—', 'faculty_id' => ''];
                                $subjectMajorOpts = array_merge([$noneMajor], $majorOptions);
                                $yearOptsAll = array_map(
                                    fn (int $y) => ['value' => (string) $y, 'label' => 'Year '.$y, 'labelKm' => 'ឆ្នាំទី '.$y],
                                    range(1, \App\Models\Major::MAX_YEARS),
                                );
                                $semesterOpts = array_map(
                                    fn (int $s) => ['value' => (string) $s, 'label' => 'Semester '.$s, 'labelKm' => 'ឆមាសទី '.$s],
                                    range(1, \App\Models\Major::SEMESTERS),
                                );
                            @endphp
                            <div class="grid gap-3 border-t border-[var(--border)] pt-4 sm:col-span-2 sm:grid-cols-2"
                                 x-data="{
                                     allMajorOpts: @js($subjectMajorOpts),
                                     allYearOpts: @js($yearOptsAll),
                                     queuedPlacements: [],
                                     get modalMajorOpts() {
                                         if (!subjectFaculty) return this.allMajorOpts;
                                         return [this.allMajorOpts[0], ...this.allMajorOpts.slice(1).filter(m => m.faculty_id === subjectFaculty)];
                                     },
                                     get modalYearOpts() {
                                         return this.allYearOpts.slice(0, maxYears);
                                     },
                                     addPlacement() {
                                         if (!subjectMajor) return;
                                         const key = subjectMajor + ':' + subjectYear + ':' + subjectSemester;
                                         if (this.queuedPlacements.some(p => p.key === key)) return;
                                         const m = this.allMajorOpts.find(opt => opt.value === subjectMajor);
                                         this.queuedPlacements.push({
                                             key,
                                             major_id: subjectMajor,
                                             year: subjectYear,
                                             semester: subjectSemester,
                                             label: m ? m.label : subjectMajor,
                                             labelKm: m ? m.labelKm : subjectMajor,
                                         });
                                         subjectMajor = '';
                                     },
                                     removePlacement(key) {
                                         this.queuedPlacements = this.queuedPlacements.filter(p => p.key !== key);
                                     }
                                 }">
                                <p class="select-label font-semibold sm:col-span-2">{{ __('ui.placements') }}</p>

                                @if ($editing && $editing->majors->isNotEmpty())
                                    <div class="assignment-chips sm:col-span-2">
                                        @foreach ($editing->majors as $m)
                                            @php($chipName = ($m->faculty ? (app()->isLocale('km') ? $m->faculty->name_km : $m->faculty->name_en).' · ' : '').(app()->isLocale('km') ? $m->name_km : $m->name_en).' (Y'.$m->pivot->year.'·S'.$m->pivot->semester.')')
                                            <span class="assignment-chip">
                                                <span class="assignment-chip-scope">Y{{ $m->pivot->year }}·S{{ $m->pivot->semester }}</span>
                                                <span class="assignment-chip-name">{{ $chipName }}</span>
                                                <button type="submit"
                                                        form="rm-placement-{{ $m->pivot->id }}"
                                                        class="assignment-chip-remove"
                                                        aria-label="{{ __('ui.remove') }} {{ $chipName }}"
                                                        title="{{ __('ui.remove') }}">&times;</button>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <div x-show="queuedPlacements.length > 0" x-cloak class="assignment-chips sm:col-span-2">
                                    <template x-for="(p, idx) in queuedPlacements" :key="p.key">
                                        <span class="assignment-chip">
                                            <input type="hidden" :name="'placements[' + idx + '][major_id]'" :value="p.major_id">
                                            <input type="hidden" :name="'placements[' + idx + '][year]'" :value="p.year">
                                            <input type="hidden" :name="'placements[' + idx + '][semester]'" :value="p.semester">
                                            <span class="assignment-chip-scope" x-text="'Y' + p.year + '·S' + p.semester"></span>
                                            <span class="assignment-chip-name" x-text="km ? p.labelKm : p.label"></span>
                                            <button type="button" class="assignment-chip-remove" @click="removePlacement(p.key)" aria-label="{{ __('ui.remove') }}">&times;</button>
                                        </span>
                                    </template>
                                </div>

                                <x-select-dropdown
                                    x-model="subjectFaculty"
                                    @select-changed="subjectMajor = ''"
                                    label="Faculty"
                                    label-km="មហាវិទ្យាល័យ"
                                    :options="$subjectFacultyOpts"
                                />

                                <x-select-dropdown
                                    name="major_id"
                                    x-model="subjectMajor"
                                    x-effect="replaceOptions(modalMajorOpts)"
                                    @select-changed="if (Number(subjectYear) > maxYears) subjectYear = '1'"
                                    label="Major"
                                    label-km="ជំនាញ"
                                    :options="$subjectMajorOpts"
                                />

                                <div x-show="subjectMajor" x-cloak>
                                    <x-select-dropdown
                                        name="year"
                                        x-model="subjectYear"
                                        x-effect="replaceOptions(modalYearOpts)"
                                        label="Year"
                                        label-km="ឆ្នាំទី"
                                        :options="$yearOptsAll"
                                    />
                                </div>

                                <div x-show="subjectMajor" x-cloak>
                                    <x-select-dropdown
                                        name="semester"
                                        x-model="subjectSemester"
                                        label="Semester"
                                        label-km="ឆមាសទី"
                                        :options="$semesterOpts"
                                    />
                                </div>

                                <div x-show="subjectMajor" x-cloak class="sm:col-span-2">
                                    <button type="button" class="control px-4 text-sm font-semibold" @click="addPlacement()">+ {{ __('ui.add') }} {{ __('ui.scope_major') }}</button>
                                </div>
                            </div>
                        @endif
                    @endif
                    <div class="assign-footer sm:col-span-2">
                        <span class="muted text-xs"></span>
                        <div class="assign-footer-actions">
                            @if ($editing)
                                <a href="{{ route('admin.catalog.index', $catalog) }}" class="control px-4 text-sm font-semibold">{{ __('ui.cancel') }}</a>
                            @else
                                <button type="button" class="control px-4 text-sm font-semibold" @click="formOpen = false">{{ __('ui.cancel') }}</button>
                            @endif
                            <button class="action-button px-5">{{ __('ui.save') }}</button>
                        </div>
                    </div>
                </form>
            </x-modal>

            @if ($catalog === 'subjects' && $editing && $editing->majors->isNotEmpty())
                @foreach ($editing->majors as $m)
                    @php($chipName = ($m->faculty ? (app()->isLocale('km') ? $m->faculty->name_km : $m->faculty->name_en).' · ' : '').(app()->isLocale('km') ? $m->name_km : $m->name_en).' (Y'.$m->pivot->year.'·S'.$m->pivot->semester.')')
                    <form id="rm-placement-{{ $m->pivot->id }}"
                          method="POST"
                          action="{{ route('admin.placements.destroy', $m->pivot->id) }}"
                          class="hidden"
                          @submit.prevent="$dispatch('confirm-action', { form: $el, message: @js($chipName) })">
                        @csrf @method('DELETE')
                    </form>
                @endforeach
            @endif
        @else
            <p class="panel muted p-5">{{ __('ui.add_faculty_first') }}</p>
        @endif

        <x-data-table
            :action="route('admin.catalog.index', $catalog)"
            :paginator="$records"
            :search="$filters['q'] ?? ''"
            :per-page="$perPage"
            :sort="$sort"
            :dir="$dir"
            :filter-state="match ($catalog) {
                'majors' => ['facultyFilter' => (string) ($filters['faculty_id'] ?? ''), 'yearFilter' => (string) ($filters['program_years'] ?? '')],
                'subjects' => [
                    'facultyFilter' => (string) ($filters['faculty_id'] ?? ''),
                    'majorFilter' => (string) ($filters['major_id'] ?? ''),
                    'yearFilter' => (string) ($filters['year'] ?? ''),
                    'semesterFilter' => (string) ($filters['semester'] ?? ''),
                ],
                default => [],
            }"
        >
            @if ($catalog === 'majors')
                <x-slot:filters>
                    <x-select-dropdown name="faculty_id" x-model="facultyFilter" label="Faculty" label-km="មហាវិទ្យាល័យ" :options="$facultyFilterOptions"/>
                    <x-select-dropdown name="program_years" x-model="yearFilter" label="Program years" label-km="រយៈពេលសិក្សា" :options="$yearFilterOptions"/>
                </x-slot:filters>
            @elseif ($catalog === 'subjects')
                <x-slot:filters>
                    <x-select-dropdown name="faculty_id" x-model="facultyFilter" label="Faculty" label-km="មហាវិទ្យាល័យ" :options="$facultyFilterOptions"/>
                    <x-select-dropdown name="major_id" x-model="majorFilter" label="Major" label-km="ជំនាញ" :options="$majorFilterOptions"/>
                    <x-select-dropdown name="year" x-model="yearFilter" label="Year" label-km="ឆ្នាំទី" :options="$yearFilterOptions"/>
                    <x-select-dropdown name="semester" x-model="semesterFilter" label="Semester" label-km="ឆមាសទី" :options="$semesterFilterOptions"/>
                </x-slot:filters>
            @endif

            <x-slot:headers>
                <th class="datatable-col-no">{{ __('ui.row_no') }}</th>
                @if ($catalog === 'subjects')
                    <x-sort-th column="code" :label="__('ui.code')" :sort="$sort" :dir="$dir"/>
                @endif
                <x-sort-th column="name_en" :label="__('ui.name_en')" :sort="$sort" :dir="$dir"/>
                <x-sort-th column="name_km" :label="__('ui.name_km')" :sort="$sort" :dir="$dir"/>
                @if ($catalog === 'majors')
                    <th>{{ __('ui.scope_faculty') }}</th>
                    <x-sort-th column="program_years" :label="__('ui.program_years')" :sort="$sort" :dir="$dir"/>
                @elseif ($catalog === 'subjects')
                    <th class="min-w-[16rem]">{{ __('ui.placements') }}</th>
                @endif
                <th class="text-right">{{ __('ui.actions') }}</th>
            </x-slot:headers>

            @foreach ($records as $record)
                <tr>
                    <td class="datatable-col-no whitespace-nowrap align-top">{{ $records->firstItem() + $loop->index }}</td>
                    @if ($catalog === 'subjects')
                        <td class="whitespace-nowrap align-top font-semibold">{{ $record->code }}</td>
                    @endif
                    <td class="align-top font-semibold">{{ $record->name_en }}</td>
                    <td class="align-top">{{ $record->name_km }}</td>
                    @if ($catalog === 'majors')
                        <td class="muted align-top">{{ $record->faculty ? (app()->isLocale('km') ? $record->faculty->name_km : $record->faculty->name_en) : '—' }}</td>
                        <td class="whitespace-nowrap align-top" data-label="{{ __('ui.program_years') }}">{{ __('ui.program_year_count', ['count' => $record->program_years]) }}</td>
                    @elseif ($catalog === 'subjects')
                        <td class="min-w-[16rem] align-top">
                            @if ($record->majors->isNotEmpty())
                                <div class="assignment-chips">
                                    @foreach ($record->majors as $m)
                                        <span class="assignment-chip">
                                            <span class="assignment-chip-scope">Y{{ $m->pivot->year }}·S{{ $m->pivot->semester }}</span>
                                            <span class="assignment-chip-name">
                                                {{ $m->faculty ? (app()->isLocale('km') ? $m->faculty->name_km : $m->faculty->name_en).' · ' : '' }}{{ app()->isLocale('km') ? $m->name_km : $m->name_en }}
                                            </span>
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="muted text-xs">—</span>
                            @endif
                        </td>
                    @endif
                    <td class="whitespace-nowrap align-top text-right">
                        <x-row-actions>
                            <a role="menuitem" class="row-actions-item" href="{{ route('admin.catalog.index', ['catalog' => $catalog, 'edit' => $record->id]) }}">{{ __('ui.edit') }}</a>
                            <form action="{{ route('admin.catalog.destroy', [$catalog, $record->id]) }}" method="POST" @submit.prevent="$dispatch('confirm-action', { form: $el, message: @js(app()->isLocale('km') ? $record->name_km : $record->name_en) })">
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
