<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'india_rate',
        'global_rate',
        'duration_days',
        'max_video_size_mb',
        'max_video_count',
        'max_project_count',
        'max_article_count',
        'max_team_count',
        'max_service_count',
        'max_document_count',
        'max_document_size_mb',
        'max_offer_count',
    ];

    protected $casts = [
        'india_rate' => 'decimal:2',
        'global_rate' => 'decimal:2',
        'duration_days' => 'integer',
        'max_video_size_mb' => 'integer',
        'max_video_count' => 'integer',
        'max_project_count' => 'integer',
        'max_article_count' => 'integer',
        'max_team_count' => 'integer',
        'max_service_count' => 'integer',
        'max_document_count' => 'integer',
        'max_document_size_mb' => 'integer',
        'max_offer_count' => 'integer',
    ];

    public const REGION_INDIA = 'india';

    public const REGION_GLOBAL = 'global';

    /**
     * India (INR) for customers in India or with no country; Global (USD) otherwise.
     */
    public static function regionForUser(User $user): string
    {
        $user->loadMissing('companyProfile');
        $country = trim((string) ($user->companyProfile?->country ?: $user->country ?: ''));

        return $country === '' || strcasecmp($country, 'India') === 0
            ? self::REGION_INDIA
            : self::REGION_GLOBAL;
    }

    public function rateForRegion(string $region): float
    {
        if ($region === self::REGION_GLOBAL) {
            return (float) $this->global_rate;
        }

        return (float) $this->india_rate;
    }

    public static function currencyForRegion(string $region): string
    {
        return $region === self::REGION_GLOBAL ? 'USD' : 'INR';
    }

    public function formattedRateForRegion(string $region): string
    {
        $symbol = $region === self::REGION_GLOBAL ? '$' : '₹';

        return $symbol.number_format($this->rateForRegion($region), 0);
    }

    public function userPlans(): HasMany
    {
        return $this->hasMany(UserPlan::class);
    }

    public function paymentLogs(): HasMany
    {
        return $this->hasMany(PaymentLog::class);
    }
}
