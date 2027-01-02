<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pickup_stores')) {
            Schema::create('pickup_stores', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->text('address');
                $table->string('phone', 40)->nullable();
                $table->string('hours', 120)->nullable();
                $table->string('map_url', 500)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'pickup_store_id')) {
                    $table->foreignId('pickup_store_id')->nullable()->after('order_type')->constrained('pickup_stores')->nullOnDelete();
                }
                if (! Schema::hasColumn('orders', 'pickup_store_name')) {
                    $table->string('pickup_store_name', 120)->nullable()->after('pickup_store_id');
                }
                if (! Schema::hasColumn('orders', 'pickup_store_address')) {
                    $table->text('pickup_store_address')->nullable()->after('pickup_store_name');
                }
                if (! Schema::hasColumn('orders', 'pickup_store_map_url')) {
                    $table->string('pickup_store_map_url', 500)->nullable()->after('pickup_store_address');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (Schema::hasColumn('orders', 'pickup_store_id')) {
                    $table->dropConstrainedForeignId('pickup_store_id');
                }
                $cols = array_filter(['pickup_store_name', 'pickup_store_address', 'pickup_store_map_url'], fn (string $c) => Schema::hasColumn('orders', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        Schema::dropIfExists('pickup_stores');
    }
};
