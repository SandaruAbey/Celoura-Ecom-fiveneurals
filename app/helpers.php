<?php

use App\Services\NotificationService;
use App\Support\BrandSettings;
use App\Support\Money;
use App\Support\SystemControl;

if (! function_exists('money')) {
    /**
     * Prices in the customer's currency, chosen by the ResolveCurrency middleware.
     */
    function money(): Money
    {
        return app(Money::class);
    }
}

if (! function_exists('notifier')) {
    /**
     * Centralized service for sending email and system push notifications.
     */
    function notifier(): NotificationService
    {
        return app(NotificationService::class);
    }
}

if (! function_exists('brand')) {
    /**
     * Dynamic branding settings (site name, logos, admin/website/email theme colors).
     */
    function brand(): BrandSettings
    {
        return app(BrandSettings::class);
    }
}

if (! function_exists('systemControl')) {
    /**
     * Super Admin platform control: plan limits, feature toggles, billing cycle, and client payment state.
     */
    function systemControl(): SystemControl
    {
        return app(SystemControl::class);
    }
}
