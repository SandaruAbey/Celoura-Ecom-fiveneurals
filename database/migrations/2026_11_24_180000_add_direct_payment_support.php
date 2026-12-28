<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('configurations') && ! Schema::hasColumn('configurations', 'direct_payment_instructions')) {
            Schema::table('configurations', function (Blueprint $table) {
                $table->text('direct_payment_instructions')->nullable()->after('paymeny_options');
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'direct_payment_bank')) {
                    $table->string('direct_payment_bank')->nullable()->after('payment_method_used');
                }
                if (! Schema::hasColumn('orders', 'direct_payment_date')) {
                    $table->date('direct_payment_date')->nullable()->after('direct_payment_bank');
                }
                if (! Schema::hasColumn('orders', 'direct_payment_amount')) {
                    $table->decimal('direct_payment_amount', 12, 2)->nullable()->after('direct_payment_date');
                }
                if (! Schema::hasColumn('orders', 'direct_payment_reference')) {
                    $table->string('direct_payment_reference')->nullable()->after('direct_payment_amount');
                }
                if (! Schema::hasColumn('orders', 'direct_payment_slip')) {
                    $table->string('direct_payment_slip')->nullable()->after('direct_payment_reference');
                }
                if (! Schema::hasColumn('orders', 'payment_confirmed_by')) {
                    $table->unsignedBigInteger('payment_confirmed_by')->nullable()->after('payment_completed_at');
                }
                if (! Schema::hasColumn('orders', 'payment_remarks')) {
                    $table->text('payment_remarks')->nullable()->after('payment_confirmed_by');
                }
            });
        }

        if (Schema::hasTable('payment_options')) {
            $exists = DB::table('payment_options')->where('slug', 'direct_payment')->exists();
            if (! $exists) {
                DB::table('payment_options')->insert([
                    'name' => 'Direct Bank Transfer',
                    'slug' => 'direct_payment',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                foreach ([
                    'direct_payment_bank',
                    'direct_payment_date',
                    'direct_payment_amount',
                    'direct_payment_reference',
                    'direct_payment_slip',
                    'payment_confirmed_by',
                    'payment_remarks',
                ] as $col) {
                    if (Schema::hasColumn('orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('configurations') && Schema::hasColumn('configurations', 'direct_payment_instructions')) {
            Schema::table('configurations', function (Blueprint $table) {
                $table->dropColumn('direct_payment_instructions');
            });
        }
    }
};
