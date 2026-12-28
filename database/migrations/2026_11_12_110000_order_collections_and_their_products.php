<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Collections (the product_lists table) and their products keep the order the owner sets,
     * and rows can no longer point at a deleted collection or product, or repeat a product.
     */
    public function up(): void
    {
        // Clear rows that would break the new rules: missing collection or product, or a repeat.
        DB::table('product_list_items')->whereNotIn('product_lists_id', DB::table('product_lists')->select('id'))->delete();
        DB::table('product_list_items')->whereNotIn('product_id', DB::table('products')->select('id'))->delete();
        $keep = DB::table('product_list_items')->selectRaw('MIN(id) as id')->groupBy('product_lists_id', 'product_id')->pluck('id');
        DB::table('product_list_items')->whereNotIn('id', $keep)->delete();

        Schema::table('product_lists', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0)->after('is_active');
        });

        Schema::table('product_list_items', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0)->after('product_id');
            $table->foreign('product_lists_id')->references('id')->on('product_lists')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->unique(['product_lists_id', 'product_id']);
        });

        // The home page showed the newest collections first, and products in the order added.
        DB::table('product_lists')->orderByDesc('created_at')->orderByDesc('id')->pluck('id')
            ->each(fn ($id, $index) => DB::table('product_lists')->where('id', $id)->update(['position' => $index + 1]));
        DB::table('product_list_items')->orderBy('id')->get(['id', 'product_lists_id'])->groupBy('product_lists_id')
            ->each(fn ($items) => $items->values()->each(
                fn ($item, $index) => DB::table('product_list_items')->where('id', $item->id)->update(['position' => $index + 1])
            ));
    }

    public function down(): void
    {
        Schema::table('product_list_items', function (Blueprint $table) {
            $table->dropForeign(['product_lists_id']);
            $table->dropForeign(['product_id']);
            $table->dropUnique(['product_lists_id', 'product_id']);
            $table->dropColumn('position');
        });

        Schema::table('product_lists', fn (Blueprint $table) => $table->dropColumn('position'));
    }
};
