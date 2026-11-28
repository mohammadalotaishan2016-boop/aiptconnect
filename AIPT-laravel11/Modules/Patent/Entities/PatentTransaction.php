<?php

namespace Modules\Patent\Entities;

use App\Models\User;
use App\Models\ActionsTypeTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Patent\Http\Traits\TransactionAuditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PatentTransaction extends Model
{
    use HasFactory;
    use TransactionAuditable;

    protected static function newFactory()
    {
        return \Modules\Patent\Database\Factories\PatentTransactionFactory::new();
    }

    protected $table = 'pt_transactions';

    protected $fillable = [
        'reference_no',
        'patent_id',
        'country_detail_id',
        'transaction_type_id',
        'target_type',
        'target_id',
        'aipt_ref',
        'country',
        'amount',
        'amount_usd',
        'currency',
        'exchange_rate',
        'transaction_date',
        'deadline',
        'bill_deadline',
        'description',
        'payment_method',
        'transaction_reference',
        'invoice_no',
        'pto_invoice_no',
        'status',
        'bill_status',
        'has_bills',
        'stages',
        'role_ranks',
        'created_by',
        'approved_by',
        'approved_at',
        'acc_approved_by',
        'acc_approved_at',
        'acc_status'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_usd' => 'decimal:2',
        'exchange_rate' => 'decimal:4',
        'transaction_date' => 'date',
        'deadline' => 'date',
        'bill_deadline' => 'date',
        'approved_at' => 'datetime',
        'stages' => 'array',
        'role_ranks' => 'array',
        'has_bills' => 'boolean'
    ];

    /**
     * Get the patent that owns the transaction.
     */
    public function patent(): BelongsTo
    {
        return $this->belongsTo(PatentTicket::class, 'patent_id');
    }

    /**
     * Get the transaction type.
     */
    public function transactionType(): BelongsTo
    {
        return $this->belongsTo(ActionsTypeTransaction::class, 'transaction_type_id');
    }

    /**
     * Get the user who created the transaction.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who approved the transaction.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }


  public function Accapprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
    /**
     * Get transaction comments.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(PatentTransactionComment::class, 'transaction_id');
    }

    /**
     * Get the country detail (sub-application) for this transaction.
     */
    public function countryDetail()
    {
        if (!$this->country_detail_id) {
            return null;
        }

        return \Illuminate\Support\Facades\DB::table('pt_country_details_tkts')
            ->where('id', $this->country_detail_id)
            ->first();
    }
    public function countryDetails(): BelongsTo
    {
        return $this->belongsTo(
            PtCountryDetailsTkt::class,
            'country_detail_id'
        );
    }

    /**
     * Resolve AIPT Reference for display: use stored value, else from country detail (sub-application), else from patent,
     * else from any country detail of this patent (e.g. when transaction has no country_detail_id but ref is on sub-application).
     * Keeps behaviour consistent with /patents/reports/detailed and fixes show page (e.g. patent 513, transaction 100, country-details 383).
     */
    public function getAiptRefAttribute($value)
    {
        if ($value !== null && trim((string) $value) !== '') {
            return $value;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('pt_country_details_tkts', 'aipt_ref')) {
            if ($this->country_detail_id) {
                $resolved = \Illuminate\Support\Facades\DB::table('pt_country_details_tkts')
                    ->where('id', $this->country_detail_id)
                    ->value('aipt_ref');
                if ($resolved !== null && trim((string) $resolved) !== '') {
                    return trim($resolved);
                }
            }
            if ($this->patent_id) {
                $resolved = \Illuminate\Support\Facades\DB::table('pt_patent_tkts')
                    ->where('id', $this->patent_id)
                    ->value('aipt_ref');
                if ($resolved !== null && trim((string) $resolved) !== '') {
                    return trim($resolved);
                }
                // No country_detail_id or patent ref: use any sub-application (country detail) of this patent
                $resolved = \Illuminate\Support\Facades\DB::table('pt_country_details_tkts')
                    ->where('table_id', $this->patent_id)
                    ->where('table_type', 'pt_patent_tkts')
                    ->whereNotNull('aipt_ref')
                    ->where('aipt_ref', '!=', '')
                    ->value('aipt_ref');
                if ($resolved !== null && trim((string) $resolved) !== '') {
                    return trim($resolved);
                }
            }
        } else {
            if ($this->patent_id) {
                $resolved = \Illuminate\Support\Facades\DB::table('pt_patent_tkts')
                    ->where('id', $this->patent_id)
                    ->value('aipt_ref');
                if ($resolved !== null && trim((string) $resolved) !== '') {
                    return trim($resolved);
                }
            }
        }
        return $value;
    }

    /**
     * Convenience accessor for Filing No used in reports/views.
     * 1) Prefer the explicit countryDetails relation when country_detail_id is set.
     * 2) Fallback: resolve country detail by patent + country name (like PatentInvoiceExport).
     */
    public function getFilingNoAttribute()
    {
        // Prefer linked countryDetails record if present
        if ($this->country_detail_id && $this->countryDetails) {
            if (!empty($this->countryDetails->filing_no)) {
                return $this->countryDetails->filing_no;
            }
        }

        // Fallback: try to find country detail by patent + country name
        if (!$this->patent_id || !$this->country) {
            return null;
        }

        $countryId = \Illuminate\Support\Facades\DB::table('pt_countries')
            ->where('name', 'LIKE', '%' . $this->country . '%')
            ->orderByRaw('LENGTH(name) DESC')
            ->limit(1)
            ->value('id');

        if (!$countryId) {
            return null;
        }

        $countryDetails = \Illuminate\Support\Facades\DB::table('pt_country_details_tkts')
            ->where('table_id', $this->patent_id)
            ->where('table_type', 'pt_patent_tkts')
            ->where('country_id', $countryId)
            ->first();

        return $countryDetails->filing_no ?? null;
    }

    /**
     * Convenience accessor for Filing Date used in reports/views.
     * Same logic as filing_no accessor.
     */
    public function getFilingDateAttribute()
    {
        if ($this->country_detail_id && $this->countryDetails) {
            if (!empty($this->countryDetails->filing_date)) {
                return $this->countryDetails->filing_date;
            }
        }

        if (!$this->patent_id || !$this->country) {
            return null;
        }

        $countryId = \Illuminate\Support\Facades\DB::table('pt_countries')
            ->where('name', 'LIKE', '%' . $this->country . '%')
            ->orderByRaw('LENGTH(name) DESC')
            ->limit(1)
            ->value('id');

        if (!$countryId) {
            return null;
        }

        $countryDetails = \Illuminate\Support\Facades\DB::table('pt_country_details_tkts')
            ->where('table_id', $this->patent_id)
            ->where('table_type', 'pt_patent_tkts')
            ->where('country_id', $countryId)
            ->first();

        return $countryDetails->filing_date ?? null;
    }

   /**
     * Scope a query to only include transactions with specific status.
     */
    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include transactions within date range.
     */
    public function scopeWithinDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('transaction_date', [$startDate, $endDate]);
    }

    /**
     * Scope a query to only include transactions with specific country.
     */
    public function scopeFromCountry($query, $country)
    {
        return $query->where('country', $country);
    }

    /**
     * Scope a query to only include transactions with value range.
     */
    public function scopeWithValueRange($query, $minValue, $maxValue)
    {
        return $query->whereBetween('amount_usd', [$minValue, $maxValue]);
    }

    /**
     * Scope a query to search across multiple fields.
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('reference_no', 'LIKE', "%{$search}%")
              ->orWhere('description', 'LIKE', "%{$search}%")
              ->orWhere('country', 'LIKE', "%{$search}%")
              ->orWhere('invoice_no', 'LIKE', "%{$search}%")
              ->orWhere('transaction_reference', 'LIKE', "%{$search}%");
        });
    }

    /**
     * Get formatted amount attribute.
     */
    public function getFormattedAmountAttribute()
    {
        return number_format($this->amount, 2);
    }

    /**
     * Get formatted USD amount attribute.
     */
    public function getFormattedAmountUsdAttribute()
    {
        return '$' . number_format($this->amount_usd, 2);
    }

    /**
     * Get status badge color.
     */
    public function getStatusBadgeAttribute()
    {
        $statusColors = [
            'pending' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            'paid' => 'info',
            'cancelled' => 'secondary',
        ];

        return $statusColors[strtolower($this->status)] ?? 'secondary';
    }

    /**
     * Get bill status badge color.
     */
    public function getBillStatusBadgeAttribute()
    {
        $statusColors = [
            'not_billed' => 'secondary',
            'billed' => 'warning',
            'partial_paid' => 'info',
            'paid' => 'success',
            'not_paid' => 'danger',
        ];

        return $statusColors[strtolower($this->bill_status)] ?? 'secondary';
    }

    /**
     * Check if transaction is overdue.
     */
    public function getIsOverdueAttribute()
    {
        return $this->deadline && $this->deadline->isPast() && $this->status !== 'paid';
    }

    /**
     * Get days until deadline.
     */
    public function getDaysUntilDeadlineAttribute()
    {
        if (!$this->deadline) {
            return null;
        }

        return (int) now()->diffInDays($this->deadline, false);
    }

    /**
     * Generate unique reference number.
     */
    public static function generateReferenceNumber()
    {
        $prefix = 'PT-TXN-';
        $lastTransaction = static::where('reference_no', 'like', $prefix . '%')
            ->orderBy('reference_no', 'desc')
            ->first();

        if ($lastTransaction) {
            $lastNumber = (int) substr($lastTransaction->reference_no, strlen($prefix));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaction) {
            if (empty($transaction->reference_no)) {
                $transaction->reference_no = static::generateReferenceNumber();
            }
            
            if (empty($transaction->created_by)) {
                $transaction->created_by = auth()->id() ?? 1; // Default to user ID 1 for tests
            }
            
            // Calculate amount_usd if not set
            if (empty($transaction->amount_usd) && !empty($transaction->amount) && !empty($transaction->exchange_rate)) {
                $transaction->amount_usd = $transaction->amount * $transaction->exchange_rate;
            }
        });
    }
}
