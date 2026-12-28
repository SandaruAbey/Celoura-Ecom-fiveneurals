<?php

namespace App\Providers;

use App\Support\GuestCart;
use Illuminate\Auth\Events\Login;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Outside a web request (emails, commands), prices are in the base currency.
        // ResolveCurrency replaces this with the customer's currency for each web request.
        $this->app->bind(\App\Support\Money::class, fn () => new \App\Support\Money(\App\Models\Currency::base()));
        $this->app->scoped(\App\Support\BrandSettings::class);
        $this->app->scoped(\App\Support\SystemControl::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Super Admin has full access to all permissions automatically.
        Gate::before(function ($user, $ability) {
            return method_exists($user, 'hasRole') && $user->hasRole('superadmin') ? true : null;
        });

        // Admin lists. Customer pages pass their own view to links().
        Paginator::useBootstrapFive();

        // Covers password and Google login alike.
        Event::listen(Login::class, fn (Login $event) => GuestCart::mergeInto($event->user));
        Event::listen(Login::class, fn (Login $event) => $event->user->forceFill(['last_login_at' => now()])->saveQuietly());

        try {
            $setting = \App\Models\Setting::latest()->first();
            if ($setting && $setting->google_signin_enable) {
                config([
                    'services.google.client_id' => $setting->google_client_id,
                    'services.google.client_secret' => $setting->google_client_secret,
                    'services.google.redirect' => $setting->google_redirect_uri,
                ]);
            }
        } catch (\Exception $e) {
            // Handle database connection errors or missing table during migration
        }
    }
}
