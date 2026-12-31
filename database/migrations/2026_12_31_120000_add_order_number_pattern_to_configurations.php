<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configurations', function (Blueprint $table) {
            if (! Schema::hasColumn('configurations', 'order_number_pattern')) {
                $table->string('order_number_pattern', 80)->default('{PREFIX}-{SEQ}')->after('order_number_padding');
            }
        });
    }

    public function down(): void
    {
        Schema::table('configurations', function (Blueprint $table) {
            if (Schema::hasColumn('configurations', 'order_number_pattern')) {
                $table->dropColumn('order_number_pattern');
            }
        });
    }
};
