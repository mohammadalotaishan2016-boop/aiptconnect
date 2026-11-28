<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    HasMany,
    MorphMany
};
use Carbon\Carbon;
use Modules\HR\Entities\Compensation;

/**
 * Payroll Entity
 * 
 * Comprehensive payroll management including:
 * - Payroll processing and calculations
 * - Salary components and deductions
 * - Tax and insurance calculations
 * - Payment processing and status tracking
 * - Reporting and analytics
 */
class Payroll extends BaseEntity
{
    protected $table = 'hr_payrolls';

    protected $fillable = [
        'payroll_number',
        'employee_id',
        'month_year',
        'pay_date',
        'basic_salary',
        'gross_salary',
        'net_salary',
        'gross_pay',
        'net_pay',
        'currency',
        'allowances',
        'overtime_pay',
        'bonus',
        'commission',
        'deductions',
        'tax_amount',
        'insurance_deduction',
        'loan_deduction',
        'other_deductions',
        'overtime',
        'bonuses',
        'insurance_amount',
        'total_taxes',
        'total_deductions',
        'status',
        'notes',
        'payment_method',
        'bank_account',
        'working_days',
        'overtime_hours',
        'leave_days',
        'late_days',
        'processed_by',
        'processed_at',
        'custom_fields',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'pay_date' => 'date',
        'basic_salary' => 'decimal:2',
        'gross_salary' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'gross_pay' => 'decimal:2',
        'net_pay' => 'decimal:2',
        'allowances' => 'decimal:2',
        'overtime_pay' => 'decimal:2',
        'bonus' => 'decimal:2',
        'commission' => 'decimal:2',
        'deductions' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'insurance_deduction' => 'decimal:2',
        'loan_deduction' => 'decimal:2',
        'other_deductions' => 'decimal:2',
        'insurance_amount' => 'decimal:2',
        'total_taxes' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'working_days' => 'integer',
        'overtime_hours' => 'decimal:2',
        'leave_days' => 'integer',
        'late_days' => 'integer',
        'overtime' => 'array',
        'bonuses' => 'array',
        'custom_fields' => 'array',
        'processed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'notes',
        'custom_fields',
    ];

    protected $cached = [
        'payroll_number',
        'employee_id',
        'month_year',
        'status',
    ];

    /**
     * Employee relationship
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    /**
     * Processor relationship
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'processed_by', 'id');
    }

    /**
     * Compensation relationship
     */
    public function compensation(): BelongsTo
    {
        return $this->belongsTo(Compensation::class, 'compensation_id');
    }

    /**
     * Payroll documents
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Check if payroll is draft
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Check if payroll is processed
     */
    public function isProcessed(): bool
    {
        return $this->status === 'processed';
    }

    /**
     * Check if payroll is paid
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Check if payroll is cancelled
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Check if payroll can be processed
     */
    public function canBeProcessed(): bool
    {
        return $this->status === 'draft' || $this->status === 'calculated';
    }

    /**
     * Check if payroll can be paid
     */
    public function canBePaid(): bool
    {
        return $this->status === 'processed' || $this->status === 'approved';
    }

    /**
     * Get total allowances amount
     */
    public function getTotalAllowancesAttribute(): float
    {
        if (!is_array($this->allowances)) {
            return 0;
        }
        
        return array_sum(array_column($this->allowances, 'amount'));
    }

    /**
     * Get total deductions amount
     */
    public function getTotalDeductionsAttribute(): float
    {
        if (!is_array($this->deductions)) {
            return 0;
        }
        
        return array_sum(array_column($this->deductions, 'amount'));
    }

    /**
     * Get total overtime amount
     */
    public function getTotalOvertimeAttribute(): float
    {
        if (!is_array($this->overtime)) {
            return 0;
        }
        
        return array_sum(array_column($this->overtime, 'amount'));
    }

    /**
     * Get total bonuses amount
     */
    public function getTotalBonusesAttribute(): float
    {
        if (!is_array($this->bonuses)) {
            return 0;
        }
        
        return array_sum(array_column($this->bonuses, 'amount'));
    }

