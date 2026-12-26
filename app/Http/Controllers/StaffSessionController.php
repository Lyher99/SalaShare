<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffSessionController extends Controller
{
    public function store(Request $request, ActivityLogger $activity): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string']]);
        $credentials['email'] = Str::lower($credentials['email']);
        $key = 'staff-login:'.$credentials['email'].'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $activity->record(
                'auth.login_throttled',
                'Sign-in rate limited for '.$credentials['email'],
                'user',
                null,
                ['email' => $credentials['email']],
                request: $request,
            );

            throw ValidationException::withMessages(['email' => __('auth.throttle', [
                'seconds' => RateLimiter::availableIn($key),
            ])]);
        }

        if (! Auth::attempt($credentials + ['is_active' => true])) {
            RateLimiter::hit($key, 60);
            $activity->record(
                'auth.login_failed',
                'Failed sign-in attempt for '.$credentials['email'],
                'user',
                null,
                ['email' => $credentials['email']],
                request: $request,
            );

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $activity->record(
            'auth.login',
            'Signed in to staff workspace',
            'user',
            $request->user()->id,
            ['email' => $request->user()->email],
            actor: $request->user(),
            request: $request,
        );

        return redirect()->intended(route('staff'));
    }

    public function destroy(Request $request, ActivityLogger $activity): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $activity->record(
                'auth.logout',
                'Signed out of staff workspace',
                'user',
                $user->id,
                ['email' => $user->email],
                actor: $user,
                request: $request,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
