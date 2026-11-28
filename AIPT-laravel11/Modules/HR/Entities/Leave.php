<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    MorphMany
};
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Modules\HR\Services\LeaveEntitlementService;
use Modules\HR\Services\LeavePolicyService;
use Modules\HR\Support\HrRole;

/**
 * Leave Entity
 * 
 * Manages employee leave with:
 * - Multiple leave types (vacation, sick, maternity, etc.)
 * - Approval workflows and status tracking
 * - Leave balance calculations
 * - Business rule enforcement
 * - Calendar integration
 */
class Leave extends BaseEntity
{
    protected $table = 'hr_leaves';

    protected $fillable = [
        'employee_id',
        'leave_type',
        'start_date',
        'end_date',
        'total_days',
        'half_day',
        'half_day_type',
        'reason',
        'description',
        'emergency_contact',
        'destination',
        'manager_id',
        'hr_approver_id',
        'status',
        'approval_notes',
        'rejection_reason',
        'approved_at',
        'rejected_at',
        'cancelled_at',
        'cancellation_reason',
        'is_emergency',
        'is_compensatory',
        'compensatory_date',
        'attachments',
        'priority',
        'created_by',
        'updated_by',
        'deleted_by',
        'restored_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'total_days' => 'decimal:2',
        'half_day' => 'boolean',
        'half_day_type' => 'string',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'compensatory_date' => 'date',
        'is_emergency' => 'boolean',
        'is_compensatory' => 'boolean',
        'attachments' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'reason',
        'description',
        'emergency_contact',
        'destination',
    ];

    protected $cached = [
        'working_days',
        'leave_balance_impact',
        'approval_status',
    ];

    protected $cacheTtl = 60; // 1 hour for leave data

    /*
    |--------------------------------------------------------------------------
    | Audit columns
    |--------------------------------------------------------------------------
    | hr_leaves.*_by reference hr_employees, not users, so BaseEntity's Auth::id() does not fit.
    */

    protected function setCreatedBy(): void
    {
        $this->created_by = $this->created_by ?? $this->actorEmployeeId() ?? $this->employee_id;
    }

    protected function setUpdatedBy(): void
    {
        $this->updated_by = $this->actorEmployeeId() ?? $this->updated_by;
    }

    protected function setDeletedBy(): void
    {
        $this->deleted_by = $this->actorEmployeeId() ?? $this->deleted_by;
    }

    protected function setRestoredBy(): void
    {
        $this->restored_by = $this->actorEmployeeId() ?? $this->restored_by;
    }

    private function actorEmployeeId(): ?int
    {
        return Auth::user()?->hrEmployee?->id;
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Employee
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    /**
     * Manager approver
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id', 'id');
    }

    /**
     * HR approver
     */
    public function hrApprover(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'hr_approver_id', 'id');
    }

