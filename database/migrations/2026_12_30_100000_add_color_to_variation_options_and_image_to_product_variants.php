<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('variation_options', function (Blueprint $table) {
            if (! Schema::hasColumn('variation_options', 'color_code')) {
                $table->string('color_code', 20)->nullable()->after('name');
            }
        });

        Schema::table('product_variants', function (Blueprint $table) {
            if (! Schema::hasColumn('product_variants', 'image')) {
                $table->string('image')->nullable()->after('option_key');
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            if (Schema::hasColumn('product_variants', 'image')) {
                $table->dropColumn('image');
            }
        });

        Schema::table('variation_options', function (Blueprint $table) {
            if (Schema::hasColumn('variation_options', 'color_code')) {
                $table->dropColumn('color_code');
            }
        });
    }
};
