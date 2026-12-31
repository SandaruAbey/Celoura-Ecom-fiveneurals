<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuration extends Model
{
    protected $fillable = [
        'currancy',
        'paymeny_options',
        'direct_payment_instructions',
        'support_help_center',
        'support_email',
        'support_phone',
        'facebook_url',
        'twitter_url',
        'instagram_url',
        'linkedin_url',
        'youtube_url',
        'tiktok_url',
        'whatsapp_number',
        'minimum_spent',
        'order_number_mode',
        'order_number_prefix',
        'order_number_next',
        'order_number_padding',
        'order_number_pattern',
        'delivery_fee',
        'hero_title',
        'hero_description',
        'hero_image',
        'hero_image_title',
        'hero_image_description',
        'hero_image_link'
    ];
}
