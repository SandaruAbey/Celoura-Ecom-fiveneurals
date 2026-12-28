<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('configurations', function (Blueprint $table) {
            $table->string('facebook_url')->nullable()->comment('Facebook page URL');
            $table->string('twitter_url')->nullable()->comment('Twitter/X profile URL');
            $table->string('instagram_url')->nullable()->comment('Instagram profile URL');
            $table->string('linkedin_url')->nullable()->comment('LinkedIn company page URL');
            $table->string('youtube_url')->nullable()->comment('YouTube channel URL');
            $table->string('tiktok_url')->nullable()->comment('TikTok profile URL');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('configurations', function (Blueprint $table) {
            $table->dropColumn([
                'facebook_url',
                'twitter_url',
                'instagram_url',
                'linkedin_url',
                'youtube_url',
                'tiktok_url'
            ]);
        });
    }
};
