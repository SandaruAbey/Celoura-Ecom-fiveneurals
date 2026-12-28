<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\PaymentOption;

class PaymentOptionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $paymentOptions = [
            ['name' => 'Cash on Delivery', 'slug' => 'cash_on_delivery', 'is_active' => true],
            ['name' => 'Payhere', 'slug' => 'payhere', 'is_active' => true],
            ['name' => 'Stripe', 'slug' => 'stripe', 'is_active' => true],
        ];

        foreach ($paymentOptions as $option) {
            PaymentOption::updateOrCreate(
                ['slug' => $option['slug']],
                $option
            );
        }

        echo "Payment options seeded successfully.\n";
    }
}
