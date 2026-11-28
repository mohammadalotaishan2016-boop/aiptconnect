<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeInstallment extends Model
{
    protected $table = 'pt_fee_installments';
    
    protected $fillable = [
        'deadline_id',
        'installment_number',
        'amount',
        'due_date',
        'status',
        'paid_amount',
        'paid_date',
        'notes'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
        'paid_amount' => 'decimal:2',
        'paid_date' => 'date',
        'installment_number' => 'integer'
    ];

    public function deadline(): BelongsTo
    {
        return $this->belongsTo(AnnualFeeDeadline::class, 'deadline_id');
    }

    /**
     * Mark installment as paid
     */
    public function markAsPaid(float $amount, string $notes = null): void
    {
        $this->update([
            'status' => 'paid',
            'paid_amount' => $amount,
            'paid_date' => now(),
            'notes' => $notes ?? $this->notes
        ]);

        // Check if all installments are paid
        $this->checkAllInstallmentsPaid();
    }

    /**
     * Check if all installments are paid and update deadline status
     */
    private function checkAllInstallmentsPaid(): void
    {
        $unpaidInstallments = $this->deadline->installments()
            ->where('status', '!=', 'paid')
            ->count();

        if ($unpaidInstallments === 0) {
            $this->deadline->update(['status' => 'paid']);
        }
    }

    /**
     * Check if installment is overdue
     */
    public function isOverdue(): bool
    {
        return $this->status === 'pending' && $this->due_date < now();
    }

    /**
     * Get days overdue
     */
    public function getDaysOverdueAttribute(): int
    {
        if (!$this->isOverdue()) {
            return 0;
        }
        
        return max(0, (int) now()->diffInDays($this->due_date, true));
    }

    /**
     * Get status color for UI
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending' => 'warning',
            'paid' => 'success',
            'overdue' => 'danger',
            'cancelled' => 'secondary',
            default => 'secondary'
        };
    }

    /**
     * Calculate remaining amount
     */
    public function getRemainingAmountAttribute(): float
    {
        return $this->amount - ($this->paid_amount ?? 0);
    }

    /**
     * Check if installment is fully paid
     */
    public function isFullyPaid(): bool
    {
        return $this->status === 'paid' && $this->paid_amount >= $this->amount;
    }
}
