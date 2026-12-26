@extends('layouts.salashare')

@section('title', __('ui.permissions_guide'))

@section('content')
    @php
        $currentRole = auth()->user()->role;
        $matrix = [
            ['perm_browse_download', 'yes', 'yes', 'yes', 'yes', 'yes'],
            ['perm_upload_materials', 'yes', 'no', 'no', 'limited_scope', 'no'],
            ['perm_edit_delete_materials', 'yes', 'no', 'no', 'limited_own', 'no'],
            ['perm_manage_teachers', 'yes', 'limited_faculty', 'limited_faculty', 'no', 'no'],
            ['perm_manage_faculty_staff', 'yes', 'limited_faculty', 'no', 'no', 'no'],
            ['perm_manage_admins', 'yes', 'no', 'no', 'no', 'no'],
            ['perm_assign_teachers', 'yes', 'limited_faculty', 'limited_faculty', 'no', 'no'],
            ['perm_manage_catalog', 'yes', 'no', 'no', 'no', 'no'],
            ['perm_start_academic_year', 'yes', 'no', 'no', 'no', 'no'],
            ['perm_telegram_settings', 'yes', 'no', 'no', 'no', 'no'],
            ['perm_activity_log', 'yes', 'no', 'no', 'no', 'no'],
        ];
        $renderCell = function (string $value): array {
            return match ($value) {
                'yes' => ['perm-yes', '✓'],
                'no' => ['perm-no', '—'],
                default => ['perm-limited', __('ui.'.$value)],
            };
        };
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="grid gap-1">
            <h1 class="text-3xl font-bold tracking-tight">{{ __('ui.permissions_guide') }}</h1>
            <p class="muted text-sm">{{ __('ui.permissions_intro') }}</p>
        </div>
        <span class="activity-chip">{{ __('ui.your_role') }}: {{ __('ui.role_'.$currentRole) }}</span>
    </div>

    <section class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table matrix-table w-full text-left text-sm">
                <thead>
                    <tr>
                        <th class="datatable-col-no">{{ __('ui.row_no') }}</th>
                        <th class="min-w-[14rem]">{{ __('ui.capability') }}</th>
                        <th class="text-center">{{ __('ui.role_admin') }}</th>
                        <th class="text-center">{{ __('ui.role_faculty_admin') }}</th>
                        <th class="text-center">{{ __('ui.role_faculty_staff') }}</th>
                        <th class="text-center">{{ __('ui.role_teacher') }}</th>
                        <th class="text-center">{{ __('ui.role_student') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($matrix as $row)
                        <tr>
                            <td class="datatable-col-no whitespace-nowrap">{{ $loop->iteration }}</td>
                            <td class="min-w-[14rem] font-semibold">{{ __('ui.'.$row[0]) }}</td>
                            @foreach (array_slice($row, 1) as $cell)
                                @php([$cls, $text] = $renderCell($cell))
                                <td class="whitespace-nowrap text-center {{ $cls }}">{{ $text }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid gap-4 md:grid-cols-3">
        <section class="panel grid content-start gap-2 p-5">
            <h2 class="text-lg font-bold">{{ __('ui.guide_scope_title') }}</h2>
            <p class="muted text-sm leading-relaxed">{{ __('ui.guide_scope_body') }}</p>
        </section>
        <section class="panel grid content-start gap-2 p-5">
            <h2 class="text-lg font-bold">{{ __('ui.guide_year_title') }}</h2>
            <p class="muted text-sm leading-relaxed">{{ __('ui.guide_year_body') }}</p>
        </section>
        <section class="panel grid content-start gap-2 p-5">
            <h2 class="text-lg font-bold">{{ __('ui.guide_audit_title') }}</h2>
            <p class="muted text-sm leading-relaxed">{{ __('ui.guide_audit_body') }}</p>
        </section>
    </div>
@endsection
