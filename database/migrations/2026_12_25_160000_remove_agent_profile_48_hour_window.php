<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The 48-hour exclusive window is removed. Profiles that the timer moved to
 * "open" (not declined by the agent) go back to their agent as "exclusive",
 * and the exclusive_until column is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tasks = DB::table('agent_profile_tasks')
            ->where('status', 'open')
            ->whereNull('declined_at')
            ->get(['id', 'source_agent_id']);

        foreach ($tasks as $task) {
            $agentActive = $task->source_agent_id && DB::table('users')
                ->where('id', $task->source_agent_id)
                ->where('type', 'agent')
                ->where('status', 1)
                ->whereNull('deleted_at')
                ->exists();

            if (! $agentActive) {
                continue;
            }

            DB::table('agent_profile_tasks')->where('id', $task->id)->update([
                'status' => 'exclusive',
                'assigned_agent_id' => $task->source_agent_id,
                'opened_at' => null,
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasColumn('agent_profile_tasks', 'exclusive_until')) {
            Schema::table('agent_profile_tasks', function (Blueprint $table) {
                $table->dropColumn('exclusive_until');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('agent_profile_tasks', 'exclusive_until')) {
            Schema::table('agent_profile_tasks', function (Blueprint $table) {
                $table->timestamp('exclusive_until')->nullable()->after('status');
            });
        }
    }
};
