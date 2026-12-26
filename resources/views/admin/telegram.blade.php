@extends('layouts.salashare')

@section('content')
    <div x-data="{ settingsOpen: @js($errors->hasAny(['enabled', 'bot_token'])), targetOpen: @js($errors->hasAny(['scope', 'chat_id'])) }" class="grid gap-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-bold">{{ __('ui.telegram') }}</h1>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="control px-4 text-sm font-semibold" @click="settingsOpen = true">{{ __('ui.telegram_settings') }}</button>
                @if ($options)
                    <button type="button" class="action-button" @click="targetOpen = true">{{ __('ui.telegram_add_target') }}</button>
                @endif
            </div>
        </div>

        <x-form-errors />

        <x-modal name="settingsOpen" :title="__('ui.telegram_settings')" max-width="max-w-lg">
            <x-form-errors />
            <form method="POST" action="{{ route('admin.telegram.save') }}" class="form-grid">
                @csrf
                <label class="flex! items-center gap-2"><input class="form-checkbox" type="checkbox" name="enabled" value="1" @checked(old('enabled', $enabled))>{{ __('ui.telegram_enable') }}</label>
                <label>{{ __('ui.telegram_token') }}<input type="password" name="bot_token" autocomplete="new-password" maxlength="150" placeholder="{{ $hasToken ? __('ui.telegram_token_saved') : '' }}"></label>
                <div class="flex flex-wrap gap-2">
                    <button class="action-button">{{ __('ui.save') }}</button>
                    <button type="button" class="control px-4 text-sm font-semibold" @click="settingsOpen = false">{{ __('ui.cancel') }}</button>
                </div>
            </form>
        </x-modal>

        @if ($options)
            <x-modal name="targetOpen" :title="__('ui.telegram_add_target')" max-width="max-w-lg">
                <x-form-errors />
                <form method="POST" action="{{ route('admin.telegram.targets.store') }}" class="form-grid">
                    @csrf
                    <x-select-dropdown name="scope" label="Send alerts for" label-km="ផ្ញើការជូនដំណឹងសម្រាប់" :options="$options"/>
                    <label>{{ __('ui.telegram_chat') }}<input name="chat_id" required maxlength="100" value="{{ old('chat_id') }}"></label>
                    <div class="flex flex-wrap gap-2">
                        <button class="action-button">{{ __('ui.save') }}</button>
                        <button type="button" class="control px-4 text-sm font-semibold" @click="targetOpen = false">{{ __('ui.cancel') }}</button>
                    </div>
                </form>
            </x-modal>
        @endif

        <x-data-table
            :action="route('admin.telegram.index')"
            :paginator="$targets"
            :search="$filters['q'] ?? ''"
            :per-page="$perPage"
            :sort="$sort"
            :dir="$dir"
            :filter-state="['scopeFilter' => (string) ($filters['scope_type'] ?? '')]"
        >
            <x-slot:filters>
                <x-select-dropdown name="scope_type" x-model="scopeFilter" label="Scope" label-km="វិសាលភាព" :options="$scopeFilterOptions"/>
            </x-slot:filters>

            <x-slot:headers>
                <th class="datatable-col-no">{{ __('ui.row_no') }}</th>
                <x-sort-th column="scope_type" :label="__('ui.scope')" :sort="$sort" :dir="$dir"/>
                <th>{{ __('ui.target') }}</th>
                <x-sort-th column="chat_id" :label="__('ui.telegram_chat')" :sort="$sort" :dir="$dir"/>
                <th>{{ __('ui.status') }}</th>
                <th class="text-right">{{ __('ui.actions') }}</th>
            </x-slot:headers>

            @foreach ($targets as $target)
                <tr>
                    <td class="datatable-col-no whitespace-nowrap">{{ $targets->firstItem() + $loop->index }}</td>
                    <td class="whitespace-nowrap"><span class="activity-chip">{{ __('ui.scope_'.$target->scope_type) }}</span></td>
                    <td>{{ app()->isLocale('km') ? $target->scopeTarget?->name_km : $target->scopeTarget?->name_en }}</td>
                    <td class="muted whitespace-nowrap" data-label="{{ __('ui.telegram_chat') }}">{{ $target->chat_id }}</td>
                    <td class="muted whitespace-nowrap text-xs" data-label="{{ __('ui.status') }}">
                        @if ($status = Cache::get('telegram:test:'.$target->id))
                            <span role="status">{{ __('ui.'.$status) }}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-right">
                        <x-row-actions>
                            <form method="POST" action="{{ route('admin.telegram.test', $target) }}">
                                @csrf
                                <button type="submit" role="menuitem" class="row-actions-item">{{ __('ui.telegram_send_test') }}</button>
                            </form>
                            <form method="POST"
                                  action="{{ route('admin.telegram.targets.destroy', $target) }}"
                                  @submit.prevent="$dispatch('confirm-action', { form: $el, message: @js($target->chat_id) })">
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
