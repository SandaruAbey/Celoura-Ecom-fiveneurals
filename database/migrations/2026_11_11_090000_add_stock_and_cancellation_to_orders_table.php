<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Whether this order's items are currently taken off stock, so cancelling and restoring never count twice.
            $table->boolean('stock_reserved')->default(false)->after('order_status');
            $table->text('cancellation_reason')->nullable()->after('stock_reserved');
        });

        // Placed orders (paid, or cash on delivery) took their stock when they were placed, unless already cancelled.
        DB::table('orders')
            ->where(fn ($query) => $query->where('payment_status', 'paid')->orWhere('payment_option', 'cash_on_delivery'))
            ->whereNotIn('order_status', ['cancelled', 'canceled'])
            ->update(['stock_reserved' => true]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['stock_reserved', 'cancellation_reason']);
        });
    }
};
