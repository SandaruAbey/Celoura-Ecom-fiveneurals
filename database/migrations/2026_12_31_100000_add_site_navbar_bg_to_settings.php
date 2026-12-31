<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'site_navbar_bg')) {
                $table->string('site_navbar_bg', 20)->nullable()->after('site_accent_color');
            }
        });

        // Upgrade legacy green/brown defaults to current CelouraOnline website colors.
        DB::table('settings')
            ->whereIn('site_primary_color', ['#243D2B', '#243d2b'])
            ->orWhereNull('site_primary_color')
            ->update(['site_primary_color' => '#160E4B']);

        DB::table('settings')
            ->whereIn('site_accent_color', ['#A26831', '#a26831', '#F26B1D', '#f26b1d'])
            ->orWhereNull('site_accent_color')
            ->update(['site_accent_color' => '#F82BA9']);

        DB::table('settings')
            ->whereNull('site_navbar_bg')
            ->update(['site_navbar_bg' => '#FFFFFF']);
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (Schema::hasColumn('settings', 'site_navbar_bg')) {
                $table->dropColumn('site_navbar_bg');
            }
        });
    }
};
