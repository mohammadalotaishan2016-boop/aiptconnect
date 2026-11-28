<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    HasMany,
    MorphMany
};
use Carbon\Carbon;
use App\Traits\Auditable;

/**
 * Attendance Entity
 * 
 * Manages employee attendance with:
 * - Time tracking and work hours
 * - Overtime calculations
 * - Leave and absence tracking
 * - Biometric integration
 * - Attendance patterns analysis
 * - Compliance monitoring
 */
class Attendance extends BaseEntity
{
    use Auditable;
    protected $table = 'hr_attendances';

    protected $fillable = [
        'employee_id',
        'date',
        'check_in_time',
        'check_out_time',
        'break_start_time',
        'break_end_time',
        'lunch_start_time',
        'lunch_end_time',
        'total_work_hours',
        'total_break_hours',
        'total_lunch_hours',
        'overtime_hours',
        'late_minutes',
        'early_departure_minutes',
        'status',
        'attendance_type',
        'work_location',
        'is_remote',
        'biometric_device_id',
        'check_in_location',
        'check_out_location',
        'check_in_method',
        'check_out_method',
        'notes',
        'manager_approval',
        'hr_approval',
        'approval_notes',
        'is_approved',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
        'deleted_by',
        'restored_by',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
        'break_start_time' => 'datetime',
        'break_end_time' => 'datetime',
        'lunch_start_time' => 'datetime',
        'lunch_end_time' => 'datetime',
        'total_work_hours' => 'decimal:2',
        'total_break_hours' => 'decimal:2',
        'total_lunch_hours' => 'decimal:2',
        'overtime_hours' => 'decimal:2',
        'late_minutes' => 'integer',
        'early_departure_minutes' => 'integer',
        'is_remote' => 'boolean',
        'manager_approval' => 'boolean',
        'hr_approval' => 'boolean',
        'is_approved' => 'boolean',
        'approved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'notes',
        'approval_notes',
    ];

    protected $cached = [
        'work_hours',
        'overtime_hours',
        'attendance_status',
        'compliance_status',
    ];

