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
        if (! Schema::hasTable('couriers')) {
            Schema::create('couriers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('tracking_url', 255)->nullable();
                $table->string('phone', 60)->nullable();
                $table->string('notes', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $now = now();
            DB::table('couriers')->insert([
                [
                    'name' => 'Domex Courier',
                    'tracking_url' => 'https://www.domex.lk/',
                    'phone' => '+94 11 775 9759',
                    'notes' => 'Islandwide express delivery (1–3 business days)',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Prompt Xpress',
                    'tracking_url' => 'https://www.promptxpress.lk/TrackItem.aspx',
                    'phone' => '+94 11 267 7677',
                    'notes' => 'Islandwide parcel tracking with waybill number',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Pronto Lanka',
                    'tracking_url' => 'https://www.prontolanka.lk/',
                    'phone' => '+94 11 243 0430',
                    'notes' => 'Domestic courier delivery',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'DHL Express',
                    'tracking_url' => 'https://www.dhl.com/lk-en/home/tracking.html',
                    'phone' => '+94 11 230 4304',
                    'notes' => 'International priority courier',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'courier_id')) {
                    $table->foreignId('courier_id')->nullable()->after('delivery_option_name')->constrained('couriers')->nullOnDelete();
                }
                if (! Schema::hasColumn('orders', 'courier_name')) {
                    $table->string('courier_name', 120)->nullable()->after('courier_id');
                }
                if (! Schema::hasColumn('orders', 'tracking_number')) {
                    $table->string('tracking_number', 120)->nullable()->after('courier_name');
                }
                if (! Schema::hasColumn('orders', 'courier_tracking_url')) {
                    $table->string('courier_tracking_url', 255)->nullable()->after('tracking_number');
                }
                if (! Schema::hasColumn('orders', 'courier_notes')) {
                    $table->string('courier_notes', 500)->nullable()->after('courier_tracking_url');
                }
            });
        }

        if (Schema::hasTable('reviews')) {
            Schema::table('reviews', function (Blueprint $table) {
                if (! Schema::hasColumn('reviews', 'parent_id')) {
                    $table->foreignId('parent_id')->nullable()->after('product_id')->constrained('reviews')->cascadeOnDelete();
                }
                $table->unsignedTinyInteger('rating')->nullable()->change();
            });
        }

        if (Schema::hasTable('system_plans')) {
            $plans = DB::table('system_plans')->get();
            foreach ($plans as $plan) {
                $flags = json_decode((string) $plan->feature_flags, true);
                if (! is_array($flags)) {
                    $flags = [];
                }
                $changed = false;
                foreach (['couriers', 'reviews'] as $fKey) {
                    if (! array_key_exists($fKey, $flags)) {
                        $flags[$fKey] = true;
                        $changed = true;
                    }
                }
                if ($changed) {
                    DB::table('system_plans')->where('id', $plan->id)->update([
                        'feature_flags' => json_encode($flags),
                    ]);
                }
            }
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $permNames = [
                'courier_management',
                'view_courier_management',
                'create_courier_management',
                'update_courier_management',
                'delete_courier_management',
                'review_management',
                'view_review_management',
                'reply_review_management',
                'delete_review_management',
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
        if (Schema::hasTable('reviews') && Schema::hasColumn('reviews', 'parent_id')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->dropConstrainedForeignId('parent_id');
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (Schema::hasColumn('orders', 'courier_id')) {
                    $table->dropConstrainedForeignId('courier_id');
                }
                foreach (['courier_name', 'tracking_number', 'courier_tracking_url', 'courier_notes'] as $col) {
                    if (Schema::hasColumn('orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('couriers');
    }
};
