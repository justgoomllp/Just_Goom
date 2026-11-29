<?php

namespace App\Services\Front;

use App\Models\AgentProfileTask;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 48-hour exclusive profile window, Open pool, Approve lock, Green completion.
 *
 * @author KP PATEL
 */
class AgentProfileTaskService
{
    public function __construct(private ProfileService $profileService)
    {
    }

    public function ensureForCustomer(User $customer): ?AgentProfileTask
    {
        $sourceId = (int) ($customer->referred_by_id ?? 0);
        if ($sourceId < 1 || $customer->isAgent() || $customer->isAdmin()) {
            return $customer->profileTask;
        }

        $task = AgentProfileTask::query()->firstOrCreate(
            ['customer_id' => $customer->id],
            [
                'source_agent_id' => $sourceId,
                'assigned_agent_id' => $sourceId,
                'status' => AgentProfileTask::STATUS_EXCLUSIVE,
                'exclusive_until' => ($customer->created_at ?? now())->copy()->addHours(AgentProfileTask::EXCLUSIVE_HOURS),
            ]
        );

        return $this->refresh($task);
    }

    public function refresh(?AgentProfileTask $task): ?AgentProfileTask
    {
        if (! $task) {
            return null;
        }

        $task->loadMissing('customer');
        $customer = $task->customer;
        if ($customer && $this->profileService->completionLevel($customer) === 'complete') {
            return $this->markGreen($task);
        }

        if (
            $task->status === AgentProfileTask::STATUS_EXCLUSIVE
            && $task->exclusive_until
            && $task->exclusive_until->lte(now())
        ) {
            $task->update([
                'status' => AgentProfileTask::STATUS_OPEN,
                'assigned_agent_id' => null,
                'opened_at' => $task->opened_at ?? now(),
            ]);
        }

        return $task->fresh();
    }

    public function expireExclusive(): int
    {
        return AgentProfileTask::query()
            ->where('status', AgentProfileTask::STATUS_EXCLUSIVE)
            ->whereNotNull('exclusive_until')
            ->where('exclusive_until', '<=', now())
            ->update([
                'status' => AgentProfileTask::STATUS_OPEN,
                'assigned_agent_id' => null,
                'opened_at' => now(),
                'updated_at' => now(),
            ]);
    }

    public function markGreen(AgentProfileTask $task): AgentProfileTask
    {
        if ($task->status === AgentProfileTask::STATUS_GREEN) {
            return $task;
        }

        $task->update([
            'status' => AgentProfileTask::STATUS_GREEN,
            'assigned_agent_id' => $task->assigned_agent_id ?: $task->source_agent_id,
            'completed_at' => $task->completed_at ?? now(),
        ]);

        return $task->fresh();
    }

    public function markGreenIfComplete(User $customer): ?AgentProfileTask
    {
        $task = $this->ensureForCustomer($customer);
        if (! $task) {
            return null;
        }

        if ($this->profileService->completionLevel($customer) !== 'complete') {
            return $this->refresh($task);
        }

        return $this->markGreen($task);
    }

    public function decline(User $agent, User $customer): AgentProfileTask
    {
        $task = $this->ensureForCustomer($customer);
        if (! $task || ! $task->canDecline($agent)) {
            throw new RuntimeException('This profile is no longer exclusive to you.');
        }

        $task->update([
            'status' => AgentProfileTask::STATUS_OPEN,
            'assigned_agent_id' => null,
            'declined_at' => now(),
            'opened_at' => now(),
        ]);

        AuditLog::recordAgentSwitch(AuditLog::ACTION_ACTED, $agent, $customer, [
            'summary' => 'Declined profile (No) — released as Open',
            'task_status' => AgentProfileTask::STATUS_OPEN,
        ]);

        return $task->fresh();
    }

    public function approve(User $agent, User $customer): AgentProfileTask
    {
        if ($customer->type !== 'user' || ! $agent->isAgent() || ! $agent->isActiveAccount()) {
            throw new RuntimeException('This profile cannot be assigned.');
        }

        $task = $customer->fresh(['profileTask'])->profileTask ?: $this->ensureForCustomer($customer);
        if (! $task) {
            throw new RuntimeException('This profile is not in your Assign list.');
        }

        $task = $this->refresh($task)?->loadMissing('customer');
        if (! $task || ! $task->canApprove($agent)) {
            throw new RuntimeException('Only profiles assigned to you by admin can be locked here.');
        }

        $locked = DB::transaction(function () use ($task, $agent, $customer) {
            $row = AgentProfileTask::query()
                ->whereKey($task->id)
                ->where('status', AgentProfileTask::STATUS_OPEN)
                ->where(function (Builder $query) use ($agent) {
                    $query->where('source_agent_id', $agent->id)
                        ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery->where('referred_by_id', $agent->id));
                })
                ->whereHas('customer.assignmentLogs', fn (Builder $logQuery) => $logQuery->where('agent_id', $agent->id))
                ->lockForUpdate()
                ->first();

            if (! $row) {
                throw new RuntimeException('This profile is no longer available for your admin assignment.');
            }

            $sourceId = (int) $row->source_agent_id > 0
                ? (int) $row->source_agent_id
                : (int) $agent->id;

            $row->update([
                'status' => AgentProfileTask::STATUS_LOCKED,
                'source_agent_id' => $sourceId,
                'assigned_agent_id' => $agent->id,
                'locked_at' => now(),
            ]);

            $customer->update([
                'referred_by_id' => $agent->id,
                'agent_assigned_at' => now(),
            ]);

            return $row->fresh();
        });

