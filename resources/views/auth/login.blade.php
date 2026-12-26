@extends('layouts.salashare')

@section('title', __('ui.login'))

@section('content')
    <div class="login-stage">
        <div class="login-shell panel">
            <aside class="login-brand hero relative isolate hidden overflow-hidden lg:flex lg:flex-col lg:justify-between">
                <div class="hero-art" aria-hidden="true"><i></i><i></i><i></i></div>
                <div class="relative z-10 grid gap-4">
                    <span class="login-badge">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="4" y="11" width="16" height="10" rx="2"/>
                            <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                        </svg>
                        <span>{{ __('ui.login_staff_only') }}</span>
                    </span>
                    <h2 class="text-3xl font-bold tracking-tight">Sala<span class="accent">Share</span></h2>
                    <p class="muted max-w-sm text-sm leading-relaxed">{{ __('ui.login_subtitle') }}</p>
                </div>

                <div class="login-note relative z-10 grid gap-3">
                    <p class="muted text-xs leading-relaxed">{{ __('ui.login_student_note') }}</p>
                    <a href="{{ route('home') }}" class="login-back-link">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5m6 6-6-6 6-6"/>
                        </svg>
                        <span>{{ __('ui.back_to_library') }}</span>
                    </a>
                </div>
            </aside>

            <section class="login-form-panel"
                     aria-labelledby="login-heading"
                     x-data="{ showPassword: false, submitting: false }"
                     @pageshow.window="submitting = false">
                <header class="grid gap-2">
                    <p class="accent text-xs font-semibold tracking-wide uppercase lg:hidden">{{ __('ui.login_staff_only') }}</p>
                    <h1 id="login-heading" class="text-2xl font-bold tracking-tight sm:text-3xl">{{ __('ui.login') }}</h1>
                    <p class="muted text-sm leading-relaxed">{{ __('ui.login_subtitle') }}</p>
                </header>

                @if ($errors->any())
                    <div id="login-errors" role="alert" class="login-errors">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 8v4m0 4h.01"/>
                        </svg>
                        <ul class="grid gap-1 text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST"
                      action="{{ route('login.store') }}"
                      class="form-grid"
                      @submit="submitting = true">
                    @csrf

                    <div class="field-group">
                        <label for="login-email">{{ __('ui.email') }}</label>
                        <div class="input-wrapper">
                            <span class="input-icon" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <path d="m3 7 9 6 9-6"/>
                                </svg>
                            </span>
                            <input id="login-email"
                                   class="has-leading-icon"
                                   type="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   placeholder="{{ __('ui.email_placeholder') }}"
                                   required
                                   autofocus
                                   autocomplete="username"
                                   @if ($errors->has('email')) aria-invalid="true" aria-describedby="login-errors" @endif>
                        </div>
                    </div>

                    <div class="field-group">
                        <label for="login-password">{{ __('ui.password') }}</label>
                        <div class="input-wrapper">
                            <span class="input-icon" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="4" y="11" width="16" height="10" rx="2"/>
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                                </svg>
                            </span>
                            <input id="login-password"
                                   class="has-leading-icon has-trailing-action"
                                   :type="showPassword ? 'text' : 'password'"
                                   name="password"
                                   placeholder="{{ __('ui.password_placeholder') }}"
                                   required
                                   autocomplete="current-password"
                                   @if ($errors->has('password')) aria-invalid="true" aria-describedby="login-errors" @endif>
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
                    </div>

                    <button type="submit" class="action-button login-submit w-full gap-2" :disabled="submitting">
                        <svg x-show="submitting" x-cloak class="login-spinner" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M12 3a9 9 0 1 0 9 9"/>
                        </svg>
                        <span x-text="submitting ? @js(__('ui.signing_in')) : @js(__('ui.login'))">{{ __('ui.login') }}</span>
                    </button>
                </form>

                <div class="grid gap-3 border-t border-[var(--border)] pt-4 lg:hidden">
                    <p class="muted text-xs leading-relaxed">{{ __('ui.login_student_note') }}</p>
                    <a href="{{ route('home') }}" class="login-back-link">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5m6 6-6-6 6-6"/>
                        </svg>
                        <span>{{ __('ui.back_to_library') }}</span>
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
