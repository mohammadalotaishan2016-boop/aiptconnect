<?php

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientCredit extends Model
{
    use HasFactory;

    protected $table = 'acc_client_credits';

    protected $fillable = [
        'client_id',
        'amount',
        'currency',
        'exchange_rate',
        'credit_date',
        'description',
        'reference',
        'status'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'exchange_rate' => 'decimal:8',
        'credit_date' => 'date'
    ];

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\Modules\Accounting\Database\factories\ClientCreditFactory::new();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Get the USD equivalent of the credit amount
     */
    public function getUsdAmountAttribute(): float
    {
        return $this->amount / $this->exchange_rate;
    }

    /**
     * Get the SAR equivalent of the credit amount
     */
    public function getSarAmountAttribute(): float
    {
        return $this->amount * 3.75; // Approximate SAR rate
    }
} 