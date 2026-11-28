<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    HasMany,
    MorphMany
};
use Modules\HR\Entities\Position;
use Modules\HR\Entities\Branch;
use App\Traits\Auditable;

/**
 * Recruitment Entity
 * 
 * Manages recruitment processes including:
 * - Job openings and requirements
 * - Candidate applications and screening
 * - Interview scheduling and feedback
 * - Hiring decisions and offers
 * - Onboarding coordination
 */
class Recruitment extends BaseEntity
{
    use Auditable;
    protected $table = 'hr_recruitments';

    protected $fillable = [
        'position_id',
        'title',
        'description',
        'requirements',
        'responsibilities',
        'qualifications',
        'experience_level',
        'employment_type',
        'work_location',
        'is_remote_allowed',
        'salary_range_min',
        'salary_range_max',
        'salary_currency',
        'benefits',
        'application_deadline',
        'expected_start_date',
        'hiring_manager_id',
        'recruiter_id',
        'status',
        'priority',
        'department_id',
        'branch_id',
        'team_size',
        'replacement_for',
        'budget_allocated',
        'external_postings',
        'internal_postings',
        'referral_bonus',
        'application_count',
        'shortlisted_count',
        'interview_count',
        'offer_count',
        'hired_count',
        'rejection_count',
        'created_by',
        'updated_by',
        'deleted_by',
        'restored_by',
    ];

    protected $casts = [
        'requirements' => 'array',
        'responsibilities' => 'array',
        'qualifications' => 'array',
        'benefits' => 'array',
        'external_postings' => 'array',
        'internal_postings' => 'array',
        'application_deadline' => 'date',
        'expected_start_date' => 'date',
        'is_remote_allowed' => 'boolean',
        'salary_range_min' => 'decimal:2',
        'salary_range_max' => 'decimal:2',
        'budget_allocated' => 'decimal:2',
        'referral_bonus' => 'decimal:2',
        'application_count' => 'integer',
        'shortlisted_count' => 'integer',
        'interview_count' => 'integer',
        'offer_count' => 'integer',
        'hired_count' => 'integer',
        'rejection_count' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'description',
        'requirements',
        'responsibilities',
        'qualifications',
        'benefits',
    ];

