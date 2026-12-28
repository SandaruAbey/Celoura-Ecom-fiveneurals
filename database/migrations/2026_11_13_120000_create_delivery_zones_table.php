<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Delivery by place: each zone lists its countries (or covers everywhere else) and has its own options.
     * Existing options belong to Sri Lanka, as that is what their fees were set for.
     */
    public function up(): void
    {
        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            // Country codes, such as ["AU","NZ"]. Empty for the zone that covers everywhere else.
            $table->json('countries')->nullable();
            $table->boolean('is_rest_of_world')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::table('delivery_options', function (Blueprint $table) {
            $table->foreignId('delivery_zone_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            // Free when the order, before delivery, reaches this amount in the base currency.
            $table->decimal('free_over', 10, 2)->nullable()->after('price');
        });

        $now = now();
        $home = DB::table('delivery_zones')->insertGetId([
            'name' => 'Sri Lanka', 'countries' => json_encode(['LK']), 'is_rest_of_world' => false, 'position' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('delivery_zones')->insert([
            'name' => 'Rest of the world', 'countries' => json_encode([]), 'is_rest_of_world' => true, 'position' => 2, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('delivery_options')->update(['delivery_zone_id' => $home]);
    }

    public function down(): void
    {
        Schema::table('delivery_options', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_zone_id');
            $table->dropColumn('free_over');
        });
        Schema::dropIfExists('delivery_zones');
    }
};
