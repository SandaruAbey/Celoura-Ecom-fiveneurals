<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings') && ! Schema::hasColumn('settings', 'site_brand_name_color')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->string('site_brand_name_color', 16)->nullable()->after('site_navbar_bg');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'site_brand_name_color')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('site_brand_name_color');
            });
        }
    }
};