    protected $cacheTtl = 60; // 1 hour for attendance data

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
        return $this->belongsTo(Employee::class, 'employee_id', 'user_id');
    }

    /**
     * Approver
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by', 'user_id');
    }

    /**
     * Attendance exceptions
     */
    public function exceptions(): HasMany
    {
        return $this->hasMany(AttendanceException::class, 'attendance_id');
    }

    /**
     * Attendance documents
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Attendance history
     */
    public function history(): HasMany
    {
        return $this->hasMany(AttendanceHistory::class, 'attendance_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors & Mutators
    |--------------------------------------------------------------------------
    */

    /**
     * Get work hours
     */
    public function getWorkHoursAttribute(): float
    {
        if ($this->total_work_hours) {
            return $this->total_work_hours;
        }

        if (!$this->check_in_time || !$this->check_out_time) {
            return 0;
        }

        $workMinutes = (int) $this->check_out_time->diffInMinutes($this->check_in_time, true);
        $breakMinutes = $this->getBreakMinutes();
        $lunchMinutes = $this->getLunchMinutes();

        $netWorkMinutes = $workMinutes - $breakMinutes - $lunchMinutes;
        
        return round($netWorkMinutes / 60, 2);
    }

    /**
     * Get break minutes
     */
    protected function getBreakMinutes(): int
    {
        if (!$this->break_start_time || !$this->break_end_time) {
            return 0;
        }

        return (int) $this->break_end_time->diffInMinutes($this->break_start_time, true);
    }

    /**
     * Get lunch minutes
     */
    protected function getLunchMinutes(): int
    {
        if (!$this->lunch_start_time || !$this->lunch_end_time) {
            return 0;
        }

        return (int) $this->lunch_end_time->diffInMinutes($this->lunch_start_time, true);
    }

    /**
     * Get overtime hours
     */
    public function getOvertimeHoursAttribute(): float
    {
        if ($this->attributes['overtime_hours'] ?? null) {
            return (float) $this->attributes['overtime_hours'];
        }

        $standardHours = config('hr.business_rules.attendance.work_hours_per_day', 8);
        $workHours = $this->total_working_hours ?? 0;

        if ($workHours <= $standardHours) {
            return 0.0;
        }

        return round($workHours - $standardHours, 2);
    }

    /**
     * Get attendance status
     */
    public function getAttendanceStatusAttribute(): string
    {
        if ($this->status) {
            return $this->status;
        }

        if (!$this->check_in_time) {
            return 'absent';
        }

        if (!$this->check_out_time) {
            return 'present';
        }

        $workHours = $this->work_hours;
        $standardHours = config('hr.business_rules.attendance.work_hours_per_day', 8);

        if ($workHours >= $standardHours) {
            return 'present';
        } elseif ($workHours >= $standardHours * 0.5) {
            return 'partial';
        } else {
            return 'absent';
        }
    }

    /**
     * Get compliance status
     */
    public function getComplianceStatusAttribute(): string
    {
        if ($this->late_minutes > 0 || $this->early_departure_minutes > 0) {
            return 'non_compliant';
        }

        if ($this->work_hours < config('hr.business_rules.attendance.work_hours_per_day', 8)) {
            return 'partial';
        }

        return 'compliant';
    }

    /**
     * Get attendance status badge
     */
    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            'present' => 'bg-success',
            'absent' => 'bg-danger',
            'partial' => 'bg-warning',
            'late' => 'bg-warning',
            'early_departure' => 'bg-warning',
            'on_leave' => 'bg-info',
            'holiday' => 'bg-secondary',
            'weekend' => 'bg-dark',
            'remote' => 'bg-primary',
        ];

        $status = $this->attendance_status;
        $badgeClass = $statuses[$status] ?? 'bg-secondary';
        
        return '<span class="badge ' . $badgeClass . '">' . e(ucfirst(str_replace('_', ' ', (string) $status))) . '</span>';
    }

    /**
     * Get attendance type name
     */
    public function getAttendanceTypeNameAttribute(): string
    {
        $types = [
            'regular' => 'Regular Attendance',
            'overtime' => 'Overtime',
            'holiday' => 'Holiday Work',
            'weekend' => 'Weekend Work',
            'remote' => 'Remote Work',
            'business_trip' => 'Business Trip',
            'training' => 'Training',
            'meeting' => 'Meeting',
        ];

        return $types[$this->attendance_type] ?? ucfirst($this->attendance_type);
    }

    /**
     * Check if attendance is late
     */
    public function getIsLateAttribute(): bool
    {
        return $this->late_minutes > 0;
    }

    /**
     * Check if attendance has early departure
     */
    public function getHasEarlyDepartureAttribute(): bool
    {
        return $this->early_departure_minutes > 0;
    }

    /**
     * Check if attendance is remote
     */
    public function getIsRemoteAttribute(): bool
    {
        return $this->is_remote;
    }

    /**
     * Check if attendance is approved
     */
    public function getIsApprovedAttribute(): bool
    {
        return (bool) ($this->is_approved ?? false);
    }

    /**
     * Check if attendance needs approval
     */
    public function getNeedsApprovalAttribute(): bool
    {
        return !$this->is_approved && ($this->is_late || $this->has_early_departure || $this->is_remote);
    }

    /**
     * Check if attendance is compliant
     */
    public function getIsCompliantAttribute(): bool
    {
        return $this->compliance_status === 'compliant';
    }

    /**
     * Get check-in time formatted
     */
    public function getCheckInTimeFormattedAttribute(): string
    {
        return $this->check_in_time ? $this->check_in_time->format('H:i') : 'N/A';
    }

    /**
     * Get check-out time formatted
     */
    public function getCheckOutTimeFormattedAttribute(): string
    {
        return $this->check_out_time ? $this->check_out_time->format('H:i') : 'N/A';
    }

    /**
     * Get work hours formatted
     */
    public function getWorkHoursFormattedAttribute(): string
    {
        $hours = intval($this->work_hours);
        $minutes = round(($this->work_hours - $hours) * 60);
        
        if ($minutes === 0) {
            return "{$hours}h";
        }
        
        return "{$hours}h {$minutes}m";
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope for present attendance
     */
    public function scopePresent($query)
    {
        return $query->where('status', 'present')
                    ->orWhere(function ($q) {
                        $q->whereNotNull('check_in_time')
                          ->whereNotNull('check_out_time');
                    });
    }

    /**
     * Scope for absent attendance
     */
    public function scopeAbsent($query)
    {
        return $query->where('status', 'absent')
                    ->orWhereNull('check_in_time');
    }

    /**
     * Scope for late attendance
     */
    public function scopeLate($query)
    {
        return $query->where('late_minutes', '>', 0);
    }

    /**
     * Scope for early departure attendance
     */
    public function scopeEarlyDeparture($query)
    {
        return $query->where('early_departure_minutes', '>', 0);
    }

    /**
     * Scope for remote attendance
     */
    public function scopeRemote($query)
    {
        return $query->where('is_remote', true);
    }

    /**
     * Scope for attendance by employee
     */
    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Scope for attendance by date range
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope for attendance by date
     */
    public function scopeByDate($query, $date)
    {
        return $query->whereDate('date', $date);
    }

    /**
     * Scope for current month attendance
     */
    public function scopeCurrentMonth($query)
    {
        return $query->whereMonth('date', now()->month)
                    ->whereYear('date', now()->year);
    }

    /**
     * Scope for current week attendance
     */
    public function scopeCurrentWeek($query)
    {
        return $query->whereBetween('date', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    /**
     * Scope for approved attendance
     */
    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    /**
     * Scope for pending approval attendance
     */
    public function scopePendingApproval($query)
    {
        return $query->where('is_approved', false)
                    ->where(function ($q) {
                        $q->where('late_minutes', '>', 0)
                          ->orWhere('early_departure_minutes', '>', 0)
                          ->orWhere('is_remote', true);
                    });
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Check if attendance can be approved
     */
    public function canBeApproved(): bool
    {
        return $this->needs_approval && !$this->is_approved;
    }

    /**
     * Approve attendance
     */
    public function approve($approverId, $notes = null): bool
    {
        if (!$this->canBeApproved()) {
            return false;
        }

        $this->update([
            'is_approved' => true,
            'approved_by' => $approverId,
            'approved_at' => now(),
            'approval_notes' => $notes,
        ]);

        // Log approval
        $this->logApproval($approverId, $notes);

        return true;
    }

    /**
     * Reject attendance
     */
    public function reject($rejectorId, $notes = null): bool
    {
        if ($this->is_approved) {
            return false;
        }

        $this->update([
            'is_approved' => false,
            'approved_by' => $rejectorId,
            'approved_at' => now(),
            'approval_notes' => $notes,
        ]);

        // Log rejection
        $this->logRejection($rejectorId, $notes);

        return true;
    }

    /**
     * Log approval
     */
    protected function logApproval($approverId, $notes): void
    {
        $this->history()->create([
            'action' => 'approved',
            'performed_by' => $approverId,
            'notes' => $notes,
            'timestamp' => now(),
        ]);
    }

    /**
     * Log rejection
     */
    protected function logRejection($rejectorId, $notes): void
    {
        $this->history()->create([
            'action' => 'rejected',
            'performed_by' => $rejectorId,
            'notes' => $notes,
            'timestamp' => now(),
        ]);
    }

    /**
     * Calculate attendance metrics
     */
    public function calculateMetrics(): array
    {
        $workHours = $this->work_hours;
        $overtimeHours = $this->overtime_hours;
        $lateMinutes = $this->late_minutes;
        $earlyDepartureMinutes = $this->early_departure_minutes;

        $standardHours = config('hr.business_rules.attendance.work_hours_per_day', 8);
        $complianceRate = $this->is_compliant ? 100 : 0;

        if ($lateMinutes > 0 || $earlyDepartureMinutes > 0) {
            $complianceRate = max(0, 100 - (($lateMinutes + $earlyDepartureMinutes) / 60) * 10);
        }

        return [
            'work_hours' => $workHours,
            'overtime_hours' => $overtimeHours,
            'late_minutes' => $lateMinutes,
            'early_departure_minutes' => $earlyDepartureMinutes,
            'standard_hours' => $standardHours,
            'compliance_rate' => round($complianceRate, 2),
            'is_compliant' => $this->is_compliant,
            'attendance_status' => $this->attendance_status,
        ];
    }

    /**
     * Get attendance summary
     */
    public function getAttendanceSummary(): array
    {
        return [
            'id' => $this->id,
            'employee_name' => $this->employee ? $this->employee->full_name : 'Unknown',
            'date' => $this->date->format('M d, Y'),
            'check_in_time' => $this->check_in_time_formatted,
            'check_out_time' => $this->check_out_time_formatted,
            'work_hours' => $this->work_hours_formatted,
            'overtime_hours' => $this->overtime_hours . 'h',
            'status' => $this->attendance_status,
            'status_badge' => $this->status_badge,
            'compliance_status' => $this->compliance_status,
            'is_late' => $this->is_late,
            'has_early_departure' => $this->has_early_departure,
            'is_remote' => $this->is_remote,
            'is_approved' => $this->is_approved,
            'needs_approval' => $this->needs_approval,
            'work_location' => $this->work_location,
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
            'date' => 'required|date',
            'check_in_time' => 'nullable|date',
            'check_out_time' => 'nullable|date|after:check_in_time',
            'break_start_time' => 'nullable|date',
            'break_end_time' => 'nullable|date|after:break_start_time',
            'lunch_start_time' => 'nullable|date',
            'lunch_end_time' => 'nullable|date|after:lunch_start_time',
            'total_work_hours' => 'nullable|numeric|min:0|max:24',
            'total_break_hours' => 'nullable|numeric|min:0|max:8',
            'total_lunch_hours' => 'nullable|numeric|min:0|max:2',
            'overtime_hours' => 'nullable|numeric|min:0|max:16',
            'late_minutes' => 'nullable|integer|min:0|max:1440',
            'early_departure_minutes' => 'nullable|integer|min:0|max:1440',
            'status' => 'nullable|in:present,absent,partial,late,early_departure,on_leave,holiday,weekend,remote',
            'attendance_type' => 'nullable|in:regular,overtime,holiday,weekend,remote,business_trip,training,meeting',
            'work_location' => 'nullable|string|max:255',
            'is_remote' => 'boolean',
            'biometric_device_id' => 'nullable|string|max:100',
            'check_in_location' => 'nullable|string|max:255',
            'check_out_location' => 'nullable|string|max:255',
            'check_in_method' => 'nullable|string|max:50',
            'check_out_method' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:1000',
            'manager_approval' => 'boolean',
            'hr_approval' => 'boolean',
            'approval_notes' => 'nullable|string|max:1000',
            'is_approved' => 'boolean',
            'approved_by' => 'nullable|exists:hr_employees,user_id',
            'approved_at' => 'nullable|date',
        ];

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
            'date.required' => 'Date is required.',
            'date.date' => 'Date must be a valid date.',
            'check_in_time.date' => 'Check-in time must be a valid date/time.',
            'check_out_time.date' => 'Check-out time must be a valid date/time.',
            'check_out_time.after' => 'Check-out time must be after check-in time.',
            'break_start_time.date' => 'Break start time must be a valid date/time.',
            'break_end_time.date' => 'Break end time must be a valid date/time.',
            'break_end_time.after' => 'Break end time must be after break start time.',
            'lunch_start_time.date' => 'Lunch start time must be a valid date/time.',
            'lunch_end_time.date' => 'Lunch end time must be a valid date/time.',
            'lunch_end_time.after' => 'Lunch end time must be after lunch start time.',
            'total_work_hours.numeric' => 'Total work hours must be a number.',
            'total_work_hours.min' => 'Total work hours cannot be negative.',
            'total_work_hours.max' => 'Total work hours cannot exceed 24.',
            'total_break_hours.numeric' => 'Total break hours must be a number.',
            'total_break_hours.min' => 'Total break hours cannot be negative.',
            'total_break_hours.max' => 'Total break hours cannot exceed 8.',
            'total_lunch_hours.numeric' => 'Total lunch hours must be a number.',
            'total_lunch_hours.min' => 'Total lunch hours cannot be negative.',
            'total_lunch_hours.max' => 'Total lunch hours cannot exceed 2.',
            'overtime_hours.numeric' => 'Overtime hours must be a number.',
            'overtime_hours.min' => 'Overtime hours cannot be negative.',
            'overtime_hours.max' => 'Overtime hours cannot exceed 16.',
            'late_minutes.integer' => 'Late minutes must be a whole number.',
            'late_minutes.min' => 'Late minutes cannot be negative.',
            'late_minutes.max' => 'Late minutes cannot exceed 1440.',
            'early_departure_minutes.integer' => 'Early departure minutes must be a whole number.',
            'early_departure_minutes.min' => 'Early departure minutes cannot be negative.',
            'early_departure_minutes.max' => 'Early departure minutes cannot exceed 1440.',
            'status.in' => 'Status must be one of the allowed values.',
            'attendance_type.in' => 'Attendance type must be one of the allowed values.',
            'approved_by.exists' => 'Selected approver is invalid.',
            'approved_at.date' => 'Approved at must be a valid date.',
        ];
    }

    /**
     * Get validation attributes
     */
    public static function getValidationAttributes(): array
    {
        return [
            'employee_id' => 'employee',
            'date' => 'date',
            'check_in_time' => 'check-in time',
            'check_out_time' => 'check-out time',
            'break_start_time' => 'break start time',
            'break_end_time' => 'break end time',
            'lunch_start_time' => 'lunch start time',
            'lunch_end_time' => 'lunch end time',
            'total_work_hours' => 'total work hours',
            'total_break_hours' => 'total break hours',
            'total_lunch_hours' => 'total lunch hours',
            'overtime_hours' => 'overtime hours',
            'late_minutes' => 'late minutes',
            'early_departure_minutes' => 'early departure minutes',
            'status' => 'status',
            'attendance_type' => 'attendance type',
            'work_location' => 'work location',
            'is_remote' => 'remote work',
            'biometric_device_id' => 'biometric device ID',
            'check_in_location' => 'check-in location',
            'check_out_location' => 'check-out location',
            'check_in_method' => 'check-in method',
            'check_out_method' => 'check-out method',
            'notes' => 'notes',
            'manager_approval' => 'manager approval',
            'hr_approval' => 'HR approval',
            'approval_notes' => 'approval notes',
            'is_approved' => 'approved status',
            'approved_by' => 'approver',
            'approved_at' => 'approved at',
        ];
    }
}
