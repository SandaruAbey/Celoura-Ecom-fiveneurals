<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\ConfigurationSeeder;
use Database\Seeders\PaymentOptionsSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Support\Facades\Artisan;

class ProjectInit extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:project-init';

    protected $hidden = true;


    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Initialize the project';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Initializing the project...');

        $this->info('Running migrations...');
        Artisan::call('migrate', ['--force' => true]);

        $role = Role::firstOrCreate(['name' => 'admin']);

        $name = env('ADMIN_NAME') ?: 'Admin';
        $email = env('ADMIN_EMAIL') ?: 'admin@auth.com';
        $password = env('ADMIN_PASSWORD') ?: '123456';

        $this->info('Creating admin user...');
        $admin = User::firstOrCreate(
            ['email' => $email], 
            [
                'name' => $name,
                'password' => bcrypt($password),
                'profile_picture' => 'avt8.png',
                'email_verified_at' => now(),
            ]
        );

        if (!$admin->hasRole('admin')) {
            $admin->assignRole($role);
        }

        $this->info('Admin user created successfully!');
        $this->line("Name: $name");
        $this->line("Email: $email");

        $this->info('Created admin user...');

        $this->info('Seeding settings...');
        $settingsSeeder = new SettingsSeeder();
        $settingsSeeder->run();

        $this->info('Seeding configurations...');
        $configurationSeeder = new ConfigurationSeeder();
        $configurationSeeder->run();

        $this->info('Seeding roles and permissions...');
        $seeder = new RoleSeeder();
        $seeder->run();

        $this->info('Seeding superadmin account...');
        $superAdminSeeder = new SuperAdminSeeder();
        $superAdminSeeder->setCommand($this);
        $superAdminSeeder->run();

        $this->info('Seeding payment options...');
        $paymentOptionsSeeder = new PaymentOptionsSeeder();
        $paymentOptionsSeeder->run();
        $this->info('Seeding completed successfully!');
        
        $this->info('Project initialization completed successfully!');

        return 0;
    }
}
