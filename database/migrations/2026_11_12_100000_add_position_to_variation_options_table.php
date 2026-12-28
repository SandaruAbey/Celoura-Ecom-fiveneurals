<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Options keep the order the owner sets (50g, 100g, 250g...), not the order they were added.
     */
    public function up(): void
    {
        Schema::table('variation_options', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0)->after('name');
            $table->index(['variation_id', 'position']);
        });

        // Existing options keep their current order, which was the order they were added.
        DB::table('variation_options')->orderBy('variation_id')->orderBy('id')->get(['id', 'variation_id'])
            ->groupBy('variation_id')
            ->each(fn ($options) => $options->values()->each(
                fn ($option, $index) => DB::table('variation_options')->where('id', $option->id)->update(['position' => $index + 1])
            ));
    }

    public function down(): void
    {
        Schema::table('variation_options', function (Blueprint $table) {
            $table->dropIndex(['variation_id', 'position']);
            $table->dropColumn('position');
        });
    }
};
