<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Search terms become a report: each search keeps its tidied term (for grouping) and how many products it found.
 * The visitor's IP address is no longer kept. user_id becomes a real link to the account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('search_trackings', function (Blueprint $table) {
            $table->string('term', 100)->default('')->after('search_term');
            $table->unsignedInteger('results_count')->nullable()->after('term');
        });

        // Old rows: tidy the term the same way new searches are, and clear links to accounts that are gone.
        DB::table('search_trackings')->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $row) {
                DB::table('search_trackings')->where('id', $row->id)->update([
                    'term' => \App\Models\SearchTracking::normalise($row->search_term),
                    'search_term' => mb_substr(trim((string) $row->search_term), 0, 100),
                ]);
            }
        });
        DB::table('search_trackings')->where('term', '')->delete();
        DB::table('search_trackings')
            ->whereNotNull('user_id')
            ->whereNotIn('user_id', DB::table('users')->select(DB::raw('CAST(id AS CHAR)')))
            ->update(['user_id' => null]);

        Schema::table('search_trackings', function (Blueprint $table) {
            $table->dropColumn('ip_address');
            $table->string('search_term', 100)->change();
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        Schema::table('search_trackings', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['created_at']);
            $table->index(['term', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('search_trackings', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['term', 'created_at']);
        });

        Schema::table('search_trackings', function (Blueprint $table) {
            $table->string('user_id')->nullable()->change();
            $table->string('search_term')->change();
            $table->string('ip_address')->nullable();
            $table->dropColumn(['term', 'results_count']);
        });
    }
};
