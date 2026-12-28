<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'nav_bg_color')) {
                $table->string('nav_bg_color', 20)->default('#FAFAFA');
            }
            if (! Schema::hasColumn('settings', 'nav_text_color')) {
                $table->string('nav_text_color', 20)->default('#52525B');
            }
            if (! Schema::hasColumn('settings', 'nav_brand_text_color')) {
                $table->string('nav_brand_text_color', 20)->default('#17171A');
            }
            if (! Schema::hasColumn('settings', 'accent_color')) {
                $table->string('accent_color', 20)->default('#F26B1D');
            }
            if (! Schema::hasColumn('settings', 'site_primary_color')) {
                $table->string('site_primary_color', 20)->default('#243D2B');
            }
            if (! Schema::hasColumn('settings', 'site_accent_color')) {
                $table->string('site_accent_color', 20)->default('#A26831');
            }
            if (! Schema::hasColumn('settings', 'email_header_bg')) {
                $table->string('email_header_bg', 20)->default('#17171A');
            }
            if (! Schema::hasColumn('settings', 'email_header_text')) {
                $table->string('email_header_text', 20)->default('#FFFFFF');
            }
            if (! Schema::hasColumn('settings', 'email_accent_color')) {
                $table->string('email_accent_color', 20)->default('#F26B1D');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $columns = [
                'nav_bg_color',
                'nav_text_color',
                'nav_brand_text_color',
                'accent_color',
                'site_primary_color',
                'site_accent_color',
                'email_header_bg',
                'email_header_text',
                'email_accent_color',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
