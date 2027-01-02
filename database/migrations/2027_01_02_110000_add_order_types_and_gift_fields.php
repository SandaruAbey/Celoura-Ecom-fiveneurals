<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('configurations')) {
            Schema::table('configurations', function (Blueprint $table) {
                if (! Schema::hasColumn('configurations', 'enable_gift_order')) {
                    $table->boolean('enable_gift_order')->default(true)->after('order_number_pattern');
                }
                if (! Schema::hasColumn('configurations', 'enable_self_order')) {
                    $table->boolean('enable_self_order')->default(true)->after('enable_gift_order');
                }
                if (! Schema::hasColumn('configurations', 'enable_store_pickup')) {
                    $table->boolean('enable_store_pickup')->default(false)->after('enable_self_order');
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'order_type')) {
                    $table->string('order_type', 20)->default('self')->after('order_number');
                }
                if (! Schema::hasColumn('orders', 'gift_sender_first_name')) {
                    $table->string('gift_sender_first_name', 100)->nullable()->after('order_type');
                }
                if (! Schema::hasColumn('orders', 'gift_sender_last_name')) {
                    $table->string('gift_sender_last_name', 100)->nullable()->after('gift_sender_first_name');
                }
                if (! Schema::hasColumn('orders', 'gift_sender_phone')) {
                    $table->string('gift_sender_phone', 40)->nullable()->after('gift_sender_last_name');
                }
                if (! Schema::hasColumn('orders', 'gift_sender_email')) {
                    $table->string('gift_sender_email', 150)->nullable()->after('gift_sender_phone');
                }
                if (! Schema::hasColumn('orders', 'gift_anonymous')) {
                    $table->boolean('gift_anonymous')->default(false)->after('gift_sender_email');
                }
                if (! Schema::hasColumn('orders', 'gift_message')) {
                    $table->text('gift_message')->nullable()->after('gift_anonymous');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                $cols = array_filter([
                    'order_type',
                    'gift_sender_first_name',
                    'gift_sender_last_name',
                    'gift_sender_phone',
                    'gift_sender_email',
                    'gift_anonymous',
                    'gift_message',
                ], fn (string $c) => Schema::hasColumn('orders', $c));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('configurations')) {
            Schema::table('configurations', function (Blueprint $table) {
                $cols = array_filter([
                    'enable_gift_order',
                    'enable_self_order',
                    'enable_store_pickup',
                ], fn (string $c) => Schema::hasColumn('configurations', $c));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
