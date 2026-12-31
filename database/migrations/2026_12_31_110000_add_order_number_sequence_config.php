<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configurations', function (Blueprint $table) {
            if (! Schema::hasColumn('configurations', 'order_number_mode')) {
                $table->string('order_number_mode', 20)->default('random')->after('minimum_spent');
            }
            if (! Schema::hasColumn('configurations', 'order_number_prefix')) {
                $table->string('order_number_prefix', 20)->default('ORD')->after('order_number_mode');
            }
            if (! Schema::hasColumn('configurations', 'order_number_next')) {
                $table->unsignedBigInteger('order_number_next')->default(1)->after('order_number_prefix');
            }
            if (! Schema::hasColumn('configurations', 'order_number_padding')) {
                $table->unsignedTinyInteger('order_number_padding')->default(5)->after('order_number_next');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'order_number')) {
                $table->string('order_number', 64)->nullable()->unique()->after('reference_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'order_number')) {
                $table->dropUnique(['order_number']);
                $table->dropColumn('order_number');
            }
        });

        Schema::table('configurations', function (Blueprint $table) {
            foreach (['order_number_padding', 'order_number_next', 'order_number_prefix', 'order_number_mode'] as $col) {
                if (Schema::hasColumn('configurations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
