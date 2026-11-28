<?php

namespace Modules\FeeManagement\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficialFee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'fee_type_id',
        'country_id',
        'jurisdiction',
        'official_body',
        'base_amount',
        'currency',
        'exchange_rate',
        'effective_from',
        'effective_to',
        'status',
        'superseded_by',
        'notes',
        'conditions',
        'reference_number',
        'source_url',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'base_amount' => 'decimal:2',
        'exchange_rate' => 'decimal:8',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'conditions' => 'array',
        'approved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $appends = ['amount_in_sar', 'amount_in_usd', 'is_current', 'is_future'];

    /**
     * Get the fee type that owns the official fee.
     */
    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class, 'fee_type_id');
    }

    /**
     * Get the country that owns the official fee.
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(\Modules\Patent\Entities\Country::class, 'country_id');
    }

    /**
     * Get the official fee that superseded this one.
     */
    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(OfficialFee::class, 'superseded_by');
    }

    /**
     * Get official fees that this fee superseded.
     */
    public function supersedes(): HasMany
    {
        return $this->hasMany(OfficialFee::class, 'superseded_by');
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
     * Get fee schedule items for this official fee.
     */
    public function scheduleItems(): HasMany
    {
        return $this->hasMany(FeeScheduleItem::class, 'official_fee_id');
    }

    /**
     * Get fee applications for this official fee.
     */
    public function applications(): HasMany
    {
        return $this->hasMany(FeeApplication::class, 'official_fee_id');
    }

    /**
     * Get the amount in SAR.
     */
    public function getAmountInSarAttribute()
    {
        return round($this->base_amount * $this->exchange_rate, 2);
    }
  /**
 * Get the amount in USD.
 */
public function getAmountInUsdAttribute()
{
    return round($this->amount_in_sar / 3.75, 2);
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
            ->where(function ($query) {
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
     * Scope a query to filter by currency.
     */
    public function scopeByCurrency($query, $currency)
    {
        return $query->where('currency', $currency);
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
        return \Modules\FeeManagement\Database\factories\OfficialFeeFactory::new();
    }
}
