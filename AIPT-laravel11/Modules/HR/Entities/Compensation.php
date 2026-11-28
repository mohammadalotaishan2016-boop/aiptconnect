<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    HasMany,
    MorphMany
};
use Modules\HR\Entities\Payroll;
use App\Traits\Auditable;

/**
 * Compensation Entity
 * 
 * Manages employee compensation including:
 * - Base salaries and allowances
 * - Bonuses and incentives
 * - Benefits and deductions
 * - Payroll processing
 * - Compensation history
 */
class Compensation extends BaseEntity
{
    use Auditable;
    protected $table = 'hr_compensations';

    protected $fillable = [
        'employee_id',
        'compensation_type',
        'base_salary',
        'currency',
        'effective_date',
        'end_date',
        'pay_frequency',
        'annual_salary',
        'hourly_rate',
        'overtime_rate',
        'bonus_percentage',
        'commission_rate',
        'allowances',
        'deductions',
        'tax_exemptions',
        'social_security',
        'health_insurance',
        'retirement_contribution',
        'other_benefits',
        'total_compensation',
        'status',
        'approved_by',
        'approved_at',
        'notes',
        'created_by',
        'updated_by',
        'deleted_by',
        'restored_by',
        'reason',
        'justification',
        'taxable',
        'benefits_impact',
        'amount',
        'frequency',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'end_date' => 'date',
        'base_salary' => 'decimal:2',
        'annual_salary' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'overtime_rate' => 'decimal:2',
        'bonus_percentage' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'allowances' => 'array',
        'deductions' => 'array',
        'tax_exemptions' => 'array',
        'social_security' => 'decimal:2',
        'health_insurance' => 'decimal:2',
        'retirement_contribution' => 'decimal:2',
        'other_benefits' => 'array',
        'total_compensation' => 'decimal:2',
        'approved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'base_salary',
        'annual_salary',
        'hourly_rate',
        'total_compensation',
        'notes',
    ];

    protected $cached = [
        'total_compensation',
        'monthly_salary',
        'weekly_salary',
        'daily_salary',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by');
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class, 'compensation_id');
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

    public function getMonthlySalaryAttribute(): float
    {
        if ($this->pay_frequency === 'monthly') {
            return $this->base_salary;
        }
        
        if ($this->pay_frequency === 'annual') {
            return round($this->annual_salary / 12, 2);
        }
        
        if ($this->pay_frequency === 'weekly') {
            return round($this->base_salary * 4.33, 2);
        }
        
        if ($this->pay_frequency === 'daily') {
            return round($this->base_salary * 22, 2);
        }
        
        return $this->base_salary;
    }

    public function getWeeklySalaryAttribute(): float
    {
        return round($this->monthly_salary / 4.33, 2);
    }

    public function getDailySalaryAttribute(): float
    {
        return round($this->monthly_salary / 22, 2);
    }

    public function getTotalAllowancesAttribute(): float
    {
        if (!is_array($this->allowances)) {
            return 0;
        }
        
        return array_sum(array_column($this->allowances, 'amount'));
    }

    public function getTotalDeductionsAttribute(): float
    {
        if (!is_array($this->deductions)) {
            return 0;
        }
        
        return array_sum(array_column($this->deductions, 'amount'));
    }

    public function getNetSalaryAttribute(): float
    {
        return $this->monthly_salary + $this->total_allowances - $this->total_deductions;
    }

    public function getCompensationTypeNameAttribute(): string
    {
        $types = [
            'salary' => 'Base Salary',
            'hourly' => 'Hourly Rate',
            'commission' => 'Commission Based',
            'bonus' => 'Bonus Based',
            'mixed' => 'Mixed Compensation',
        ];
        
        return $types[$this->compensation_type] ?? ucfirst($this->compensation_type);
    }

