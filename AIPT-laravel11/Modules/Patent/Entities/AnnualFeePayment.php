<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnualFeePayment extends Model
{
    protected $table = 'pt_annual_fee_payments';
    
    protected $fillable = [
        'deadline_id',
        'amount_paid',
        'currency',
        'exchange_rate',
        'amount_usd',
        'payment_date',
        'payment_method',
        'transaction_reference',
        'notes',
        'recorded_by'
    ];

    protected $casts = [
        'amount_paid' => 'decimal:2',
        'exchange_rate' => 'decimal:8',
        'amount_usd' => 'decimal:2',
        'payment_date' => 'date'
    ];

    public function deadline(): BelongsTo
    {
        return $this->belongsTo(AnnualFeeDeadline::class, 'deadline_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'recorded_by');
    }
}
