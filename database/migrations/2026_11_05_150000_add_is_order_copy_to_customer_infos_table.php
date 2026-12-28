<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An order keeps its own copy of the delivery address, so a later order or a profile edit cannot change it.
     */
    public function up(): void
    {
        Schema::table('customer_infos', function (Blueprint $table) {
            $table->boolean('is_order_copy')->default(false)->after('user_id');
        });

        $this->copyExistingOrders();
    }

    /**
     * Older orders kept no address of their own, so they get a copy of what is saved today.
     */
    public function copyExistingOrders(): void
    {
        DB::table('orders')->orderBy('id')->chunkById(200, function ($orders) {
            foreach ($orders as $order) {
                $saved = DB::table('customer_infos')->where('id', $order->customer_info_id)->where('is_order_copy', false)->first();

                if (! $saved) {
                    continue;
                }

                $copy = (array) $saved;
                unset($copy['id']);
                $copy['is_order_copy'] = true;

                DB::table('orders')->where('id', $order->id)->update(['customer_info_id' => DB::table('customer_infos')->insertGetId($copy)]);
            }
        });
    }

    public function down(): void
    {
        DB::table('orders')->orderBy('id')->chunkById(200, function ($orders) {
            foreach ($orders as $order) {
                $saved = DB::table('customer_infos')->where('user_id', $order->user_id)->where('is_order_copy', false)->value('id');

                if ($saved) {
                    DB::table('orders')->where('id', $order->id)->update(['customer_info_id' => $saved]);
                }
            }
        });

        // Copies of orders whose customer has no saved address stay, so those orders keep an address.
        DB::table('customer_infos')->where('is_order_copy', true)->whereNotIn('id', DB::table('orders')->select('customer_info_id'))->delete();

        Schema::table('customer_infos', function (Blueprint $table) {
            $table->dropColumn('is_order_copy');
        });
    }
};
