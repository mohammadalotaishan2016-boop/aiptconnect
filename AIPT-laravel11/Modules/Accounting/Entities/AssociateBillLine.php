<?php

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssociateBillLine extends Model
{
    protected $table = 'acc_associate_bill_lines';

    protected $fillable = [
        'associate_bill_id', 'sort_order', 'description', 'quantity', 'unit_amount',
        'line_total', 'acc_client_id', 'acc_invoice_id',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'unit_amount' => 'decimal:4',
        'line_total' => 'decimal:2',
    ];

    public function associateBill(): BelongsTo
    {
        return $this->belongsTo(AssociateBill::class, 'associate_bill_id');
    }

    public function accClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'acc_client_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'acc_invoice_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(AssociatePaymentAllocation::class, 'associate_bill_line_id');
    }

    public function getPaidAmountAttribute(): float
    {
        return round((float) $this->allocations()->sum('amount'), 2);
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(0, round((float) $this->line_total - $this->paid_amount, 2));
    }
}
