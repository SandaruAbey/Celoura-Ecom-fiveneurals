<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Visitors and customers can use the cart. Staff accounts cannot.
 */
class CheckShopper
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->hasRole('user')) {
            abort(403, 'Staff accounts cannot use the cart.');
        }

        return $next($request);
    }
}
