<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends BaseModel
{
    protected $fillable = [
        'site_name',
        'self_registration_enable',
        'forgot_password_enable',
        'admin_approvel_for_new_user',
        'delete_own_profile',
        'restore_users',
        'enable_recaptcha',
        'recaptcha_site_key',
        'recaptcha_secret_key',
        'logo',
        'logo_white',
        'customer_reviews',
        'google_signin_enable',
        'google_client_id',
        'google_client_secret',
        'google_redirect_uri',
        'nav_bg_color',
        'nav_text_color',
        'nav_brand_text_color',
        'accent_color',
        'site_primary_color',
        'site_accent_color',
        'site_navbar_bg',
        'site_brand_name_color',
        'email_header_bg',
        'email_header_text',
        'email_accent_color',
    ];
}
