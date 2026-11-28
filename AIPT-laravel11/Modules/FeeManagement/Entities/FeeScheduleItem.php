<?php

namespace Modules\FeeManagement\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeScheduleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'schedule_id',
        'official_fee_id',
        'attorney_fee_id',
        'override_amount',
        'discount_percentage',
        'discount_amount',
        'markup_percentage',
        'markup_amount',
        'notes',
    ];

    protected $casts = [
        'override_amount' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'markup_percentage' => 'decimal:2',
        'markup_amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = ['calculated_amount'];

    /**
     * Get the schedule that owns this item.
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(FeeSchedule::class, 'schedule_id');
    }

    /**
     * Get the official fee for this item.
     */
    public function officialFee(): BelongsTo
    {
        return $this->belongsTo(OfficialFee::class, 'official_fee_id');
    }

    /**
     * Get the attorney fee for this item.
     */
    public function attorneyFee(): BelongsTo
    {
        return $this->belongsTo(AttorneyFee::class, 'attorney_fee_id');
    }

    /**
     * Calculate the final amount after discounts and markups.
     */
    public function getCalculatedAmountAttribute()
    {
        $baseAmount = $this->override_amount;

        if (!$baseAmount) {
            if ($this->official_fee_id) {
                $baseAmount = $this->officialFee?->amount_in_sar ?? 0;
            } elseif ($this->attorney_fee_id) {
                $baseAmount = $this->attorneyFee?->amount_in_sar ?? 0;
            }
        }

        // Apply discounts
        $amount = $baseAmount;
        if ($this->discount_percentage > 0) {
            $amount -= ($amount * ($this->discount_percentage / 100));
        }
        if ($this->discount_amount > 0) {
            $amount -= $this->discount_amount;
        }

        // Apply markups
        if ($this->markup_percentage > 0) {
            $amount += ($amount * ($this->markup_percentage / 100));
        }
        if ($this->markup_amount > 0) {
            $amount += $this->markup_amount;
        }

        return round(max(0, $amount), 2);
    }

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Modules\FeeManagement\Database\factories\FeeScheduleItemFactory::new();
    }
}