    public function getPayFrequencyNameAttribute(): string
    {
        $frequencies = [
            'daily' => 'Daily',
            'weekly' => 'Weekly',
            'biweekly' => 'Bi-weekly',
            'monthly' => 'Monthly',
            'quarterly' => 'Quarterly',
            'annual' => 'Annual',
        ];
        
        return $frequencies[$this->pay_frequency] ?? ucfirst($this->pay_frequency);
    }

    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            'active' => 'bg-success',
            'pending' => 'bg-warning',
            'approved' => 'bg-info',
            'rejected' => 'bg-danger',
            'expired' => 'bg-secondary',
        ];
        
        $status = $this->status;
        $badgeClass = $statuses[$status] ?? 'bg-secondary';
        
        return '<span class="badge ' . $badgeClass . '">' . e(ucfirst((string) $status)) . '</span>';
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('compensation_type', $type);
    }

    public function scopeByFrequency($query, $frequency)
    {
        return $query->where('pay_frequency', $frequency);
    }

    public function scopeEffective($query, $date = null)
    {
        $date = $date ?? now();
        return $query->where('effective_date', '<=', $date)
                    ->where(function ($q) use ($date) {
                        $q->whereNull('end_date')
                          ->orWhere('end_date', '>=', $date);
                    });
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic Methods
    |--------------------------------------------------------------------------
    */

    public function canBeApproved(): bool
    {
        return $this->status === 'pending';
    }

    public function approve($approverId, $notes = null): bool
    {
        if (!$this->canBeApproved()) {
            return false;
        }

        $this->update([
            'status' => 'approved',
            'approved_by' => $approverId,
            'approved_at' => now(),
            'notes' => $notes,
        ]);

        return true;
    }

    public function activate(): bool
    {
        if ($this->status !== 'approved') {
            return false;
        }

        // Deactivate other active compensations for this employee
        static::where('employee_id', $this->employee_id)
              ->where('status', 'active')
              ->update(['status' => 'expired']);

        $this->update(['status' => 'active']);
        return true;
    }

    public function calculateTotalCompensation(): float
    {
        $total = $this->monthly_salary;
        
        // Add allowances
        $total += $this->total_allowances;
        
        // Add bonus if applicable
        if ($this->bonus_percentage > 0) {
            $total += ($this->monthly_salary * $this->bonus_percentage / 100);
        }
        
        // Add commission if applicable
        if ($this->commission_rate > 0) {
            $total += ($this->monthly_salary * $this->commission_rate / 100);
        }
        
        return round($total, 2);
    }

    public function getCompensationSummary(): array
    {
        return [
            'id' => $this->id,
            'employee_name' => $this->employee ? $this->employee->full_name : 'Unknown',
            'compensation_type' => $this->compensation_type_name,
            'base_salary' => $this->currency . ' ' . number_format($this->base_salary, 2),
            'monthly_salary' => $this->currency . ' ' . number_format($this->monthly_salary, 2),
            'pay_frequency' => $this->pay_frequency_name,
            'effective_date' => $this->effective_date->format('M d, Y'),
            'total_allowances' => $this->currency . ' ' . number_format($this->total_allowances, 2),
            'total_deductions' => $this->currency . ' ' . number_format($this->total_deductions, 2),
            'net_salary' => $this->currency . ' ' . number_format($this->net_salary, 2),
            'status' => $this->status,
            'status_badge' => $this->status_badge,
            'is_active' => $this->status === 'active',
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
            'employee_id' => 'required|exists:hr_employees,user_id',
            'compensation_type' => 'required|in:salary,hourly,commission,bonus,mixed',
            'base_salary' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'effective_date' => 'required|date',
            'end_date' => 'nullable|date|after:effective_date',
            'pay_frequency' => 'required|in:daily,weekly,biweekly,monthly,quarterly,annual',
            'annual_salary' => 'nullable|numeric|min:0',
            'hourly_rate' => 'nullable|numeric|min:0',
            'overtime_rate' => 'nullable|numeric|min:0',
            'bonus_percentage' => 'nullable|numeric|min:0|max:100',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'allowances' => 'nullable|array',
            'deductions' => 'nullable|array',
            'tax_exemptions' => 'nullable|array',
            'social_security' => 'nullable|numeric|min:0',
            'health_insurance' => 'nullable|numeric|min:0',
            'retirement_contribution' => 'nullable|numeric|min:0',
            'other_benefits' => 'nullable|array',
            'status' => 'nullable|in:active,pending,approved,rejected,expired',
            'approved_by' => 'nullable|exists:hr_employees,user_id',
            'approved_at' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ];

        return $rules;
    }

    public static function getValidationMessages(): array
    {
        return [
            'employee_id.required' => 'Employee is required.',
            'employee_id.exists' => 'Selected employee is invalid.',
            'compensation_type.required' => 'Compensation type is required.',
            'compensation_type.in' => 'Compensation type must be one of the allowed values.',
            'base_salary.required' => 'Base salary is required.',
            'base_salary.numeric' => 'Base salary must be a number.',
            'base_salary.min' => 'Base salary cannot be negative.',
            'currency.required' => 'Currency is required.',
            'currency.max' => 'Currency code cannot exceed 3 characters.',
            'effective_date.required' => 'Effective date is required.',
            'effective_date.date' => 'Effective date must be a valid date.',
            'end_date.date' => 'End date must be a valid date.',
            'end_date.after' => 'End date must be after effective date.',
            'pay_frequency.required' => 'Pay frequency is required.',
            'pay_frequency.in' => 'Pay frequency must be one of the allowed values.',
            'bonus_percentage.max' => 'Bonus percentage cannot exceed 100%.',
            'commission_rate.max' => 'Commission rate cannot exceed 100%.',
            'approved_by.exists' => 'Selected approver is invalid.',
        ];
    }

    public static function getValidationAttributes(): array
    {
        return [
            'employee_id' => 'employee',
            'compensation_type' => 'compensation type',
            'base_salary' => 'base salary',
            'currency' => 'currency',
            'effective_date' => 'effective date',
            'end_date' => 'end date',
            'pay_frequency' => 'pay frequency',
            'annual_salary' => 'annual salary',
            'hourly_rate' => 'hourly rate',
            'overtime_rate' => 'overtime rate',
            'bonus_percentage' => 'bonus percentage',
            'commission_rate' => 'commission rate',
            'allowances' => 'allowances',
            'deductions' => 'deductions',
            'tax_exemptions' => 'tax exemptions',
            'social_security' => 'social security',
            'health_insurance' => 'health insurance',
            'retirement_contribution' => 'retirement contribution',
            'other_benefits' => 'other benefits',
            'status' => 'status',
            'approved_by' => 'approver',
            'approved_at' => 'approved at',
            'notes' => 'notes',
        ];
    }
}

