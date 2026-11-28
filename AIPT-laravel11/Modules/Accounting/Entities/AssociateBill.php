<?php

namespace Modules\Accounting\Entities;

use App\Models\Associate;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class AssociateBill extends Model
{
    protected $table = 'acc_associate_bills';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PARTIALLY_PAID = 'partially_paid';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'associate_id', 'reference_number', 'bill_date', 'due_date', 'currency',
        'status', 'total_amount', 'notes', 'issuer_branch_id', 'created_by',
    ];

    protected $casts = [
        'bill_date' => 'date',
        'due_date' => 'date',
        'total_amount' => 'decimal:2',
    ];

    public function associate(): BelongsTo
    {
        return $this->belongsTo(Associate::class, 'associate_id');
    }

    public function issuerBranch(): BelongsTo
    {
        return $this->belongsTo(IssuerBranch::class, 'issuer_branch_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(AssociateBillLine::class, 'associate_bill_id')->orderBy('sort_order');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_RECEIVED,
            self::STATUS_APPROVED,
            self::STATUS_PARTIALLY_PAID,
            self::STATUS_PAID,
            self::STATUS_CANCELLED,
        ];
    }

    public function recalculateTotalFromLines(): void
    {
        $sum = (float) $this->lines()->sum('line_total');
        $this->total_amount = round($sum, 2);
        $this->saveQuietly();
    }
}
