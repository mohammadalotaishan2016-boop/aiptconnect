<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class AnnualFeeDeadline extends Model
{
    protected $table = 'pt_annual_fee_deadlines';
    
    protected $fillable = [
        'patent_id',
        'country_id',
        'fee_year',
        'due_date',
        'fee_amount',
        'currency',
        'status',
        'paid_date',
        'paid_amount',
        'late_fees',
        'total_amount_due',
        'invoice_id',
        'notes',
        'created_by',
        'client_confirmation_status',
        'client_confirmation_date',
        'client_confirmation_notes',
        'reminder_sent_count',
        'last_reminder_sent'
    ];

    protected $casts = [
        'due_date' => 'date',
        'paid_date' => 'date',
        'fee_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'late_fees' => 'decimal:2',
        'total_amount_due' => 'decimal:2',
        'fee_year' => 'integer',
        'client_confirmation_date' => 'datetime',
        'last_reminder_sent' => 'datetime',
        'reminder_sent_count' => 'integer'
    ];

    public function patent(): BelongsTo
    {
        return $this->belongsTo(PatentTicket::class, 'patent_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(\Modules\Accounting\Entities\Invoice::class, 'invoice_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(AnnualFeePayment::class, 'deadline_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(FeeNotification::class, 'deadline_id');
    }

    public function waivers(): HasMany
    {
        return $this->hasMany(FeeWaiver::class, 'deadline_id');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(FeeInstallment::class, 'deadline_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Check if deadline is overdue
     */
    public function isOverdue(): bool
    {
        return $this->status === 'overdue' || 
               ($this->status === 'pending' && $this->due_date < now());
    }

    /**
     * Calculate days overdue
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
            'waived' => 'secondary',
            default => 'secondary'
        };
    }

    /**
     * Get client confirmation color for UI
     */
    public function getClientConfirmationColorAttribute(): string
    {
        return match($this->client_confirmation_status) {
            'pending' => 'warning',
            'confirmed' => 'success',
            'rejected' => 'danger',
            'under_review' => 'info',
            default => 'secondary'
        };
    }

    /**
     * Check if deadline needs client confirmation
     */
    public function needsClientConfirmation(): bool
    {
        return $this->client_confirmation_status === 'pending' && 
               $this->status === 'pending' &&
               (int) $this->due_date->diffInDays(now(), true) <= 30;
    }

    /**
     * Check if reminder should be sent
     */
    public function shouldSendReminder(): bool
    {
        $daysUntilDue = (int) $this->due_date->diffInDays(now(), false);
        
        // Send reminder 30, 15, 7, 3, and 1 days before due date
        $reminderDays = [30, 15, 7, 3, 1];
        
        foreach ($reminderDays as $days) {
            if ($daysUntilDue === $days && $this->reminder_sent_count < 5) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Calculate late fees based on overdue days
     */
    public function calculateLateFees(): float
    {
        if (!$this->isOverdue()) {
            return 0.00;
        }

        $daysOverdue = $this->getDaysOverdueAttribute();
        $baseAmount = $this->fee_amount;
        
        // Progressive late fee structure
        if ($daysOverdue <= 30) {
            return $baseAmount * 0.10; // 10% for first 30 days
        } elseif ($daysOverdue <= 90) {
            return $baseAmount * 0.25; // 25% for 31-90 days
        } elseif ($daysOverdue <= 180) {
            return $baseAmount * 0.50; // 50% for 91-180 days
        } else {
            return $baseAmount * 1.00; // 100% for over 180 days
        }
    }

    /**
     * Get next action required
     */
    public function getNextActionAttribute(): string
    {
        if ($this->status === 'paid') {
            return 'Completed';
        }
        
        if ($this->status === 'waived') {
            return 'Waived';
        }
        
        if ($this->client_confirmation_status === 'pending') {
            return 'Awaiting Client Confirmation';
        }
        
        if ($this->isOverdue()) {
            return 'Urgent: Overdue Payment Required';
        }
        
        if ($this->shouldSendReminder()) {
            return 'Send Reminder';
        }
        
        return 'Monitor';
    }

    /**
     * Get priority level for processing
     */
    public function getPriorityAttribute(): string
    {
        if ($this->status === 'paid' || $this->status === 'waived') {
            return 'low';
        }
        
        if ($this->isOverdue()) {
            return 'critical';
        }
        
        if ($this->client_confirmation_status === 'rejected') {
            return 'high';
        }
        
        if ((int) $this->due_date->diffInDays(now(), false) <= 7) {
            return 'high';
        }
        
        if ((int) $this->due_date->diffInDays(now(), false) <= 30) {
            return 'medium';
        }
        
        return 'low';
    }

    /**
     * Check if installment plan is available
     */
    public function canHaveInstallments(): bool
    {
        return $this->total_amount_due > 1000 && // Only for amounts over $1000
               $this->status === 'pending' &&
               (int) $this->due_date->diffInDays(now(), false) > 0;
    }

    /**
     * Get recommended installment plan
     */
    public function getRecommendedInstallments(): array
    {
        if (!$this->canHaveInstallments()) {
            return [];
        }

        $amount = $this->total_amount_due;
        $daysUntilDue = (int) $this->due_date->diffInDays(now(), false);
        
        if ($daysUntilDue >= 90) {
            return [
                ['number' => 1, 'amount' => $amount * 0.4, 'due_date' => now()->addDays(30)],
                ['number' => 2, 'amount' => $amount * 0.3, 'due_date' => now()->addDays(60)],
                ['number' => 3, 'amount' => $amount * 0.3, 'due_date' => $this->due_date]
            ];
        } elseif ($daysUntilDue >= 60) {
            return [
                ['number' => 1, 'amount' => $amount * 0.5, 'due_date' => now()->addDays(30)],
                ['number' => 2, 'amount' => $amount * 0.5, 'due_date' => $this->due_date]
            ];
        }
        
        return [];
    }
}
