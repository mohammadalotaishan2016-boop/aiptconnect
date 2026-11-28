<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    HasMany,
    BelongsToMany,
    MorphMany
};
use Carbon\Carbon;

/**
 * Benefit Entity
 * 
 * Manages employee benefits with:
 * - Benefit plans and packages
 * - Employee enrollment tracking
 * - Coverage and eligibility
 * - Cost management
 * - Claims processing
 */
class Benefit extends BaseEntity
{
    protected $table = 'hr_benefits';

    protected $fillable = [
        'name',
        'code',
        'description',
        'benefit_type',
        'category',
        'provider',
        'plan_details',
        'coverage_details',
        'eligibility_criteria',
        'enrollment_period_start',
        'enrollment_period_end',
        'effective_date',
        'expiry_date',
        'cost_per_employee',
        'employer_contribution',
        'employee_contribution',
        'max_coverage_amount',
        'deductible_amount',
        'co_pay_amount',
        'is_active',
        'is_mandatory',
        'requires_approval',
        'approval_workflow',
        'documentation_required',
        'terms_conditions',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'enrollment_period_start' => 'date',
        'enrollment_period_end' => 'date',
        'effective_date' => 'date',
        'expiry_date' => 'date',
        'cost_per_employee' => 'decimal:2',
        'employer_contribution' => 'decimal:2',
        'employee_contribution' => 'decimal:2',
        'max_coverage_amount' => 'decimal:2',
        'deductible_amount' => 'decimal:2',
        'co_pay_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'is_mandatory' => 'boolean',
        'requires_approval' => 'boolean',
        'plan_details' => 'array',
        'coverage_details' => 'array',
        'eligibility_criteria' => 'array',
        'approval_workflow' => 'array',
        'documentation_required' => 'array',
        'terms_conditions' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'plan_details',
        'coverage_details',
        'cost_per_employee',
        'employer_contribution',
        'employee_contribution',
    ];

    protected $cached = [
        'status_label',
        'is_enrolling',
        'is_active',
        'total_enrollments',
        'active_enrollments',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Benefit enrollments
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(BenefitEnrollment::class, 'benefit_id');
    }

    /**
     * Active enrollments
     */
    public function activeEnrollments(): HasMany
    {
        return $this->hasMany(BenefitEnrollment::class, 'benefit_id')
            ->where('status', 'active');
    }

    /**
     * Pending enrollments
     */
    public function pendingEnrollments(): HasMany
    {
        return $this->hasMany(BenefitEnrollment::class, 'benefit_id')
            ->where('status', 'pending');
    }

    /**
     * Benefit claims
     */
    public function claims(): HasMany
    {
        return $this->hasMany(BenefitClaim::class, 'benefit_id');
    }

    /**
     * Benefit documents
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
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
        if (!$this->is_active) {
            return 'Inactive';
        }

        $now = now();
        if ($this->enrollment_period_start && $now->lt($this->enrollment_period_start)) {
            return 'Upcoming';
        }

        if ($this->enrollment_period_end && $now->gt($this->enrollment_period_end)) {
            return 'Closed';
        }

        if ($this->effective_date && $now->lt($this->effective_date)) {
            return 'Pending';
        }

        if ($this->expiry_date && $now->gt($this->expiry_date)) {
            return 'Expired';
        }

        return 'Active';
    }

    /**
     * Check if benefit is currently enrolling
     */
    public function getIsEnrollingAttribute(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now();
        
        if ($this->enrollment_period_start && $now->lt($this->enrollment_period_start)) {
            return false;
        }

        if ($this->enrollment_period_end && $now->gt($this->enrollment_period_end)) {
            return false;
        }

        return true;
    }

    /**
     * Get total enrollments count
     */
    public function getTotalEnrollmentsAttribute(): int
    {
        return $this->enrollments()->count();
    }

    /**
     * Get active enrollments count
     */
    public function getActiveEnrollmentsAttribute(): int
    {
        return $this->activeEnrollments()->count();
    }

