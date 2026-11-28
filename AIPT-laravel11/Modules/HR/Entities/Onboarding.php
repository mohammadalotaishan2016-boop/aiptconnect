<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    HasMany,
    MorphMany
};
use Modules\HR\Entities\Position;

/**
 * Onboarding Entity
 * 
 * Manages employee onboarding processes including:
 * - Onboarding checklists and tasks
 * - Progress tracking and completion
 * - Document collection and verification
 * - Training assignments and completion
 * - Buddy/mentor assignments
 * - Welcome activities and orientation
 */
class Onboarding extends BaseEntity
{
    protected $table = 'hr_onboardings';

    protected $fillable = [
        'employee_id',
        'recruitment_id',
        'status',
        'start_date',
        'completion_date',
        'target_completion_date',
        'onboarding_manager_id', 
        'buddy_id',
        'welcome_message',
        'checklist_items',
        'completed_items',
        'notes',
        'feedback',
        'satisfaction_score',
        'is_remote_onboarding',
        'equipment_provided',
        'access_granted',
        'custom_fields',
    ];

    protected $casts = [
        'start_date' => 'date',
        'completion_date' => 'date',
        'target_completion_date' => 'date',
        'checklist_items' => 'array',
        'completed_items' => 'array',
        'satisfaction_score' => 'decimal:1',
        'is_remote_onboarding' => 'boolean',
        'custom_fields' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'notes',
        'feedback',
        'completion_reason',
    ];

    protected $cached = [
        'progress_percentage',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function recruitment(): BelongsTo
    {
        return $this->belongsTo(Recruitment::class, 'recruitment_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function buddy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'buddy_id', 'id');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'mentor_id', 'user_id');
    }

    public function onboardingManager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'onboarding_manager_id', 'id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors & Mutators
    |--------------------------------------------------------------------------
    */

    public function getProgressPercentageAttribute(): float
    {
        $checklistItems = $this->checklist_items ?? [];
        $totalItems = count($checklistItems);
        
        if ($totalItems === 0) {
            return 0;
        }

        $completedItems = collect($checklistItems)->where('status', 'completed')->count();
        return round(($completedItems / $totalItems) * 100, 2);
    }

    public function getCurrentPhaseAttribute(): int
    {
        $progress = $this->progress_percentage;
        
        if ($progress >= 100) return 5; // Assuming 5 phases total
        if ($progress >= 75) return 4;
        if ($progress >= 50) return 3;
        if ($progress >= 25) return 2;
        
        return 1;
    }

    public function getIsCompletedAttribute(): bool
    {
        return $this->status === 'completed' || $this->progress_percentage >= 100;
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->target_completion_date && 
               $this->target_completion_date->isPast() && 
               !$this->is_completed;
    }

    public function getDaysRemainingAttribute(): int
    {
        if (!$this->target_completion_date || $this->is_completed) {
            return 0;
        }

        return max(0, (int) now()->diffInDays($this->target_completion_date, false));
    }

    public function getOverallRatingAttribute(): float
    {
        return $this->satisfaction_score ?? 0;
    }

    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            'not_started' => 'bg-secondary',
            'in_progress' => 'bg-warning',
            'completed' => 'bg-success',
            'on_hold' => 'bg-info',
            'cancelled' => 'bg-danger',
            'failed' => 'bg-danger',
        ];
        
        $status = $this->status;
        $badgeClass = $statuses[$status] ?? 'bg-secondary';
        
        return '<span class="badge ' . $badgeClass . '">' . e(ucfirst(str_replace('_', ' ', (string) $status))) . '</span>';
    }

    public function getPhaseNameAttribute(): string
    {
        $phases = [
            1 => 'Pre-boarding',
            2 => 'First Day',
            3 => 'First Week',
            4 => 'First Month',
            5 => 'Completion',
        ];
        
        $currentPhase = $this->current_phase;
        return $phases[$currentPhase] ?? 'Phase ' . $currentPhase;
    }

    public function getProgressColorAttribute(): string
    {
        $progress = $this->progress_percentage;
        
        if ($progress >= 90) return 'success';
        if ($progress >= 70) return 'info';
        if ($progress >= 50) return 'warning';
        if ($progress >= 25) return 'danger';
        
        return 'secondary';
    }

    public function getDaysSinceStartAttribute(): int
    {
        if (!$this->start_date) {
            return 0;
        }

        return (int) $this->start_date->diffInDays(now(), true);
    }

