<?php 

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoicePayment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'acc_invoice_payments';
    // Payment method constants
    const METHOD_BANK_TRANSFER = 'bank_transfer';
    const METHOD_CREDIT_CARD = 'credit_card';
    const METHOD_CASH = 'cash';
    const METHOD_OTHER = 'other';
    protected $fillable = [
        'invoice_id',
        'method',
        'amount',
        'currency',
        'exchange_rate',
        'paid_on',
        'transaction_ref',
        'bank_id'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'exchange_rate' => 'decimal:8',
        'paid_on' => 'date'
    ];

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\Modules\Accounting\Database\factories\InvoicePaymentFactory::new();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
public function bank()
{
    return $this->belongsTo(\Modules\Accounting\Entities\Bank::class);
}

}
