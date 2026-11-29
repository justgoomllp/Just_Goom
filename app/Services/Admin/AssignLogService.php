<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\Front\ProfileService;

/**
 * Assignment eligibility helpers (5-day no-fill reassign).
 *
 * @author KP PATEL
 */
class AssignLogService
{
    public const IDLE_DAYS_FOR_REASSIGN = 5;

    public function __construct(private ProfileService $profileService)
    {
    }

    public function isReassignDue(User $customer, ?int $percent = null): bool
    {
        if (! $customer->referred_by_id || ! $customer->agent_assigned_at) {
            return false;
        }

        $percent ??= $this->profileService->completionPercent($customer);
        if ($percent >= AssignUserService::ASSIGN_LOCK_PERCENT) {
            return false;
        }

        if ($customer->agent_assigned_at->gt(now()->subDays(self::IDLE_DAYS_FOR_REASSIGN))) {
            return false;
        }

        $filledAt = $customer->profile_last_filled_at;

        return ! $filledAt || $filledAt->lt($customer->agent_assigned_at);
    }

    public function idleDays(User $customer): ?int
    {
        if (! $customer->agent_assigned_at) {
            return null;
        }

        $from = $customer->profile_last_filled_at && $customer->profile_last_filled_at->gte($customer->agent_assigned_at)
            ? $customer->profile_last_filled_at
            : $customer->agent_assigned_at;

        return (int) $from->diffInDays(now());
    }
}
