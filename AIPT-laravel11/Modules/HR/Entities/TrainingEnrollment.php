<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class TrainingEnrollment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'hr_training_enrollments';

    protected $fillable = [
        'training_id',
        'employee_id',
        'enrollment_date',
        'effective_date',
        'expiry_date',
        'status',
        'score',
        'feedback',
        'is_certified',
        'certificate_expiry',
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
        'is_certified' => 'boolean',
        'certificate_expiry' => 'date',
        'score' => 'decimal:2',
    ];

    protected $encrypted = [
        'feedback',
        'notes',
        'rejection_reason',
    ];

    protected $appends = [
        'status_color',
        'is_pending',
        'is_enrolled',
        'is_in_progress',
        'is_completed',
        'is_cancelled',
        'is_expired',
        'days_until_start',
        'days_until_completion',
        'progress_percentage',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    /**
     * Training program
     */
    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class, 'training_id');
    }

    /**
     * Employee
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Approved by
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by', 'user_id');
    }

    /**
     * Rejected by
     */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'rejected_by', 'user_id');
    }

    /**
     * Created by
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by', 'user_id');
    }

    /**
     * Updated by
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'updated_by', 'user_id');
    }

    /**
     * Deleted by
     */
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'deleted_by', 'user_id');
    }

    /**
     * Restored by
     */
    public function restoredBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'restored_by', 'user_id');
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS
    |--------------------------------------------------------------------------
    */

    /**
     * Status color for UI
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending' => 'warning',
            'enrolled' => 'info',
            'in_progress' => 'primary',
            'completed' => 'success',
            'cancelled' => 'danger',
            'expired' => 'secondary',
            default => 'secondary',
        };
    }

    /**
     * Check if status is pending
     */
    public function getIsPendingAttribute(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if status is enrolled
     */
    public function getIsEnrolledAttribute(): bool
    {
        return $this->status === 'enrolled';
    }

    /**
     * Check if status is in progress
     */
    public function getIsInProgressAttribute(): bool
    {
        return $this->status === 'in_progress';
    }

    /**
     * Check if status is completed
     */
    public function getIsCompletedAttribute(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if status is cancelled
     */
    public function getIsCancelledAttribute(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Check if status is expired
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->status === 'expired';
    }

    /**
     * Days until training starts
     */
    public function getDaysUntilStartAttribute(): ?int
    {
        if (!$this->training || !$this->training->start_date) {
            return null;
        }

        return (int) Carbon::now()->diffInDays($this->training->start_date, false);
    }

    /**
     * Days until completion (if in progress)
     */
    public function getDaysUntilCompletionAttribute(): ?int
    {
        if (!$this->is_in_progress || !$this->training || !$this->training->end_date) {
            return null;
        }

        return (int) Carbon::now()->diffInDays($this->training->end_date, false);
    }

    /**
     * Progress percentage (0-100)
     */
    public function getProgressPercentageAttribute(): int
    {
        if (!$this->training) {
            return 0;
        }

        if ($this->is_completed) {
            return 100;
        }

        if ($this->is_enrolled) {
            return 0;
        }

        if ($this->is_in_progress && $this->training->start_date && $this->training->end_date) {
            $totalDays = (int) $this->training->start_date->diffInDays($this->training->end_date, true);
            $elapsedDays = (int) Carbon::now()->diffInDays($this->training->start_date, true);
            
            if ($totalDays > 0) {
                return min(100, max(0, round(($elapsedDays / $totalDays) * 100)));
            }
        }

        return 0;
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /**
     * Scope for pending enrollments
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for enrolled enrollments
     */
    public function scopeEnrolled(Builder $query): Builder
    {
        return $query->where('status', 'enrolled');
    }

    /**
     * Scope for in progress enrollments
     */
    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', 'in_progress');
    }

    /**
     * Scope for completed enrollments
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for cancelled enrollments
     */
    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * Scope for expired enrollments
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('status', 'expired');
    }

    /**
     * Scope by employee
     */
    public function scopeByEmployee(Builder $query, int $employeeId): Builder
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Scope by training
     */
    public function scopeByTraining(Builder $query, int $trainingId): Builder
    {
        return $query->where('training_id', $trainingId);
    }

    /**
     * Scope by status
     */
    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope by date range
     */
    public function scopeByDateRange(Builder $query, Carbon $startDate, Carbon $endDate): Builder
    {
        return $query->whereBetween('enrollment_date', [$startDate, $endDate]);
    }

    /**
     * Scope for active enrollments
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['enrolled', 'in_progress']);
    }

    /**
     * Scope for certified enrollments
     */
    public function scopeCertified(Builder $query): Builder
    {
        return $query->where('is_certified', true);
    }

    /*
    |--------------------------------------------------------------------------
    | METHODS
    |--------------------------------------------------------------------------
    */

    /**
     * Approve enrollment
     */
    public function approve(int $approvedBy, ?string $notes = null): bool
    {
        return $this->update([
            'status' => 'enrolled',
            'approved_by' => $approvedBy,
            'approved_at' => now(),
            'notes' => $notes,
        ]);
    }

    /**
     * Reject enrollment
     */
    public function reject(int $rejectedBy, string $reason): bool
    {
        return $this->update([
            'status' => 'rejected',
            'rejected_by' => $rejectedBy,
            'rejected_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Start training
     */
    public function startTraining(): bool
    {
        if ($this->status !== 'enrolled') {
            return false;
        }

        return $this->update([
            'status' => 'in_progress',
            'effective_date' => now(),
        ]);
    }

    /**
     * Complete training
     */
    public function completeTraining(?float $score = null, ?string $feedback = null): bool
    {
        if ($this->status !== 'in_progress') {
            return false;
        }

        return $this->update([
            'status' => 'completed',
            'score' => $score,
            'feedback' => $feedback,
            'completion_date' => now(),
        ]);
    }

    /**
     * Cancel enrollment
     */
    public function cancelEnrollment(?string $reason = null): bool
    {
        if (!in_array($this->status, ['pending', 'enrolled'])) {
            return false;
        }

        return $this->update([
            'status' => 'cancelled',
            'notes' => $reason,
        ]);
    }

    /**
     * Issue certificate
     */
    public function issueCertificate(Carbon $expiryDate = null): bool
    {
        if ($this->status !== 'completed') {
            return false;
        }

        return $this->update([
            'is_certified' => true,
            'certificate_expiry' => $expiryDate,
        ]);
    }

    /**
     * Check if enrollment can be started
     */
    public function canStartTraining(): bool
    {
        return $this->status === 'enrolled' && 
               $this->training && 
               $this->training->start_date && 
               $this->training->start_date->isPast();
    }

    /**
     * Check if enrollment can be completed
     */
    public function canCompleteTraining(): bool
    {
        return $this->status === 'in_progress' && 
               $this->training && 
               $this->training->end_date && 
               $this->training->end_date->isPast();
    }

    /**
     * Check if certificate is expired
     */
    public function isCertificateExpired(): bool
    {
        return $this->is_certified && 
               $this->certificate_expiry && 
               $this->certificate_expiry->isPast();
    }

    /**
     * Get remaining days until certificate expires
     */
    public function getDaysUntilCertificateExpiry(): ?int
    {
        if (!$this->is_certified || !$this->certificate_expiry) {
            return null;
        }

        return (int) Carbon::now()->diffInDays($this->certificate_expiry, false);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATION RULES
    |--------------------------------------------------------------------------
    */

    /**
     * Get validation rules
     */
    public static function getValidationRules(): array
    {
        return [
            'training_id' => 'required|exists:hr_trainings,id',
            'employee_id' => 'required|exists:hr_employees,user_id',
            'enrollment_date' => 'required|date',
            'effective_date' => 'nullable|date|after_or_equal:enrollment_date',
            'expiry_date' => 'nullable|date|after:effective_date',
            'status' => 'required|in:pending,enrolled,in_progress,completed,cancelled,expired,rejected',
            'score' => 'nullable|numeric|min:0|max:100',
            'feedback' => 'nullable|string|max:1000',
            'is_certified' => 'boolean',
            'certificate_expiry' => 'nullable|date|after:now',
            'notes' => 'nullable|string|max:1000',
            'approved_by' => 'nullable|exists:hr_employees,user_id',
            'rejected_by' => 'nullable|exists:hr_employees,user_id',
            'rejection_reason' => 'nullable|string|max:1000',
            'created_by' => 'required|exists:hr_employees,user_id',
            'updated_by' => 'nullable|exists:hr_employees,user_id',
        ];
    }

    /**
     * Get custom validation messages
     */
    public static function getValidationMessages(): array
    {
        return [
            'training_id.required' => 'Training program is required.',
            'training_id.exists' => 'Selected training program is invalid.',
            'employee_id.required' => 'Employee is required.',
            'employee_id.exists' => 'Selected employee is invalid.',
            'enrollment_date.required' => 'Enrollment date is required.',
            'enrollment_date.date' => 'Enrollment date must be a valid date.',
            'effective_date.after_or_equal' => 'Effective date must be on or after enrollment date.',
            'expiry_date.after' => 'Expiry date must be after effective date.',
            'status.required' => 'Status is required.',
            'status.in' => 'Status must be one of the allowed values.',
            'score.numeric' => 'Score must be a number.',
            'score.min' => 'Score must be at least 0.',
            'score.max' => 'Score cannot exceed 100.',
            'feedback.max' => 'Feedback cannot exceed 1000 characters.',
            'certificate_expiry.after' => 'Certificate expiry date must be in the future.',
            'notes.max' => 'Notes cannot exceed 1000 characters.',
            'approved_by.exists' => 'Selected approver is invalid.',
            'rejected_by.exists' => 'Selected rejector is invalid.',
            'rejection_reason.max' => 'Rejection reason cannot exceed 1000 characters.',
            'created_by.required' => 'Creator is required.',
            'created_by.exists' => 'Selected creator is invalid.',
            'updated_by.exists' => 'Selected updater is invalid.',
        ];
    }

    /**
     * Get custom validation attributes
     */
    public static function getValidationAttributes(): array
    {
        return [
            'training_id' => 'training program',
            'employee_id' => 'employee',
            'enrollment_date' => 'enrollment date',
            'effective_date' => 'effective date',
            'expiry_date' => 'expiry date',
            'status' => 'status',
            'score' => 'score',
            'feedback' => 'feedback',
            'is_certified' => 'certification status',
            'certificate_expiry' => 'certificate expiry date',
            'notes' => 'notes',
            'approved_by' => 'approver',
            'rejected_by' => 'rejector',
            'rejection_reason' => 'rejection reason',
            'created_by' => 'creator',
            'updated_by' => 'updater',
        ];
    }
}
































