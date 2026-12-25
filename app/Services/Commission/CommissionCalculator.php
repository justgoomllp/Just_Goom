<?php

namespace App\Services\Commission;

use App\Models\AgentCommission;
use App\Models\AgentCommissionRate;
use App\Models\PaymentLog;
use App\Models\Plan;
use App\Models\User;
use App\Services\Front\AgentProfileTaskService;
use App\Services\Front\ProfileService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Flat agent commission, once per customer, always to the agent assigned at that moment
 * (e.g. Agent 2 after an admin reassignment; Agent 1 stays saved as registered_by_id):
 *  - Registration: on the customer's first successful payment, approved immediately.
 *  - Profile: when the profile is Green and the customer has paid, pending admin approval.
 * Renewals / upgrades never create new commissions.
 *
 * @author KP PATEL
 */
class CommissionCalculator
{
    public function __construct(
        private ProfileService $profileService,
        private AgentProfileTaskService $profileTasks
    ) {
    }

    public function creditPayment(User $customer, Plan $plan, PaymentLog $log): void
    {
        try {
            $this->creditPaymentUnsafe($customer, $plan, $log);
        } catch (Throwable $e) {
            Log::error('Agent commission payment credit failed.', [
                'customer_id' => $customer->id,
                'payment_log_id' => $log->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function creditProfileMilestones(User $customer): void
    {
        try {
            $this->creditProfileMilestonesUnsafe($customer);
        } catch (Throwable $e) {
            Log::error('Agent commission profile credit failed.', [
                'customer_id' => $customer->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Registration commission: once per customer, on the customer's FIRST successful payment,
     * to the agent assigned at that moment. Approved immediately (no admin step).
     * Then the profile commission is checked too (profile may already be Green).
     */
    private function creditPaymentUnsafe(User $customer, Plan $plan, PaymentLog $log): void
    {
        $this->creditRegistrationUnsafe($customer, $log);
        $this->creditProfileUnsafe($customer);
    }

    private function creditProfileMilestonesUnsafe(User $customer): void
    {
        $this->creditProfileUnsafe($customer);
    }

    private function creditRegistrationUnsafe(User $customer, PaymentLog $log): void
    {
        if (! $log->isPaid()) {
            return;
        }

        $firstPaidId = PaymentLog::query()
            ->where('user_id', $customer->id)
            ->where('status', PaymentLog::STATUS_PAID)
            ->orderBy('paid_at')
            ->orderBy('id')
            ->value('id');

        // Renewals / upgrades never create another registration commission.
        if ((int) $firstPaidId !== (int) $log->id) {
            return;
        }

        $agent = $this->commissionAgentFor($customer);
        $plan = $log->plan()->first() ?? Plan::find($log->plan_id);
        if (! $agent || ! $plan) {
            return;
        }

        $region = $this->regionFor($customer);
        $amount = $this->ratesFor($agent, $plan, $region)['registration'];

        DB::transaction(function () use ($customer, $agent, $plan, $log, $region, $amount) {
            User::query()->whereKey($customer->id)->lockForUpdate()->first();

            if (AgentCommission::query()
                ->where('customer_id', $customer->id)
                ->where('type', AgentCommission::TYPE_PAYMENT_BASE)
                ->exists()) {
                return;
            }

            $this->insertCommission(
                $agent,
                $customer,
                $plan,
                $log,
                $region,
                AgentCommission::TYPE_PAYMENT_BASE,
                $amount,
                AgentCommission::STATUS_APPROVED
            );
        });
    }

    /**
     * Profile commission: once per customer, when the profile is Green (complete) and the customer
     * has paid, to the agent assigned at that moment. Pending until admin approves the profile.
     */
    private function creditProfileUnsafe(User $customer): void
    {
        if ($this->profileService->completionLevel($customer) !== 'complete') {
            return;
        }

        $this->profileTasks->markGreenIfComplete($customer);

        $agent = $this->commissionAgentFor($customer);
        if (! $agent) {
            return;
        }

        $log = PaymentLog::query()
            ->where('user_id', $customer->id)
            ->where('status', PaymentLog::STATUS_PAID)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->first();
        $plan = $log ? ($log->plan()->first() ?? Plan::find($log->plan_id)) : null;
        if (! $log || ! $plan) {
            return;
        }

        $region = $this->regionFor($customer);
        $amount = $this->ratesFor($agent, $plan, $region)['profile'];

        DB::transaction(function () use ($customer, $agent, $plan, $log, $region, $amount) {
            User::query()->whereKey($customer->id)->lockForUpdate()->first();

            // Includes legacy 40%/60% slices, so old customers are never paid twice.
            if (AgentCommission::query()
                ->where('customer_id', $customer->id)
                ->whereIn('type', AgentCommission::PROFILE_TYPES)
                ->exists()) {
                return;
            }

            $this->insertCommission(
                $agent,
                $customer,
                $plan,
                $log,
                $region,
                AgentCommission::TYPE_PROFILE,
                $amount,
                AgentCommission::STATUS_PENDING
            );
        });
    }

    /**
     * The agent currently assigned to the customer (after any admin reassignment).
     */
    private function commissionAgentFor(User $customer): ?User
    {
        $agents = $this->agentsFor($customer);

        return $agents['profile'] ?? null;
    }

    /**
     * @return array{source: User, profile: User}|null
     */
    private function agentsFor(User $customer): ?array
    {
        $task = $this->profileTasks->ensureForCustomer($customer);
        $source = $task
            ? User::query()->find($task->source_agent_id)
            : $this->referringAgent($customer);

        if (! $source || ! $source->isAgent() || (int) $source->status !== 1) {
            return null;
        }

        $profile = $source;
        if ($task && $task->assigned_agent_id) {
            $assigned = User::query()->find($task->assigned_agent_id);
            if ($assigned && $assigned->isAgent() && (int) $assigned->status === 1) {
                $profile = $assigned;
            }
        }

        return [
            'source' => $source,
            'profile' => $profile,
        ];
    }

    private function insertCommission(
        User $agent,
        User $customer,
        Plan $plan,
        PaymentLog $log,
        string $region,
        string $type,
        float $amount,
        string $status
    ): void {
        // Flat commission (INR for India, USD for Global), not a percentage.
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return;
        }

        AgentCommission::query()->firstOrCreate(
            [
                'payment_log_id' => $log->id,
                'type' => $type,
            ],
            [
                'agent_id' => $agent->id,
                'customer_id' => $customer->id,
                'plan_id' => $plan->id,
                'region' => $region,
                'payment_amount' => round((float) $log->amount, 2),
                'profile_percent' => $this->profileService->completionPercent($customer),
                'rate_percent' => null,
                'rate_amount' => $amount,
                'commission_amount' => $amount,
                'currency' => AgentCommission::currencyForRegion($region),
                'status' => $status,
                'approved_at' => $status === AgentCommission::STATUS_APPROVED ? now() : null,
            ]
        );
    }

    public function referringAgent(User $customer): ?User
    {
        $agentId = (int) ($customer->referred_by_id ?? 0);
        if ($agentId < 1) {
            return null;
        }

        $agent = User::query()->find($agentId);
        if (! $agent || ! $agent->isAgent() || (int) $agent->status !== 1) {
            return null;
        }

        return $agent;
    }

    public function regionFor(User $customer): string
    {
        $customer->loadMissing('companyProfile');
        $country = trim((string) ($customer->companyProfile?->country ?: $customer->country ?: ''));

        if ($country === '' || strcasecmp($country, 'India') === 0) {
            return AgentCommission::REGION_INDIA;
        }

        return AgentCommission::REGION_GLOBAL;
    }

    public function rateFor(User $agent, Plan $plan, string $region): float
    {
        return $this->ratesFor($agent, $plan, $region)['registration'];
    }

    public function profileRateFor(User $agent, Plan $plan, string $region): float
    {
        return $this->ratesFor($agent, $plan, $region)['profile'];
    }

    /**
     * @return array{registration: float, profile: float}
     */
    private function ratesFor(User $agent, Plan $plan, string $region): array
    {
        $row = AgentCommissionRate::query()
            ->where('agent_id', $agent->id)
            ->where('plan_id', $plan->id)
            ->first();

        if (! $row) {
            return [
                'registration' => 0.0,
                'profile' => 0.0,
            ];
        }

        return [
            'registration' => $row->amountForRegion($region),
            'profile' => $row->profileAmountForRegion($region),
        ];
    }

    public function findActiveAgentByReferralCode(string $code): ?User
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return null;
        }

        return User::query()
            ->where('type', 'agent')
            ->where('status', 1)
            ->whereRaw('UPPER(referral_code) = ?', [$code])
            ->first();
    }
}
