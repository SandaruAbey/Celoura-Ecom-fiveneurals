<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('external_sales', function (Blueprint $table) {
            $table->decimal('unit_cost', 12, 2)->nullable()->after('unit_price');
        });

        // Older entries have no historical cost. Capture the best available cost once.
        DB::table('external_sales')->whereNull('unit_cost')->update([
            'unit_cost' => DB::raw('COALESCE(
                (SELECT purchase_price FROM product_variants WHERE id = external_sales.product_variant_id),
                (SELECT purchase_price FROM products WHERE id = external_sales.product_id),
                0
            )'),
        ]);
    }

    public function down(): void
    {
        Schema::table('external_sales', function (Blueprint $table) {
            $table->dropColumn('unit_cost');
        });
    }
};
