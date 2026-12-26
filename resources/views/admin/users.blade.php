@extends('layouts.salashare')

@section('content')
    <div x-data="{ formOpen: @js((bool) $editing || $errors->any()) }" class="grid gap-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-bold">{{ __('ui.staff_accounts') }}</h1>
            <button type="button" class="action-button" @click="formOpen = true">{{ __('ui.add') }}</button>
        </div>

        @if (auth()->user()->managesFaculty())
            <div class="flex flex-wrap items-center gap-3">
                <p class="muted">{{ auth()->user()->managedFaculties->map(fn ($f) => app()->isLocale('km') ? $f->name_km : $f->name_en)->implode(', ') ?: (app()->isLocale('km') ? auth()->user()->faculty?->name_km : auth()->user()->faculty?->name_en) }}</p>
                <a class="control inline-grid place-items-center" href="{{ route('admin.assignments.index') }}">{{ __('ui.assignments') }}</a>
            </div>
        @endif

        <x-modal name="formOpen"
                 :title="($editing ? __('ui.edit') : __('ui.add')).' · '.__('ui.staff_accounts')"
                 :close-url="$editing ? route('admin.users.index') : null">
            <x-form-errors />
            <form method="POST" action="{{ $editing ? route('admin.users.update', $editing) : route('admin.users.store') }}" class="form-grid sm:grid-cols-2"
                  x-data="{
                      role: @js(old('role', $editing?->role ?? 'teacher')),
                      active: @js((string) old('is_active', (int) ($editing?->is_active ?? true))),
                      faculty: @js((string) old('faculty_id', $editing?->faculty_id)),
                      facultyIds: @js(array_map('strval', old('faculty_ids', $editing?->managedFacultyIds() ?? []))),
                      password: '',
                      showPassword: false,
                      copied: false,
                      generatePassword() {
                          const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*';
                          const bytes = new Uint32Array(16);
                          crypto.getRandomValues(bytes);
                          this.password = Array.from(bytes, b => chars[b % chars.length]).join('');
                          this.showPassword = true;
                          this.copied = false;
                      },
                      async copyPassword() {
                          if (!this.password) return;
                          try {
                              await navigator.clipboard.writeText(this.password);
                          } catch {
                              const input = this.$refs.passwordInput;
                              input.type = 'text';
                              input.select();
                              document.execCommand('copy');
                              input.type = this.showPassword ? 'text' : 'password';
                          }
                          this.copied = true;
                          setTimeout(() => this.copied = false, 2000);
                      }
                  }">
                @csrf
                @if ($editing) @method('PATCH') @endif
                <label>{{ __('ui.name') }}<input name="name" required value="{{ old('name', $editing?->name) }}"></label>
                <label>{{ __('ui.email') }}<input name="email" type="email" required value="{{ old('email', $editing?->email) }}"></label>
                <x-select-dropdown name="role" x-model="role" label="Role" label-km="តួនាទី" :options="$roles"/>
                @if ($faculties)
                    <div x-show="role !== 'admin' && role !== 'faculty_admin'">
                        <x-select-dropdown name="faculty_id" x-model="faculty" label="Faculty" label-km="មហាវិទ្យាល័យ" :options="$faculties"/>
                    </div>
                    <div x-show="role === 'faculty_admin'" x-cloak class="field-group sm:col-span-2">
                        <span class="select-label">{{ __('ui.faculties') }}</span>
                        <div class="assign-list">
                            <div class="faculty-check-list">
                                @foreach ($facultyChoices as $fac)
                                    <label class="assign-item" :class="{ 'is-checked': facultyIds.includes('{{ $fac['id'] }}') }">
                                        <input type="checkbox"
                                               class="form-checkbox"
                                               name="faculty_ids[]"
                                               value="{{ $fac['id'] }}"
                                               x-model="facultyIds">
                                        <span class="assign-item-text">
                                            <span class="font-semibold text-sm">{{ $fac['name_km'] }}</span>
                                            <span class="muted text-xs">{{ $fac['name_en'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
                <x-select-dropdown name="is_active" x-model="active" label="Account status" label-km="ស្ថានភាពគណនី" :options="[
                    ['value' => '1', 'label' => 'Active', 'labelKm' => 'សកម្ម'],
                    ['value' => '0', 'label' => 'Disabled', 'labelKm' => 'បានបិទ'],
                ]"/>
                <div class="field-group sm:col-span-2">
                    <label for="staff-password">{{ $editing ? __('ui.new_password') : __('ui.password') }}</label>
                    <div class="flex flex-wrap gap-2">
                        <div class="input-wrapper grow min-w-[14rem]">
                            <input id="staff-password"
                                   x-ref="passwordInput"
                                   x-model="password"
                                   class="has-trailing-action"
                                   name="password"
                                   :type="showPassword ? 'text' : 'password'"
                                   minlength="12"
                                   autocomplete="new-password"
                                   @required(!$editing)>
                            <button type="button"
                                    class="password-toggle"
                                    @click="showPassword = !showPassword"
                                    :aria-pressed="showPassword"
                                    :aria-label="showPassword ? @js(__('ui.hide_password')) : @js(__('ui.show_password'))">
                                <svg x-show="!showPassword" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg x-show="showPassword" x-cloak width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m3 3 18 18"/>
                                    <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                                    <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a16.8 16.8 0 0 1-3.2 4.1"/>
                                    <path d="M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a10.4 10.4 0 0 0 5.4-1.6"/>
                                </svg>
                            </button>
                        </div>
                        <button type="button" class="control px-3 text-sm font-semibold" @click="generatePassword()">{{ __('ui.generate_password') }}</button>
                        <button type="button" class="control px-3 text-sm font-semibold" @click="copyPassword()" :disabled="!password">
                            <span x-text="copied ? @js(__('ui.password_copied')) : @js(__('ui.copy_password'))">{{ __('ui.copy_password') }}</span>
                        </button>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 sm:col-span-2">
                    <button class="action-button">{{ __('ui.save') }}</button>
                    @if ($editing)
                        <a href="{{ route('admin.users.index') }}" class="control px-4 text-sm font-semibold">{{ __('ui.cancel') }}</a>
                    @else
                        <button type="button" class="control px-4 text-sm font-semibold" @click="formOpen = false">{{ __('ui.cancel') }}</button>
                    @endif
                </div>
            </form>
        </x-modal>

        <x-data-table
            :action="route('admin.users.index')"
            :paginator="$users"
            :search="$filters['q'] ?? ''"
            :per-page="$perPage"
            :sort="$sort"
            :dir="$dir"
            :filter-state="[
                'roleFilter' => (string) ($filters['role_filter'] ?? ''),
                'statusFilter' => (string) ($filters['status_filter'] ?? ''),
                'facultyFilter' => (string) ($filters['faculty_filter'] ?? ''),
            ]"
        >
            <x-slot:filters>
                <x-select-dropdown name="role_filter" x-model="roleFilter" label="Role" label-km="តួនាទី" :options="$roleFilterOptions"/>
                <x-select-dropdown name="status_filter" x-model="statusFilter" label="Status" label-km="ស្ថានភាព" :options="$statusFilterOptions"/>
                @if ($facultyFilterOptions)
                    <x-select-dropdown name="faculty_filter" x-model="facultyFilter" label="Faculty" label-km="មហាវិទ្យាល័យ" :options="$facultyFilterOptions"/>
                @endif
            </x-slot:filters>

            <x-slot:headers>
                <th class="datatable-col-no">{{ __('ui.row_no') }}</th>
                <x-sort-th column="name" :label="__('ui.name')" :sort="$sort" :dir="$dir"/>
                <x-sort-th column="email" :label="__('ui.email')" :sort="$sort" :dir="$dir"/>
                <x-sort-th column="role" :label="__('ui.role')" :sort="$sort" :dir="$dir"/>
                <th>{{ __('ui.scope_faculty') }}</th>
                <x-sort-th column="is_active" :label="__('ui.status')" :sort="$sort" :dir="$dir"/>
                <th class="text-right">{{ __('ui.actions') }}</th>
            </x-slot:headers>

            @foreach ($users as $user)
                <tr>
                    <td class="datatable-col-no whitespace-nowrap">{{ $users->firstItem() + $loop->index }}</td>
                    <td class="font-semibold">{{ $user->name }}</td>
                    <td class="muted">{{ $user->email }}</td>
                    <td class="whitespace-nowrap"><span class="activity-chip">{{ __('ui.role_'.$user->role) }}</span></td>
                    <td class="muted">
                        @if ($user->managedFaculties->isNotEmpty())
                            {{ $user->managedFaculties->map(fn ($f) => app()->isLocale('km') ? $f->name_km : $f->name_en)->implode(', ') }}
                        @elseif ($user->faculty)
                            {{ app()->isLocale('km') ? $user->faculty->name_km : $user->faculty->name_en }}
                        @else
                            {{ __('ui.university_wide') }}
                        @endif
                    </td>
                    <td class="whitespace-nowrap" data-label="{{ __('ui.status') }}">{{ $user->is_active ? __('ui.status_active') : __('ui.status_disabled') }}</td>
                    <td class="whitespace-nowrap text-right">
                        <x-row-actions>
                            <a role="menuitem" class="row-actions-item" href="{{ route('admin.users.edit', $user) }}">{{ __('ui.edit') }}</a>
                        </x-row-actions>
                    </td>
                </tr>
            @endforeach
        </x-data-table>
    </div>
@endsection
