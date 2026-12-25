<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @author KP PATEL
 */
class AgentCommission extends Model
{
    public const REGION_INDIA = 'india';
    public const REGION_GLOBAL = 'global';

    public const TYPE_PAYMENT_BASE = 'payment_base';
    /** Single profile-completion commission (current workflow). */
    public const TYPE_PROFILE = 'profile';

    /** Legacy profile slices (40% at 50%, 60% at 70%) from the old workflow. */
    public const TYPE_PROFILE_50 = 'profile_50';
    public const TYPE_PROFILE_70 = 'profile_70';

    public const PROFILE_TYPES = [self::TYPE_PROFILE, self::TYPE_PROFILE_50, self::TYPE_PROFILE_70];

    /** Profile commission waiting for admin to verify the profile. */
    public const STATUS_PENDING = 'pending';

    /** Earned and ready to be paid to the agent. */
    public const STATUS_APPROVED = 'approved';

    /** Admin has paid this commission to the agent. */
    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'agent_id',
        'customer_id',
        'payment_log_id',
        'plan_id',
        'region',
        'type',
        'payment_amount',
        'profile_percent',
        'rate_percent',
        'rate_amount',
        'commission_amount',
        'currency',
        'status',
        'approved_at',
        'approved_by',
        'paid_at',
        'paid_by',
        'paid_reference',
    ];

    protected $casts = [
        'payment_amount' => 'decimal:2',
        'profile_percent' => 'integer',
        'rate_percent' => 'decimal:2',
        'rate_amount' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function paymentLog(): BelongsTo
    {
        return $this->belongsTo(PaymentLog::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * India commissions are INR, Global commissions are USD (flat rates set in admin).
     */
    public static function currencyForRegion(string $region): string
    {
        return $region === self::REGION_GLOBAL ? 'USD' : 'INR';
    }

    public static function symbolFor(?string $currency): string
    {
        return strtoupper((string) $currency) === 'USD' ? '$' : '₹';
    }

    public static function money(float $amount, ?string $currency): string
    {
        return self::symbolFor($currency).number_format($amount, 2);
    }

    /**
     * Format totals per currency without mixing them, e.g. "₹1,500.00 + $40.00".
     *
     * @param  array<string, float>  $totals  currency => amount
     */
    public static function formatTotals(array $totals): string
    {
        $parts = [];
        foreach (['INR', 'USD'] as $currency) {
            if (abs((float) ($totals[$currency] ?? 0)) > 0.0001) {
                $parts[] = self::money((float) $totals[$currency], $currency);
            }
        }

        return $parts === [] ? self::money(0, 'INR') : implode(' + ', $parts);
    }

    public function formattedAmount(): string
    {
        return self::money((float) $this->commission_amount, $this->currency);
    }

    public function formattedRate(): string
    {
        if ($this->rate_amount !== null) {
            return self::money((float) $this->rate_amount, $this->currency);
        }

        return rtrim(rtrim(number_format((float) $this->rate_percent, 2), '0'), '.').'%';
    }

    public function formattedPaymentAmount(): string
    {
        return self::money((float) $this->payment_amount, $this->paymentLog?->currency ?? 'INR');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Pending approval',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_PAID => 'Paid',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * Badge colour key: warning / info / success.
     */
    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'warning',
            self::STATUS_PAID => 'success',
            default => 'info',
        };
    }

    public function isProfileType(): bool
    {
        return in_array($this->type, self::PROFILE_TYPES, true);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_PAYMENT_BASE => 'Registration',
            self::TYPE_PROFILE => 'Profile',
            self::TYPE_PROFILE_50 => 'Profile 50%',
            self::TYPE_PROFILE_70 => 'Profile 70%',
            default => ucfirst(str_replace('_', ' ', (string) $this->type)),
        };
    }

    public function regionLabel(): string
    {
        return $this->region === self::REGION_GLOBAL ? 'Global' : 'India';
    }
}
