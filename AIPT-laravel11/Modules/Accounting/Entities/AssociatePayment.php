<?php

namespace Modules\Accounting\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssociatePayment extends Model
{
    protected $table = 'acc_associate_payments';

    protected $fillable = [
        'payment_date', 'reference', 'currency', 'exchange_rate', 'amount',
        'method', 'bank_id', 'notes', 'issuer_branch_id', 'created_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'exchange_rate' => 'decimal:6',
        'amount' => 'decimal:2',
    ];

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function issuerBranch(): BelongsTo
    {
        return $this->belongsTo(IssuerBranch::class, 'issuer_branch_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(AssociatePaymentAllocation::class, 'associate_payment_id');
    }
}
