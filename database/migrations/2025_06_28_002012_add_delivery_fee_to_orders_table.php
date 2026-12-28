<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('sub_total_amount', 10, 2)->default(0.00)->after('total_amount')->comment('Sub total amount before delivery fee');
            $table->decimal('delivery_fee', 10, 2)->default(0.00)->after('sub_total_amount')->comment('Delivery fee for the order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('sub_total_amount');
            $table->dropColumn('delivery_fee');
        });
    }
};