    public function getCompletionTimeAttribute(): int
    {
        if (!$this->start_date || !$this->actual_completion_date) {
            return 0;
        }

        return (int) $this->start_date->diffInDays($this->actual_completion_date, true);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeOverdue($query)
    {
        return $query->where('target_completion_date', '<', now())
                    ->where('status', '!=', 'completed');
    }

    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    // Note: Phase is calculated dynamically based on progress, not stored in database
    // public function scopeByPhase($query, $phase) - removed as current_phase is not a database column

    public function scopeByBuddy($query, $buddyId)
    {
        return $query->where('buddy_id', $buddyId);
    }

    public function scopeByMentor($query, $mentorId)
    {
        return $query->where('mentor_id', $mentorId);
    }

    public function scopeByHRCoordinator($query, $coordinatorId)
    {
        return $query->where('hr_coordinator_id', $coordinatorId);
    }

    public function scopeSuccessful($query)
    {
        return $query->where('is_successful', true);
    }

    public function scopeUnsuccessful($query)
    {
        return $query->where('is_successful', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic Methods
    |--------------------------------------------------------------------------
    */

    public function canBeStarted(): bool
    {
        return $this->status === 'not_started';
    }

    public function canBeCompleted(): bool
    {
        return $this->status === 'in_progress' && $this->progress_percentage >= 100;
    }

    public function canBePutOnHold(): bool
    {
        return in_array($this->status, ['not_started', 'in_progress']);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['not_started', 'in_progress', 'on_hold']);
    }

    public function start(): bool
    {
        if (!$this->canBeStarted()) {
            return false;
        }

        $this->update([
            'status' => 'in_progress',
            'start_date' => now(),
        ]);

        return true;
    }

    public function complete($reason = null): bool
    {
        if (!$this->canBeCompleted()) {
            return false;
        }

        $this->update([
            'status' => 'completed',
            'actual_completion_date' => now(),
            'completion_reason' => $reason,
            'is_successful' => true,
        ]);

        return true;
    }

    public function putOnHold($reason = null): bool
    {
        if (!$this->canBePutOnHold()) {
            return false;
        }

        $this->update([
            'status' => 'on_hold',
            'notes' => $reason,
        ]);

        return true;
    }

    public function cancel($reason = null): bool
    {
        if (!$this->canBeCancelled()) {
            return false;
        }

        $this->update([
            'status' => 'cancelled',
            'completion_reason' => $reason,
            'is_successful' => false,
        ]);

        return true;
    }

    public function updateProgress(): void
    {
        $totalTasks = $this->tasks()->count();
        if ($totalTasks === 0) {
            $this->update(['progress_percentage' => 0]);
            return;
        }

        $completedTasks = $this->tasks()->where('status', 'completed')->count();
        $progress = round(($completedTasks / $totalTasks) * 100, 2);
        
        $this->update([
            'progress_percentage' => $progress,
            'current_phase' => $this->calculateCurrentPhase($progress),
        ]);
    }

    protected function calculateCurrentPhase(float $progress): int
    {
        if ($progress >= 100) return $this->total_phases;
        if ($progress >= 75) return 4;
        if ($progress >= 50) return 3;
        if ($progress >= 25) return 2;
        
        return 1;
    }

    public function assignBuddy($buddyId): bool
    {
        if ($this->buddy_id) {
            return false;
        }

        $this->update(['buddy_id' => $buddyId]);
        return true;
    }

    public function assignMentor($mentorId): bool
    {
        if ($this->mentor_id) {
            return false;
        }

        $this->update(['mentor_id' => $mentorId]);
        return true;
    }

    public function getOnboardingSummary(): array
    {
        return [
            'id' => $this->id,
            'employee_name' => $this->employee ? $this->employee->full_name : 'Unknown',
            'position' => $this->position ? $this->position->title : 'Unknown',
            'department' => $this->department ? $this->department->name : 'Unknown',
            'status' => $this->status,
            'status_badge' => $this->status_badge,
            'current_phase' => $this->current_phase,
            'phase_name' => $this->phase_name,
            'total_phases' => 5, // Fixed number of phases
            'progress_percentage' => $this->progress_percentage . '%',
            'progress_color' => $this->progress_color,
            'start_date' => $this->start_date ? $this->start_date->format('M d, Y') : 'Not started',
            'target_completion_date' => $this->target_completion_date ? $this->target_completion_date->format('M d, Y') : 'Not set',
            'completion_date' => $this->completion_date ? $this->completion_date->format('M d, Y') : 'Not completed',
            'days_since_start' => $this->days_since_start . ' days',
            'days_remaining' => $this->days_remaining . ' days',
            'completion_time' => $this->completion_time . ' days',
            'buddy' => $this->buddy ? $this->buddy->first_name . ' ' . $this->buddy->last_name : 'Not assigned',
            'onboarding_manager' => $this->onboardingManager ? $this->onboardingManager->first_name . ' ' . $this->onboardingManager->last_name : 'Not assigned',
            'overall_rating' => $this->overall_rating . '/5',
            'is_completed' => $this->is_completed,
            'is_overdue' => $this->is_overdue,
            'is_successful' => $this->is_successful,
            'can_be_started' => $this->canBeStarted(),
            'can_be_completed' => $this->canBeCompleted(),
            'can_be_put_on_hold' => $this->canBePutOnHold(),
            'can_be_cancelled' => $this->canBeCancelled(),
            'checklist_summary' => $this->getChecklistSummary(),
        ];
    }

    protected function getChecklistSummary(): array
    {
        return [
            'welcome_package_sent' => $this->welcome_package_sent,
            'welcome_package_received' => $this->welcome_package_received,
            'equipment_ordered' => $this->equipment_ordered,
            'equipment_delivered' => $this->equipment_delivered,
            'access_cards_issued' => $this->access_cards_issued,
            'email_account_created' => $this->email_account_created,
            'system_access_granted' => $this->system_access_granted,
            'training_assigned' => $this->training_assigned,
            'training_completed' => $this->training_completed,
            'documents_collected' => $this->documents_collected,
            'documents_verified' => $this->documents_verified,
            'background_check_completed' => $this->background_check_completed,
            'drug_test_completed' => $this->drug_test_completed,
            'medical_exam_completed' => $this->medical_exam_completed,
            'emergency_contacts_added' => $this->emergency_contacts_added,
            'benefits_enrolled' => $this->benefits_enrolled,
            'payroll_setup_completed' => $this->payroll_setup_completed,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    public static function getValidationRules(string $action = 'create'): array
    {
        $rules = [
            'employee_id' => 'required|exists:hr_employees,id',
            'recruitment_id' => 'nullable|exists:hr_recruitments,id',
            'start_date' => 'required|date',
            'completion_date' => 'nullable|date|after:start_date',
            'target_completion_date' => 'required|date|after:start_date',
            'status' => 'required|in:planned,in_progress,completed,cancelled',
            'onboarding_manager_id' => 'required|exists:hr_employees,id',
            'buddy_id' => 'nullable|exists:hr_employees,id',
            'welcome_message' => 'nullable|string|max:1000',
            'checklist_items' => 'nullable|array',
            'completed_items' => 'nullable|array',
            'notes' => 'nullable|string|max:1000',
            'feedback' => 'nullable|string|max:1000',
            'satisfaction_score' => 'nullable|numeric|min:0|max:5',
            'is_remote_onboarding' => 'boolean',
            'equipment_provided' => 'nullable|string|max:500',
            'access_granted' => 'nullable|string|max:500',
            'custom_fields' => 'nullable|array',
        ];

        return $rules;
    }

    public static function getValidationMessages(): array
    {
        return [
            'employee_id.required' => 'Employee is required.',
            'employee_id.exists' => 'Selected employee is invalid.',
            'recruitment_id.exists' => 'Selected recruitment is invalid.',
            'start_date.required' => 'Start date is required.',
            'start_date.date' => 'Start date must be a valid date.',
            'completion_date.date' => 'Completion date must be a valid date.',
            'completion_date.after' => 'Completion date must be after start date.',
            'target_completion_date.required' => 'Target completion date is required.',
            'target_completion_date.date' => 'Target completion date must be a valid date.',
            'target_completion_date.after' => 'Target completion date must be after start date.',
            'status.required' => 'Status is required.',
            'status.in' => 'Status must be one of: planned, in_progress, completed, cancelled.',
            'onboarding_manager_id.required' => 'Onboarding manager is required.',
            'onboarding_manager_id.exists' => 'Selected onboarding manager is invalid.',
            'buddy_id.exists' => 'Selected buddy is invalid.',
            'welcome_message.max' => 'Welcome message cannot exceed 1000 characters.',
            'checklist_items.array' => 'Checklist items must be an array.',
            'completed_items.array' => 'Completed items must be an array.',
            'notes.max' => 'Notes cannot exceed 1000 characters.',
            'feedback.max' => 'Feedback cannot exceed 1000 characters.',
            'satisfaction_score.numeric' => 'Satisfaction score must be a number.',
            'satisfaction_score.min' => 'Satisfaction score cannot be negative.',
            'satisfaction_score.max' => 'Satisfaction score cannot exceed 5.',
            'is_remote_onboarding.boolean' => 'Remote onboarding must be true or false.',
            'equipment_provided.max' => 'Equipment provided cannot exceed 500 characters.',
            'access_granted.max' => 'Access granted cannot exceed 500 characters.',
            'custom_fields.array' => 'Custom fields must be an array.',
        ];
    }

    public static function getValidationAttributes(): array
    {
        return [
            'employee_id' => 'employee',
            'recruitment_id' => 'recruitment',
            'start_date' => 'start date',
            'completion_date' => 'completion date',
            'target_completion_date' => 'target completion date',
            'status' => 'status',
            'onboarding_manager_id' => 'onboarding manager',
            'buddy_id' => 'buddy',
            'welcome_message' => 'welcome message',
            'checklist_items' => 'checklist items',
            'completed_items' => 'completed items',
            'notes' => 'notes',
            'feedback' => 'feedback',
            'satisfaction_score' => 'satisfaction score',
            'is_remote_onboarding' => 'remote onboarding',
            'equipment_provided' => 'equipment provided',
            'access_granted' => 'access granted',
            'custom_fields' => 'custom fields',
        ];
    }
}

