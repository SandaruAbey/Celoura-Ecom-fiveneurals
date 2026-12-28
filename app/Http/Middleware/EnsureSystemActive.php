<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSystemActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! systemControl()->isSuspended()) {
            return $next($request);
        }

        // Always allow Super Admin, authentication endpoints, and Super Admin console.
        if (systemControl()->isSuperAdmin($request->user())) {
            return $next($request);
        }

        if ($request->is('login', 'logout', 'forgot-password', 'reset-password*', 'superadmin*')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => systemControl()->plan()->suspension_message
                    ?: 'This system is temporarily suspended due to subscription status. Please contact FiveNeurals.',
            ], 503);
        }

        return response()->view('errors.suspended', [
            'plan' => systemControl()->plan(),
        ], 503);
    }
}
