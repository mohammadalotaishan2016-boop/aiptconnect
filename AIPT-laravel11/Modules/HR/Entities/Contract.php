<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, MorphMany};
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Contract extends BaseEntity
{
    use SoftDeletes;

    protected $table = 'hr_contracts';

    protected $fillable = [
        'contract_number',
        'title',
        'description',
        'type',
        'status',
        'priority',
        'employee_id',
        'department_id',
        'position_id',
        'external_party_name',
        'external_party_type',
        'external_party_contact',
        'external_party_email',
        'external_party_phone',
        'start_date',
        'end_date',
        'probation_end_date',
        'notice_period_days',
        'is_renewable',
        'renewal_term_months',
        'max_renewals',
        'base_salary',
        'salary_currency',
        'salary_frequency',
        'bonus_amount',
        'bonus_type',
        'allowance_amount',
        'allowance_type',
        'working_hours_per_week',
        'work_location',
        'remote_work_allowed',
        'remote_work_days_per_week',
        'work_schedule',
        'job_responsibilities',
        'performance_expectations',
        'benefits_included',
        'additional_perks',
        'health_insurance',
        'dental_insurance',
        'vision_insurance',
        'life_insurance',
        'retirement_plan',
        'paid_time_off',
        'pto_days_per_year',
        'legal_requirements',
        'compliance_notes',
        'governing_law',
        'jurisdiction',
        'confidentiality_terms',
        'non_compete_terms',
        'intellectual_property_terms',
        'created_by',
        'approved_by',
        'approved_at',
        'manager_id',
        'approval_notes',
        'rejection_reason',
        'renewal_date',
        'termination_date',
        'termination_reason',
        'termination_type',
        'termination_notes',
        'severance_pay',
        'contract_file_path',
        'contract_file_name',
        'contract_file_type',
        'contract_file_size',
        'attachments',
        'change_history',
        'notes',
        'internal_notes',
        'requires_review',
        'next_review_date',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'probation_end_date' => 'date',
        'renewal_date' => 'date',
        'termination_date' => 'date',
        'approved_at' => 'datetime',
        'next_review_date' => 'date',
        'is_renewable' => 'boolean',
        'remote_work_allowed' => 'boolean',
        'health_insurance' => 'boolean',
        'dental_insurance' => 'boolean',
        'vision_insurance' => 'boolean',
        'life_insurance' => 'boolean',
        'retirement_plan' => 'boolean',
        'paid_time_off' => 'boolean',
        'requires_review' => 'boolean',
        'benefits_included' => 'array',
        'attachments' => 'array',
        'change_history' => 'array',
        'base_salary' => 'decimal:2',
        'bonus_amount' => 'decimal:2',
        'allowance_amount' => 'decimal:2',
        'severance_pay' => 'decimal:2',
    ];

    protected $encrypted = [
        'base_salary',
        'bonus_amount',
        'allowance_amount',
        'severance_pay',
        'external_party_contact',
        'external_party_email',
        'external_party_phone',
    ];

    protected $cached = [
        'status',
        'type',
        'priority',
        'start_date',
        'end_date',
    ];

    // Relationships
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'manager_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(\Modules\Accounting\Entities\AuditLog::class, 'auditable');
    }

    // Accessors
    public function getContractDurationAttribute(): string
    {
        if (!$this->end_date) {
            return 'Indefinite';
        }

        $start = Carbon::parse($this->start_date);
        $end = Carbon::parse($this->end_date);
        $duration = (int) $start->diffInDays($end, true);

        if ($duration < 30) {
            return $duration . ' days';
        } elseif ($duration < 365) {
            $months = (int) $start->diffInMonths($end, true);
            return $months . ' months';
        } else {
            $years = (int) $start->diffInYears($end, true);
            return $years . ' years';
        }
    }

    public function getDaysUntilExpiryAttribute(): ?int
    {
        if (!$this->end_date) {
            return null;
        }

        $endDate = Carbon::parse($this->end_date);
        $now = Carbon::now();

        if ($endDate->isPast()) {
            return 0;
        }

        return (int) $now->diffInDays($endDate, false);
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        if (!$this->end_date) {
            return false;
        }

        $daysUntilExpiry = $this->days_until_expiry;
        return $daysUntilExpiry !== null && $daysUntilExpiry <= 30;
    }

    public function getIsExpiredAttribute(): bool
    {
        if (!$this->end_date) {
            return false;
        }

        return Carbon::parse($this->end_date)->isPast();
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active';
    }

    public function getIsDraftAttribute(): bool
    {
        return $this->status === 'draft';
    }

    public function getIsApprovedAttribute(): bool
    {
        return !is_null($this->approved_by);
    }

    public function getTotalCompensationAttribute(): float
    {
        $total = 0;
        
        if ($this->base_salary) {
            $total += (float)$this->base_salary;
        }
        
        if ($this->bonus_amount) {
            $total += (float)$this->bonus_amount;
        }
        
        if ($this->allowance_amount) {
            $total += (float)$this->allowance_amount;
        }
        
        return $total;
    }

    public function getFormattedSalaryAttribute(): string
    {
        if (!$this->base_salary) {
            return 'Not specified';
        }

        $currency = $this->salary_currency ?? 'USD';
        $frequency = $this->salary_frequency ?? 'monthly';
        
        return $currency . ' ' . number_format($this->base_salary, 2) . ' per ' . $frequency;
    }

    public function getWorkLocationDisplayAttribute(): string
    {
        if ($this->remote_work_allowed && $this->remote_work_days_per_week) {
            return $this->work_location . ' (Hybrid - ' . $this->remote_work_days_per_week . ' days remote)';
        } elseif ($this->remote_work_allowed) {
            return $this->work_location . ' (Remote work allowed)';
        }
        
        return $this->work_location ?? 'Not specified';
    }

    // Business Logic Methods
    public function canBeRenewed(): bool
    {
        if (!$this->is_renewable) {
            return false;
        }

        if ($this->max_renewals && $this->getRenewalCount() >= $this->max_renewals) {
            return false;
        }

        if ($this->end_date && $this->end_date->isPast()) {
            return false;
        }

        return true;
    }

    public function canBeTerminated(): bool
    {
        return in_array($this->status, ['active', 'draft']);
    }

    public function requiresApproval(): bool
    {
        return $this->status === 'draft';
    }

    public function isOverdueForReview(): bool
    {
        if (!$this->next_review_date) {
            return false;
        }

        return Carbon::parse($this->next_review_date)->isPast();
    }

    public function getRenewalCount(): int
    {
        if (!$this->change_history) {
            return 0;
        }

        $history = is_array($this->change_history) ? $this->change_history : json_decode($this->change_history, true);
        
        if (!is_array($history)) {
            return 0;
        }

        return count(array_filter($history, function($change) {
            return isset($change['action']) && $change['action'] === 'renewed';
        }));
    }

    public function addChangeHistory(string $action, string $description, ?int $userId = null): void
    {
        $history = $this->change_history ?? [];
        
        if (!is_array($history)) {
            $history = [];
        }

        $history[] = [
            'action' => $action,
            'description' => $description,
            'user_id' => $userId ?? auth()->id(),
            'timestamp' => now()->toISOString(),
        ];

        // Use saveQuietly to prevent triggering events (avoiding recursive updates)
        $this->change_history = $history;
        $this->saveQuietly();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeExpiring($query, $days = 30)
    {
        return $query->where('end_date', '<=', Carbon::now()->addDays((int) $days))
                    ->where('end_date', '>', Carbon::now())
                    ->where('status', 'active');
    }

    public function scopeExpired($query)
    {
        return $query->where('end_date', '<', Carbon::now())
                    ->where('status', 'active');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    public function scopeRequiresReview($query)
    {
        return $query->where('requires_review', true);
    }

    public function scopeOverdueForReview($query)
    {
        return $query->where('next_review_date', '<', Carbon::now());
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    // Static Methods
    public static function generateContractNumber(): string
    {
        $prefix = 'CON';
        $year = date('Y');
        $month = date('m');
        
        // Find the highest contract number for this year and month using raw query
        // to bypass any global scopes from BaseEntity
        $lastContract = DB::table('hr_contracts')
                           ->where('contract_number', 'like', "{$prefix}-{$year}-{$month}-%")
                           ->orderBy('contract_number', 'desc')
                           ->first();
        
        if ($lastContract) {
            $lastNumber = (int)substr($lastContract->contract_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return sprintf('%s-%s-%s-%04d', $prefix, $year, $month, $newNumber);
    }

    public static function getExpiringContracts($days = 30): \Illuminate\Database\Eloquent\Collection
    {
        return Cache::remember("expiring_contracts_{$days}", 3600, function () use ($days) {
            return self::expiring($days)->with(['employee', 'department', 'position'])->get();
        });
    }

    public static function getContractsRequiringReview(): \Illuminate\Database\Eloquent\Collection
    {
        return Cache::remember('contracts_requiring_review', 3600, function () {
            return self::requiresReview()->with(['employee', 'department', 'position'])->get();
        });
    }

    public static function getContractStatistics(): array
    {
        return Cache::remember('contract_statistics', 3600, function () {
            $total = self::count();
            $active = self::where('status', 'active')->count();
            $expiring = self::expiring(30)->count();
            $expired = self::expired()->count();
            $draft = self::where('status', 'draft')->count();
            $terminated = self::where('status', 'terminated')->count();

            return [
                'total' => $total,
                'active' => $active,
                'expiring' => $expiring,
                'expired' => $expired,
                'draft' => $draft,
                'terminated' => $terminated,
                'active_percentage' => $total > 0 ? round(($active / $total) * 100, 2) : 0,
            ];
        });
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($contract) {
            if (empty($contract->contract_number)) {
                $contract->contract_number = self::generateContractNumber();
            }
        });

        static::updating(function ($contract) {
            if ($contract->isDirty('status')) {
                // Add change history directly without triggering another update event
                $history = $contract->change_history ?? [];
                if (!is_array($history)) {
                    $history = [];
                }
                $history[] = [
                    'action' => 'status_changed',
                    'description' => "Status changed from {$contract->getOriginal('status')} to {$contract->status}",
                    'user_id' => auth()->id(),
                    'timestamp' => now()->toISOString(),
                ];
                $contract->change_history = $history;
            }
        });
    }
}































