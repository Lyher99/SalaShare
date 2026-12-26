<!doctype html>
<html class="dark" lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090909">
    <script>
        try {
            if (localStorage.getItem('salashare-theme') === 'light') {
                document.documentElement.classList.remove('dark');
                document.querySelector('meta[name="theme-color"]').content = '#d5d8de';
            }
        } catch {}
    </script>
    <title>@yield('title', __('ui.library')) · SalaShare</title>
    <link rel="icon" type="image/png" href="{{ asset('icons/favicon.png') }}">
    @if (request()->routeIs('home', 'browse.*', 'uploads.index', 'subjects.show', 'materials.watch'))
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="apple-touch-icon" href="{{ asset('icons/salashare-192.png') }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ km: @js(app()->isLocale('km')), dark: document.documentElement.classList.contains('dark') }"
      x-effect="document.documentElement.lang = km ? 'km' : 'en'; document.documentElement.classList.toggle('dark', dark); document.querySelector('meta[name=theme-color]').content = dark ? '#090909' : '#d5d8de'"
      class="min-h-screen antialiased">
    <div class="dashboard">
        @php($inStaffArea = request()->is('staff', 'staff/*', 'admin', 'admin/*'))
        <aside class="sidebar" aria-label="Main navigation">
            <a href="{{ $inStaffArea && auth()->check() ? route('staff') : route('home') }}" class="flex items-center gap-3 font-bold tracking-tight">
                <img src="{{ asset('icons/salashare-192.png') }}" alt="" class="brand-mark-img" aria-hidden="true">
                <span class="text-xl">Sala<span class="accent">Share</span></span>
            </a>
            <nav class="sidebar-nav">
                @if ($inStaffArea)
                    @auth
                        @php($user = auth()->user())
                        @if ($user->isAdmin())
                            @foreach ([
                                [route('staff'), request()->routeIs('staff', 'admin.dashboard'), __('ui.admin'), 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
                                [route('admin.catalog.index', 'faculties'), request()->fullUrlIs(route('admin.catalog.index', 'faculties').'*'), __('ui.faculties'), 'M3 21h18 M5 21V7l7-4 7 4v14 M9 21v-6h6v6'],
                                [route('admin.catalog.index', 'majors'), request()->fullUrlIs(route('admin.catalog.index', 'majors').'*'), __('ui.majors'), 'M4 5a3 3 0 0 1 3-3h13v19H7a3 3 0 0 1-3-3z M4 17a3 3 0 0 1 3-3h13'],
                                [route('admin.catalog.index', 'subjects'), request()->fullUrlIs(route('admin.catalog.index', 'subjects').'*'), __('ui.subjects'), 'M7 3h7l5 5v13H5V3z M14 3v6h5 M8 13h8 M8 17h6'],
                                [route('admin.placements.index'), request()->routeIs('admin.placements.*'), __('ui.placements'), 'M9 6h11 M9 12h11 M9 18h11 M4 6h.01 M4 12h.01 M4 18h.01'],
                                [route('admin.users.index'), request()->routeIs('admin.users.*'), __('ui.staff_accounts'), 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M22 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75'],
                                [route('admin.assignments.index'), request()->routeIs('admin.assignments.*'), __('ui.assignments'), 'M8 2v4 M16 2v4 M3 10h18 M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z'],
                                [route('staff.materials.index'), request()->routeIs('staff.materials.*'), __('ui.materials'), 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6'],
                                [route('admin.telegram.index'), request()->routeIs('admin.telegram.*'), __('ui.telegram'), 'M22 2 11 13 M22 2l-7 20-4-9-9-4 20-7z'],
                                [route('admin.activity.index'), request()->routeIs('admin.activity.*'), __('ui.activity_log'), 'M12 8v4l3 3 M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5'],
                                [route('staff.permissions'), request()->routeIs('staff.permissions'), __('ui.permissions_guide'), 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z'],
                            ] as [$href, $active, $label, $icon])
                                <a href="{{ $href }}" @class(['is-active' => $active])
                                   @if ($active) aria-current="page" @endif>
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                                    <span>{{ $label }}</span>
                                </a>
                            @endforeach
                        @elseif ($user->managesFaculty())
                            @foreach ([
                                [route('admin.users.index'), request()->routeIs('admin.users.*'), __('ui.staff_accounts'), 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'],
                                [route('admin.assignments.index'), request()->routeIs('admin.assignments.*'), __('ui.assignments'), 'M8 2v4 M16 2v4 M3 10h18 M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z'],
                                [route('staff.permissions'), request()->routeIs('staff.permissions'), __('ui.permissions_guide'), 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z'],
                            ] as [$href, $active, $label, $icon])
                                <a href="{{ $href }}" @class(['is-active' => $active])
                                   @if ($active) aria-current="page" @endif>
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                                    <span>{{ $label }}</span>
                                </a>
                            @endforeach
                        @else
                            <a href="{{ route('staff.materials.index') }}" @class(['is-active' => request()->routeIs('staff.materials.*')])
                               @if (request()->routeIs('staff.materials.*')) aria-current="page" @endif>
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6"/></svg>
                                <span>{{ __('ui.materials') }}</span>
                            </a>
                            <a href="{{ route('staff.permissions') }}" @class(['is-active' => request()->routeIs('staff.permissions')])
                               @if (request()->routeIs('staff.permissions')) aria-current="page" @endif>
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                <span>{{ __('ui.permissions_guide') }}</span>
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="mt-2">
                            @csrf
                            <button class="control w-full">{{ __('ui.logout') }}</button>
                        </form>
                    @endauth
                @else
                    @foreach ([
                        ['home', request()->routeIs('home'), __('ui.overview'), 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
                        ['browse.index', request()->routeIs('browse.*', 'subjects.show'), __('ui.browse'), 'M4 5a3 3 0 0 1 3-3h13v19H7a3 3 0 0 1-3-3z M4 17a3 3 0 0 1 3-3h13 M8 7h8'],
                        ['uploads.index', request()->routeIs('uploads.index', 'materials.watch'), __('ui.latest'), 'M7 3h7l5 5v13H5V3z M14 3v6h5 M8 13h8 M8 17h6'],
                    ] as [$destination, $active, $label, $icon])
                        <a href="{{ route($destination) }}" @class(['is-active' => $active])
                           @if ($active) aria-current="page" @endif>
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                            <span>{{ $label }}</span>
                        </a>
                    @endforeach
                    @auth
                        <a href="{{ route('staff') }}">{{ __('ui.staff') }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="control w-full">{{ __('ui.logout') }}</button>
                        </form>
                    @endauth
                @endif
            </nav>
            <div class="sidebar-controls flex items-center gap-2">
                <form method="POST" action="{{ route('locale') }}">
                    @csrf
                    <button class="control" name="locale" value="{{ app()->isLocale('km') ? 'en' : 'km' }}" aria-label="{{ __('ui.language') }}">
                        {{ app()->isLocale('km') ? 'EN' : 'ខ្មែរ' }}
                    </button>
                </form>
                <button type="button" class="control" @click="dark = !dark; localStorage.setItem('salashare-theme', dark ? 'dark' : 'light')" :aria-pressed="dark" aria-label="Dark mode">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">
                        <path x-show="!dark" d="M20 15.4A8.5 8.5 0 0 1 8.6 4 8.5 8.5 0 1 0 20 15.4Z"/>
                        <circle x-show="dark" cx="12" cy="12" r="4"/>
                        <path x-show="dark" d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.4 1.4m11.2 11.2L19 19M5 19l1.4-1.4M17.6 6.4 19 5"/>
                    </svg>
                </button>
                @if ($inStaffArea)
                    @auth
                        <form method="POST" action="{{ route('logout') }}" class="mobile-only-control">
                            @csrf
                            <button class="control" aria-label="{{ __('ui.logout') }}" title="{{ __('ui.logout') }}">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9"/>
                                </svg>
                            </button>
                        </form>
                    @endauth
                @endif
            </div>
        </aside>

        <main id="home" @class(['workspace grid content-start gap-7', 'workspace-wide' => ! View::hasSection('discovery')])>
            @if (session('status'))
                <p class="panel p-4" role="status">{{ session('status') }}</p>
            @endif
            @yield('content')
        </main>
        @yield('discovery')
    </div>

    {{-- Mobile App Bottom Navigation (<= 640px) --}}
    <nav class="bottom-nav" aria-label="Mobile navigation">
        @if ($inStaffArea)
            @auth
                @php($mobileUser = auth()->user())
                @if ($mobileUser->isAdmin())
                    @foreach ([
                        [route('staff'), request()->routeIs('staff', 'admin.dashboard'), app()->isLocale('km') ? 'ទំព័រដើម' : 'Admin', 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
                        [route('admin.catalog.index', 'subjects'), request()->routeIs('admin.catalog.*'), app()->isLocale('km') ? 'មុខវិជ្ជា' : 'Subjects', 'M7 3h7l5 5v13H5V3z M14 3v6h5'],
                        [route('admin.assignments.index'), request()->routeIs('admin.assignments.*'), app()->isLocale('km') ? 'ចាត់តាំង' : 'Assign', 'M8 2v4 M16 2v4 M3 10h18 M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z'],
                        [route('staff.materials.index'), request()->routeIs('staff.materials.*'), app()->isLocale('km') ? 'ឯកសារ' : 'Files', 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6'],
                        [route('admin.activity.index'), request()->routeIs('admin.activity.*'), app()->isLocale('km') ? 'កំណត់ហេតុ' : 'Logs', 'M12 8v4l3 3 M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5'],
                    ] as [$href, $active, $label, $icon])
                        <a href="{{ $href }}" @class(['bottom-nav-item', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                            <span>{{ $label }}</span>
                        </a>
                    @endforeach
                @elseif ($mobileUser->managesFaculty())
                    @foreach ([
                        [route('admin.users.index'), request()->routeIs('admin.users.*'), app()->isLocale('km') ? 'បុគ្គលិក' : 'Staff', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'],
                        [route('admin.assignments.index'), request()->routeIs('admin.assignments.*'), app()->isLocale('km') ? 'ចាត់តាំង' : 'Assign', 'M8 2v4 M16 2v4 M3 10h18 M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z'],
                        [route('staff.permissions'), request()->routeIs('staff.permissions'), app()->isLocale('km') ? 'សិទ្ធិ' : 'Guide', 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z'],
                    ] as [$href, $active, $label, $icon])
                        <a href="{{ $href }}" @class(['bottom-nav-item', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                            <span>{{ $label }}</span>
                        </a>
                    @endforeach
                @else
                    <a href="{{ route('staff.materials.index') }}" @class(['bottom-nav-item', 'is-active' => request()->routeIs('staff.materials.*')]) @if (request()->routeIs('staff.materials.*')) aria-current="page" @endif>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6"/></svg>
                        <span>{{ __('ui.materials') }}</span>
                    </a>
                    <a href="{{ route('staff.permissions') }}" @class(['bottom-nav-item', 'is-active' => request()->routeIs('staff.permissions')]) @if (request()->routeIs('staff.permissions')) aria-current="page" @endif>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        <span>{{ __('ui.permissions_guide') }}</span>
                    </a>
                @endif
            @endauth
        @else
            @foreach ([
                ['home', request()->routeIs('home'), __('ui.overview'), 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
                ['browse.index', request()->routeIs('browse.*', 'subjects.show'), __('ui.browse'), 'M4 5a3 3 0 0 1 3-3h13v19H7a3 3 0 0 1-3-3z M4 17a3 3 0 0 1 3-3h13 M8 7h8'],
                ['uploads.index', request()->routeIs('uploads.index', 'materials.watch'), __('ui.latest'), 'M7 3h7l5 5v13H5V3z M14 3v6h5 M8 13h8 M8 17h6'],
            ] as [$destination, $active, $label, $icon])
                <a href="{{ route($destination) }}" @class(['bottom-nav-item', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
            @auth
                <a href="{{ route('staff') }}" class="bottom-nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span>{{ __('ui.staff') }}</span>
                </a>
            @endauth
        @endif
    </nav>

    <div x-data="{
             open: false,
             message: '',
             targetForm: null,
             accept() {
                 const form = this.targetForm;
                 this.open = false;
                 this.targetForm = null;
                 if (form) form.submit();
             }
         }"
         @confirm-action.window="targetForm = $event.detail.form; message = $event.detail.message; open = true"
         @keydown.escape.window="open = false"
         x-show="open"
         x-cloak
         class="modal-backdrop"
         role="alertdialog"
         aria-modal="true"
         aria-labelledby="confirm-modal-title">
        <div class="modal-overlay" aria-hidden="true" @click="open = false"></div>
        <div class="modal-panel panel max-w-md">
            <div class="modal-header">
                <h2 id="confirm-modal-title" class="text-lg font-bold tracking-tight">{{ __('ui.confirm_remove') }}</h2>
                <button type="button" class="control modal-close" @click="open = false" aria-label="{{ __('ui.close') }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <p class="muted text-sm leading-relaxed" x-text="message"></p>
                <div class="assign-footer-actions justify-end pt-2">
                    <button type="button" class="control px-4 text-sm font-semibold" @click="open = false">{{ __('ui.cancel') }}</button>
                    <button type="button" class="action-button confirm-danger-btn px-5" @click="accept()">{{ __('ui.remove') }}</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