        AuditLog::recordAgentSwitch(AuditLog::ACTION_ACTED, $agent, $customer->fresh(), [
            'summary' => 'Assigned open profile — locked to this agent',
            'task_status' => AgentProfileTask::STATUS_LOCKED,
        ]);

        return $locked;
    }

    public function openProfiles(User $agent, int $perPage = 12): LengthAwarePaginator
    {
        $this->expireExclusive();

        $paginator = $this->adminAssignedProfilesQuery($agent)
            ->with(['customer.companyProfile', 'sourceAgent'])
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'exclusive' THEN 1 WHEN 'locked' THEN 2 ELSE 3 END")
            ->latest('updated_at')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->getCollection()->transform(function (AgentProfileTask $task) use ($agent) {
            $customer = $task->customer;
            if ($customer) {
                $completion = $this->profileService->completion($customer);
                $customer->setAttribute('profile_percent', $completion['percent']);
                $customer->setAttribute('profile_level', $completion['level']);
            }
            $task->setAttribute('can_approve', $task->canApprove($agent));
            $task->setAttribute('can_switch', $task->canSwitch($agent));

            return $task;
        });

        return $paginator;
    }

    public function openCount(?User $agent = null): int
    {
        $this->expireExclusive();

        if (! $agent) {
            return 0;
        }

        return $this->adminAssignedProfilesQuery($agent)->count();
    }

    /**
     * Profiles Admin assigned to this agent (Assign Users log).
     * Never includes unassigned / other agents' customers.
     */
    private function adminAssignedProfilesQuery(User $agent): Builder
    {
        return AgentProfileTask::query()
            ->where(function (Builder $query) use ($agent) {
                $query->where('assigned_agent_id', $agent->id)
                    ->orWhere('source_agent_id', $agent->id)
                    ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery->where('referred_by_id', $agent->id));
            })
            ->whereHas('customer.assignmentLogs', function (Builder $logQuery) use ($agent) {
                $logQuery->where('agent_id', $agent->id);
            })
            ->whereIn('status', [
                AgentProfileTask::STATUS_EXCLUSIVE,
                AgentProfileTask::STATUS_OPEN,
                AgentProfileTask::STATUS_LOCKED,
            ]);
    }

    /**
     * Keep profile-task ownership in sync after an admin reassigns referred_by_id.
     */
    public function syncAssignment(User $customer, User $agent): ?AgentProfileTask
    {
        if ($customer->type !== 'user' || ! $agent->isAgent()) {
            return null;
        }

        $task = AgentProfileTask::query()->firstOrNew(['customer_id' => $customer->id]);

        if (! $task->exists) {
            $task->fill([
                'source_agent_id' => $agent->id,
                'assigned_agent_id' => $agent->id,
                'status' => AgentProfileTask::STATUS_EXCLUSIVE,
                'exclusive_until' => ($customer->created_at ?? now())->copy()->addHours(AgentProfileTask::EXCLUSIVE_HOURS),
            ])->save();

            return $task->fresh();
        }

        $updates = ['source_agent_id' => $agent->id];

        if ($task->status === AgentProfileTask::STATUS_GREEN) {
            $task->update($updates);

            return $task->fresh();
        }

        $updates['assigned_agent_id'] = $agent->id;

        if ($task->status === AgentProfileTask::STATUS_OPEN) {
            $updates['status'] = AgentProfileTask::STATUS_EXCLUSIVE;
            $updates['exclusive_until'] = now()->addHours(AgentProfileTask::EXCLUSIVE_HOURS);
            $updates['opened_at'] = null;
            $updates['declined_at'] = null;
        }

        $task->update($updates);

        return $task->fresh();
    }

    public function agentCanAccessCustomer(User $agent, User $customer): bool
    {
        if ($customer->type !== 'user' || ! $agent->isAgent()) {
            return false;
        }

        $task = $customer->fresh(['profileTask'])->profileTask ?: $this->ensureForCustomer($customer);

        if ($task && $task->canView($agent)) {
            return true;
        }

        return (int) $customer->referred_by_id === (int) $agent->id;
    }

    public function agentCanSwitch(User $agent, User $customer): bool
    {
        if ($customer->type !== 'user' || ! $agent->isAgent() || ! $agent->isActiveAccount()) {
            return false;
        }

        $task = $customer->fresh(['profileTask'])->profileTask ?: $this->ensureForCustomer($customer);

        if ($task) {
            return $task->canSwitch($agent);
        }

        return (int) $customer->referred_by_id === (int) $agent->id;
    }
}
