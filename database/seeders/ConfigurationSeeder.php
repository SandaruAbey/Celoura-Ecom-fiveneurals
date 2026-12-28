<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Configuration;
use App\Models\DeliveryOption;

class ConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Configuration::updateOrCreate(
            ['id' => 1],  
            [
                'currancy' => 'LKR',
                'paymeny_options' => '',
                'support_help_center' => 'http://127.0.0.1:8000/',
                'support_email' => 'support@example.com',
                'support_phone' => '+94770000000',
                'hero_title' => 'Fresh Organic Products from Ceylon',
                'hero_description' => "Discover premium spices, teas, and tropical fruits sourced directly from Sri Lanka's finest organic farms.",
                'hero_image' => 'hero_banner_image.webp',
                'hero_image_title' => 'Premium Quality Products',
                'hero_image_description' =>  'Authentic • Trusted • Delivered Fresh',
                'hero_image_link' => ''
            ]
        );

        echo "Configuration seeded successfully.\n";

        DeliveryOption::updateOrCreate(
            ['id' => 1],  
            [
                'name' => 'Standard Delivery',
                'price' => 350.00,
                'is_active' => 1,
            ]
        );

        echo "DeliveryOption seeded successfully.\n";
    }
}
