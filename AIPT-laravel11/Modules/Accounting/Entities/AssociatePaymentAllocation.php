<?php

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssociatePaymentAllocation extends Model
{
    protected $table = 'acc_associate_payment_allocations';

    protected $fillable = [
        'associate_payment_id', 'associate_bill_line_id', 'amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(AssociatePayment::class, 'associate_payment_id');
    }

    public function billLine(): BelongsTo
    {
        return $this->belongsTo(AssociateBillLine::class, 'associate_bill_line_id');
    }
}
