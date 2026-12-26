<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ActiveStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->is_active) {
            if ($request->user()) {
                app(ActivityLogger::class)->record(
                    'auth.logout',
                    'Force signed out deactivated account',
                    'user',
                    $request->user()->id,
                    ['reason' => 'deactivated'],
                    actor: $request->user(),
                    request: $request,
                );
            }
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
