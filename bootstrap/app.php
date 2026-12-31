<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CheckRegistrationEnabled;
use App\Http\Middleware\CheckForgotPasswordEnabled;
use App\Http\Middleware\checkNotUser;
use App\Http\Middleware\VerifyCsrfToken;
use App\Http\Middleware\checkUser;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpFoundation\Request; 

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            \Illuminate\Support\Facades\Route::prefix('neura/v1')
                ->group(base_path('routes/neura.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            VerifyCsrfToken::class,
            \App\Http\Middleware\LogOutBlockedCustomers::class,
            \App\Http\Middleware\EnsurePasswordChanged::class,
            \App\Http\Middleware\ResolveCurrency::class,
            \App\Http\Middleware\EnsureSystemActive::class,
        ]);
        $middleware->alias([
            'permission' => CheckPermission::class,
            'feature' => \App\Http\Middleware\EnsureFeatureEnabled::class,
            'check.registration' => CheckRegistrationEnabled::class,
            'check.forgotPassword' => CheckForgotPasswordEnabled::class,
            'check.not.user' => checkNotUser::class,
            'check.user' => checkUser::class,
            'check.shopper' => \App\Http\Middleware\CheckShopper::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // A form left open past the session's life. The framework turns this into a 419 before the callbacks run.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            return redirect()->back()
                ->withInput($request->except(['_token', 'password', 'password_confirmation', 'current_password']))
                ->with('warning', 'That page had been open for a while, so nothing was sent. Please try again.');
        });
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('neura/*') || $request->expectsJson()) {
                return response()->json(['error' => 'Not found.'], 404);
            }

            return response()->view('errors.404', status: 404);
        });
    })
    ->create();
