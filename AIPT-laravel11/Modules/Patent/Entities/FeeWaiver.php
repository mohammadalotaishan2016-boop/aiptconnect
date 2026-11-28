<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeWaiver extends Model
{
    protected $table = 'pt_fee_waivers';
    
    protected $fillable = [
        'deadline_id',
        'waiver_reason',
        'waiver_amount',
        'approved_by',
        'approved_at',
        'notes',
        'status'
    ];

    protected $casts = [
        'waiver_amount' => 'decimal:2',
        'approved_at' => 'datetime'
    ];

    public function deadline(): BelongsTo
    {
        return $this->belongsTo(AnnualFeeDeadline::class, 'deadline_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    /**
     * Approve waiver
     */
    public function approve(int $userId, string $notes = null): void
    {
        $this->update([
            'status' => 'approved',
            'approved_by' => $userId,
            'approved_at' => now(),
            'notes' => $notes ?? $this->notes
        ]);

        // Update deadline status to waived
        $this->deadline->update(['status' => 'waived']);
    }

    /**
     * Reject waiver
     */
    public function reject(string $notes = null): void
    {
        $this->update([
            'status' => 'rejected',
            'notes' => $notes ?? $this->notes
        ]);
    }

    /**
     * Get waiver reason label
     */
    public function getReasonLabelAttribute(): string
    {
        return match($this->waiver_reason) {
            'client_request' => 'Client Request',
            'administrative' => 'Administrative',
            'financial_hardship' => 'Financial Hardship',
            'legal_issue' => 'Legal Issue',
            'other' => 'Other',
            default => 'Unknown'
        };
    }

    /**
     * Get status badge color
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            default => 'secondary'
        };
    }
}
