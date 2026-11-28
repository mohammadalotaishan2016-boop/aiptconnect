<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;
use App\Traits\Auditable;

class SalaryConfirmation extends BaseEntity
{
    use SoftDeletes, HasFactory, Auditable;

    /**
     * The table associated with the model.
     */
    protected $table = 'hr_salary_confirmations';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'employee_id',
        'month_year',
        'salary_amount',
        'currency',
        'status',
        'confirmed_at',
        'disputed_at',
        'dispute_reason',
        'notes',
        'bank_transaction_id',
        'payment_date',
        'payment_method',
        'salary_breakdown',
        'deductions',
        'bonuses',
        'is_processed',
        'processed_at',
        'processed_by',
        'custom_fields',
        'payroll_period_start',
        'payroll_period_end',
        'gross_pay',
        'net_pay',
        'overtime_pay',
        'payment_reference',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'salary_amount' => 'decimal:2',
        'payment_date' => 'date',
        'payroll_period_start' => 'date',
        'payroll_period_end' => 'date',
        'salary_breakdown' => 'array',
        'deductions' => 'array',
        'bonuses' => 'array',
        'is_processed' => 'boolean',
        'custom_fields' => 'array',
        'confirmed_at' => 'datetime',
        'disputed_at' => 'datetime',
        'processed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * The attributes that should be encrypted.
     */
    protected $encrypted = [
        'salary_amount',
        'gross_pay',
        'net_pay',
        'deductions',
        'bonuses',
        'overtime_pay',
        'payment_reference',
    ];

