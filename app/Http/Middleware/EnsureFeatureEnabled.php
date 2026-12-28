<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        if (systemControl()->featureEnabled($feature, $request->user())) {
            return $next($request);
        }

        $meta = \App\Support\SystemControl::FEATURES[$feature] ?? ['label' => ucfirst(str_replace('_', ' ', $feature))];

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "{$meta['label']} is currently disabled on your plan.",
            ], 403);
        }

        return response()->view('errors.feature_disabled', [
            'featureName' => $meta['label'],
            'plan' => systemControl()->plan(),
        ], 403);
    }
}
