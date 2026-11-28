<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

/**
 * Benefit Enrollment Entity
 * 
 * Manages employee benefit enrollments with:
 * - Enrollment tracking
 * - Status management
 * - Coverage details
 * - Cost tracking
 */
class BenefitEnrollment extends BaseEntity
{
    protected $table = 'hr_benefit_enrollments';

    protected $fillable = [
        'benefit_id',
        'employee_id',
        'enrollment_date',
        'effective_date',
        'expiry_date',
        'status',
        'employer_contribution',
        'employee_contribution',
        'coverage_amount',
        'deductible_amount',
        'co_pay_amount',
        'notes',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'enrollment_date' => 'date',
        'effective_date' => 'date',
        'expiry_date' => 'date',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'employer_contribution' => 'decimal:2',
        'employee_contribution' => 'decimal:2',
        'coverage_amount' => 'decimal:2',
        'deductible_amount' => 'decimal:2',
        'co_pay_amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'employer_contribution',
        'employee_contribution',
        'coverage_amount',
        'deductible_amount',
        'co_pay_amount',
        'notes',
    ];

    protected $cached = [
        'status_label',
        'is_active',
        'is_pending',
        'is_approved',
        'is_rejected',
        'total_cost',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Benefit
     */
    public function benefit(): BelongsTo
    {
        return $this->belongsTo(Benefit::class, 'benefit_id');
    }

    /**
     * Employee
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * User who approved the enrollment
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    /**
     * User who rejected the enrollment
     */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'rejected_by');
    }

    /**
     * User who created the record
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * User who last updated the record
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors & Mutators
    |--------------------------------------------------------------------------
    */

    /**
     * Get the status label
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending' => 'Pending Approval',
            'active' => 'Active',
            'inactive' => 'Inactive',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
            'expired' => 'Expired',
            default => 'Unknown'
        };
    }

    /**
     * Check if enrollment is active
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if enrollment is pending
     */
    public function getIsPendingAttribute(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if enrollment is approved
     */
    public function getIsApprovedAttribute(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if enrollment is rejected
     */
    public function getIsRejectedAttribute(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Get total cost
     */
    public function getTotalCostAttribute(): float
    {
        return ($this->employer_contribution ?? 0) + ($this->employee_contribution ?? 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope to get active enrollments
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope to get pending enrollments
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to get enrollments by employee
     */
    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Scope to get enrollments by benefit
     */
    public function scopeByBenefit($query, $benefitId)
    {
        return $query->where('benefit_id', $benefitId);
    }

    /**
     * Scope to get enrollments by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get recent enrollments
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays((int) $days));
    }

    /*
    |--------------------------------------------------------------------------
    | Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Approve the enrollment
     */
    public function approve($approvedBy, $notes = null): bool
    {
        $this->status = 'active';
        $this->approved_by = $approvedBy;
        $this->approved_at = now();
        $this->rejected_by = null;
        $this->rejected_at = null;
        $this->rejection_reason = null;
        
        if ($notes) {
            $this->notes = $notes;
        }
        
        return $this->save();
    }

    /**
     * Reject the enrollment
     */
    public function reject($rejectedBy, $reason): bool
    {
        $this->status = 'rejected';
        $this->rejected_by = $rejectedBy;
        $this->rejected_at = now();
        $this->rejection_reason = $reason;
        $this->approved_by = null;
        $this->approved_at = null;
        
        return $this->save();
    }

    /**
     * Cancel the enrollment
     */
    public function cancel($notes = null): bool
    {
        $this->status = 'cancelled';
        
        if ($notes) {
            $this->notes = $notes;
        }
        
        return $this->save();
    }

    /**
     * Check if enrollment can be approved
     */
    public function canBeApproved(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if enrollment can be rejected
     */
    public function canBeRejected(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if enrollment can be cancelled
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'active']);
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    /**
     * Get validation rules
     */
    public static function getValidationRules(string $action = 'create'): array
    {
        $rules = [
            'benefit_id' => 'required|exists:hr_benefits,id',
            'employee_id' => 'required|exists:hr_employees,id',
            'enrollment_date' => 'required|date',
            'effective_date' => 'required|date|after_or_equal:enrollment_date',
            'expiry_date' => 'nullable|date|after:effective_date',
            'status' => 'required|in:pending,active,inactive,rejected,cancelled,expired',
            'employer_contribution' => 'required|numeric|min:0',
            'employee_contribution' => 'required|numeric|min:0',
            'coverage_amount' => 'nullable|numeric|min:0',
            'deductible_amount' => 'nullable|numeric|min:0',
            'co_pay_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ];

        if ($action === 'update') {
            $rules['status'] = 'nullable|in:pending,active,inactive,rejected,cancelled,expired';
        }

        return $rules;
    }

    /**
     * Get validation messages
     */
    public static function getValidationMessages(): array
    {
        return [
            'benefit_id.required' => 'Benefit is required.',
            'benefit_id.exists' => 'Selected benefit is invalid.',
            'employee_id.required' => 'Employee is required.',
            'employee_id.exists' => 'Selected employee is invalid.',
            'enrollment_date.required' => 'Enrollment date is required.',
            'effective_date.required' => 'Effective date is required.',
            'effective_date.after_or_equal' => 'Effective date must be on or after enrollment date.',
            'expiry_date.after' => 'Expiry date must be after effective date.',
            'status.required' => 'Status is required.',
            'status.in' => 'Please select a valid status.',
            'employer_contribution.required' => 'Employer contribution is required.',
            'employer_contribution.numeric' => 'Employer contribution must be a number.',
            'employer_contribution.min' => 'Employer contribution cannot be negative.',
            'employee_contribution.required' => 'Employee contribution is required.',
            'employee_contribution.numeric' => 'Employee contribution must be a number.',
            'employee_contribution.min' => 'Employee contribution cannot be negative.',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Serialization
    |--------------------------------------------------------------------------
    */

    /**
     * Convert to array for API responses
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'benefit' => $this->benefit ? $this->benefit->name : 'Unknown',
            'employee' => $this->employee ? $this->employee->full_name : 'Unknown',
            'enrollment_date' => $this->enrollment_date->format('Y-m-d'),
            'effective_date' => $this->effective_date->format('Y-m-d'),
            'expiry_date' => $this->expiry_date?->format('Y-m-d'),
            'status' => $this->status,
            'status_label' => $this->status_label,
            'employer_contribution' => $this->employer_contribution,
            'employee_contribution' => $this->employee_contribution,
            'total_cost' => $this->total_cost,
            'coverage_amount' => $this->coverage_amount,
            'deductible_amount' => $this->deductible_amount,
            'co_pay_amount' => $this->co_pay_amount,
            'approved_by' => $this->approvedBy ? $this->approvedBy->name : null,
            'approved_at' => $this->approved_at?->format('Y-m-d H:i:s'),
            'rejected_by' => $this->rejectedBy ? $this->rejectedBy->name : null,
            'rejected_at' => $this->rejected_at?->format('Y-m-d H:i:s'),
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
































