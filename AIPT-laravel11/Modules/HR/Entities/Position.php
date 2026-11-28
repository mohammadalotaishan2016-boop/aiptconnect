<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    HasMany,
    HasOne
};
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Traits\Auditable;

/**
 * Position Entity
 * 
 * Comprehensive position management with advanced features:
 * - Position details and requirements
 * - Department relationships
 * - Employee assignments
 * - Salary ranges and benefits
 * - Skills and requirements
 * - Recruitment integration
 * - Status management
 */
class Position extends BaseEntity
{
    use Auditable;
    protected $table = 'hr_positions';

    protected $fillable = [
        'title',
        'code',
        'department_id',
        'description',
        'requirements',
        'responsibilities',
        'level',
        'type',
        'status',
        'min_salary',
        'max_salary',
        'currency',
        'headcount',
        'filled_count',
        'open_date',
        'close_date',
        'benefits',
        'skills_required',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'min_salary' => 'integer',
        'max_salary' => 'integer',
        'headcount' => 'integer',
        'filled_count' => 'integer',
        'open_date' => 'date',
        'close_date' => 'date',
        'benefits' => 'array',
        'skills_required' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [];

    protected $cached = ['title', 'code', 'department_id', 'status'];

    /**
     * Department relationship
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Employees in this position
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'position_id');
    }

    /**
     * Active employees in this position
     */
    public function activeEmployees(): HasMany
    {
        return $this->hasMany(Employee::class, 'position_id')
            ->where('employment_status', 'active');
    }

    /**
     * Recruitments for this position
     */
    public function recruitments(): HasMany
    {
        return $this->hasMany(Recruitment::class, 'position_id');
    }

    /**
     * Active recruitments for this position
     */
    public function activeRecruitments(): HasMany
    {
        return $this->hasMany(Recruitment::class, 'position_id')
            ->where('status', 'active');
    }

    /**
     * Onboarding records for this position
     */
    public function onboardingRecords(): HasMany
    {
        return $this->hasMany(Onboarding::class, 'position_id');
    }

    /**
     * Training records for this position
     */
    public function trainingRecords(): HasMany
    {
        return $this->hasMany(Training::class, 'position_id');
    }

    /**
     * Check if position is open for applications
     */
    public function isOpen(): bool
    {
        return $this->status === 'active' && 
               $this->filled_count < $this->headcount &&
               (!$this->close_date || $this->close_date->isFuture());
    }

    /**
     * Check if position is filled
     */
    public function isFilled(): bool
    {
        return $this->filled_count >= $this->headcount;
    }

    /**
     * Get available headcount
     */
    public function getAvailableHeadcount(): int
    {
        return max(0, $this->headcount - $this->filled_count);
    }

    /**
     * Get salary range as string
     */
    public function getSalaryRangeAttribute(): string
    {
        if (!$this->min_salary && !$this->max_salary) {
            return 'Not specified';
        }

        if ($this->min_salary && $this->max_salary) {
            return $this->currency . ' ' . number_format($this->min_salary) . ' - ' . number_format($this->max_salary);
        }

        if ($this->min_salary) {
            return $this->currency . ' ' . number_format($this->min_salary) . '+';
        }

        return 'Up to ' . $this->currency . ' ' . number_format($this->max_salary);
    }

    /**
     * Scope for active positions
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for open positions
     */
    public function scopeOpen($query)
    {
        return $query->where('status', 'active')
                    ->where('filled_count', '<', DB::raw('headcount'));
    }

    /**
     * Scope for positions by department
     */
    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Scope for positions by level
     */
    public function scopeByLevel($query, $level)
    {
        return $query->where('level', $level);
    }

    /**
     * Scope for positions by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for positions with salary range
     */
    public function scopeWithSalaryRange($query, $minSalary = null, $maxSalary = null)
    {
        if ($minSalary) {
            $query->where('max_salary', '>=', $minSalary);
        }
        
        if ($maxSalary) {
            $query->where('min_salary', '<=', $maxSalary);
        }
        
        return $query;
    }

    /**
     * Increment filled count
     */
    public function incrementFilledCount(): void
    {
        $this->increment('filled_count');
        $this->refresh();
        
        // Update status if filled
        if ($this->filled_count >= $this->headcount) {
            $this->update(['status' => 'filled']);
        }
    }

    /**
     * Decrement filled count
     */
    public function decrementFilledCount(): void
    {
        $this->decrement('filled_count');
        $this->refresh();
        
        // Update status if no longer filled
        if ($this->status === 'filled' && $this->filled_count < $this->headcount) {
            $this->update(['status' => 'active']);
        }
    }

    /**
     * Get formatted level display
     */
    public function getFormattedLevelAttribute(): string
    {
        return ucfirst(str_replace('_', ' ', $this->level));
    }

    /**
     * Get formatted type display
     */
    public function getFormattedTypeAttribute(): string
    {
        return ucfirst(str_replace('_', ' ', $this->type));
    }

    /**
     * Get formatted status display
     */
    public function getFormattedStatusAttribute(): string
    {
        return ucfirst($this->status);
    }

    /**
     * Check if position requires specific skills
     */
    public function requiresSkills(): bool
    {
        return !empty($this->skills_required);
    }

    /**
     * Get required skills as array
     */
    public function getRequiredSkillsAttribute(): array
    {
        return $this->skills_required ?? [];
    }

    /**
     * Check if position has benefits
     */
    public function hasBenefits(): bool
    {
        return !empty($this->benefits);
    }

    /**
     * Get benefits as array
     */
    public function getBenefitsListAttribute(): array
    {
        return $this->benefits ?? [];
    }

    /**
     * Search positions by query
     */
    public static function search($query)
    {
        return static::where(function ($q) use ($query) {
            $q->where('title', 'like', "%{$query}%")
              ->orWhere('code', 'like', "%{$query}%")
              ->orWhere('description', 'like', "%{$query}%")
              ->orWhere('requirements', 'like', "%{$query}%")
              ->orWhereHas('department', function ($deptQuery) use ($query) {
                  $deptQuery->where('name', 'like', "%{$query}%");
              });
        });
    }

    /**
     * Get positions with department info
     */
    public static function withDepartmentInfo()
    {
        return static::with(['department:id,name,status'])
                    ->select(['id', 'title', 'code', 'department_id', 'level', 'type', 'status', 'headcount', 'filled_count']);
    }

    /**
     * Get positions for reporting
     */
    public static function forReporting()
    {
        return static::with(['department:id,name'])
                    ->select(['id', 'title', 'department_id', 'level', 'type', 'status', 'headcount', 'filled_count', 'min_salary', 'max_salary', 'currency'])
                    ->orderBy('department_id')
                    ->orderBy('level');
    }
}