    /**
     * Approved by
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by', 'id');
    }

    /**
     * Rejected by
     */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'rejected_by', 'id');
    }

    /**
     * Leave balance
     */
    public function leaveBalance(): BelongsTo
    {
        // NOTE: relationship is intentionally loose because Leave types differ across the module.
        // We resolve the correct balance in updateLeaveBalance()/restoreLeaveBalance().
        return $this->belongsTo(LeaveBalance::class, 'employee_id', 'employee_id');
    }

    /**
     * Leave documents
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Leave type definition (hr_leave_types.code)
     */
    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type', 'code');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors & Mutators
    |--------------------------------------------------------------------------
    */

    /**
     * Get working days (excluding weekends and holidays)
     */
    public function getWorkingDaysAttribute(): float
    {
        if ($this->total_days) {
            return $this->total_days;
        }

        $type = LeaveType::findByCode($this->leave_type);

        return app(LeaveEntitlementService::class)->countDays(
            Carbon::parse($this->start_date),
            Carbon::parse($this->end_date),
            $type ? $type->countsWorkingDays() : true,
            (bool) $this->half_day
        );
    }

    /**
     * Get leave duration in days
     */
    public function getDurationDaysAttribute(): int
    {
        return (int) $this->start_date->diffInDays($this->end_date, true) + 1;
    }

    /**
     * Get leave status badge
     */
    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            'pending' => 'bg-warning',
            'manager_approved' => 'bg-info',
            'hr_approved' => 'bg-success',
            'approved' => 'bg-success',
            'rejected' => 'bg-danger',
            'cancelled' => 'bg-secondary',
            'expired' => 'bg-dark',
        ];

        $badgeClass = $statuses[$this->status] ?? 'bg-secondary';
        $label = e(ucfirst(str_replace('_', ' ', (string) $this->status)));

        return "<span class=\"badge {$badgeClass}\">{$label}</span>";
    }

    /**
     * Get leave type name
     */
    public function getLeaveTypeNameAttribute(): string
    {
        return LeaveType::labelFor($this->leave_type);
    }

    /**
     * Get approval status
     */
    public function getApprovalStatusAttribute(): string
    {
        switch ($this->status) {
            case 'pending':
                return 'Awaiting Manager Approval';
            case 'manager_approved':
                return 'Awaiting HR Approval';
            case 'hr_approved':
            case 'approved':
                return 'Approved';
            case 'rejected':
                return 'Rejected';
            case 'cancelled':
                return 'Cancelled';
            case 'expired':
                return 'Expired';
            default:
                return 'Unknown';
        }
    }

    /**
     * Check if leave is approved
     */
    public function getIsApprovedAttribute(): bool
    {
        return in_array($this->status, ['approved', 'hr_approved']);
    }

    /**
     * Check if leave is pending
     */
    public function getIsPendingAttribute(): bool
    {
        return in_array($this->status, ['pending', 'manager_approved']);
    }

    /**
     * Check if leave is rejected
     */
    public function getIsRejectedAttribute(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Check if leave is cancelled
     */
    public function getIsCancelledAttribute(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Check if leave is expired
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->status === 'expired' || $this->start_date->isPast();
    }

    /**
     * Check if leave can be cancelled
     */
    public function getCanBeCancelledAttribute(): bool
    {
        return ($this->is_pending || $this->is_approved) && !$this->start_date->isPast();
    }

    /**
     * Check if leave can be modified
     */
    public function getCanBeModifiedAttribute(): bool
    {
        return $this->is_pending && !$this->start_date->isPast();
    }

    /**
     * Get leave balance impact
     */
    public function getLeaveBalanceImpactAttribute(): float
    {
        if (!$this->is_approved) {
            return 0;
        }

        return $this->working_days;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope for pending leaves
     */
    public function scopePending($query)
    {
        return $query->whereIn('status', ['pending', 'manager_approved']);
    }

    /**
     * Scope for approved leaves
     */
    public function scopeApproved($query)
    {
        return $query->whereIn('status', ['approved', 'hr_approved']);
    }

    /**
     * Scope for rejected leaves
     */
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    /**
     * Scope for cancelled leaves
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * Scope for leaves by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('leave_type', $type);
    }

    /**
     * Scope for leaves by employee
     */
    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Scope for leaves by manager
     */
    public function scopeByManager($query, $managerId)
    {
        return $query->where('manager_id', $managerId);
    }

    /**
     * Scope for leaves by date range
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('start_date', [$startDate, $endDate])
              ->orWhereBetween('end_date', [$startDate, $endDate])
              ->orWhere(function ($subQ) use ($startDate, $endDate) {
                  $subQ->where('start_date', '<=', $startDate)
                        ->where('end_date', '>=', $endDate);
              });
        });
    }

    /**
     * Scope for current year leaves
     */
    public function scopeCurrentYear($query)
    {
        $currentYear = now()->year;
        return $query->whereYear('start_date', $currentYear);
    }

    /**
     * Scope for upcoming leaves
     */
    public function scopeUpcoming($query)
    {
        return $query->where('start_date', '>=', now())
                    ->whereIn('status', ['approved', 'hr_approved']);
    }

    /**
     * Scope for emergency leaves
     */
    public function scopeEmergency($query)
    {
        return $query->where('is_emergency', true);
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Check if leave can be approved: still undecided and still within the leave policy
     * (balance may have changed since the request was submitted).
     */
    /**
     * Whether $actor may approve or reject this request at its current step.
     * - Manager / director: the first step (pending) for employees they can see, their own requests included.
     * - HR team: the final step (manager_approved), or straight from pending when the requester is not a
     *   plain employee. HR never gives the final approval on their own request.
     * - Admin: any undecided request.
     */
    public function canBeDecidedBy(?Employee $actor): bool
    {
        if (! $actor || ! $this->employee) {
            return false;
        }

        // Admins approve at any step, their own requests included.
        if ($actor->actsAsAdmin) {
            return in_array($this->status, ['pending', 'manager_approved'], true);
        }

        if (HrRole::isHrTeam($actor->hr_role)) {
            return $this->employee_id !== $actor->id && (
                $this->status === 'manager_approved'
                || ($this->status === 'pending' && ! HrRole::isEmployee($this->employee->hr_role))
            );
        }

        if (HrRole::actsAsManagerApprover($actor->hr_role)) {
            return $this->status === 'pending' && $actor->canAccessEmployeeRecord($this->employee);
        }

        return false;
    }

    /**
     * Pending requests waiting for $actor's decision.
     */
    public function scopeAwaitingDecisionBy($query, Employee $actor)
    {
        if ($actor->actsAsAdmin) {
            return $query->whereIn('status', ['pending', 'manager_approved']);
        }

        if (HrRole::isHrTeam($actor->hr_role)) {
            return $query->where('employee_id', '!=', $actor->id)->where(function ($q) {
                $q->where('status', 'manager_approved')
                    ->orWhere(fn ($q) => $q->where('status', 'pending')
                        ->whereHas('employee', fn ($e) => $e->where('hr_role', '!=', HrRole::EMPLOYEE)));
            });
        }

        if (HrRole::actsAsManagerApprover($actor->hr_role)) {
            return $query->where('status', 'pending')
                ->whereHas('employee', fn ($e) => $e->visibleToHrActor($actor));
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Sick leave pay split (full / half / unpaid), see LeaveEntitlementService::sickPayBreakdown.
     */
    public function getPayBreakdownAttribute(): ?array
    {
        if (! $this->start_date || ! $this->end_date) {
            return null;
        }

        return app(LeaveEntitlementService::class)->sickPayBreakdown(
            (string) $this->leave_type,
            Carbon::parse($this->start_date),
            Carbon::parse($this->end_date)
        );
    }

    public function canBeApproved(): bool
    {
        if ($this->is_approved || $this->is_rejected || $this->is_cancelled) {
            return false;
        }

        return $this->policyErrors() === [];
    }

    /**
     * Policy violations for this request as it stands now (Leave Types & Allowance Guide).
     *
     * @return string[]
     */
    public function policyErrors(): array
    {
        if (!$this->employee) {
            return ['Employee not found for this leave request.'];
        }

        $result = app(LeavePolicyService::class)->check(
            $this->employee,
            (string) $this->leave_type,
            Carbon::parse($this->start_date),
            Carbon::parse($this->end_date),
            (bool) $this->half_day,
            !empty($this->attachments),
            $this->id
        );

        return $result['errors'];
    }

    /**
     * Check if leave has sufficient balance
     */
    public function hasSufficientBalance(): bool
    {
        return $this->policyErrors() === [];
    }

    /**
     * Approve leave
     */
    public function approve($approverId, $notes = null, $role = 'manager'): bool
    {
        if (!$this->canBeApproved()) {
            return false;
        }

        if (HrRole::actsAsManagerApprover($role)) {
            // Manager / director approval - move to pending HR approval
            $this->update([
                'status' => 'manager_approved',
                'manager_id' => $approverId,
                'approval_notes' => $notes,
            ]);
        } elseif ($role === HrRole::HR_TEAM) {
            // HR approval - final approval
            $this->update([
                'status' => 'hr_approved',
                'hr_approver_id' => $approverId,
                'approved_at' => now(),
                'approval_notes' => $notes,
            ]);

            // Update leave balance only after HR approval
            $this->updateLeaveBalance();
        }

        $this->logActivity('approved', ['approver_id' => $approverId, 'role' => $role, 'notes' => $notes]);

        return true;
    }

    /**
     * Reject leave
     */
    public function reject($rejectorId, $reason): bool
    {
        if ($this->is_approved || $this->is_rejected) {
            return false;
        }

        $this->update([
            'status' => 'rejected',
            'rejected_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $this->logActivity('rejected', ['rejector_id' => $rejectorId, 'reason' => $reason]);

        return true;
    }

    /**
     * Cancel leave
     */
    public function cancel($cancellerId, $reason): bool
    {
        if (!$this->can_be_cancelled) {
            return false;
        }

        $wasApproved = $this->is_approved;

        $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        // Pending requests only reserved days; approved ones were written to the balance.
        if ($wasApproved) {
            $this->updateLeaveBalance();
        }

        $this->logActivity('cancelled', ['canceller_id' => $cancellerId, 'reason' => $reason]);

        return true;
    }

    /**
     * Refresh the stored balance for this leave's type and year from the leave history.
     */
    public function updateLeaveBalance(): void
    {
        $type = LeaveType::findByCode($this->leave_type);
        if (!$type || !$this->start_date || !$this->employee) {
            return;
        }

        $service = app(LeaveEntitlementService::class);

        if ($type->tracksAnnualBalance()) {
            $service->syncAnnualBalance($this->employee, $this->start_date->year);
        } elseif ($type->balance_mode === 'granted') {
            $service->syncGrantedBalance($this->employee, $type->code, $this->start_date->year);
        }
    }

    /**
     * Check if date is an official holiday
     */
    protected function isHoliday(Carbon $date): bool
    {
        return OfficialHoliday::active()->overlapping($date, $date)->exists();
    }

    /**
     * Get leave summary
     */
    public function getLeaveSummary(): array
    {
        return [
            'id' => $this->id,
            'employee_name' => $this->employee ? $this->employee->full_name : 'Unknown',
            'leave_type' => $this->leave_type_name,
            'start_date' => $this->start_date->format('M d, Y'),
            'end_date' => $this->end_date->format('M d, Y'),
            'total_days' => $this->working_days,
            'status' => $this->status,
            'status_badge' => $this->status_badge,
            'approval_status' => $this->approval_status,
            'reason' => $this->reason,
            'manager' => $this->manager ? $this->manager->full_name : 'Not Assigned',
            'is_emergency' => $this->is_emergency,
            'can_be_cancelled' => $this->can_be_cancelled,
            'can_be_modified' => $this->can_be_modified,
        ];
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
            'employee_id' => 'required|exists:hr_employees,user_id',
            'leave_type' => 'required|' . LeaveType::activeCodesRule(),
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'total_days' => 'nullable|numeric|min:0.5|max:365',
            'half_day' => 'boolean',
            'half_day_type' => 'nullable|in:morning,afternoon',
            'reason' => 'required|string|max:500',
            'description' => 'nullable|string|max:1000',
            'emergency_contact' => 'nullable|string|max:255',
            'destination' => 'nullable|string|max:255',
            'manager_id' => 'nullable|exists:hr_employees,user_id',
            'hr_approver_id' => 'nullable|exists:hr_employees,user_id',
            'is_emergency' => 'boolean',
            'is_compensatory' => 'boolean',
            'compensatory_date' => 'nullable|date|after_or_equal:today',
        ];

        if ($action === 'update') {
            $rules['start_date'] = 'required|date';
            $rules['end_date'] = 'required|date|after_or_equal:start_date';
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
            'leave_type.required' => 'Leave type is required.',
            'leave_type.in' => 'Leave type must be one of the allowed values.',
            'start_date.required' => 'Start date is required.',
            'start_date.date' => 'Start date must be a valid date.',
            'start_date.after_or_equal' => 'Start date cannot be in the past.',
            'end_date.required' => 'End date is required.',
            'end_date.date' => 'End date must be a valid date.',
            'end_date.after_or_equal' => 'End date must be after or equal to start date.',
            'total_days.numeric' => 'Total days must be a number.',
            'total_days.min' => 'Total days must be at least 0.5.',
            'total_days.max' => 'Total days cannot exceed 365.',
            'half_day_type.in' => 'Half day type must be morning or afternoon.',
            'reason.required' => 'Reason is required.',
            'reason.max' => 'Reason cannot exceed 500 characters.',
            'description.max' => 'Description cannot exceed 1000 characters.',
            'manager_id.exists' => 'Selected manager is invalid.',
            'hr_approver_id.exists' => 'Selected HR approver is invalid.',
            'compensatory_date.date' => 'Compensatory date must be a valid date.',
            'compensatory_date.after_or_equal' => 'Compensatory date cannot be in the past.',
        ];
    }

    /**
     * Get validation attributes
     */
    public static function getValidationAttributes(): array
    {
        return [
            'employee_id' => 'employee',
            'leave_type' => 'leave type',
            'start_date' => 'start date',
            'end_date' => 'end date',
            'total_days' => 'total days',
            'half_day' => 'half day',
            'half_day_type' => 'half day type',
            'reason' => 'reason',
            'description' => 'description',
            'emergency_contact' => 'emergency contact',
            'destination' => 'destination',
            'manager_id' => 'manager',
            'hr_approver_id' => 'HR approver',
            'is_emergency' => 'emergency leave',
            'is_compensatory' => 'compensatory leave',
            'compensatory_date' => 'compensatory date',
        ];
    }
}