    /**
     * Get benefit cost summary
     */
    public function getCostSummaryAttribute(): array
    {
        $totalEnrollments = $this->total_enrollments;
        
        return [
            'total_cost' => $this->cost_per_employee * $totalEnrollments,
            'employer_cost' => $this->employer_contribution * $totalEnrollments,
            'employee_cost' => $this->employee_contribution * $totalEnrollments,
            'enrollment_count' => $totalEnrollments,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope to get active benefits
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get enrolling benefits
     */
    public function scopeEnrolling($query)
    {
        $now = now();
        return $query->where('is_active', true)
                    ->where(function($q) use ($now) {
                        $q->whereNull('enrollment_period_start')
                          ->orWhere('enrollment_period_start', '<=', $now);
                    })
                    ->where(function($q) use ($now) {
                        $q->whereNull('enrollment_period_end')
                          ->orWhere('enrollment_period_end', '>=', $now);
                    });
    }

    /**
     * Scope to get mandatory benefits
     */
    public function scopeMandatory($query)
    {
        return $query->where('is_mandatory', true);
    }

    /**
     * Scope to get benefits by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('benefit_type', $type);
    }

    /**
     * Scope to get benefits by category
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope to get benefits by provider
     */
    public function scopeByProvider($query, $provider)
    {
        return $query->where('provider', $provider);
    }

    /**
     * Scope to get benefits requiring approval
     */
    public function scopeRequiresApproval($query)
    {
        return $query->where('requires_approval', true);
    }

    /*
    |--------------------------------------------------------------------------
    | Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Check if employee is eligible for this benefit
     */
    public function isEmployeeEligible($employee): bool
    {
        // Check if benefit is active
        if (!$this->is_active) {
            return false;
        }

        // Check if within enrollment period
        if (!$this->is_enrolling) {
            return false;
        }

        // Check eligibility criteria
        if ($this->eligibility_criteria) {
            foreach ($this->eligibility_criteria as $criterion) {
                if (!$this->evaluateCriterion($criterion, $employee)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Evaluate eligibility criterion
     */
    protected function evaluateCriterion($criterion, $employee): bool
    {
        $field = $criterion['field'] ?? '';
        $operator = $criterion['operator'] ?? '=';
        $value = $criterion['value'] ?? '';

        switch ($field) {
            case 'employment_status':
                return $this->compareValues($employee->employment_status, $operator, $value);
            case 'employment_type':
                return $this->compareValues($employee->employment_type, $operator, $value);
            case 'department_id':
                return $this->compareValues($employee->department_id, $operator, $value);
            case 'position_id':
                return $this->compareValues($employee->position_id, $operator, $value);
            case 'hire_date':
                $hireDate = $employee->hire_date;
                if (!$hireDate) return false;
                return $this->compareDates($hireDate, $operator, $value);
            default:
                return true;
        }
    }

    /**
     * Compare values based on operator
     */
    protected function compareValues($actual, $operator, $expected): bool
    {
        switch ($operator) {
            case '=':
                return $actual == $expected;
            case '!=':
                return $actual != $expected;
            case 'in':
                return in_array($actual, (array) $expected);
            case 'not_in':
                return !in_array($actual, (array) $expected);
            default:
                return true;
        }
    }

    /**
     * Compare dates based on operator
     */
    protected function compareDates($actual, $operator, $expected): bool
    {
        $actualDate = Carbon::parse($actual);
        $expectedDate = Carbon::parse($expected);

        switch ($operator) {
            case '>=':
                return $actualDate->gte($expectedDate);
            case '>':
                return $actualDate->gt($expectedDate);
            case '<=':
                return $actualDate->lte($expectedDate);
            case '<':
                return $actualDate->lt($expectedDate);
            default:
                return true;
        }
    }

    /**
     * Enroll employee in benefit
     */
    public function enrollEmployee($employeeId, $data = []): bool
    {
        if (!$this->isEmployeeEligible(Employee::find($employeeId))) {
            return false;
        }

        try {
            $this->enrollments()->create([
                'employee_id' => $employeeId,
                'enrollment_date' => now(),
                'status' => $this->requires_approval ? 'pending' : 'active',
                'effective_date' => $this->effective_date,
                'expiry_date' => $this->expiry_date,
                'employer_contribution' => $this->employer_contribution,
                'employee_contribution' => $this->employee_contribution,
                'coverage_amount' => $this->max_coverage_amount,
                'deductible_amount' => $this->deductible_amount,
                'co_pay_amount' => $this->co_pay_amount,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            return true;
        } catch (\Exception $e) {
            return false;
        }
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
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:hr_benefits,code',
            'description' => 'nullable|string|max:1000',
            'benefit_type' => 'required|in:health,life,retirement,disability,other',
            'category' => 'required|string|max:100',
            'provider' => 'required|string|max:255',
            'enrollment_period_start' => 'nullable|date',
            'enrollment_period_end' => 'nullable|date|after:enrollment_period_start',
            'effective_date' => 'required|date',
            'expiry_date' => 'nullable|date|after:effective_date',
            'cost_per_employee' => 'required|numeric|min:0',
            'employer_contribution' => 'required|numeric|min:0',
            'employee_contribution' => 'required|numeric|min:0',
            'max_coverage_amount' => 'nullable|numeric|min:0',
            'deductible_amount' => 'nullable|numeric|min:0',
            'co_pay_amount' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'is_mandatory' => 'boolean',
            'requires_approval' => 'boolean',
        ];

        if ($action === 'update') {
            $rules['code'] = \Illuminate\Validation\Rule::unique('hr_benefits', 'code')->ignore(request()->route('benefit'));
        }

        return $rules;
    }

    /**
     * Get validation messages
     */
    public static function getValidationMessages(): array
    {
        return [
            'name.required' => 'Benefit name is required.',
            'code.required' => 'Benefit code is required.',
            'code.unique' => 'Benefit code already exists.',
            'benefit_type.required' => 'Benefit type is required.',
            'benefit_type.in' => 'Please select a valid benefit type.',
            'category.required' => 'Category is required.',
            'provider.required' => 'Provider is required.',
            'enrollment_period_end.after' => 'Enrollment end date must be after start date.',
            'effective_date.required' => 'Effective date is required.',
            'expiry_date.after' => 'Expiry date must be after effective date.',
            'cost_per_employee.required' => 'Cost per employee is required.',
            'cost_per_employee.numeric' => 'Cost must be a number.',
            'cost_per_employee.min' => 'Cost cannot be negative.',
            'employer_contribution.required' => 'Employer contribution is required.',
            'employee_contribution.required' => 'Employee contribution is required.',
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
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'benefit_type' => $this->benefit_type,
            'category' => $this->category,
            'provider' => $this->provider,
            'status' => $this->status_label,
            'is_enrolling' => $this->is_enrolling,
            'enrollment_period' => [
                'start' => $this->enrollment_period_start?->format('Y-m-d'),
                'end' => $this->enrollment_period_end?->format('Y-m-d'),
            ],
            'effective_period' => [
                'start' => $this->effective_date?->format('Y-m-d'),
                'end' => $this->expiry_date?->format('Y-m-d'),
            ],
            'cost_summary' => $this->cost_summary,
            'total_enrollments' => $this->total_enrollments,
            'active_enrollments' => $this->active_enrollments,
            'is_mandatory' => $this->is_mandatory,
            'requires_approval' => $this->requires_approval,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
































