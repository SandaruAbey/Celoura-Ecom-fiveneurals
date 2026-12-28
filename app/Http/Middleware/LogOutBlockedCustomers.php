<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Login already refuses a blocked customer or suspended staff member. This also ends a session that was open
 * when they were blocked, suspended or removed, so they cannot carry on until it expires.
 */
class LogOutBlockedCustomers
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && ($user->is_blocked || $user->trashed())) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => __('Your account is currently restricted. Please contact the customer support for further assistance.'),
            ]);
        }

        return $next($request);
    }
}
