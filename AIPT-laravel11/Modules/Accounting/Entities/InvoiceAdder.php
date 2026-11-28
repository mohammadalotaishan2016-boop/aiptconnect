<?php

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceAdder extends Model
{
    use SoftDeletes;

    protected $table = 'acc_invoice_adders';

    protected $fillable = [
        'invoice_id',
        'name',
        'description',
        'type', // 'charge' or 'discount'
        'amount',
        'currency',
        'percentage',
        'is_percentage',
        'sort_order'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'percentage' => 'decimal:2',
        'is_percentage' => 'boolean',
        'sort_order' => 'integer'
    ];

    // Constants for adder types
    const TYPE_CHARGE = 'charge';
    const TYPE_DISCOUNT = 'discount';

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * Get the calculated amount based on whether it's percentage or fixed
     */
    public function getCalculatedAmountAttribute(): float
    {
        if ($this->is_percentage) {
            // Calculate subtotal from invoice items
            $subtotal = $this->invoice->items->sum('line_gross');
            return $subtotal * ($this->percentage / 100);
        }
        return $this->amount;
    }

    /**
     * Get the adder type color for UI
     */
    public function getTypeColorAttribute(): string
    {
        return $this->type === self::TYPE_CHARGE ? 'danger' : 'success';
    }

    /**
     * Get the adder type label
     */
    public function getTypeLabelAttribute(): string
    {
        return $this->type === self::TYPE_CHARGE ? 'Additional Charge' : 'Discount';
    }
} 