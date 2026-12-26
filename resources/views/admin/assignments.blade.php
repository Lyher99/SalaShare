@extends('layouts.salashare')

@section('content')
    <div x-data="{ assignOpen: @js($errors->hasAny(['user_id', 'scope', 'scopes'])) }" class="grid gap-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-bold">{{ __('ui.assignments') }}</h1>
            @if ($teachers && $targets)
                <button type="button" class="action-button" @click="assignOpen = true">{{ __('ui.add') }}</button>
            @endif
        </div>

        @if (auth()->user()->managesFaculty())
            <div class="flex flex-wrap items-center gap-3">
                <p class="muted">{{ auth()->user()->managedFaculties->map(fn ($f) => app()->isLocale('km') ? $f->name_km : $f->name_en)->implode(', ') ?: (app()->isLocale('km') ? auth()->user()->faculty?->name_km : auth()->user()->faculty?->name_en) }}</p>
                <a class="control inline-grid place-items-center" href="{{ route('admin.users.index') }}">{{ __('ui.staff_accounts') }}</a>
            </div>
        @endif

        <x-form-errors />

        @if ($teachers && $targets)
            <x-modal name="assignOpen" :title="__('ui.add').' · '.__('ui.assignments')" max-width="assign-modal">
                <x-form-errors />
                <form method="POST"
                      action="{{ route('admin.assignments.store') }}"
                      class="assign-form"
                      @pick-teacher.window="teacherId = $event.detail; selected = selected.filter(v => !isAlreadyAssigned(v))"
                      x-data="{
                          teacherOpen: false,
                          teacherQuery: '',
                          teacherId: @js((string) old('user_id', $teachers[0]['value'] ?? '')),
                          teachers: @js($teachers),
                          existingByTeacher: @js($existingByTeacher),
                          get selectedTeacher() {
                              return this.teachers.find(t => t.value === this.teacherId) || null;
                          },
                          get filteredTeachers() {
                              const term = this.teacherQuery.trim().toLowerCase();
                              if (!term) return this.teachers;
                              return this.teachers.filter(t =>
                                  t.name.toLowerCase().includes(term) ||
                                  t.email.toLowerCase().includes(term)
                              );
                          },
                          get existingScopes() {
                              return this.existingByTeacher[this.teacherId] || [];
                          },
                          isAlreadyAssigned(val) {
                              return this.existingScopes.includes(val);
                          },
                          pickTeacher(t) {
                              this.teacherId = t.value;
                              this.teacherOpen = false;
                              this.teacherQuery = '';
                              this.selected = this.selected.filter(v => !this.isAlreadyAssigned(v));
                          },
                          activeTab: 'subject',
                          query: '',
                          filterFaculty: '',
                          filterMajor: '',
                          selected: [],
                          groups: @js($targetGroups),
                          modalMajors: @js($modalMajors),
                          get filteredModalMajors() {
                              if (!this.filterFaculty) return this.modalMajors;
                              return this.modalMajors.filter(m => !m.value || m.faculty_id === this.filterFaculty);
                          },
                          get visibleItems() {
                              let list = this.groups[this.activeTab] || [];
                              if (this.activeTab === 'major' && this.filterFaculty) {
                                  list = list.filter(i => i.faculty_id === this.filterFaculty);
                              }
                              if (this.activeTab === 'subject') {
                                  if (this.filterFaculty) {
                                      list = list.filter(i => i.faculty_ids.includes(this.filterFaculty));
                                  }
                                  if (this.filterMajor) {
                                      list = list.filter(i => i.major_ids.includes(this.filterMajor));
                                  }
                              }
                              const term = this.query.trim().toLowerCase();
                              if (!term) return list;
                              return list.filter(item =>
                                  item.label.toLowerCase().includes(term) ||
                                  item.labelKm.toLowerCase().includes(term) ||
                                  item.code.toLowerCase().includes(term)
                              );
                          },
                          get selectableVisibleValues() {
                              return this.visibleItems.filter(i => !this.isAlreadyAssigned(i.value)).map(i => i.value);
                          },
                          get allVisibleChecked() {
                              const vals = this.selectableVisibleValues;
                              return vals.length > 0 && vals.every(v => this.selected.includes(v));
                          },
                          toggleAllVisible() {
                              const vals = this.selectableVisibleValues;
                              if (this.allVisibleChecked) {
                                  this.selected = this.selected.filter(v => !vals.includes(v));
                              } else {
                                  this.selected = Array.from(new Set([...this.selected, ...vals]));
                              }
                          }
                      }">
                    @csrf

                    <div class="teacher-picker" @click.outside="teacherOpen = false" @keydown.escape="teacherOpen = false">
                        <span class="select-label">{{ __('ui.teacher') }}</span>
                        <input type="hidden" name="user_id" :value="teacherId">

                        <button type="button"
                                class="select-trigger teacher-picker-trigger"
                                @click="teacherOpen = !teacherOpen; if (teacherOpen) $nextTick(() => $refs.teacherSearch?.focus())"
                                :aria-expanded="teacherOpen">
                            <span class="teacher-picker-selected" x-show="selectedTeacher">
                                <span class="font-semibold" x-text="selectedTeacher?.name"></span>
                                <span class="muted text-xs" x-text="selectedTeacher?.email"></span>
                            </span>
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>

                        <div class="teacher-picker-menu" x-show="teacherOpen" x-cloak>
                            <div class="teacher-picker-search">
                                <input type="search"
                                       x-ref="teacherSearch"
                                       x-model="teacherQuery"
                                       placeholder="{{ __('ui.search_targets') }}">
                            </div>
                            <ul class="teacher-picker-list" role="listbox">
                                <template x-for="t in filteredTeachers" :key="t.value">
                                    <li role="option"
                                        :aria-selected="teacherId === t.value"
                                        class="teacher-picker-option"
                                        :class="{ 'is-selected': teacherId === t.value }"
                                        @click="pickTeacher(t)">
                                        <span class="teacher-picker-selected">
                                            <span class="font-semibold" x-text="t.name"></span>
                                            <span class="muted text-xs" x-text="t.email"></span>
                                        </span>
                                        <svg x-show="teacherId === t.value" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m5 12 4 4L19 6"/>
                                        </svg>
                                    </li>
                                </template>
                                <li x-show="filteredTeachers.length === 0" x-cloak class="muted p-3 text-center text-sm">{{ __('ui.empty') }}</li>
                            </ul>
                        </div>
                    </div>

                    <div class="assign-section">
                        <div class="scope-tabs" role="tablist" aria-label="{{ __('ui.scope') }}">
                            @foreach (['faculty', 'major', 'subject'] as $tab)
                                <button type="button"
                                        role="tab"
                                        :aria-selected="activeTab === '{{ $tab }}'"
                                        class="scope-tab"
                                        :class="{ 'is-active': activeTab === '{{ $tab }}' }"
                                        @click="activeTab = '{{ $tab }}'; query = ''">
                                    <span>{{ __('ui.scope_'.$tab) }}</span>
                                    <span class="scope-tab-count" x-text="groups['{{ $tab }}']?.length || 0"></span>
                                </button>
                            @endforeach
                        </div>

                        <div class="assign-search-row">
                            <div class="input-wrapper assign-search-input">
                                <span class="input-icon" aria-hidden="true">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                                        <circle cx="11" cy="11" r="7"/>
                                        <path d="m20 20-3.5-3.5"/>
                                    </svg>
                                </span>
                                <input type="search"
                                       x-model="query"
                                       placeholder="{{ __('ui.search_targets') }}">
                            </div>
                            <button type="button"
                                    class="control assign-toolbar-btn"
                                    @click="toggleAllVisible()"
                                    x-show="visibleItems.length > 0"
                                    x-text="allVisibleChecked ? @js(__('ui.clear_selection')) : @js(__('ui.select_all'))"></button>
                        </div>

                        <div class="assign-filter-row" x-show="activeTab !== 'faculty'" x-cloak>
                            <x-select-dropdown
                                x-model="filterFaculty"
                                @select-changed="filterMajor = ''"
                                label="Faculty"
                                label-km="មហាវិទ្យាល័យ"
                                :options="$modalFaculties"
                            />

                            <div x-show="activeTab === 'subject'" x-cloak>
                                <x-select-dropdown
                                    x-model="filterMajor"
                                    x-effect="replaceOptions(filteredModalMajors)"
                                    label="Major"
                                    label-km="ជំនាញ"
                                    :options="$modalMajors"
                                />
                            </div>
                        </div>

                        <div class="assign-list">
                            <div class="assign-grid">
                                <template x-for="item in visibleItems" :key="item.value">
                                    <label class="assign-item"
                                           :class="{
                                               'is-checked': selected.includes(item.value),
                                               'is-assigned': isAlreadyAssigned(item.value)
                                           }">
                                        <input type="checkbox"
                                               class="form-checkbox"
                                               :name="isAlreadyAssigned(item.value) ? null : 'scopes[]'"
                                               :value="item.value"
                                               :checked="isAlreadyAssigned(item.value) || selected.includes(item.value)"
                                               :disabled="isAlreadyAssigned(item.value)"
                                               x-model="selected">
                                        <span class="assign-item-text grow">
                                            <span class="assign-item-code" x-show="item.code" x-text="item.code"></span>
                                            <span class="assign-item-label" x-text="km ? item.labelKm : item.label"></span>
                                        </span>
                                        <span class="assignment-chip-scope shrink-0"
                                              x-show="isAlreadyAssigned(item.value)"
                                              x-cloak>{{ __('ui.already_assigned') }}</span>
                                    </label>
                                </template>
                            </div>
                            <p x-show="visibleItems.length === 0" x-cloak class="muted assign-empty">{{ __('ui.empty') }}</p>
                        </div>
                    </div>

                    <div class="assign-footer">
                        <div class="assign-selected-info">
                            <span class="activity-chip" x-text="selected.length + ' ' + @js(__('ui.selected_count'))"></span>
                            <button type="button"
                                    class="assign-clear-link"
                                    x-show="selected.length > 0"
                                    x-cloak
                                    @click="selected = []">{{ __('ui.clear_selection') }}</button>
                        </div>
                        <div class="assign-footer-actions">
                            <button type="button" class="control px-4 text-sm font-semibold" @click="assignOpen = false">{{ __('ui.cancel') }}</button>
                            <button type="submit" class="action-button px-5" :disabled="selected.length === 0">{{ __('ui.save') }}</button>
                        </div>
                    </div>
                </form>
            </x-modal>
        @endif

        <x-data-table
            :action="route('admin.assignments.index')"
            :paginator="$assignments"
            :search="$filters['q'] ?? ''"
            :per-page="$perPage"
            :sort="$sort"
            :dir="$dir"
            :filter-state="[
                'teacherFilter' => (string) ($filters['teacher_id'] ?? ''),
                'scopeFilter' => (string) ($filters['scope_type'] ?? ''),
            ]"
        >
            <x-slot:filters>
                <x-select-dropdown name="teacher_id" x-model="teacherFilter" label="Teacher" label-km="គ្រូ" :options="$teacherFilterOptions"/>
                <x-select-dropdown name="scope_type" x-model="scopeFilter" label="Scope" label-km="វិសាលភាព" :options="$scopeFilterOptions"/>
            </x-slot:filters>

            <x-slot:headers>
                <th class="datatable-col-no">{{ __('ui.row_no') }}</th>
                <th>{{ __('ui.teacher') }}</th>
                <th>{{ __('ui.assignments') }}</th>
                <th class="text-right">{{ __('ui.actions') }}</th>
            </x-slot:headers>

            @foreach ($assignments as $teacherRow)
                @php($items = $groupedAssignments->get($teacherRow->id, collect()))
                <tr>
                    <td class="datatable-col-no whitespace-nowrap align-top">{{ $assignments->firstItem() + $loop->index }}</td>
                    <td class="whitespace-nowrap align-top">
                        <div class="font-semibold">{{ $teacherRow->name }}</div>
                        <div class="muted text-xs">{{ $teacherRow->email }}</div>
                    </td>
                    <td class="align-top">
                        <div class="assignment-chips">
                            @foreach ($items as $assignment)
                                @php($targetLabel = app()->isLocale('km') ? $assignment->scopeTarget?->name_km : $assignment->scopeTarget?->name_en)
                                <form method="POST"
                                      action="{{ route('admin.assignments.destroy', $assignment) }}"
                                      class="assignment-chip-form"
                                      @submit.prevent="$dispatch('confirm-action', { form: $el, message: @js($teacherRow->name.' · '.$targetLabel) })">
                                    @csrf @method('DELETE')
                                    <span class="assignment-chip">
                                        <span class="assignment-chip-scope">{{ __('ui.scope_'.$assignment->scope_type) }}</span>
                                        <span class="assignment-chip-name">{{ $targetLabel }}</span>
                                        <button type="submit"
                                                class="assignment-chip-remove"
                                                aria-label="{{ __('ui.remove') }} {{ $targetLabel }}"
                                                title="{{ __('ui.remove') }}">&times;</button>
                                    </span>
                                </form>
                            @endforeach
                        </div>
                    </td>
                    <td class="whitespace-nowrap align-top text-right">
                        <x-row-actions>
                            <button type="button"
                                    role="menuitem"
                                    class="row-actions-item"
                                    @click="assignOpen = true; $nextTick(() => $dispatch('pick-teacher', '{{ $teacherRow->id }}'))">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                <span>{{ __('ui.add') }}</span>
                            </button>
                        </x-row-actions>
                    </td>
                </tr>
            @endforeach
        </x-data-table>
    </div>
@endsection
