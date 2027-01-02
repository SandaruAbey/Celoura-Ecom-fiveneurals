<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('configurations') && ! Schema::hasColumn('configurations', 'website_url')) {
            Schema::table('configurations', function (Blueprint $table) {
                $table->string('website_url', 255)->nullable()->after('support_help_center');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('configurations') && Schema::hasColumn('configurations', 'website_url')) {
            Schema::table('configurations', function (Blueprint $table) {
                $table->dropColumn('website_url');
            });
        }
    }
};
