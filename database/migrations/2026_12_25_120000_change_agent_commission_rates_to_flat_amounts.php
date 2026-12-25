<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PAIRS = [
        'india_percent' => 'india_amount',
        'india_profile_percent' => 'india_profile_amount',
        'global_percent' => 'global_amount',
        'global_profile_percent' => 'global_profile_amount',
    ];

    /**
     * Agent commission rates change from percentages to flat amounts per plan
     * (India in INR, Global in USD). Existing percentages are converted with the
     * plan's price for that region: percent × india_rate / global_rate.
     * The commission ledger gets a rate_amount column; old rows keep their rate_percent.
     */
    public function up(): void
    {
        Schema::table('agent_commission_rates', function (Blueprint $table) {
            $table->decimal('india_amount', 10, 2)->default(0)->after('plan_id');
            $table->decimal('india_profile_amount', 10, 2)->default(0)->after('india_amount');
            $table->decimal('global_amount', 10, 2)->default(0)->after('india_profile_amount');
            $table->decimal('global_profile_amount', 10, 2)->default(0)->after('global_amount');
        });

        $set = collect(self::PAIRS)
            ->map(fn ($amount, $percent) => "r.$amount = ROUND(p.".self::priceColumn($percent)." * r.$percent / 100, 2)")
            ->implode(', ');
        DB::statement("UPDATE agent_commission_rates r JOIN plans p ON p.id = r.plan_id SET $set");

        Schema::table('agent_commission_rates', function (Blueprint $table) {
            $table->dropColumn(array_keys(self::PAIRS));
        });

        Schema::table('agent_commissions', function (Blueprint $table) {
            $table->decimal('rate_percent', 5, 2)->nullable()->change();
            $table->decimal('rate_amount', 10, 2)->nullable()->after('rate_percent');
        });
    }

    /**
     * India rates are priced against india_rate (INR), Global against global_rate (USD).
     */
    private static function priceColumn(string $percentColumn): string
    {
        return str_starts_with($percentColumn, 'global_') ? 'global_rate' : 'india_rate';
    }

    public function down(): void
    {
        Schema::table('agent_commissions', function (Blueprint $table) {
            $table->dropColumn('rate_amount');
        });
        DB::table('agent_commissions')->whereNull('rate_percent')->update(['rate_percent' => 0]);
        Schema::table('agent_commissions', function (Blueprint $table) {
            $table->decimal('rate_percent', 5, 2)->nullable(false)->change();
        });

        Schema::table('agent_commission_rates', function (Blueprint $table) {
            $table->decimal('india_percent', 5, 2)->default(0)->after('plan_id');
            $table->decimal('india_profile_percent', 5, 2)->default(0)->after('india_percent');
            $table->decimal('global_percent', 5, 2)->default(0)->after('india_profile_percent');
            $table->decimal('global_profile_percent', 5, 2)->default(0)->after('global_percent');
        });

        $set = collect(self::PAIRS)
            ->map(function ($amount, $percent) {
                $price = 'p.'.self::priceColumn($percent);

                return "r.$percent = LEAST(100, IF($price > 0, ROUND(r.$amount / $price * 100, 2), 0))";
            })
            ->implode(', ');
        DB::statement("UPDATE agent_commission_rates r JOIN plans p ON p.id = r.plan_id SET $set");

        Schema::table('agent_commission_rates', function (Blueprint $table) {
            $table->dropColumn(array_values(self::PAIRS));
        });
    }
};
