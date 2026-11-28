<?php

namespace Modules\FeeManagement\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttorneyFee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'fee_type_id',
        'country_id',
        'service_tier',
        'pricing_model',
        'base_amount',
        'currency',
        'exchange_rate',
        'minimum_amount',
        'maximum_amount',
        'hourly_rate',
        'estimated_hours',
        'percentage_rate',
        'tiered_pricing',
        'effective_from',
        'effective_to',
        'status',
        'superseded_by',
        'description',
        'terms_and_conditions',
        'requires_client_approval',
        'is_negotiable',
        'discounts',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'base_amount' => 'decimal:2',
        'exchange_rate' => 'decimal:8',
        'minimum_amount' => 'decimal:2',
        'maximum_amount' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'estimated_hours' => 'integer',
        'percentage_rate' => 'decimal:2',
        'tiered_pricing' => 'array',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'requires_client_approval' => 'boolean',
        'is_negotiable' => 'boolean',
        'discounts' => 'array',
        'approved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $appends = ['amount_in_sar', 'amount_of_usd' ,'is_current', 'is_future', 'calculated_amount'];

    /**
     * Get the fee type that owns the attorney fee.
     */
    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class, 'fee_type_id');
    }

    /**
     * Get the country that owns the attorney fee.
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(\Modules\Patent\Entities\Country::class, 'country_id');
    }

    /**
     * Get the attorney fee that superseded this one.
     */
    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(AttorneyFee::class, 'superseded_by');
    }

    /**
     * Get attorney fees that this fee superseded.
     */
    public function supersedes(): HasMany
    {
        return $this->hasMany(AttorneyFee::class, 'superseded_by');
    }

    /**
     * Get the user who approved this fee.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    /**
     * Get the user who created this fee.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get the user who last updated this fee.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    /**
     * Get fee schedule items for this attorney fee.
     */
    public function scheduleItems(): HasMany
    {
        return $this->hasMany(FeeScheduleItem::class, 'attorney_fee_id');
    }

    /**
     * Get fee applications for this attorney fee.
     */
    public function applications(): HasMany
    {
        return $this->hasMany(FeeApplication::class, 'attorney_fee_id');
    }

    /**
     * Get the amount in SAR.
     */
    public function getAmountInSarAttribute()
    {
        return round($this->base_amount * $this->exchange_rate, 2);
    }
/**
 * Get amount in USD.
 */
/**
 * Get amount in USD from SAR.
 */
public function getAmountOfUsdAttribute()
{
  

    return round($this->amount_in_sar /  3.75, 2);
}
    /**
     * Calculate the fee amount based on pricing model.
     */
    public function getCalculatedAmountAttribute()
    {
        switch ($this->pricing_model) {
            case 'hourly':
                return $this->hourly_rate * ($this->estimated_hours ?? 1);
            case 'fixed':
            default:
                return $this->base_amount;
        }
    }

    /**
     * Check if the fee is currently active.
     */
    public function getIsCurrentAttribute()
    {
        if ($this->status !== 'active') {
            return false;
        }

        $now = now();
        $isAfterStart = $now->greaterThanOrEqualTo($this->effective_from);
        $isBeforeEnd = !$this->effective_to || $now->lessThanOrEqualTo($this->effective_to);

        return $isAfterStart && $isBeforeEnd;
    }

    /**
     * Check if the fee is for future implementation.
     */
    public function getIsFutureAttribute()
    {
        return $this->status === 'active' && now()->lessThan($this->effective_from);
    }

    /**
     * Scope a query to only include active fees.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope a query to only include current fees.
     */
    public function scopeCurrent($query)
    {
        return $query->where('status', 'active')
            ->whereDate('effective_from', '<=', now())
            ->where(function($query) {
                $query->whereNull('effective_to')
                      ->orWhereDate('effective_to', '>=', now());
            });
    }

    /**
     * Scope a query to filter by country.
     */
    public function scopeForCountry($query, $countryId)
    {
        return $query->where('country_id', $countryId);
    }

    /**
     * Scope a query to filter by service tier.
     */
    public function scopeByTier($query, $tier)
    {
        return $query->where('service_tier', $tier);
    }

    /**
     * Scope a query to filter by pricing model.
     */
    public function scopeByPricingModel($query, $model)
    {
        return $query->where('pricing_model', $model);
    }

    /**
     * Scope a query to only include negotiable fees.
     */
    public function scopeNegotiable($query)
    {
        return $query->where('is_negotiable', true);
    }

    /**
     * Scope a query to only include approved fees.
     */
    public function scopeApproved($query)
    {
        return $query->whereNotNull('approved_at');
    }

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Modules\FeeManagement\Database\factories\AttorneyFeeFactory::new();
    }
}

