<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Currencies customers can shop in. Prices are entered in the base currency (LKR) and converted.
     * Each order keeps the currency it was placed in and the rate used, so later rate changes never alter it.
     */
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->char('code', 3)->unique();
            $table->string('name', 60);
            $table->string('symbol', 8);
            // How many of the base currency one unit of this currency is worth: 1 USD = 300 LKR is stored as 300.
            $table->decimal('base_per_unit', 18, 6)->default(1);
            // How converted prices are tidied: exact (2 decimals), whole number, or ending in .99.
            $table->string('rounding', 12)->default('exact');
            $table->boolean('is_base')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('rate_updated_at')->nullable();
            $table->timestamps();
        });

        // The store has always priced in its configured currency, which becomes the base.
        $base = strtoupper((string) (DB::table('configurations')->value('currancy') ?: 'LKR'));
        $now = now();
        DB::table('currencies')->insert([
            'code' => $base, 'name' => $base === 'LKR' ? 'Sri Lankan Rupee' : $base, 'symbol' => $base === 'LKR' ? 'Rs' : $base,
            'base_per_unit' => 1, 'rounding' => 'exact', 'is_base' => true, 'is_active' => true, 'position' => 1,
            'rate_updated_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);

        Schema::table('orders', function (Blueprint $table) use ($base) {
            $table->char('currency', 3)->default($base)->after('total_amount');
            // The rate when the order was placed, in the same form as currencies.base_per_unit.
            $table->decimal('exchange_rate', 18, 6)->default(1)->after('currency');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['currency', 'exchange_rate']));
        Schema::dropIfExists('currencies');
    }
};
