<?php

use App\Models\Order;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['order_uuid', 'invoice_uuid', 'receipt_uuid'] as $column) {
                $table->uuid($column)->nullable()->unique();
            }
            $table->string('reference_code', 14)->nullable()->unique();
        });

        DB::table('orders')->whereNull('order_uuid')->select('id')->chunkById(200, function ($orders) {
            foreach ($orders as $order) {
                DB::table('orders')->where('id', $order->id)->update(Order::newPublicReferences());
            }
        });
    }

    public function down(): void
    {
        foreach (['order_uuid', 'invoice_uuid', 'receipt_uuid', 'reference_code'] as $column) {
            Schema::table('orders', fn (Blueprint $table) => $table->dropUnique([$column]));
            Schema::table('orders', fn (Blueprint $table) => $table->dropColumn($column));
        }
    }
};
