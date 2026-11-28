<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    HasMany,
    HasOne,
    BelongsToMany,
    MorphMany,
    MorphOne
};
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use App\Traits\Auditable;
use Modules\HR\Support\HrRole;

/**
 * Employee Entity
 * 
 * Comprehensive employee management with advanced features:
 * - Personal and professional information
 * - Employment details and history
 * - Performance and training records
 * - Compensation and benefits
 * - Time and attendance tracking
 * - Document management
 * - Workflow integration
 */
class Employee extends BaseEntity
{
    use Auditable;
    protected $table = 'hr_employees';

    protected $fillable = [
        'employee_id',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'date_of_birth',
        'gender',
        'nationality',
        'image',
        'marital_status',
        'emergency_contact',
        'emergency_phone',
        'address',
        'city',
        'state',
        'postal_code',
        'country',
        'department_id',
        'position_id',
        'branch_id',
        'hr_role',
        'employment_type',
        'employment_status',
        'hire_date',
        'social_insurance_status',
        'probation_end_date',
        'contract_end_date',
        'termination_date',
        'termination_reason',
        'base_salary',
        'currency',
        'hourly_rate',
        'working_hours_per_week',
        'pay_frequency',
        'bank_name',
        'bank_account_number',
        'bank_routing_number',
        'tax_id',
        'social_security_number',
        'spouse_name',
        'dependents_count',
        'skills',
        'certifications',
        'languages',
        'notes',
        'custom_fields',
        'deleted_by',
        'restored_by',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'hire_date' => 'date',
        'probation_end_date' => 'date',
        'contract_end_date' => 'date',
        'termination_date' => 'date',
        'base_salary' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'working_hours_per_week' => 'integer',
        'dependents_count' => 'integer',
        'skills' => 'array',
        'certifications' => 'array',
        'languages' => 'array',
        'custom_fields' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'base_salary',
        'hourly_rate',
        'bank_account_number',
        'bank_routing_number',
        'tax_id',
        'social_security_number',
    ];

    protected $cached = [
        'full_name',
        'age',
        'tenure',
        'total_compensation',
        'performance_rating',
        'leave_balance',
        'attendance_stats',
    ];

    protected $cacheTtl = 120; // 2 hours for employee data

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        // Generate employee ID if not set
        static::creating(function ($employee) {
            if (empty($employee->employee_id)) {
                $employee->employee_id = static::generateEmployeeId();
            }
        });

