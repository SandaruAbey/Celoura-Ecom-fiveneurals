<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The original reviews table allowed only ONE row per (user, product), which blocks
     * threaded replies (a user replying on a product they already rated). Top-level
     * "one rating per product" is enforced in ReviewController instead.
     */
    public function up(): void
    {
        if (! Schema::hasTable('reviews')) {
            return;
        }

        // Foreign keys need an index on user_id, so add a plain replacement before dropping the unique one.
        if (! Schema::hasIndex('reviews', 'reviews_user_product_index')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->index(['user_id', 'product_id'], 'reviews_user_product_index');
            });
        }

        if (Schema::hasIndex('reviews', 'reviews_user_id_product_id_unique')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->dropUnique('reviews_user_id_product_id_unique');
            });
        }
    }

    public function down(): void
    {
        // Replies would violate the old unique rule, so the unique index is intentionally not restored.
    }
};
