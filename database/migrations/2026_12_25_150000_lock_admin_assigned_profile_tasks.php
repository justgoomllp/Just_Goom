<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Admin-assigned agents have no 48-hour window. Profiles the admin assigned that
 * were still "exclusive" (with a countdown) or had already expired back to
 * "open" are locked to the agent from the admin's latest assignment.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tasks = DB::table('agent_profile_tasks')
            ->whereIn('status', ['exclusive', 'open'])
            ->get(['id', 'customer_id']);

        foreach ($tasks as $task) {
            $log = DB::table('agent_assignment_logs')
                ->where('customer_id', $task->customer_id)
                ->orderByDesc('id')
                ->first(['agent_id', 'created_at']);

            if (! $log) {
                continue; // Never assigned by admin: the 48-hour rule still applies.
            }

            $agentActive = DB::table('users')
                ->where('id', $log->agent_id)
                ->where('type', 'agent')
                ->where('status', 1)
                ->whereNull('deleted_at')
                ->exists();

            if (! $agentActive) {
                continue;
            }

            DB::table('agent_profile_tasks')->where('id', $task->id)->update([
                'status' => 'locked',
                'source_agent_id' => $log->agent_id,
                'assigned_agent_id' => $log->agent_id,
                'exclusive_until' => null,
                'opened_at' => null,
                'declined_at' => null,
                'locked_at' => $log->created_at ?? now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Data fix only: the earlier countdown/open state is not restored.
    }
};
