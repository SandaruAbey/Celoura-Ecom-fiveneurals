<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingsSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Setting::updateOrCreate(
            ['id' => 1],  
            [
                'site_name' => 'My Store',
                'self_registration_enable' => 1,
                'forgot_password_enable' => 1,
                'admin_approvel_for_new_user' => 0,
                'delete_own_profile' => 0,
                'restore_users' => 1,
                'customer_reviews' => 1,
            ]
        );

        echo "Settings seeded successfully.\n";
    }
}
