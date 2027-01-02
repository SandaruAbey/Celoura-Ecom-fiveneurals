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
        'website_url',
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
        'enable_gift_order',
        'enable_self_order',
        'enable_store_pickup',
        'delivery_fee',
        'hero_title',
        'hero_description',
        'hero_image',
        'hero_image_title',
        'hero_image_description',
        'hero_image_link'
    ];

    protected $casts = [
        'enable_gift_order' => 'boolean',
        'enable_self_order' => 'boolean',
        'enable_store_pickup' => 'boolean',
    ];

    /**
     * Order types currently enabled for storefront checkout.
     *
     * @return list<string>
     */
    public function enabledOrderTypes(): array
    {
        $types = [];
        if ($this->enable_gift_order ?? true) {
            $types[] = 'gift';
        }
        if ($this->enable_self_order ?? true) {
            $types[] = 'self';
        }
        if (($this->enable_store_pickup ?? false)
            && \Illuminate\Support\Facades\Schema::hasTable('pickup_stores')
            && PickupStore::where('is_active', true)->exists()) {
            $types[] = 'pickup';
        }

        return $types !== [] ? $types : ['self'];
    }
}
