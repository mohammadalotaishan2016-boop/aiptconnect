<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

/**
 * Leave Balance Entity
 * 
 * Manages employee leave balances for different leave types:
 * - Vacation leave (21 days per year as per requirements)
 * - Sick leave
 * - Personal leave
 * - Other leave types
 */
class LeaveBalance extends BaseEntity
{
    protected $table = 'hr_leave_balances';

    protected $fillable = [
        'employee_id',
        'leave_type',
        'year',
        'total_days',
        'used_days',
        'remaining_days',
        'carried_over_days',
        'reset_date',
        'notes',
        'custom_fields',
    ];

    protected $casts = [
        'year' => 'integer',
        'total_days' => 'decimal:2',
        'used_days' => 'decimal:2',
        'remaining_days' => 'decimal:2',
        'carried_over_days' => 'decimal:2',
        'reset_date' => 'date',
        'custom_fields' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'notes',
    ];

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        // Recalculate remaining_days before saving to ensure accuracy
        static::saving(function ($balance) {
            $balance->recalculateRemainingDays();
        });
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
     * Leave requests for this balance
     */
    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class, 'employee_id', 'employee_id')
            ->where('leave_type', $this->leave_type)
            ->whereYear('start_date', $this->year);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Active balances (non-deleted records)
     */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Current year balances
     */
    public function scopeCurrentYear($query)
    {
        return $query->where('year', Carbon::now()->year);
    }

    /**
     * Specific leave type
     */
    public function scopeLeaveType($query, $type)
    {
        return $query->where('leave_type', $type);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors & Mutators
    |--------------------------------------------------------------------------
    */

    /**
     * Get utilization percentage
     */
    public function getUtilizationPercentageAttribute(): float
    {
        if ($this->total_days <= 0) {
            return 0;
        }
        
        return round(($this->used_days / $this->total_days) * 100, 2);
    }

    /**
     * Get remaining days percentage
     */
    public function getRemainingPercentageAttribute(): float
    {
        if ($this->total_days <= 0) {
            return 0;
        }
        
        return round(($this->computed_remaining_days / $this->total_days) * 100, 2);
    }

    /**
     * Check if balance is low (less than 20% remaining)
     */
    public function getIsLowAttribute(): bool
    {
        return $this->remaining_percentage < 20;
    }

    /**
     * Check if balance is exhausted
     */
    public function getIsExhaustedAttribute(): bool
    {
        return $this->computed_remaining_days <= 0;
    }

    /**
     * Check if balance is active (current year and not deleted)
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->year == Carbon::now()->year && $this->deleted_at === null;
    }

    /**
     * Get computed remaining days (always calculated correctly)
     */
    public function getComputedRemainingDaysAttribute(): float
    {
        $total = (float) $this->total_days;
        $used = (float) $this->used_days;
        $carriedOver = (float) ($this->carried_over_days ?? 0);
        
        return max(0, ($total + $carriedOver) - $used);
    }

    /*
    |--------------------------------------------------------------------------
    | Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Update used days and recalculate remaining
     */
    public function updateUsedDays(float $additionalDays): bool
    {
        $this->used_days += $additionalDays;
        $this->recalculateRemainingDays();
        
        return $this->save();
    }

    /**
     * Recalculate remaining days based on total, used, and carried over
     */
    public function recalculateRemainingDays(): void
    {
        $total = (float) $this->total_days;
        $used = (float) $this->used_days;
        $carriedOver = (float) ($this->carried_over_days ?? 0);
        
        $this->remaining_days = max(0, ($total + $carriedOver) - $used);
    }

    /**
     * Reset balance for new year
     */
    public function resetForNewYear(int $newYear, float $newTotalDays = null): bool
    {
        $this->year = $newYear;
        $this->carried_over_days = max(0, $this->remaining_days);
        $this->used_days = 0;
        $this->total_days = $newTotalDays ?? $this->total_days;
        $this->remaining_days = $this->total_days + $this->carried_over_days;
        $this->reset_date = Carbon::now();
        
        return $this->save();
    }

    /**
     * Get available days for a specific date range
     */
    public function getAvailableDaysForRange(Carbon $startDate, Carbon $endDate): float
    {
        // Check if the leave request is within the current year
        if ($startDate->year !== $this->year) {
            return 0;
        }
        
        // Calculate working days in the range
        $workingDays = $this->calculateWorkingDays($startDate, $endDate);
        
        return min($this->remaining_days, $workingDays);
    }

    /**
     * Calculate working days between two dates
     */
    private function calculateWorkingDays(Carbon $startDate, Carbon $endDate): float
    {
        $days = 0;
        $currentDate = $startDate->copy();
        
        while ($currentDate->lte($endDate)) {
            // Skip weekends (Saturday = 6, Sunday = 0)
            if ($currentDate->dayOfWeek !== 0 && $currentDate->dayOfWeek !== 6) {
                $days++;
            }
            $currentDate->addDay();
        }
        
        return $days;
    }

    /**
     * Check if employee can take leave
     */
    public function canTakeLeave(float $days, Carbon $startDate = null, Carbon $endDate = null): bool
    {
        if ($this->remaining_days < $days) {
            return false;
        }
        
        if ($startDate && $endDate) {
            $availableDays = $this->getAvailableDaysForRange($startDate, $endDate);
            return $availableDays >= $days;
        }
        
        return true;
    }

    /**
     * Get leave history for this balance
     */
    public function getLeaveHistory(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->leaves()
            ->where('status', 'approved')
            ->orderBy('start_date', 'desc')
            ->get();
    }
}
