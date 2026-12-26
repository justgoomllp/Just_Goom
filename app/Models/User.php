<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\FrontResetPassword;
use App\Notifications\FrontVerifyEmail;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_BLOCKED = 2;

    /**
     * Status is NULL ("None") until the email is verified, then it becomes Active.
     * A status set by the admin (Inactive / Blocked) is never changed here.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user) {
            $statusLoaded = ! $user->exists || array_key_exists('status', $user->getAttributes());

            if ($statusLoaded && $user->status === null && $user->email_verified_at !== null) {
                $user->status = self::STATUS_ACTIVE;
            }
        });
    }

    /**
     * Listing filter: 0 / 1 / 2, or "none" for accounts without a status.
     */
    public function scopeFilterStatus(Builder $query, mixed $status): void
    {
        if ($status === null || $status === '') {
            return;
        }

        $status === 'none'
            ? $query->whereNull('status')
            : $query->where('status', (int) $status);
    }

    public function isAdmin(): bool
    {
        return $this->type === 'admin';
    }

    public function isAgent(): bool
    {
        return $this->type === 'agent';
    }

    public function isActiveAccount(): bool
    {
        return (int) $this->status === self::STATUS_ACTIVE;
    }

    public function isBlocked(): bool
    {
        return (int) $this->status === self::STATUS_BLOCKED;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            null => 'None',
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_BLOCKED => 'Blocked',
            default => 'Inactive',
        };
    }

    public function inactiveLoginMessage(): string
    {
        if ($this->status === null) {
            return 'Please verify your email address before logging in. Check your inbox for the verification link.';
        }

        return $this->isBlocked()
            ? 'Your account has been blocked. Contact the administrator to unblock it.'
            : 'Your account is inactive. Please contact the administrator.';
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'type',
        'fname',
        'lname',
        'email',
        'password',
        'phone',
        'country',
        'state',
        'city',
        'category_id',
        'sub_category_id',
        'profile',
        'status',
        'referral_code',
        'referred_by_id',
        'registered_by_id',
        'agent_assigned_at',
        'profile_last_filled_at',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'agent_assigned_at' => 'datetime',
        'profile_last_filled_at' => 'datetime',
        'status' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(SubCategory::class);
    }

    /**
     * @return list<string>
     */
    public function subCategoryIds(): array
    {
        if (! filled($this->sub_category_id)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($id) => trim((string) $id),
            explode(',', (string) $this->sub_category_id)
        ), static fn ($id) => $id !== '')));
    }

    public function subCategories()
    {
        $ids = $this->subCategoryIds();

        if ($ids === []) {
            return collect();
        }

        return SubCategory::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get();
    }

    public function subCategoryNames(string $separator = ', '): string
    {
        $names = $this->subCategories()->pluck('name')->filter()->values();

        return $names->isEmpty() ? '' : $names->implode($separator);
    }

    public function companyProfile(): HasOne
    {
        return $this->hasOne(CompanyProfile::class);
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by_id');
    }

    /**
     * Agent whose referral link the customer registered with. Unlike referred_by_id
     * (the currently assigned agent), this never changes when admin reassigns.
     */
    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'registered_by_id');
    }

    public function profileTask(): HasOne
    {
        return $this->hasOne(AgentProfileTask::class, 'customer_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(self::class, 'referred_by_id');
    }

    public function assignmentLogs(): HasMany
    {
        return $this->hasMany(AgentAssignmentLog::class, 'customer_id');
    }

    public function commissionRates(): HasMany
    {
        return $this->hasMany(AgentCommissionRate::class, 'agent_id');
    }

    public function agentCommissions(): HasMany
    {
        return $this->hasMany(AgentCommission::class, 'agent_id');
    }

    public function frontHomeRouteName(): string
    {
        if ($this->isAgent()) {
            return 'front.agent.dashboard';
        }

        return $this->hasActivePlan() ? 'front.users.dashboard' : 'front.users.profile';
    }

    public function userPlans(): HasMany
    {
        return $this->hasMany(UserPlan::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function paymentLogs(): HasMany
    {
        return $this->hasMany(PaymentLog::class);
    }

    public function activeUserPlan(): ?UserPlan
    {
        return once(function () {
            return $this->userPlans()
                ->with('plan')
                ->where('next_purchase_date', '>=', now()->toDateString())
                ->orderByDesc('next_purchase_date')
                ->first();
        });
    }

    /**
     * Same plan as activeUserPlan(), as a relation so listings can eager load and filter by it.
     */
    public function currentUserPlan(): HasOne
    {
        return $this->hasOne(UserPlan::class)->ofMany(
            ['next_purchase_date' => 'max', 'id' => 'max'],
            fn ($query) => $query->where('next_purchase_date', '>=', now()->toDateString())
        );
    }

    public function hasActivePlan(): bool
    {
        return $this->activeUserPlan() !== null;
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function advertisements(): HasMany
    {
        return $this->hasMany(Advertisement::class);
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }

    public function fullName(): string
    {
        return trim("{$this->fname} {$this->lname}");
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new FrontVerifyEmail);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new FrontResetPassword($token));
    }
}
