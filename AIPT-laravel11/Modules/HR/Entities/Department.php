<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    HasMany,
    BelongsTo,
    BelongsToMany
};
use Modules\HR\Entities\Branch;
use App\Traits\Auditable;

/**
 * Department Entity
 * 
 * Manages organizational structure with:
 * - Hierarchical department management
 * - Employee assignments and headcount
 * - Budget and cost center tracking
 * - Performance metrics and KPIs
 * - Location and contact information
 */
class Department extends BaseEntity
{
    use Auditable;
    protected $table = 'hr_departments';

    protected $fillable = [
        'name',
        'code',
        'description',
        'location',
        'contact_person',
        'contact_email',
        'contact_phone',
        'manager_id',
        'director_id',
        'parent_department_id',
        'branch_id',
        'status',
        'established_date',
        'budget',
        'color_code',
        'settings',
        'deleted_by',
        'restored_by',
    ];

    protected $casts = [
        'established_date' => 'date',
        'budget' => 'decimal:2',
        'settings' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'budget',
        'contact_person',
    ];

    protected $cached = [
        'employee_count',
        'total_salary_cost',
        'performance_rating',
        'turnover_rate',
    ];

    protected $cacheTtl = 180; // 3 hours for department data

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Parent department
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(static::class, 'parent_department_id');
    }

    /**
     * Parent department (alias for parent)
     */
    public function parentDepartment(): BelongsTo
    {
        return $this->belongsTo(static::class, 'parent_department_id');
    }

    /**
     * Child departments
     */
    public function children(): HasMany
    {
        return $this->hasMany(static::class, 'parent_department_id');
    }

    /**
     * Department manager
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id', 'id');
    }

    /**
     * Department director
     */
    public function director(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'director_id', 'id');
    }

    /**
     * HR representative
     */
    public function hrRepresentative(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    /**
     * Branch this department belongs to
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /**
     * Department employees
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'department_id');
    }

    /**
     * Active employees
     */
    public function activeEmployees(): HasMany
    {
        return $this->hasMany(Employee::class, 'department_id');
    }

    /**
     * Department positions
     */
    public function positions(): HasMany
    {
        return $this->hasMany(Position::class, 'department_id');
    }

    /**
     * Department budget
     */
    public function budget(): HasMany
    {
        return $this->hasMany(Budget::class, 'department_id');
    }

    /**
     * Department expenses
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'department_id');
    }

    /**
     * Department assets
     */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'department_id');
    }

    /**
     * Department training programs
     */
    public function trainingPrograms(): HasMany
    {
        return $this->hasMany(Training::class, 'department_id');
    }

    /**
     * Department performance reviews
     */
    public function performanceReviews(): HasMany
    {
        return $this->hasMany(Performance::class, 'department_id');
    }

    /**
     * Department leave requests
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(Leave::class, 'department_id');
    }

    /**
     * Department attendance records
     */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(Attendance::class, 'department_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors & Mutators
    |--------------------------------------------------------------------------
    */

    /**
     * Get full department path
     */
    public function getFullPathAttribute(): string
    {
        $path = [$this->name];
        $parent = $this->parent;

        while ($parent) {
            array_unshift($path, $parent->name);
            $parent = $parent->parent;
        }

        return implode(' > ', $path);
    }

    /**
     * Get department level
     */
    public function getLevelAttribute(): int
    {
        $level = 0;
        $parent = $this->parent;

        while ($parent) {
            $level++;
            $parent = $parent->parent;
        }

        return $level;
    }

    /**
     * Get employee count
     */
    public function getEmployeeCountAttribute(): int
    {
        return $this->activeEmployees()->count();
    }

    /**
     * Get total salary cost
     */
    public function getTotalSalaryCostAttribute(): float
    {
        return $this->activeEmployees()->sum('hr_salary');
    }

    /**
     * Get average salary
     */
    public function getAverageSalaryAttribute(): float
    {
        $count = $this->employee_count;
        return $count > 0 ? $this->total_salary_cost / $count : 0;
    }

    /**
     * Get budget utilization percentage
     */
    public function getBudgetUtilizationAttribute(): float
    {
        if (!$this->budget || $this->budget <= 0) {
            return 0;
        }

        return ($this->total_salary_cost / $this->budget) * 100;
    }

    /**
     * Get performance rating
     */
    public function getPerformanceRatingAttribute(): float
    {
        $reviews = $this->performanceReviews()
            ->where('status', 'completed')
            ->get();

        if ($reviews->isEmpty()) {
            return 0;
        }

        return $reviews->avg('overall_rating');
    }

    /**
     * Get turnover rate
     */
    public function getTurnoverRateAttribute(): float
    {
        $currentMonth = now()->startOfMonth();
        $lastMonth = $currentMonth->copy()->subMonth();

        $currentCount = $this->activeEmployees()
            ->where('hire_date', '<=', $currentMonth)
            ->count();

        $lastCount = $this->activeEmployees()
            ->where('hire_date', '<=', $lastMonth)
            ->count();

        if ($lastCount === 0) {
            return 0;
        }

        $terminated = $this->employees()
            ->where('termination_date', '>=', $lastMonth)
            ->where('termination_date', '<', $currentMonth)
            ->count();

        return ($terminated / $lastCount) * 100;
    }

    /**
     * Get headcount status
     */
    public function getHeadcountStatusAttribute(): string
    {
        $current = $this->employee_count;
        $target = 10; // Default target

        if ($current < $target * 0.8) {
            return 'understaffed';
        } elseif ($current > $target * 1.2) {
            return 'overstaffed';
        } else {
            return 'optimal';
        }
    }

    /**
     * Get department status
     */
    public function getStatusAttribute(): string
    {
        return $this->attributes['status'] ?? 'active';
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope for active departments
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for departments by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('status', $type);
    }

    /**
     * Scope for departments by location
     */
    public function scopeByLocation($query, $location)
    {
        return $query->where('location', $location);
    }

    /**
     * Scope for departments with budget
     */
    public function scopeWithBudget($query)
    {
        return $query->whereNotNull('budget')
                    ->where('budget', '>', 0);
    }

    /**
     * Scope for departments by performance
     */
    public function scopeByPerformance($query, $minRating)
    {
        return $query->whereHas('performanceReviews', function ($q) use ($minRating) {
            $q->where('overall_rating', '>=', $minRating);
        });
    }

    /**
     * Scope for root departments
     */
    public function scopeRoot($query)
    {
        return $query->whereNull('parent_department_id');
    }

    /**
     * Scope for child departments
     */
    public function scopeChildren($query, $parentId)
    {
        return $query->where('parent_department_id', $parentId);
    }

    /**
     * Scope to exclude specific departments (e.g., Shanxi Yanchang Petroleum Group Repair Co., Ltd)
     */
    public function scopeExcludeExcluded($query)
    {
        return $query->where('name', '!=', 'Shanxi Yanchang Petroleum Group Repair Co., Ltd');
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Check if department can be deleted
     */
    public function canBeDeleted(): bool
    {
        return $this->employee_count === 0 && $this->children()->count() === 0;
    }

    /**
     * Check if department is under budget
     */
    public function isUnderBudget(): bool
    {
        return $this->budget_utilization <= 100;
    }

    /**
     * Check if department needs hiring
     */
    public function needsHiring(): bool
    {
        return $this->headcount_status === 'understaffed';
    }

    /**
     * Get department statistics
     */
    public function getStatistics(): array
    {
        return [
            'employee_count' => $this->employee_count,
            'total_salary_cost' => $this->total_salary_cost,
            'average_salary' => $this->average_salary,
            'budget_utilization' => $this->budget_utilization,
            'performance_rating' => $this->performance_rating,
            'turnover_rate' => $this->turnover_rate,
            'headcount_status' => $this->headcount_status,
            'status' => $this->status,
        ];
    }

    /**
     * Get department hierarchy
     */
    public function getHierarchy(): array
    {
        $hierarchy = [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'level' => $this->level,
            'employee_count' => $this->employee_count,
            'manager' => $this->manager ? [
                'id' => $this->manager->id,
                'name' => $this->manager->full_name,
            ] : null,
            'children' => $this->children->map(function ($child) {
                return $child->getHierarchy();
            })->toArray(),
        ];

        return $hierarchy;
    }

    /**
     * Get department summary
     */
    public function getDepartmentSummary(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'full_path' => $this->full_path,
            'level' => $this->level,
            'employee_count' => $this->employee_count,
            'total_salary_cost' => $this->total_salary_cost,
            'average_salary' => $this->average_salary,
            'budget_utilization' => $this->budget_utilization,
            'performance_rating' => $this->performance_rating,
            'turnover_rate' => $this->turnover_rate,
            'headcount_status' => $this->headcount_status,
            'status' => $this->status,
            'manager' => $this->manager ? $this->manager->full_name : 'Not Assigned',
            'location' => $this->location,
            'established_date' => $this->established_date?->format('M d, Y'),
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
            'name' => 'required|string|max:255|unique:hr_departments,name',
            'code' => 'required|string|max:10|unique:hr_departments,code',
            'description' => 'nullable|string|max:1000',
            'parent_department_id' => 'nullable|exists:hr_departments,id',
            'manager_id' => 'nullable|exists:hr_employees,id',
            'director_id' => 'nullable|exists:hr_employees,id',
            'location' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:20',
            'budget' => 'nullable|numeric|min:0|max:999999999',
            'status' => 'nullable|string|max:50',
            'established_date' => 'nullable|date|before_or_equal:today',
            'color_code' => 'nullable|string|max:7',
            'settings' => 'nullable|array',
        ];

        if ($action === 'update') {
            $rules['name'] = Rule::unique('hr_departments', 'name')->ignore(request()->route('department'));
            $rules['code'] = Rule::unique('hr_departments', 'code')->ignore(request()->route('department'));
        }

        return $rules;
    }

    /**
     * Get validation messages
     */
    public static function getValidationMessages(): array
    {
        return [
            'name.required' => 'Department name is required.',
            'name.unique' => 'Department name already exists.',
            'code.required' => 'Department code is required.',
            'code.unique' => 'Department code already exists.',
            'code.max' => 'Department code cannot exceed 10 characters.',
            'parent_department_id.exists' => 'Selected parent department is invalid.',
            'manager_id.exists' => 'Selected manager is invalid.',
            'director_id.exists' => 'Selected director is invalid.',
            'contact_email.email' => 'Please enter a valid email address.',
            'budget.numeric' => 'Budget amount must be a number.',
            'budget.min' => 'Budget amount cannot be negative.',
            'established_date.before_or_equal' => 'Established date cannot be in the future.',
        ];
    }

    /**
     * Get validation attributes
     */
    public static function getValidationAttributes(): array
    {
        return [
            'name' => 'department name',
            'code' => 'department code',
            'description' => 'description',
            'parent_department_id' => 'parent department',
            'manager_id' => 'manager',
            'director_id' => 'director',
            'location' => 'location',
            'contact_person' => 'contact person',
            'contact_email' => 'contact email',
            'contact_phone' => 'contact phone',
            'budget' => 'budget',
            'status' => 'status',
            'established_date' => 'established date',
            'color_code' => 'color code',
            'settings' => 'settings',
        ];
    }
}
