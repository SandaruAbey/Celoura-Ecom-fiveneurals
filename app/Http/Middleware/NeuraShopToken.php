<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NeuraShopToken
{
    /**
     * Authenticate Neura Commerce Interface requests with the configured bearer token.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = trim((string) config('neura.shop_token', ''));
        $provided = (string) $request->bearerToken();

        if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'error' => 'missing or invalid bearer token',
            ], 401);
        }

        return $next($request);
    }
}
