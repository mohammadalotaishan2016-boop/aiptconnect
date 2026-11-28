<?php

namespace Modules\FeeManagement\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FeeApplication extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'related_type',
        'related_id',
        'official_fee_id',
        'attorney_fee_id',
        'schedule_id',
        'quantity',
        'unit_price',
        'currency',
        'discount_amount',
        'tax_percentage',
        'tax_amount',
        'total_amount',
        'notes',
        'status',
        'applied_at',
        'applied_by',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_percentage' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'applied_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $appends = ['net_amount'];

    /**
     * Get the related model (Invoice, Transaction, Ticket, etc.).
     */
    public function relatable(): MorphTo
    {
        return $this->morphTo('related');
    }

    /**
     * Get the official fee for this application.
     */
    public function officialFee(): BelongsTo
    {
        return $this->belongsTo(OfficialFee::class, 'official_fee_id');
    }

    /**
     * Get the attorney fee for this application.
     */
    public function attorneyFee(): BelongsTo
    {
        return $this->belongsTo(AttorneyFee::class, 'attorney_fee_id');
    }

    /**
     * Get the schedule for this application.
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(FeeSchedule::class, 'schedule_id');
    }

    /**
     * Get the user who applied this fee.
     */
    public function applier(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'applied_by');
    }

    /**
     * Get the net amount (before tax).
     */
    public function getNetAmountAttribute()
    {
        $subtotal = ($this->unit_price * $this->quantity) - $this->discount_amount;
        return round($subtotal, 2);
    }

    /**
     * Calculate and set the total amount.
     */
    public function calculateTotal()
    {
        $netAmount = $this->net_amount;
        $this->tax_amount = round($netAmount * ($this->tax_percentage / 100), 2);
        $this->total_amount = round($netAmount + $this->tax_amount, 2);
        return $this;
    }

    /**
     * Scope a query to filter by status.
     */
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include pending applications.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include applied applications.
     */
    public function scopeApplied($query)
    {
        return $query->where('status', 'applied');
    }

    /**
     * Scope a query to filter by related model.
     */
    public function scopeForRelated($query, $type, $id)
    {
        return $query->where('related_type', $type)->where('related_id', $id);
    }

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Modules\FeeManagement\Database\factories\FeeApplicationFactory::new();
    }
}

