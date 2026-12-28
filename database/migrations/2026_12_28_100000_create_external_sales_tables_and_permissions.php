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
        if (! Schema::hasTable('sales_platforms')) {
            Schema::create('sales_platforms', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('slug', 120)->unique();
                $table->string('color', 20)->default('#2563EB');
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            DB::table('sales_platforms')->insert([
                [
                    'name' => 'Amazon',
                    'slug' => 'amazon',
                    'color' => '#D97706',
                    'description' => 'Amazon marketplace orders',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Daraz',
                    'slug' => 'daraz',
                    'color' => '#EA580C',
                    'description' => 'Daraz marketplace orders',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (! Schema::hasTable('external_sales')) {
            Schema::create('external_sales', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sales_platform_id')->constrained('sales_platforms')->restrictOnDelete();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
                $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
                $table->string('variant_label', 255)->nullable();
                $table->unsignedInteger('quantity');
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->date('sold_at');
                $table->string('external_order_ref', 120)->nullable();
                $table->text('notes')->nullable();
                $table->boolean('stock_deducted')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['sales_platform_id', 'sold_at']);
                $table->index(['product_id', 'sold_at']);
            });
        }

        if (Schema::hasTable('system_plans')) {
            $plans = DB::table('system_plans')->get();
            foreach ($plans as $plan) {
                $flags = json_decode((string) $plan->feature_flags, true);
                if (! is_array($flags)) {
                    $flags = [];
                }
                if (! array_key_exists('external_sales', $flags)) {
                    $flags['external_sales'] = true;
                    DB::table('system_plans')->where('id', $plan->id)->update([
                        'feature_flags' => json_encode($flags),
                    ]);
                }
            }
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $permNames = [
                'sales_platform_management',
                'view_sales_platform_management',
                'create_sales_platform_management',
                'update_sales_platform_management',
                'delete_sales_platform_management',
                'external_sale_management',
                'view_external_sale_management',
                'create_external_sale_management',
                'update_external_sale_management',
                'delete_external_sale_management',
                'report_external_sale_management',
                'export_external_sale_management',
            ];

            $perms = [];
            foreach ($permNames as $perm) {
                $perms[] = Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            }

            $roles = Role::where('guard_name', 'web')->get();
            foreach ($roles as $role) {
                if ($role->name === 'superadmin' || $role->name === 'admin') {
                    $role->givePermissionTo($perms);
                }
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('external_sales');
        Schema::dropIfExists('sales_platforms');
    }
};
