<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Plan prices now live only in india_rate (INR) and global_rate (USD).
     */
    public function up(): void
    {
        if (Schema::hasColumn('plans', 'rate')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->dropColumn('rate');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('plans', 'rate')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->decimal('rate', 10, 2)->default(0)->after('name');
            });
        }

        DB::table('plans')->update(['rate' => DB::raw('india_rate')]);
    }
};
