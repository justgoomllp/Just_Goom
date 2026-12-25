<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Case 2 commission workflow:
     *  - users.registered_by_id: agent whose link the customer registered with (never changed by
     *    admin reassignment; referred_by_id stays the currently assigned agent).
     *  - agent_commissions: pending → approved → paid, with who/when and a payment reference.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('registered_by_id')->nullable()->after('referred_by_id')->index();
        });

        // Backfill: customers never reassigned by admin still have their registration agent in
        // referred_by_id. For reassigned customers the original agent was not stored, so leave null.
        DB::statement("
            UPDATE users u
            SET u.registered_by_id = u.referred_by_id
            WHERE u.type = 'user'
              AND u.referred_by_id IS NOT NULL
              AND NOT EXISTS (SELECT 1 FROM agent_assignment_logs l WHERE l.customer_id = u.id)
        ");

        Schema::table('agent_commissions', function (Blueprint $table) {
            $table->timestamp('approved_at')->nullable()->after('status');
            $table->unsignedBigInteger('approved_by')->nullable()->after('approved_at');
            $table->timestamp('paid_at')->nullable()->after('approved_by');
            $table->unsignedBigInteger('paid_by')->nullable()->after('paid_at');
            $table->string('paid_reference', 191)->nullable()->after('paid_by');
            $table->index(['status', 'agent_id']);
        });

        // Existing "earned" commissions were already counted as earned: treat them as approved.
        DB::table('agent_commissions')
            ->where('status', 'earned')
            ->update(['status' => 'approved', 'approved_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        DB::table('agent_commissions')
            ->whereIn('status', ['approved', 'paid', 'pending'])
            ->update(['status' => 'earned']);

        Schema::table('agent_commissions', function (Blueprint $table) {
            $table->dropIndex(['status', 'agent_id']);
            $table->dropColumn(['approved_at', 'approved_by', 'paid_at', 'paid_by', 'paid_reference']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['registered_by_id']);
            $table->dropColumn('registered_by_id');
        });
    }
};