    protected $cached = [
        'application_rate',
        'success_rate',
        'time_to_fill',
        'cost_per_hire',
        'is_urgent',
        'is_expired',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Branch this recruitment belongs to
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function hiringManager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'hiring_manager_id');
    }

    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'recruiter_id', 'user_id');
    }

    public function replacementFor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'replacement_for', 'user_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'recruitment_id');
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class, 'recruitment_id');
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

    public function getApplicationRateAttribute(): float
    {
        if ($this->application_count === 0) {
            return 0;
        }

        $daysOpen = max(1, (int) now()->diffInDays($this->created_at, true));
        return round($this->application_count / $daysOpen, 2);
    }

    public function getSuccessRateAttribute(): float
    {
        if ($this->application_count === 0) {
            return 0;
        }

        return round(($this->hired_count / $this->application_count) * 100, 2);
    }

    public function getTimeToFillAttribute(): int
    {
        if ($this->status !== 'hired' || !$this->hired_at) {
            return 0;
        }

        return (int) $this->created_at->diffInDays($this->hired_at, true);
    }

    public function getCostPerHireAttribute(): float
    {
        if ($this->hired_count === 0) {
            return 0;
        }

        $totalCost = $this->budget_allocated + $this->referral_bonus;
        return round($totalCost / $this->hired_count, 2);
    }

    public function getIsUrgentAttribute(): bool
    {
        return $this->priority === 'high' || 
               ($this->application_deadline && (int) $this->application_deadline->diffInDays(now(), true) <= 7);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->application_deadline && $this->application_deadline->isPast();
    }

    public function getSalaryRangeFormattedAttribute(): string
    {
        if (!$this->salary_range_min && !$this->salary_range_max) {
            return 'Not specified';
        }

        $currency = $this->salary_currency ?? 'USD';
        
        if ($this->salary_range_min && $this->salary_range_max) {
            return $currency . ' ' . number_format($this->salary_range_min) . ' - ' . number_format($this->salary_range_max);
        }
        
        if ($this->salary_range_min) {
            return $currency . ' ' . number_format($this->salary_range_min) . '+';
        }
        
        return 'Up to ' . $currency . ' ' . number_format($this->salary_range_max);
    }

    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            'draft' => 'bg-secondary',
            'open' => 'bg-success',
            'reviewing' => 'bg-info',
            'interviewing' => 'bg-warning',
            'shortlisted' => 'bg-primary',
            'offered' => 'bg-success',
            'hired' => 'bg-success',
            'closed' => 'bg-dark',
            'cancelled' => 'bg-danger',
        ];
        
        $status = $this->status;
        $badgeClass = $statuses[$status] ?? 'bg-secondary';
        
        return '<span class="badge ' . $badgeClass . '">' . e(ucfirst((string) $status)) . '</span>';
    }

    public function getPriorityBadgeAttribute(): string
    {
        $priorities = [
            'low' => 'bg-secondary',
            'medium' => 'bg-warning',
            'high' => 'bg-danger',
            'urgent' => 'bg-danger',
        ];
        
        $priority = $this->priority;
        $badgeClass = $priorities[$priority] ?? 'bg-secondary';
        
        return "<span class=\"badge {$badgeClass}\">" . e(ucfirst((string) $priority)) . "</span>";
    }

    public function getExperienceLevelNameAttribute(): string
    {
        $levels = [
            'entry' => 'Entry Level',
            'junior' => 'Junior',
            'mid' => 'Mid Level',
            'senior' => 'Senior',
            'lead' => 'Lead',
            'manager' => 'Manager',
            'director' => 'Director',
            'executive' => 'Executive',
        ];
        
        return $levels[$this->experience_level] ?? ucfirst($this->experience_level);
    }

    public function getEmploymentTypeNameAttribute(): string
    {
        $types = [
            'full_time' => 'Full Time',
            'part_time' => 'Part Time',
            'contract' => 'Contract',
            'temporary' => 'Temporary',
            'internship' => 'Internship',
            'freelance' => 'Freelance',
        ];
        
        return $types[$this->employment_type] ?? ucfirst($this->employment_type);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['open', 'reviewing', 'interviewing', 'shortlisted']);
    }

    public function scopeClosed($query)
    {
        return $query->whereIn('status', ['hired', 'closed', 'cancelled']);
    }

    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeByPosition($query, $positionId)
    {
        return $query->where('position_id', $positionId);
    }

    public function scopeByHiringManager($query, $managerId)
    {
        return $query->where('hiring_manager_id', $managerId);
    }

    public function scopeByRecruiter($query, $recruiterId)
    {
        return $query->where('recruiter_id', $recruiterId);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeUrgent($query)
    {
        return $query->where('priority', 'high')
                    ->orWhere('priority', 'urgent')
                    ->orWhere(function ($q) {
                        $q->where('application_deadline', '<=', now()->addDays(7));
                    });
    }

    public function scopeExpired($query)
    {
        return $query->where('application_deadline', '<', now());
    }

    public function scopeBySalaryRange($query, $min, $max)
    {
        return $query->where(function ($q) use ($min, $max) {
            $q->whereBetween('salary_range_min', [$min, $max])
              ->orWhereBetween('salary_range_max', [$min, $max])
              ->orWhere(function ($subQ) use ($min, $max) {
                  $subQ->where('salary_range_min', '<=', $min)
                       ->where('salary_range_max', '>=', $max);
              });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic Methods
    |--------------------------------------------------------------------------
    */

    public function canBeOpened(): bool
    {
        return $this->status === 'draft';
    }

    public function canBeClosed(): bool
    {
        return in_array($this->status, ['open', 'reviewing', 'interviewing', 'shortlisted']);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['draft', 'open', 'reviewing']);
    }

    public function open(): bool
    {
        if (!$this->canBeOpened()) {
            return false;
        }

        $this->update([
            'status' => 'open',
            'opened_at' => now(),
        ]);

        return true;
    }

    public function close($reason = null): bool
    {
        if (!$this->canBeClosed()) {
            return false;
        }

        $this->update([
            'status' => 'closed',
            'closed_at' => now(),
            'closing_reason' => $reason,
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
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        return true;
    }

    public function updateApplicationCount(): void
    {
        $this->update([
            'application_count' => $this->applications()->count(),
            'shortlisted_count' => $this->applications()->where('status', 'shortlisted')->count(),
            'interview_count' => $this->applications()->where('status', 'interviewing')->count(),
            'offer_count' => $this->applications()->where('status', 'offered')->count(),
            'hired_count' => $this->applications()->where('status', 'hired')->count(),
            'rejection_count' => $this->applications()->where('status', 'rejected')->count(),
        ]);
    }

    public function getRecruitmentSummary(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'position' => $this->position ? $this->position->title : 'Unknown',
            'department' => $this->department ? $this->department->name : 'Unknown',
            'status' => $this->status,
            'status_badge' => $this->status_badge,
            'priority' => $this->priority,
            'priority_badge' => $this->priority_badge,
            'experience_level' => $this->experience_level_name,
            'employment_type' => $this->employment_type_name,
            'work_location' => $this->work_location,
            'is_remote_allowed' => $this->is_remote_allowed,
            'salary_range' => $this->salary_range_formatted,
            'application_deadline' => $this->application_deadline ? $this->application_deadline->format('M d, Y') : 'No deadline',
            'expected_start_date' => $this->expected_start_date ? $this->expected_start_date->format('M d, Y') : 'Not specified',
            'hiring_manager' => $this->hiringManager ? $this->hiringManager->full_name : 'Not assigned',
            'recruiter' => $this->recruiter ? $this->recruiter->full_name : 'Not assigned',
            'application_count' => $this->application_count,
            'shortlisted_count' => $this->shortlisted_count,
            'interview_count' => $this->interview_count,
            'offer_count' => $this->offer_count,
            'hired_count' => $this->hired_count,
            'rejection_count' => $this->rejection_count,
            'application_rate' => $this->application_rate,
            'success_rate' => $this->success_rate . '%',
            'time_to_fill' => $this->time_to_fill . ' days',
            'cost_per_hire' => $this->salary_currency . ' ' . number_format($this->cost_per_hire, 2),
            'is_urgent' => $this->is_urgent,
            'is_expired' => $this->is_expired,
            'can_be_opened' => $this->canBeOpened(),
            'can_be_closed' => $this->canBeClosed(),
            'can_be_cancelled' => $this->canBeCancelled(),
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
            'position_id' => 'required|exists:hr_positions,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'requirements' => 'nullable|array',
            'responsibilities' => 'nullable|array',
            'qualifications' => 'nullable|array',
            'experience_level' => 'required|in:entry,junior,mid,senior,lead,manager,director,executive',
            'employment_type' => 'required|in:full_time,part_time,contract,temporary,internship,freelance',
            'work_location' => 'required|string|max:255',
            'is_remote_allowed' => 'boolean',
            'salary_range_min' => 'nullable|numeric|min:0',
            'salary_range_max' => 'nullable|numeric|min:0|gte:salary_range_min',
            'salary_currency' => 'nullable|string|max:3',
            'benefits' => 'nullable|array',
            'application_deadline' => 'nullable|date|after:today',
            'expected_start_date' => 'nullable|date|after:today',
            'hiring_manager_id' => 'required|exists:hr_employees,user_id',
            'recruiter_id' => 'nullable|exists:hr_employees,user_id',
            'status' => 'nullable|in:draft,open,reviewing,interviewing,shortlisted,offered,hired,closed,cancelled',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'department_id' => 'nullable|exists:hr_departments,id',
            'team_size' => 'nullable|integer|min:1',
            'replacement_for' => 'nullable|exists:hr_employees,user_id',
            'budget_allocated' => 'nullable|numeric|min:0',
            'external_postings' => 'nullable|array',
            'internal_postings' => 'nullable|array',
            'referral_bonus' => 'nullable|numeric|min:0',
        ];

        return $rules;
    }

    public static function getValidationMessages(): array
    {
        return [
            'position_id.required' => 'Position is required.',
            'position_id.exists' => 'Selected position is invalid.',
            'title.required' => 'Job title is required.',
            'title.max' => 'Job title cannot exceed 255 characters.',
            'description.required' => 'Job description is required.',
            'description.max' => 'Job description cannot exceed 5000 characters.',
            'experience_level.required' => 'Experience level is required.',
            'experience_level.in' => 'Experience level must be one of the allowed values.',
            'employment_type.required' => 'Employment type is required.',
            'employment_type.in' => 'Employment type must be one of the allowed values.',
            'work_location.required' => 'Work location is required.',
            'salary_range_min.numeric' => 'Minimum salary must be a number.',
            'salary_range_min.min' => 'Minimum salary cannot be negative.',
            'salary_range_max.numeric' => 'Maximum salary must be a number.',
            'salary_range_max.min' => 'Maximum salary cannot be negative.',
            'salary_range_max.gte' => 'Maximum salary must be greater than or equal to minimum salary.',
            'salary_currency.max' => 'Salary currency code cannot exceed 3 characters.',
            'application_deadline.date' => 'Application deadline must be a valid date.',
            'application_deadline.after' => 'Application deadline must be in the future.',
            'expected_start_date.date' => 'Expected start date must be a valid date.',
            'expected_start_date.after' => 'Expected start date must be in the future.',
            'hiring_manager_id.required' => 'Hiring manager is required.',
            'hiring_manager_id.exists' => 'Selected hiring manager is invalid.',
            'recruiter_id.exists' => 'Selected recruiter is invalid.',
            'status.in' => 'Status must be one of the allowed values.',
            'priority.in' => 'Priority must be one of the allowed values.',
            'department_id.exists' => 'Selected department is invalid.',
            'team_size.integer' => 'Team size must be a whole number.',
            'team_size.min' => 'Team size must be at least 1.',
            'replacement_for.exists' => 'Selected replacement employee is invalid.',
            'budget_allocated.numeric' => 'Budget allocated must be a number.',
            'budget_allocated.min' => 'Budget allocated cannot be negative.',
            'referral_bonus.numeric' => 'Referral bonus must be a number.',
            'referral_bonus.min' => 'Referral bonus cannot be negative.',
        ];
    }

    public static function getValidationAttributes(): array
    {
        return [
            'position_id' => 'position',
            'title' => 'job title',
            'description' => 'job description',
            'requirements' => 'requirements',
            'responsibilities' => 'responsibilities',
            'qualifications' => 'qualifications',
            'experience_level' => 'experience level',
            'employment_type' => 'employment type',
            'work_location' => 'work location',
            'is_remote_allowed' => 'remote work allowance',
            'salary_range_min' => 'minimum salary',
            'salary_range_max' => 'maximum salary',
            'salary_currency' => 'salary currency',
            'benefits' => 'benefits',
            'application_deadline' => 'application deadline',
            'expected_start_date' => 'expected start date',
            'hiring_manager_id' => 'hiring manager',
            'recruiter_id' => 'recruiter',
            'status' => 'status',
            'priority' => 'priority',
            'department_id' => 'department',
            'team_size' => 'team size',
            'replacement_for' => 'replacement for',
            'budget_allocated' => 'budget allocated',
            'external_postings' => 'external postings',
            'internal_postings' => 'internal postings',
            'referral_bonus' => 'referral bonus',
        ];
    }
}

