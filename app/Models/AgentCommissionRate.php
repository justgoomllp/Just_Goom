<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @author KP PATEL
 */
class AgentCommissionRate extends Model
{
    /**
     * Default flat commission inserted when an admin creates a new agent.
     * India amounts are INR, Global amounts are USD. Keyed by plan name.
     */
    public const DEFAULT_RATES = [
        'Silver' => [
            'india_amount' => 300,
            'india_profile_amount' => 200,
            'global_amount' => 15,
            'global_profile_amount' => 5,
        ],
        'Gold' => [
            'india_amount' => 500,
            'india_profile_amount' => 300,
            'global_amount' => 30,
            'global_profile_amount' => 10,
        ],
        'Platinum' => [
            'india_amount' => 1300,
            'india_profile_amount' => 700,
            'global_amount' => 80,
            'global_profile_amount' => 20,
        ],
    ];

    /**
     * Insert DEFAULT_RATES for an agent. Plans that already have a rate are left unchanged.
     */
    public static function seedDefaultsFor(User $agent): void
    {
        $plans = Plan::query()
            ->whereIn('name', array_keys(self::DEFAULT_RATES))
            ->get(['id', 'name']);

        foreach ($plans as $plan) {
            self::query()->firstOrCreate(
                ['agent_id' => $agent->id, 'plan_id' => $plan->id],
                self::DEFAULT_RATES[$plan->name]
            );
        }
    }

    protected $fillable = [
        'agent_id',
        'plan_id',
        'india_amount',
        'india_profile_amount',
        'global_amount',
        'global_profile_amount',
    ];

    protected $casts = [
        'india_amount' => 'decimal:2',
        'india_profile_amount' => 'decimal:2',
        'global_amount' => 'decimal:2',
        'global_profile_amount' => 'decimal:2',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Flat registration commission (India: INR, Global: USD) credited when the customer pays.
     */
    public function amountForRegion(string $region): float
    {
        return $region === AgentCommission::REGION_GLOBAL
            ? (float) $this->global_amount
            : (float) $this->india_amount;
    }

    /**
     * Flat profile commission (India: INR, Global: USD), paid 40% at 50% profile and 60% at 70%.
     */
    public function profileAmountForRegion(string $region): float
    {
        return $region === AgentCommission::REGION_GLOBAL
            ? (float) $this->global_profile_amount
            : (float) $this->india_profile_amount;
    }
}
