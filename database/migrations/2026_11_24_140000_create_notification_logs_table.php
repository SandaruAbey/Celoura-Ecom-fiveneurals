<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_id')->nullable()->index();
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_email')->nullable()->index();
            $table->string('recipient_name')->nullable();
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('target_type', 30)->default('user'); // user, role, permission, all, email
            $table->string('target_value')->nullable();
            $table->string('channel', 20)->index(); // email, push
            $table->string('category', 40)->default('general')->index();
            $table->string('title');
            $table->text('message');
            $table->string('action_text', 100)->nullable();
            $table->string('action_url', 500)->nullable();
            $table->string('status', 20)->default('queued')->index(); // queued, sent, failed
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        // Register new granular notification permissions and assign them strictly by existing permission (never by role ID).
        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $newPermissions = [
                'logs_notification_management',
                'resend_notification_management',
            ];

            foreach ($newPermissions as $permissionName) {
                Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web',
                ]);
            }

            // Grant to any role that already holds manual_notification_management.
            $rolesWithManualAccess = Role::whereHas('permissions', function ($query) {
                $query->where('name', 'manual_notification_management');
            })->get();

            foreach ($rolesWithManualAccess as $role) {
                $role->givePermissionTo($newPermissions);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
