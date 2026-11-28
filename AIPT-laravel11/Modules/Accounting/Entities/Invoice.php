<?php 
namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
  use Illuminate\Database\Eloquent\Relations\HasMany; // Correct namespace
use Illuminate\Database\Eloquent\Relations\BelongsTo; // Correct namespace
use Illuminate\Database\Eloquent\Relations\MorphMany; // Correct namespace
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Invoice extends Model
{
     use SoftDeletes, HasFactory;

    protected $table = 'acc_invoices';

    protected $fillable = [
        'client_id',
        'client_ref',
        'aipt_ref',
        'invoice_number',
        'invoice_date',
        'status',
        'discount_amount',
        'gross_amount',
        'notes',
        'accounting_memo',
        'issuer_branch_id',
        'added_by'
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'discount_amount' => 'decimal:2',
        'gross_amount' => 'decimal:2'
    ];

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\Modules\Accounting\Database\factories\InvoiceFactory::new();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function issuerBranch(): BelongsTo
    {
        return $this->belongsTo(IssuerBranch::class, 'issuer_branch_id');
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function statementLines(): HasMany
    {
        return $this->hasMany(StatementLine::class);
    }

    public function adders(): HasMany
    {
        return $this->hasMany(InvoiceAdder::class)->orderBy('sort_order');
    }

    // Status constants
    const STATUS_DRAFT = 'draft';
    const STATUS_ISSUED = 'issued';
    const STATUS_PAID = 'paid';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_PAID_PARTIAL = 'paid_partial';
    const STATUS_NON_PAID = 'non_paid';

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Get the currency for this invoice (default to USD)
     */
    public function getCurrencyAttribute(): string
    {
        return 'USD'; // Default currency, you can modify this based on your needs
    }

    /**
     * Get the balance for this invoice
     */
    public function getBalanceAttribute(): float
    {
        $totalPaid = $this->payments->sum('amount');
        return (float) $this->gross_amount - $totalPaid;
    }

public function getBalanceUsdAttribute(): float
{
    return (float) $this->statementLines->sum('balance_usd');
}
public function getBalanceSarAttribute(): float
{
    return (float) $this->statementLines->sum('balance_sar');
}

    /**
     * Subtotal from invoice items (sum of line_net). When no items, falls back to gross_amount so total still shows.
     */
    public function getSubtotalAttribute(): float
    {
        $items = $this->relationLoaded('invoiceItems') ? $this->invoiceItems : $this->invoiceItems();
        $sum = (float) $items->sum('line_net');
        return $sum > 0 ? $sum : (float) $this->gross_amount;
    }

    /**
     * Tax amount from invoice items (sum of tax_value). Not stored on invoice; computed from items.
     */
    public function getTaxAmountAttribute(): float
    {
        $items = $this->relationLoaded('invoiceItems') ? $this->invoiceItems : $this->invoiceItems();
        return (float) $items->sum('tax_value');
    }

    /**
     * Tax percentage derived from subtotal and tax (for display). When no items, 0.
     */
    public function getTaxPercentageAttribute(): float
    {
        $subtotal = $this->subtotal;
        $tax = $this->tax_amount;
        if ($subtotal > 0 && $tax > 0) {
            return round(100 * $tax / $subtotal, 2);
        }
        return 0.0;
    }

    /**
     * Get the status color for badges
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'draft' => 'secondary',
            'issued' => 'warning',
            'paid' => 'success',
            'cancelled' => 'danger',
            'paid_partial' => 'info',
            'non_paid' => 'danger',
            default => 'secondary'
        };
    }

    /**
     * When invoice is soft-deleted, soft-delete all related records (items, payments, adders, attachments, statement lines).
     */
    protected static function booted(): void
    {
        static::deleting(function (Invoice $invoice) {
            if ($invoice->isForceDeleting()) {
                return;
            }
            $invoice->invoiceItems()->get()->each->delete();
            $invoice->payments()->get()->each->delete();
            $invoice->adders()->get()->each->delete();
            $invoice->attachments()->get()->each->delete();
            \Modules\Accounting\Entities\StatementLine::where('invoice_id', $invoice->id)
                ->get()
                ->each
                ->delete();
        });
    }
}
