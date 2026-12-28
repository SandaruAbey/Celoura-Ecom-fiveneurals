<?php

namespace Tests;

use App\Models\Configuration;
use App\Models\Setting;

/**
 * The customer layout and auth screens read these two rows, which every real install has.
 * Laravel runs this method automatically for any test using the trait.
 */
trait SeedsSiteSettings
{
    protected function setUpSeedsSiteSettings(): void
    {
        Configuration::query()->delete();
        Configuration::forceCreate(['currancy' => 'AUD']);
        Setting::query()->delete();
        Setting::forceCreate(['enable_recaptcha' => false, 'self_registration_enable' => true, 'forgot_password_enable' => true, 'admin_approvel_for_new_user' => false]);
    }
}
