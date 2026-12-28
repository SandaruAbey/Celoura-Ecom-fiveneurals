<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['superadmin_management', 'view_superadmin_management', 'update_superadmin_management'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $role->syncPermissions(Permission::where('guard_name', 'web')->get());

        $email = env('SUPERADMIN_EMAIL') ?: 'superadmin@fiveneurals.com';
        $password = env('SUPERADMIN_PASSWORD') ?: 'SuperAdmin@123';

        $user = User::withTrashed()->firstOrNew(['email' => $email]);
        if ($user->trashed()) {
            $user->restore();
        }
        if (! $user->exists) {
            $user->name = 'FiveNeurals Super Admin';
            $user->password = Hash::make($password);
            $user->email_verified_at = now();
            $user->is_blocked = false;
            $user->save();
        }

        if (! $user->hasRole('superadmin')) {
            $user->assignRole($role);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info("Superadmin ready: {$email}");
    }
}
