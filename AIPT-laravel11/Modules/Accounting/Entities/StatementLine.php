<?php 

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatementLine extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'acc_statement_lines';

    protected $fillable = [
        'statement_id',
        'date',
        'invoice_id',
        'particulars',
        'line_no',
        'filing_no',
        'official_fees',
        'attorney_fees',
        'discount_amount',
        'vat_amount',
        'total_fees',
        'exchange_rate',
        'debit_usd',
        'payment_sar',
        'credit_usd',
        'balance_sar',
        'balance_usd',
        'remarks'
    ];

    protected $casts = [
        'date' => 'date',
        'official_fees' => 'decimal:2',
        'attorney_fees' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'total_fees' => 'decimal:2',
        'exchange_rate' => 'decimal:8',
        'debit_usd' => 'decimal:2',
        'payment_sar' => 'decimal:2',
        'credit_usd' => 'decimal:2',
        'balance_sar' => 'decimal:2',
        'balance_usd' => 'decimal:2'
    ];

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\Modules\Accounting\Database\factories\StatementLineFactory::new();
    }

    public function statement(): BelongsTo
    {
        return $this->belongsTo(Statement::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
