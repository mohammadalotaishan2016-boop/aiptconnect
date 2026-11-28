<?php

namespace Modules\FeeManagement\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'code',
        'description',
        'classification',
        'is_recurring',
        'recurring_period_months',
        'requires_approval',
        'is_taxable',
        'tax_percentage',
        'is_active',
        'metadata',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_recurring' => 'boolean',
        'recurring_period_months' => 'integer',
        'requires_approval' => 'boolean',
        'is_taxable' => 'boolean',
        'tax_percentage' => 'decimal:2',
        'is_active' => 'boolean',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the category that owns the fee type.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(FeeCategory::class, 'category_id');
    }

    /**
     * Get the official fees for this fee type.
     */
    public function officialFees(): HasMany
    {
        return $this->hasMany(OfficialFee::class, 'fee_type_id');
    }

    /**
     * Get active official fees for this fee type.
     */
    public function activeOfficialFees(): HasMany
    {
        return $this->officialFees()->where('status', 'active')
            ->whereDate('effective_from', '<=', now())
            ->where(function($query) {
                $query->whereNull('effective_to')
                      ->orWhereDate('effective_to', '>=', now());
            });
    }

    /**
     * Get the attorney fees for this fee type.
     */
    public function attorneyFees(): HasMany
    {
        return $this->hasMany(AttorneyFee::class, 'fee_type_id');
    }

    /**
     * Get active attorney fees for this fee type.
     */
    public function activeAttorneyFees(): HasMany
    {
        return $this->attorneyFees()->where('status', 'active')
            ->whereDate('effective_from', '<=', now())
            ->where(function($query) {
                $query->whereNull('effective_to')
                      ->orWhereDate('effective_to', '>=', now());
            });
    }

    /**
     * Get the user who created this fee type.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get the user who last updated this fee type.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    /**
     * Scope a query to only include active fee types.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to filter by classification.
     */
    public function scopeClassification($query, $classification)
    {
        return $query->where('classification', $classification);
    }

    /**
     * Scope a query to only include recurring fee types.
     */
    public function scopeRecurring($query)
    {
        return $query->where('is_recurring', true);
    }

    /**
     * Scope a query to only include taxable fee types.
     */
    public function scopeTaxable($query)
    {
        return $query->where('is_taxable', true);
    }

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Modules\FeeManagement\Database\factories\FeeTypeFactory::new();
    }
}