        // Update user record when employee is updated
        static::updated(function ($employee) {
            if ($employee->isDirty(['first_name', 'last_name', 'email'])) {
                $employee->updateUserRecord();
            }
        });
    }

    /**
     * Generate unique employee ID
     */
    public static function generateEmployeeId(): string
    {
        $prefix = 'EMP';
        $year = date('Y');
        $lastEmployee = static::whereYear('created_at', $year)
            ->orderBy('id', 'desc')
            ->first();

        $sequence = $lastEmployee ? (intval(substr($lastEmployee->employee_id, -4)) + 1) : 1;
        
        return sprintf('%s%s%04d', $prefix, $year, $sequence);
    }

    /**
     * Update user record
     */
    protected function updateUserRecord(): void
    {
        if ($this->user_id) {
            $user = \App\Models\User::find($this->user_id);
            if ($user) {
                $user->update([
                    'name' => $this->full_name,
                    'email' => $this->email,
                ]);
            }
        }
    }

    public function hasOrganizationScope(): bool
    {
        return HrRole::hasOrganizationScope($this->hr_role);
    }

    public function isDepartmentScoped(): bool
    {
        return HrRole::isDepartmentScoped($this->hr_role);
    }

    public function canManageEmployees(): bool
    {
        return HrRole::canManageEmployees($this->hr_role);
    }

    public function canApproveHrRequests(): bool
    {
        return HrRole::canApproveRequests($this->hr_role);
    }

    public function actsAsManagerApprover(): bool
    {
        return HrRole::actsAsManagerApprover($this->hr_role);
    }

    public function canAccessEmployeeRecord(self $target): bool
    {
        if ($this->hasOrganizationScope()) {
            return true;
        }

        if ($this->isDepartmentScoped()) {
            return $target->department_id === $this->department_id;
        }

        return $this->id === $target->id;
    }

    public function scopeVisibleToHrActor($query, ?self $actor)
    {
        if (! $actor) {
            return $query;
        }

        if ($actor->hasOrganizationScope()) {
            return $query;
        }

        if ($actor->isDepartmentScoped()) {
            return $query->where('department_id', $actor->department_id);
        }

        return $query->where($query->getModel()->getTable() . '.id', $actor->id);
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * User account
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    /**
     * Department
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Position
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    /**
     * Branch
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /**
     * Manager
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(static::class, 'manager_id');
    }

    /**
     * Supervisor
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(static::class, 'supervisor_id');
    }

    /**
     * Direct reports
     */
    public function directReports(): HasMany
    {
        return $this->hasMany(static::class, 'manager_id');
    }

    /**
     * Leave requests
     */
    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class, 'employee_id', 'id');
    }

    /**
     * Leave balances
     */
    public function leaveBalances(): HasMany
    {
        return $this->hasMany(\Modules\HR\Entities\LeaveBalance::class, 'employee_id', 'id');
    }

    /**
     * Excuses
     */
    public function excuses(): HasMany
    {
        return $this->hasMany(Excuse::class, 'employee_id', 'user_id');
    }

    /**
     * Salary confirmations
     */
    public function salaryConfirmations(): HasMany
    {
        return $this->hasMany(SalaryConfirmation::class, 'employee_id', 'user_id');
    }

    /**
     * Performance reviews
     */
    public function performanceReviews(): HasMany
    {
        return $this->hasMany(Performance::class, 'employee_id');
    }

    /**
     * Training records
     */
    public function trainingRecords(): HasMany
    {
        return $this->hasMany(Training::class, 'employee_id', 'user_id');
    }

    /**
     * Attendance records
     */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(Attendance::class, 'employee_id', 'user_id');
    }

    /**
     * Work schedules
     */
    public function workSchedules(): HasMany
    {
        return $this->hasMany(WorkSchedule::class, 'employee_id', 'user_id');
    }

    /**
     * Contracts
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'employee_id');
    }

    /**
     * Documents
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Profile picture
     */
    public function profilePicture(): MorphOne
    {
        return $this->morphOne(Document::class, 'documentable')
            ->where('document_type', 'profile_picture');
    }

    /**
     * Skills
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'hr_employee_skills', 'employee_id', 'skill_id')
            ->withPivot(['proficiency_level', 'certified', 'certification_date', 'expiry_date'])
            ->withTimestamps();
    }

    /**
     * Certifications
     */
    public function certifications(): BelongsToMany
    {
        return $this->belongsToMany(Certification::class, 'hr_employee_certifications', 'employee_id', 'certification_id')
            ->withPivot(['issue_date', 'expiry_date', 'issuing_organization', 'certificate_number'])
            ->withTimestamps();
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors & Mutators
    |--------------------------------------------------------------------------
    */

    /** Social insurance situation (drives the annual-leave rate, see LeaveEntitlementService::tierOn). */
    public const INSURED_TEN_YEARS = 'insured_ten_years';
    public const INSURED_FULL_YEAR = 'insured_full_year';
    public const INSURED_LESS_THAN_YEAR = 'insured_less_than_year';
    public const NOT_INSURED = 'not_insured';

    /** @return array<string, string> value => label */
    public static function socialInsuranceStatuses(): array
    {
        return [
            self::INSURED_TEN_YEARS => 'Insured for more than 10 years — 2.5 days/month | مؤمن عليه أكثر من 10 سنوات',
            self::INSURED_FULL_YEAR => 'Insured for a full year before joining — 1.75 days/month | مؤمن عليه سنة أو أكثر قبل التعيين',
            self::INSURED_LESS_THAN_YEAR => 'Insured less than a year — 1.25 the first year, then 1.75 | مؤمن عليه أقل من سنة',
            self::NOT_INSURED => 'Not insured — 1.25 the first year, then 1.75 | غير مؤمن عليه',
        ];
    }

    public function getSocialInsuranceStatusNameAttribute(): string
    {
        return self::socialInsuranceStatuses()[$this->social_insurance_status ?? self::NOT_INSURED];
    }

    /** Set by EnsureHrRole for the signed-in admin: may do anything in HR. Never stored. */
    public bool $actsAsAdmin = false;

    /**
     * Start of service for leave purposes: the earlier of the hire date and the first employment
     * contract. Hire dates of staff moved into the system were set to the import date, while their
     * contracts keep the real start.
     */
    public function leaveStartDate(): ?Carbon
    {
        $dates = array_filter([$this->hire_date]);

        if ($this->exists) {
            $firstContract = $this->contracts()
                ->where('type', 'employment')
                ->whereNotIn('status', ['draft', 'cancelled'])
                ->whereNotNull('start_date')
                ->min('start_date');
            if ($firstContract) {
                $dates[] = Carbon::parse($firstContract);
            }
        }

        return $dates ? collect($dates)->sort()->first()->copy()->startOfDay() : null;
    }

    /**
     * Get full name
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /**
     * Get display name
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->full_name ?: $this->employee_id;
    }

    /**
     * Get age
     */
    public function getAgeAttribute(): ?int
    {
        return $this->date_of_birth ? $this->date_of_birth->age : null;
    }

    /**
     * Get tenure in years
     */
    public function getTenureAttribute(): ?int
    {
        return $this->hire_date ? (int) $this->hire_date->diffInYears(Carbon::now(), true) : null;
    }

    /**
     * Get tenure in months
     */
    public function getTenureMonthsAttribute(): ?int
    {
        return $this->hire_date ? (int) $this->hire_date->diffInMonths(Carbon::now(), true) : null;
    }

    /**
     * Get total compensation
     */
    public function getTotalCompensationAttribute(): float
    {
        return ($this->base_salary ?? 0) + ($this->hourly_rate ?? 0);
    }

    /**
     * Get annual salary
     */
    public function getAnnualSalaryAttribute(): float
    {
        return ($this->base_salary ?? 0) * 12;
    }

    /**
     * Get monthly salary
     */
    public function getMonthlySalaryAttribute(): float
    {
        return $this->base_salary ?? 0;
    }

    /**
     * Get performance rating
     */
    public function getPerformanceRatingAttribute(): ?float
    {
        $latestReview = $this->performanceReviews()
            ->latest()
            ->first();

        return $latestReview ? $latestReview->overall_rating : null;
    }

    /**
     * Get current vacation balance
     */
    public function getCurrentVacationBalanceAttribute(): ?LeaveBalance
    {
        return $this->leaveBalances()
            ->where('leave_type', 'vacation')
            ->where('year', Carbon::now()->year)
            ->first();
    }

    /**
     * Get remaining vacation days
     */
    public function getRemainingVacationDaysAttribute(): int
    {
        $balance = $this->current_vacation_balance;
        return $balance ? $balance->remaining_days : 0;
    }

    /**
     * Get probation status
     */
    public function getProbationStatusAttribute(): string
    {
        if (!$this->probation_end_date) {
            return 'no_probation';
        }

        if (Carbon::now()->isBefore($this->probation_end_date)) {
            return 'on_probation';
        }

        return 'probation_completed';
    }

    /**
     * Get employment status
     */
    public function getEmploymentStatusAttribute(): string
    {
        if ($this->termination_date) {
            return 'terminated';
        }

        if ($this->contract_end_date && Carbon::now()->isAfter($this->contract_end_date)) {
            return 'contract_expired';
        }

        return $this->attributes['employment_status'] ?? 'active';
    }

    /**
     * Get work location
     */
    public function getWorkLocationAttribute(): string
    {
        return $this->attributes['work_location'] ?? 'office';
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope for active employees
     */
    public function scopeActive($query)
    {
        return $query->whereNull('termination_date');
    }

    /**
     * Scope for employees by department
     */
    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Scope for employees by position
     */
    public function scopeByPosition($query, $positionId)
    {
        return $query->where('position_id', $positionId);
    }

    /**
     * Scope for employees by role
     */
    public function scopeByRole($query, $role)
    {
        return $query->where('hr_role', $role);
    }

    /**
     * Scope for employees by employment type
     */
    public function scopeByEmploymentType($query, $type)
    {
        return $query->where('employment_type', $type);
    }

    /**
     * Scope for employees by employment status
     */
    public function scopeByEmploymentStatus($query, $status)
    {
        return $query->where('employment_status', $status);
    }

    /**
     * Scope for employees by manager
     */
    public function scopeByManager($query, $managerId)
    {
        return $query->where('manager_id', $managerId);
    }

    /**
     * Scope for employees hired in date range
     */
    public function scopeHiredBetween($query, $startDate, $endDate)
    {
        return $query->whereBetween('hire_date', [$startDate, $endDate]);
    }

    /**
     * Scope for employees by salary range
     */
    public function scopeBySalaryRange($query, $minSalary, $maxSalary)
    {
        return $query->whereBetween('base_salary', [$minSalary, $maxSalary]);
    }

    /**
     * Scope for employees on probation
     */
    public function scopeOnProbation($query)
    {
        return $query->whereNotNull('probation_end_date')
                    ->where('probation_end_date', '>', Carbon::now());
    }

    /**
     * Scope for employees with expiring contracts
     */
    public function scopeContractExpiring($query, $days = 30)
    {
        return $query->whereNotNull('contract_end_date')
                    ->where('contract_end_date', '<=', Carbon::now()->addDays((int) $days))
                    ->where('contract_end_date', '>', Carbon::now());
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Check if employee can request vacation
     */
    public function canRequestVacation(int $days): bool
    {
        $balance = $this->current_vacation_balance;
        return $balance && $balance->remaining_days >= $days;
    }

    /**
     * Check if employee is on probation
     */
    public function isOnProbation(): bool
    {
        return $this->probation_status === 'on_probation';
    }

    /**
     * Check if employee is eligible for benefits
     */
    public function isEligibleForBenefits(): bool
    {
        return !$this->isOnProbation() && $this->employment_status === 'active';
    }

    /**
     * Check if employee can be promoted
     */
    public function canBePromoted(): bool
    {
        return $this->employment_status === 'active' && 
               $this->performance_rating >= config('hr.business_rules.performance.promotion_threshold', 4);
    }

    /**
     * Get next review date
     */
    public function getNextReviewDate(): ?Carbon
    {
        $lastReview = $this->performanceReviews()->latest()->first();
        
        if (!$lastReview) {
            return $this->hire_date->addMonths((int) config('hr.business_rules.performance.review_cycle_months'));
        }

        return $lastReview->review_date->addMonths((int) config('hr.business_rules.performance.review_cycle_months'));
    }

    /**
     * Check if performance review is due
     */
    public function isPerformanceReviewDue(): bool
    {
        $nextReview = $this->getNextReviewDate();
        return $nextReview && Carbon::now()->isAfter($nextReview);
    }

    /**
     * Get employee summary
     */
    public function getEmployeeSummary(): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'department' => $this->department?->name,
            'position' => $this->position?->name,
            'role' => $this->hr_role,
            'hire_date' => $this->formatted_hire_date,
            'tenure' => $this->tenure,
            'employment_status' => $this->employment_status,
            'probation_status' => $this->probation_status,
            'salary' => $this->monthly_salary,
            'performance_rating' => $this->performance_rating,
            'vacation_balance' => $this->remaining_vacation_days,
            'is_active' => true,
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
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:hr_employees,email',
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'required|date|before:today',
            'gender' => 'required|in:male,female,other,prefer_not_to_say',
            'nationality' => 'required|string|max:100',
            'marital_status' => 'required|in:single,married,divorced,widowed,separated',
            'emergency_contact' => 'required|string|max:100',
            'emergency_phone' => 'required|string|max:20',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'postal_code' => 'required|string|max:20',
            'country' => 'required|string|max:100',
            'department_id' => 'required|exists:hr_departments,id',
            'position_id' => 'required|exists:hr_positions,id',
            'hr_role' => 'required|' . HrRole::validationRule(),
            'employment_type' => 'required|in:full_time,part_time,contract,intern,temporary',
            'employment_status' => 'required|in:active,inactive,suspended,terminated',
            'hire_date' => 'required|date|before_or_equal:today',
            'probation_end_date' => 'nullable|date|after:hire_date',
            'contract_end_date' => 'nullable|date|after:hire_date',
            'base_salary' => 'required|numeric|min:0|max:999999',
            'hourly_rate' => 'nullable|numeric|min:0|max:999999',
            'working_hours_per_week' => 'nullable|integer|min:1|max:168',
            'pay_frequency' => 'required|in:weekly,bi_weekly,monthly,quarterly,yearly',
            'manager_id' => 'nullable|exists:hr_employees,id',
            'supervisor_id' => 'nullable|exists:hr_employees,id',
        ];

        if ($action === 'update') {
            $rules['email'] = Rule::unique('hr_employees', 'email')->ignore(request()->route('employee'));
        }

        return $rules;
    }

    /**
     * Get validation messages
     */
    public static function getValidationMessages(): array
    {
        return [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already registered.',
            'date_of_birth.required' => 'Date of birth is required.',
            'date_of_birth.before' => 'Date of birth must be in the past.',
            'hire_date.required' => 'Hire date is required.',
            'hire_date.before_or_equal' => 'Hire date cannot be in the future.',
            'department_id.required' => 'Department is required.',
            'department_id.exists' => 'Selected department is invalid.',
            'position_id.required' => 'Position is required.',
            'position_id.exists' => 'Selected position is invalid.',
            'base_salary.required' => 'Base salary is required.',
            'base_salary.numeric' => 'Base salary must be a number.',
            'base_salary.min' => 'Base salary cannot be negative.',
        ];
    }

    /**
     * Get validation attributes
     */
    public static function getValidationAttributes(): array
    {
        return [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'email' => 'email address',
            'phone' => 'phone number',
            'date_of_birth' => 'date of birth',
            'gender' => 'gender',
            'nationality' => 'nationality',
            'marital_status' => 'marital status',
            'emergency_contact' => 'emergency contact',
            'emergency_phone' => 'emergency phone',
            'address' => 'address',
            'city' => 'city',
            'state' => 'state/province',
            'postal_code' => 'postal code',
            'country' => 'country',
            'department_id' => 'department',
            'position_id' => 'position',
            'hr_role' => 'role',
            'employment_type' => 'employment type',
            'employment_status' => 'employment status',
            'hire_date' => 'hire date',
            'probation_end_date' => 'probation end date',
            'contract_end_date' => 'contract end date',
            'base_salary' => 'base salary',
            'hourly_rate' => 'hourly rate',
            'working_hours_per_week' => 'working hours per week',
            'pay_frequency' => 'pay frequency',
            'manager_id' => 'manager',
            'supervisor_id' => 'supervisor',
        ];
    }
}
