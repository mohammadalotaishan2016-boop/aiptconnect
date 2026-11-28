<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    HasMany,
    BelongsToMany
};
use Carbon\Carbon;

/**
 * WorkSchedule Entity
 * 
 * Manages employee work schedules including:
 * - Schedule types and patterns
 * - Working hours and break times
 * - Employee assignments
 * - Department associations
 * - Shift management
 */
class WorkSchedule extends BaseEntity
{
    protected $table = 'hr_work_schedules';

    protected $fillable = [
        'name',
        'description',
        'type',
        'start_time',
        'end_time',
        'total_hours',
        'break_times',
        'working_days',
        'is_active',
        'created_by',
        'custom_fields',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'total_hours' => 'integer',
        'break_times' => 'array',
        'working_days' => 'array',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [];

    protected $cached = ['name', 'type', 'is_active'];

    /**
     * Creator relationship
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by', 'user_id');
    }

    /**
     * Employees assigned to this schedule
     */
    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'hr_work_schedule_assignments', 'work_schedule_id', 'employee_id', 'id', 'user_id')
            ->withPivot(['assigned_date', 'end_date', 'status', 'notes'])
            ->withTimestamps();
    }

    /**
     * Shifts for this schedule
     */
    public function shifts(): HasMany
    {
        // Temporarily disabled - Shift entity not yet created
        return $this->hasMany(WorkSchedule::class, 'id')->whereRaw('1 = 0');
    }

    /**
     * Check if schedule is active
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Get formatted working hours
     */
    public function getWorkingHoursAttribute(): string
    {
        return $this->start_time->format('H:i') . ' - ' . $this->end_time->format('H:i');
    }

    /**
     * Get working days as formatted string
     */
    public function getWorkingDaysFormattedAttribute(): string
    {
        if (empty($this->working_days)) {
            return 'Not specified';
        }

        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $workingDays = array_intersect($days, $this->working_days);
        
        return ucwords(implode(', ', $workingDays));
    }

    /**
     * Scope for active schedules
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for schedules by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for schedules with specific hours
     */
    public function scopeWithHours($query, $minHours = null, $maxHours = null)
    {
        if ($minHours) {
            $query->where('total_hours', '>=', $minHours);
        }
        
        if ($maxHours) {
            $query->where('total_hours', '<=', $maxHours);
        }
        
        return $query;
    }

    /**
     * Check if schedule is flexible
     */
    public function isFlexible(): bool
    {
        return $this->type === 'flexible';
    }

    /**
     * Check if schedule is rotating
     */
    public function isRotating(): bool
    {
        return $this->type === 'rotating';
    }

    /**
     * Check if schedule is shift-based
     */
    public function isShiftBased(): bool
    {
        return $this->type === 'shift';
    }

    /**
     * Get break times as formatted string
     */
    public function getBreakTimesFormattedAttribute(): string
    {
        if (empty($this->break_times)) {
            return 'No breaks';
        }

        $formatted = [];
        foreach ($this->break_times as $break) {
            if (isset($break['start']) && isset($break['end'])) {
                $formatted[] = $break['start'] . ' - ' . $break['end'];
            }
        }

        return empty($formatted) ? 'No breaks' : implode(', ', $formatted);
    }

    /**
     * Calculate overtime hours
     */
    public function calculateOvertimeHours($actualHours): int
    {
        return max(0, $actualHours - $this->total_hours);
    }

    /**
     * Check if schedule allows overtime
     */
    public function allowsOvertime(): bool
    {
        return $this->type !== 'fixed';
    }

    /**
     * Get schedule efficiency percentage
     */
    public function getEfficiencyPercentage($actualHours): float
    {
        if ($this->total_hours == 0) {
            return 0;
        }

        return min(100, ($actualHours / $this->total_hours) * 100);
    }
}