    /**
     * Calculate gross pay
     */
    public function calculateGrossPay(): float
    {
        return $this->basic_salary + $this->total_allowances + $this->total_overtime + $this->total_bonuses;
    }

    /**
     * Calculate net pay
     */
    public function calculateNetPay(): float
    {
        return $this->gross_pay - $this->total_taxes - $this->total_deductions;
    }

    /**
     * Get formatted payroll period
     */
    public function getFormattedPayrollPeriodAttribute(): string
    {
        if ($this->month_year) {
            return $this->month_year;
        }
        
        return 'Not specified';
    }

    /**
     * Get formatted pay date
     */
    public function getFormattedPayDateAttribute(): string
    {
        if ($this->pay_date) {
            return $this->pay_date->format('M d, Y');
        }
        
        if ($this->pay_date) {
            return $this->pay_date->format('M d, Y');
        }
        
        return 'Not specified';
    }

    /**
     * Get formatted status
     */
    public function getFormattedStatusAttribute(): string
    {
        return ucfirst($this->status);
    }

    /**
     * Scope for draft payrolls
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope for processed payrolls
     */
    public function scopeProcessed($query)
    {
        return $query->where('status', 'processed');
    }

    /**
     * Scope for paid payrolls
     */
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    /**
     * Scope for payrolls by period
     */
    public function scopeByPeriod($query, $period)
    {
        return $query->where('month_year', $period);
    }

    /**
     * Scope for payrolls by date range
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('pay_date', [$startDate, $endDate])
              ->orWhereBetween('pay_date', [$startDate, $endDate]);
        });
    }

    /**
     * Scope for payrolls by employee
     */
    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Scope for payrolls by department
     */
    public function scopeByDepartment($query, $departmentId)
    {
        return $query->whereHas('employee', function ($q) use ($departmentId) {
            $q->where('department_id', $departmentId);
        });
    }

    /**
     * Process payroll
     */
    public function process($processedBy = null): bool
    {
        if (!$this->canBeProcessed()) {
            return false;
        }

        $this->update([
            'status' => 'processed',
            'processed_by' => $processedBy,
            'processed_at' => now(),
        ]);

        return true;
    }

    /**
     * Approve payroll
     */
    public function approve(): bool
    {
        if ($this->status !== 'processed') {
            return false;
        }

        $this->update(['status' => 'approved']);
        return true;
    }

    /**
     * Mark payroll as paid
     */
    public function markAsPaid(): bool
    {
        if (!$this->canBePaid()) {
            return false;
        }

        $this->update(['status' => 'paid']);
        return true;
    }

    /**
     * Cancel payroll
     */
    public function cancel(): bool
    {
        if (in_array($this->status, ['paid', 'cancelled'])) {
            return false;
        }

        $this->update(['status' => 'cancelled']);
        return true;
    }

    /**
     * Get payroll summary for reporting
     */
    public static function getPayrollSummary($startDate = null, $endDate = null, $departmentId = null)
    {
        $query = static::with(['employee.department']);

        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }

        if ($departmentId) {
            $query->byDepartment($departmentId);
        }

        $payrolls = $query->get();

        return [
            'total_payrolls' => $payrolls->count(),
            'total_gross_pay' => $payrolls->sum('gross_pay'),
            'total_net_pay' => $payrolls->sum('net_pay'),
            'total_taxes' => $payrolls->sum('total_taxes'),
            'total_deductions' => $payrolls->sum('total_deductions'),
            'by_department' => $payrolls->groupBy('employee.department.name'),
            'by_status' => $payrolls->groupBy('status'),
        ];
    }

    /**
     * Generate payroll number
     */
    public static function generatePayrollNumber(): string
    {
        $prefix = 'PAY';
        $year = date('Y');
        $month = date('m');
        $sequence = static::whereYear('created_at', $year)
                         ->whereMonth('created_at', $month)
                         ->count() + 1;

        return sprintf('%s%s%s%04d', $prefix, $year, $month, $sequence);
    }

    /**
     * Get payroll period from date
     */
    public static function getPayrollPeriodFromDate($date): string
    {
        return Carbon::parse($date)->format('Y-m');
    }
}