    /**
     * The attributes that should be cached.
     */
    protected $cached = [
        'status_label',
        'is_pending',
        'is_confirmed',
        'is_disputed',
        'period_label',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Employee who needs to confirm salary
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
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

    /**
     * Employee who processed the salary confirmation
     */
    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'processed_by');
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
        return match($this->status) {
            'pending' => 'Pending Confirmation',
            'confirmed' => 'Confirmed',
            'disputed' => 'Disputed',
            'resolved' => 'Resolved',
            default => 'Unknown'
        };
    }

    /**
     * Get the payroll period label
     */
    public function getPeriodLabelAttribute(): string
    {
        if (!$this->payroll_period_start || !$this->payroll_period_end) {
            return 'Period not specified';
        }
        
        return $this->payroll_period_start->format('M d') . ' - ' . $this->payroll_period_end->format('M d, Y');
    }

    /**
     * Check if salary confirmation is pending
     */
    public function getIsPendingAttribute(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if salary confirmation is confirmed
     */
    public function getIsConfirmedAttribute(): bool
    {
        return $this->status === 'confirmed';
    }

    /**
     * Check if salary confirmation is disputed
     */
    public function getIsDisputedAttribute(): bool
    {
        return $this->status === 'disputed';
    }

    /**
     * Check if salary confirmation is overdue
     */
    public function getIsOverdueAttribute(): bool
    {
        if ($this->status !== 'pending' || !$this->payroll_period_end) {
            return false;
        }
        
        // Consider overdue if not confirmed within 7 days of payroll period end
        return (int) now()->diffInDays($this->payroll_period_end, true) > 7;
    }

    /**
     * Get days since payroll period ended
     */
    public function getDaysSincePeriodEndAttribute(): int
    {
        if (!$this->payroll_period_end) {
            return 0;
        }
        
        return (int) $this->payroll_period_end->diffInDays(now(), true);
    }

    /**
     * Get total compensation (gross pay + bonuses + overtime)
     */
    public function getTotalCompensationAttribute(): float
    {
        return ($this->gross_pay ?? 0) + ($this->bonuses ?? 0) + ($this->overtime_pay ?? 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope to get pending confirmations
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to get confirmed confirmations
     */
    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    /**
     * Scope to get disputed confirmations
     */
    public function scopeDisputed($query)
    {
        return $query->where('status', 'disputed');
    }

    /**
     * Scope to get overdue confirmations
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'pending')
                    ->where('payroll_period_end', '<', now()->subDays(7));
    }

    /**
     * Scope to get confirmations by employee
     */
    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Scope to get confirmations by payroll period
     */
    public function scopeByPeriod($query, $startDate, $endDate)
    {
        return $query->where('payroll_period_start', '>=', $startDate)
                    ->where('payroll_period_end', '<=', $endDate);
    }

    /**
     * Scope to get recent confirmations
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays((int) $days));
    }

    /**
     * Scope to get current month confirmations
     */
    public function scopeCurrentMonth($query)
    {
        return $query->whereMonth('payroll_period_start', now()->month)
                    ->whereYear('payroll_period_start', now()->year);
    }

    /**
     * Scope to get confirmations by payment method
     */
    public function scopeByPaymentMethod($query, $method)
    {
        return $query->where('payment_method', $method);
    }

    /*
    |--------------------------------------------------------------------------
    | Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Confirm the salary
     */
    public function confirm($employeeNotes = null): bool
    {
        $this->status = 'confirmed';
        $this->confirmed_at = now();
        $this->employee_notes = $employeeNotes;
        
        return $this->save();
    }

    /**
     * Dispute the salary
     */
    public function dispute($employeeNotes): bool
    {
        $this->status = 'disputed';
        $this->employee_notes = $employeeNotes;
        
        return $this->save();
    }

    /**
     * Resolve the dispute
     */
    public function resolve($hrNotes = null): bool
    {
        $this->status = 'resolved';
        $this->hr_notes = $hrNotes;
        
        return $this->save();
    }

    /**
     * Check if employee can confirm salary
     */
    public function canConfirm(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if employee can dispute salary
     */
    public function canDispute(): bool
    {
        return in_array($this->status, ['pending', 'confirmed']);
    }

    /**
     * Generate salary confirmation for employee
     */
    public static function generateForEmployee($employeeId, $periodStart, $periodEnd, $salaryData): self
    {
        return static::create([
            'employee_id' => $employeeId,
            'payroll_period_start' => $periodStart,
            'payroll_period_end' => $periodEnd,
            'salary_amount' => $salaryData['salary_amount'] ?? 0,
            'currency' => $salaryData['currency'] ?? 'USD',
            'gross_pay' => $salaryData['gross_pay'] ?? 0,
            'net_pay' => $salaryData['net_pay'] ?? 0,
            'deductions' => $salaryData['deductions'] ?? 0,
            'bonuses' => $salaryData['bonuses'] ?? 0,
            'overtime_pay' => $salaryData['overtime_pay'] ?? 0,
            'payment_method' => $salaryData['payment_method'] ?? 'bank_transfer',
            'payment_reference' => $salaryData['payment_reference'] ?? null,
            'status' => 'pending',
            'created_by' => auth()->id(),
        ]);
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
            'employee_id' => 'required|exists:hr_employees,id',
            'payroll_period_start' => 'required|date',
            'payroll_period_end' => 'required|date|after:payroll_period_start',
            'salary_amount' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'gross_pay' => 'nullable|numeric|min:0',
            'net_pay' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'bonuses' => 'nullable|numeric|min:0',
            'overtime_pay' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:bank_transfer,check,cash,paypal,other',
            'payment_reference' => 'nullable|string|max:255',
            'employee_notes' => 'nullable|string|max:1000',
            'hr_notes' => 'nullable|string|max:1000',
        ];

        if ($action === 'update') {
            $rules['status'] = 'nullable|in:pending,confirmed,disputed,resolved';
        }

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
            'payroll_period_start.required' => 'Payroll period start date is required.',
            'payroll_period_end.required' => 'Payroll period end date is required.',
            'payroll_period_end.after' => 'Payroll period end must be after start date.',
            'salary_amount.required' => 'Salary amount is required.',
            'salary_amount.numeric' => 'Salary amount must be a number.',
            'salary_amount.min' => 'Salary amount cannot be negative.',
            'currency.required' => 'Currency is required.',
            'payment_method.required' => 'Payment method is required.',
            'payment_method.in' => 'Please select a valid payment method.',
        ];
    }

    /**
     * Get field labels
     */
    public static function getFieldLabels(): array
    {
        return [
            'employee_id' => 'employee',
            'payroll_period_start' => 'payroll period start',
            'payroll_period_end' => 'payroll period end',
            'salary_amount' => 'salary amount',
            'currency' => 'currency',
            'gross_pay' => 'gross pay',
            'net_pay' => 'net pay',
            'deductions' => 'deductions',
            'bonuses' => 'bonuses',
            'overtime_pay' => 'overtime pay',
            'payment_method' => 'payment method',
            'payment_reference' => 'payment reference',
            'employee_notes' => 'employee notes',
            'hr_notes' => 'HR notes',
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
            'employee' => $this->employee ? $this->employee->full_name : 'Unknown',
            'period_label' => $this->period_label,
            'payroll_period_start' => $this->payroll_period_start ? $this->payroll_period_start->format('Y-m-d') : null,
            'payroll_period_end' => $this->payroll_period_end ? $this->payroll_period_end->format('Y-m-d') : null,
            'salary_amount' => $this->salary_amount,
            'currency' => $this->currency,
            'gross_pay' => $this->gross_pay,
            'net_pay' => $this->net_pay,
            'total_compensation' => $this->total_compensation,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'is_overdue' => $this->is_overdue,
            'days_since_period_end' => $this->days_since_period_end,
            'payment_method' => $this->payment_method,
            'confirmed_at' => $this->confirmed_at?->format('Y-m-d H:i:s'),
            'created_at' => $this->created_at ? $this->created_at->format('Y-m-d H:i:s') : null,
        ];
    }
}
