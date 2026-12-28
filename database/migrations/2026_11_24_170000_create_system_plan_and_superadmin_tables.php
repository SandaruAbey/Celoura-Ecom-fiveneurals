<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('system_plans')) {
            Schema::create('system_plans', function (Blueprint $table) {
                $table->id();
                $table->string('plan_name')->default('Standard Plan');
                $table->decimal('plan_price', 12, 2)->default(0);
                $table->string('billing_cycle', 32)->default('monthly');
                $table->date('cycle_start_date')->nullable();
                $table->date('cycle_end_date')->nullable();
                $table->unsignedInteger('max_users_monthly')->nullable();
                $table->unsignedInteger('max_users_total')->nullable();
                $table->unsignedInteger('max_products_monthly')->nullable();
                $table->unsignedInteger('max_products_total')->nullable();
                $table->json('feature_flags')->nullable();
                $table->string('payment_status', 32)->default('paid');
                $table->timestamp('last_paid_at')->nullable();
                $table->decimal('last_paid_amount', 12, 2)->nullable();
                $table->date('next_due_date')->nullable();
                $table->string('payment_reference')->nullable();
                $table->text('payment_notes')->nullable();
                $table->boolean('is_suspended')->default(false);
                $table->text('suspension_message')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('system_plan_payments')) {
            Schema::create('system_plan_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('system_plan_id')->constrained('system_plans')->cascadeOnDelete();
                $table->decimal('amount', 12, 2);
                $table->string('currency_code', 10)->default('LKR');
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->date('paid_at');
                $table->string('status', 32)->default('paid');
                $table->string('payment_method', 64)->nullable();
                $table->string('reference')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('system_plans') && DB::table('system_plans')->count() === 0) {
            $now = now();
            DB::table('system_plans')->insert([
                'plan_name' => 'Standard Plan',
                'plan_price' => 0,
                'billing_cycle' => 'monthly',
                'cycle_start_date' => $now->copy()->startOfMonth()->toDateString(),
                'cycle_end_date' => $now->copy()->endOfMonth()->toDateString(),
                'feature_flags' => json_encode([
                    'orders' => true,
                    'products' => true,
                    'categories' => true,
                    'collections' => true,
                    'variations' => true,
                    'customers' => true,
                    'finance' => true,
                    'notifications' => true,
                    'search_terms' => true,
                    'configurations' => true,
                    'activity_logs' => true,
                    'users' => true,
                    'roles' => true,
                    'csv_exports' => true,
                ]),
                'payment_status' => 'paid',
                'next_due_date' => $now->copy()->endOfMonth()->toDateString(),
                'is_suspended' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Seed superadmin permissions and role (zero hardcoded role IDs).
        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            foreach (['superadmin_management', 'view_superadmin_management', 'update_superadmin_management'] as $perm) {
                Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            }

            $superRole = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
            $superRole->syncPermissions(Permission::where('guard_name', 'web')->get());

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('system_plan_payments');
        Schema::dropIfExists('system_plans');
    }
};
