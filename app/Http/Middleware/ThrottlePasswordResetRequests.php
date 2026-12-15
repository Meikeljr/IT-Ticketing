<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ThrottlePasswordResetRequests
{
    /**
     * Limit password reset link requests to three per hour per email and IP.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post') && $request->routeIs('password.email')) {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            if (RateLimiter::tooManyAttempts($key, 3)) {
                abort(429, 'Terlalu banyak permintaan reset password. Coba lagi nanti.');
            }

            RateLimiter::hit($key, 3600);
        }

        return $next($request);
    }
}
