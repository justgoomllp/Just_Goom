<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Separate plan prices per region:
     *  - india_rate:  INR, charged to customers whose country is India (or empty)
     *  - global_rate: USD, charged to customers from any other country
     *
     * The existing `rate` column stays in sync with india_rate (see Plan model).
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->decimal('india_rate', 10, 2)->default(0)->after('rate');
            $table->decimal('global_rate', 10, 2)->default(0)->after('india_rate');
        });

        // Backfill: India = current INR rate; Global = USD at the existing ₹83 = $1 conversion.
        DB::table('plans')->update([
            'india_rate' => DB::raw('rate'),
            'global_rate' => DB::raw('ROUND(rate / 83)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['india_rate', 'global_rate']);
        });
    }
};
