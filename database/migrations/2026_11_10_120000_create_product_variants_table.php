<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each combination of options a product is sold in (such as "250g, Alba") with its own price and stock.
     * Products without options have no rows here and keep using their own price and stock.
     */
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // The option ids, sorted and joined with "-", so a combination is found the same way however it was chosen.
            $table->string('option_key', 191);
            $table->decimal('price', 10, 2);
            $table->decimal('discount_price', 10, 2)->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique(['product_id', 'option_key']);
        });

        Schema::create('product_variant_options', function (Blueprint $table) {
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variation_option_id')->constrained()->cascadeOnDelete();

            $table->primary(['product_variant_id', 'variation_option_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            // Kept in step with the variants, so listings can say "From" without loading them.
            $table->boolean('has_variants')->default(false)->after('is_sell_as_a_single_item');
        });

        Schema::table('carts', function (Blueprint $table) {
            // A cart line for a combination that is later removed goes with it.
            $table->foreignId('product_variant_id')->nullable()->after('product_id')->constrained()->cascadeOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table) {
            // Orders keep their own copy of the chosen options in "variation", so they survive a removed combination.
            $table->foreignId('product_variant_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('product_variant_id'));
        Schema::table('carts', fn (Blueprint $table) => $table->dropConstrainedForeignId('product_variant_id'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('has_variants'));
        Schema::dropIfExists('product_variant_options');
        Schema::dropIfExists('product_variants');
    }
};
