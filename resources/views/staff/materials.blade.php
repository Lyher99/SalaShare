@extends('layouts.salashare')

@section('content')
    <div x-data="{ formOpen: @js((bool) $editing || $errors->any()) }" class="grid gap-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-bold">{{ __('ui.materials') }}</h1>
            @if ($subjects)
                <button type="button" class="action-button" @click="formOpen = true">{{ __('ui.upload') }}</button>
            @endif
        </div>

        <div class="teacher-stats-grid">
            <div class="panel teacher-stat-card">
                <span class="muted text-xs font-semibold">{{ __('ui.assigned_subjects') }}</span>
                <strong class="text-2xl font-bold">{{ $teacherStats['subjects'] }}</strong>
            </div>
            <div class="panel teacher-stat-card">
                <span class="muted text-xs font-semibold">{{ __('ui.published') }}</span>
                <strong class="text-2xl font-bold">{{ $teacherStats['published'] }}</strong>
            </div>
            <div class="panel teacher-stat-card">
                <span class="muted text-xs font-semibold">{{ __('ui.hidden') }}</span>
                <strong class="text-2xl font-bold">{{ $teacherStats['hidden'] }}</strong>
            </div>
            <div class="panel teacher-stat-card">
                <span class="muted text-xs font-semibold">{{ __('ui.total_downloads') }}</span>
                <strong class="text-2xl font-bold">{{ $teacherStats['downloads'] }}</strong>
            </div>
        </div>

        @if (! auth()->user()->isAdmin() && $assignedSubjects->isNotEmpty())
            <section class="panel grid gap-3 p-5">
                <h2 class="text-lg font-bold">{{ __('ui.my_subjects') }}</h2>
                <div class="teacher-subjects-grid">
                    @foreach ($assignedSubjects as $sub)
                        <div class="teacher-subject-card">
                            <div class="grid gap-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="assignment-chip-scope">{{ $sub->code }}</span>
                                    <span class="font-semibold text-sm truncate">{{ app()->isLocale('km') ? $sub->name_km : $sub->name_en }}</span>
                                </div>
                                @if ($sub->majors->isNotEmpty())
                                    <p class="muted text-xs truncate">
                                        {{ $sub->majors->map(fn ($m) => (app()->isLocale('km') ? $m->name_km : $m->name_en).' Y'.$m->pivot->year.'·S'.$m->pivot->semester)->implode(' · ') }}
                                    </p>
                                @endif
                            </div>
                            <a href="{{ route('subjects.show', $sub) }}" target="_blank" rel="noopener" class="control px-3 text-xs font-semibold shrink-0">{{ __('ui.view_subject') }}</a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($errors->has('file') && ! $editing && ! $errors->hasAny(['subject_id', 'title', 'description', 'week']))
            <x-form-errors />
        @endif

        @if ($editing || $subjects)
            <x-modal name="formOpen"
                     :title="($editing ? __('ui.edit') : __('ui.upload')).' · '.__('ui.materials')"
                     :close-url="$editing ? route('staff.materials.index') : null">
                <x-form-errors />
                <form method="POST" enctype="multipart/form-data"
                      action="{{ $editing ? route('staff.materials.update', $editing) : route('staff.materials.store') }}"
                      class="form-grid sm:grid-cols-2"
                      @if (! $editing)
                          x-data="materialUpload(@js(route('staff.videos.store')), @js(auth()->id()), @js(['failure' => __('ui.video_failure'), 'retry' => __('ui.video_retry')]))"
                          @submit="submit($event)"
                          data-materials-url="{{ route('staff.materials.index') }}"
                      @endif>
                    @csrf
                    @if ($editing)
                        @method('PATCH')
                        @if ($editing->original_name)
                            <p class="muted sm:col-span-2">{{ $editing->subject->code }} · {{ $editing->original_name }}</p>
                        @else
                            <p class="muted sm:col-span-2">{{ $editing->subject->code }} · TEXT</p>
                        @endif
                    @else
                        <x-select-dropdown name="subject_id" label="Subject" label-km="មុខវិជ្ជា" :options="$subjects"/>
                        <label>{{ __('ui.file_optional') }}<input type="file" name="file" accept=".pdf,.docx,.pptx,.xlsx,.zip,.jpg,.jpeg,.png,.mp4"></label>
                    @endif
                    <label class="sm:col-span-2">{{ __('ui.title') }}<input name="title" maxlength="255" required value="{{ old('title', $editing?->title) }}"></label>
                    <label class="sm:col-span-2">{{ __('ui.description') }}<textarea name="description" rows="4" maxlength="5000" placeholder="{{ __('ui.description_placeholder') }}">{{ old('description', $editing?->description) }}</textarea></label>
                    <label>{{ __('ui.week_optional') }}<input name="week" type="number" min="1" max="52" value="{{ old('week', $editing?->week) }}" placeholder="—"></label>
                    @if ($editing)
                        <label class="flex! items-center gap-2"><input class="form-checkbox" type="checkbox" name="hidden" value="1" @checked(old('hidden', $editing->status === 'hidden'))> {{ __('ui.hidden') }}</label>
                    @endif
                    <div class="assign-footer sm:col-span-2">
                        <span></span>
                        <div class="assign-footer-actions">
                            @if ($editing)
                                <a href="{{ route('staff.materials.index') }}" class="control px-4 text-sm font-semibold">{{ __('ui.cancel') }}</a>
                            @else
                                <button type="button" class="control px-4 text-sm font-semibold" @click="formOpen = false">{{ __('ui.cancel') }}</button>
                            @endif
                            <button class="action-button px-5" @if (!$editing) :disabled="busy" @endif>{{ $editing ? __('ui.save') : __('ui.upload') }}</button>
                        </div>
                    </div>
                    @if (!$editing)
                        <div x-show="busy" x-cloak class="sm:col-span-2">
                            <p>{{ __('ui.video_upload_progress') }} <span x-text="progress + '%'"></span></p>
                            <progress :value="progress" max="100" class="w-full"></progress>
                        </div>
                        <p x-show="error" x-cloak role="alert" class="form-errors p-3 sm:col-span-2" x-text="error"></p>
                    @endif
                </form>
            </x-modal>
        @else
            <p class="panel muted p-5">{{ __('ui.no_subjects') }}</p>
        @endif

        <x-data-table
            :action="route('staff.materials.index')"
            :paginator="$materials"
            :search="$filters['q'] ?? ''"
            :per-page="$perPage"
            :sort="$sort"
            :dir="$dir"
            :filter-state="[
                'subjectFilter' => (string) ($filters['subject_filter'] ?? ''),
                'typeFilter' => (string) ($filters['type_filter'] ?? ''),
                'statusFilter' => (string) ($filters['status_filter'] ?? ''),
            ]"
        >
            <x-slot:filters>
                @if ($subjectFilterOptions)
                    <x-select-dropdown name="subject_filter" x-model="subjectFilter" label="Subject" label-km="មុខវិជ្ជា" :options="$subjectFilterOptions"/>
                @endif
                <x-select-dropdown name="type_filter" x-model="typeFilter" label="File type" label-km="ប្រភេទឯកសារ" :options="$typeFilterOptions"/>
                <x-select-dropdown name="status_filter" x-model="statusFilter" label="Status" label-km="ស្ថានភាព" :options="$statusFilterOptions"/>
            </x-slot:filters>

            <x-slot:headers>
                <th class="datatable-col-no">{{ __('ui.row_no') }}</th>
                <x-sort-th column="title" :label="__('ui.title')" :sort="$sort" :dir="$dir"/>
                <th>{{ __('ui.scope_subject') }}</th>
                <th>{{ __('ui.teacher') }}</th>
                <x-sort-th column="week" :label="__('ui.week')" :sort="$sort" :dir="$dir"/>
                <x-sort-th column="type" :label="__('ui.file_type')" :sort="$sort" :dir="$dir"/>
                <x-sort-th column="size" :label="__('ui.file_size')" :sort="$sort" :dir="$dir"/>
                <th>{{ __('ui.downloads') }}</th>
                <x-sort-th column="status" :label="__('ui.status')" :sort="$sort" :dir="$dir"/>
                <th class="text-right">{{ __('ui.actions') }}</th>
            </x-slot:headers>

            @foreach ($materials as $material)
                @php
                    $pastYear = $material->status === 'published'
                        && $material->only_academic_year_id
                        && $material->only_academic_year_id !== $currentYearId;
                    $canPreview = $material->status === 'published' && ! $pastYear && in_array($material->type, ['pdf', 'mp4', 'jpg', 'png'], true);
                    $canDownload = $material->status === 'published' && ! $pastYear && $material->type !== 'text' && $material->path;
                @endphp
                <tr>
                    <td class="datatable-col-no whitespace-nowrap align-top">{{ $materials->firstItem() + $loop->index }}</td>
                    <td class="align-top">
                        <div class="font-semibold">{{ $material->title }}</div>
                        @if ($material->description)
                            <div class="muted mt-0.5 line-clamp-2 max-w-xs text-xs">{{ $material->description }}</div>
                        @endif
                    </td>
                    <td class="whitespace-nowrap align-top" data-label="{{ __('ui.scope_subject') }}">{{ $material->subject->code }}</td>
                    <td class="muted align-top" data-label="{{ __('ui.teacher') }}">{{ $material->uploader->name }}</td>
                    <td class="whitespace-nowrap align-top" data-label="{{ __('ui.week') }}">{{ $material->week ? __('ui.week').' '.$material->week : '—' }}</td>
                    <td class="whitespace-nowrap align-top"><span class="activity-chip">{{ strtoupper($material->type) }}</span></td>
                    <td class="muted whitespace-nowrap align-top" data-label="{{ __('ui.file_size') }}">{{ $material->type === 'text' ? '—' : number_format($material->size / 1048576, 2).' MiB' }}</td>
                    <td class="muted whitespace-nowrap align-top" data-label="{{ __('ui.downloads') }}">{{ $material->type === 'text' ? '—' : $material->download_logs_count }}</td>
                    <td class="whitespace-nowrap align-top" data-label="{{ __('ui.status') }}">{{ __('ui.'.($pastYear ? 'past_year' : $material->status)) }}</td>
                    <td class="whitespace-nowrap align-top text-right">
                        @if ($material->status !== 'processing')
                            <x-row-actions>
                                @if ($canPreview)
                                    <a role="menuitem" class="row-actions-item" href="{{ route('materials.watch', $material) }}" target="_blank" rel="noopener">{{ __('ui.preview') }}</a>
                                @endif
                                @if ($canDownload)
                                    <a role="menuitem" class="row-actions-item" href="{{ route('materials.download', $material) }}">{{ __('ui.download') }}</a>
                                @endif
                                @if (in_array($material->status, ['published', 'hidden'], true))
                                    <form method="POST" action="{{ route('staff.materials.toggle', $material) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" role="menuitem" class="row-actions-item">
                                            {{ $material->status === 'published' ? __('ui.hide_material') : __('ui.publish_material') }}
                                        </button>
                                    </form>
                                    <a role="menuitem" class="row-actions-item" href="{{ route('staff.materials.edit', $material) }}">{{ __('ui.edit') }}</a>
                                @endif
                                <form method="POST" action="{{ route('staff.materials.destroy', $material) }}" @submit.prevent="$dispatch('confirm-action', { form: $el, message: @js($material->title) })">
                                    @csrf @method('DELETE')
                                    <button type="submit" role="menuitem" class="row-actions-item is-danger">{{ __('ui.remove') }}</button>
                                </form>
                            </x-row-actions>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-data-table>
    </div>
@endsection
