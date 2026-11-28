<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class Excuse extends BaseEntity
{
    use SoftDeletes, HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'hr_excuses';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'employee_id',
        'date',
        'start_time',
        'end_time',
        'duration_hours',
        'type',
        'reason',
        'manager_id',
        'hr_approver_id',
        'manager_notes',
        'hr_notes',
        'status',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'attachment_path',
        'is_emergency',
        'priority',
        'custom_fields',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'date' => 'date',
        'start_time' => 'datetime:H:i:s',
        'end_time' => 'datetime:H:i:s',
        'duration_hours' => 'integer',
        'is_emergency' => 'boolean',
        'custom_fields' => 'array',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * The attributes that should be encrypted.
     */
    protected $encrypted = [
        'reason',
        'description',
        'manager_notes',
    ];

    /**
     * The attributes that should be cached.
     */
    protected $cached = [
        'status_label',
        'is_pending',
        'is_approved',
        'is_rejected',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Monthly excuse submission allowance for the signed-in person's employee record:
     * counts non-rejected excuses in the current calendar month vs a configurable max.
     *
     * @return array{can_submit: bool, monthly_count: int, max_excuses: int, remaining: int, message: string}
     */
    public static function monthlySubmissionBalance(int $employeeId): array
    {
        $now = Carbon::now();

        $monthlyCount = static::query()
            ->where('employee_id', $employeeId)
            ->whereMonth('date', $now->month)
            ->whereYear('date', $now->year)
            ->where('status', '!=', 'rejected')
            ->count();

        $maxExcuses = 3;

        $remaining = max(0, $maxExcuses - $monthlyCount);

        return [
            'can_submit' => $remaining > 0,
            'monthly_count' => $monthlyCount,
            'max_excuses' => $maxExcuses,
            'remaining' => $remaining,
            'message' => $remaining > 0
                ? "You have {$remaining} excuse request(s) remaining this month."
                : "You have reached the monthly limit of {$maxExcuses} excuse requests.",
        ];
    }

    /**
     * Employee who submitted the excuse
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Manager who approved the excuse
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    /**
     * HR approver who approved the excuse
     */
    public function hrApprover(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'hr_approver_id');
    }

    /**
     * Manager who approved the excuse
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by');
    }

    /**
     * Manager who rejected the excuse
     */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'rejected_by');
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
            'pending' => 'Pending Manager Review',
            'manager_approved' => 'Pending HR Review',
            'hr_approved' => 'Approved',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            default => 'Unknown'
        };
    }

    /**
     * Get the excuse type label
     */
    public function getExcuseTypeLabelAttribute(): string
    {
        return match($this->type) {
            'late_arrival' => 'Late Arrival',
            'early_departure' => 'Early Departure',
            'absence' => 'Absence',
            'other' => 'Other',
            default => 'Unknown'
        };
    }

    /**
     * Check if excuse is pending
     */
    public function getIsPendingAttribute(): bool
    {
        return in_array($this->status, ['pending', 'manager_approved']);
    }

    /**
     * Check if excuse is pending manager approval
     */
    public function getIsPendingManagerAttribute(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if excuse is pending HR approval
     */
    public function getIsPendingHrAttribute(): bool
    {
        return $this->status === 'manager_approved';
    }

    /**
     * Check if excuse is approved
     */
    public function getIsApprovedAttribute(): bool
    {
        return in_array($this->status, ['approved', 'hr_approved']);
    }

    /**
     * Check if excuse is rejected
     */
    public function getIsRejectedAttribute(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Get days since submission
     */
    public function getDaysSinceSubmissionAttribute(): int
    {
        return $this->created_at ? (int) $this->created_at->diffInDays(now(), true) : 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope to get pending excuses
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to get approved excuses
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope to get rejected excuses
     */
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    /**
     * Scope to get excuses by employee
     */
    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Scope to get excuses by manager
     */
    public function scopeByManager($query, $managerId)
    {
        return $query->where('manager_id', $managerId);
    }

    /**
     * Scope to get excuses by date range
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope to get recent excuses
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays((int) $days));
    }

    /**
     * Scope to get excuses for current month
     */
    public function scopeCurrentMonth($query)
    {
                return $query->whereMonth('date', now()->month)
            ->whereYear('date', now()->year);
    }

    /**
     * Scope to get excuses by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /*
    |--------------------------------------------------------------------------
    | Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Approve the excuse
     */
    public function approve($approverId, $notes = null, $role = 'manager'): bool
    {
        if (in_array($role, [\Modules\HR\Support\HrRole::MANAGER, \Modules\HR\Support\HrRole::DIRECTOR], true)) {
            // Manager / director approval - move to pending HR approval
            $this->status = 'manager_approved';
            $this->manager_id = $approverId;
            $this->manager_notes = $notes;
        } elseif ($role === \Modules\HR\Support\HrRole::HR_TEAM) {
            // HR approval - final approval
            $this->status = 'hr_approved';
            $this->hr_approver_id = $approverId;
            $this->hr_notes = $notes;
            $this->approved_at = now();
        }
        
        $this->rejected_at = null;
        
        return $this->save();
    }

    /**
     * Reject the excuse
     */
    public function reject($managerId, $notes = null): bool
    {
        $this->status = 'rejected';
        $this->manager_id = $managerId;
        $this->manager_notes = $notes;
        $this->rejected_at = now();
        $this->approved_at = null;
        
        return $this->save();
    }

    /**
     * Check if employee has exceeded monthly excuse limit
     */
    public static function hasExceededMonthlyLimit($employeeId, $limit = 3): bool
    {
        $currentMonthCount = static::byEmployee($employeeId)
            ->currentMonth()
            ->count();
            
        return $currentMonthCount >= $limit;
    }

    /**
     * Get monthly excuse count for employee
     */
    public static function getMonthlyCount($employeeId, $month = null, $year = null): int
    {
        $month = $month ?? now()->month;
        $year = $year ?? now()->year;
        
        return static::byEmployee($employeeId)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->count();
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
            'employee_id' => 'required|exists:hr_employees,id',
            'date' => 'required|date|before_or_equal:today',
            'type' => 'required|in:late_arrival,early_departure,absence,other',
            'reason' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'manager_id' => 'nullable|exists:hr_employees,id',
            'manager_notes' => 'nullable|string|max:1000',
        ];

        if ($action === 'update') {
            $rules['status'] = 'nullable|in:pending,approved,rejected';
        }

        return $rules;
    }

    /**
     * Get validation messages
     */
    public static function getValidationMessages(): array
    {
        return [
            'employee_id.required' => 'Employee is required.',
            'employee_id.exists' => 'Selected employee is invalid.',
            'date.required' => 'Excuse date is required.',
            'date.date' => 'Please enter a valid date.',
            'date.before_or_equal' => 'Excuse date cannot be in the future.',
            'type.required' => 'Excuse type is required.',
            'type.in' => 'Please select a valid excuse type.',
            'reason.required' => 'Reason is required.',
            'reason.max' => 'Reason cannot exceed 255 characters.',
            'description.max' => 'Description cannot exceed 1000 characters.',
            'manager_id.exists' => 'Selected manager is invalid.',
            'manager_notes.max' => 'Manager notes cannot exceed 1000 characters.',
        ];
    }

    /**
     * Get field labels
     */
    public static function getFieldLabels(): array
    {
        return [
            'employee_id' => 'employee',
            'date' => 'excuse date',
            'type' => 'excuse type',
            'reason' => 'reason',
            'description' => 'description',
            'status' => 'status',
            'manager_id' => 'manager',
            'manager_notes' => 'manager notes',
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
            'employee' => $this->employee ? $this->employee->full_name : 'Unknown',
            'date' => $this->date ? $this->date->format('Y-m-d') : null,
            'type' => $this->type,
            'type_label' => $this->type_label ?? ucwords(str_replace('_', ' ', $this->type ?? '')),
            'reason' => $this->reason,
            'description' => $this->description ?? null,
            'status' => $this->status,
            'status_label' => $this->status_label ?? ucwords($this->status ?? ''),
            'manager' => $this->manager ? $this->manager->full_name : null,
            'manager_notes' => $this->manager_notes,
            'days_since_submission' => $this->days_since_submission ?? null,
            'approved_at' => $this->approved_at ? $this->approved_at->format('Y-m-d H:i:s') : null,
            'rejected_at' => $this->rejected_at ? $this->rejected_at->format('Y-m-d H:i:s') : null,
            'created_at' => $this->created_at ? $this->created_at->format('Y-m-d H:i:s') : null,
        ];
    }
}
