<?php

namespace Modules\Patent\Entities;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Patent\Support\OfficialFeeDueDateCalculator;
use Modules\Patent\Support\OfficialFeePenaltyCalculator;

class OfficialFeeRule extends Model
{
    use HasFactory;

    protected $table = 'pt_official_fee_rules';

    protected $fillable = [
        'country_id',
        'applicant_type',
        'fee_year',
        'due_date_month',
        'due_date_rules',
        'official_fee',
        'currency',
        'status',
        'notes',
        'penalty_rules',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'official_fee' => 'decimal:2',
        'fee_year' => 'integer',
        'due_date_month' => 'integer',
        'penalty_rules' => 'array',
        'due_date_rules' => 'array',
    ];

    protected $appends = [
        'due_date_summary',
        'month_name',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    public function getMonthNameAttribute(): string
    {
        $months = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];

        // $month = $this->due_date_rules['force_month'] ?? $this->due_date_month;
        $month =$this?? $this->due_date_month;

        return $months[(int) $month] ?? 'Dynamic';
    }

    public function getDueDateConfigAttribute(): array
    {
        return OfficialFeeDueDateCalculator::normalizeConfig(
            $this->due_date_rules,
            $this->due_date_month ? (int) $this->due_date_month : null
        );
    }

    public function getDueDateSummaryAttribute(): string
    {
        return OfficialFeeDueDateCalculator::describe(
            $this->due_date_rules,
            $this->due_date_month ? (int) $this->due_date_month : null
        );
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeForCountry($query, $countryId)
    {
        return $query->where('country_id', $countryId);
    }

    public function scopeForType($query, $type)
    {
        return $query->where('applicant_type', $type);
    }

    public function scopeForYear($query, $year)
    {
        return $query->where('fee_year', $year);
    }

    public function getPenaltyConfigAttribute(): array
    {
        return OfficialFeePenaltyCalculator::normalizeConfig($this->penalty_rules);
    }

    public function hasPenaltyRules(): bool
    {
        $config = $this->penalty_config;

        return $config['enabled'] && ! empty($config['tiers']);
    }

    public function getPenaltySummaryAttribute(): string
    {
        return OfficialFeePenaltyCalculator::describeTiers($this->penalty_rules);
    }

    public function calculatePenalty(
        ?Carbon $asOfDate = null,
        ?Carbon $dueDate = null,
        ?Carbon $gracePeriodEnd = null
    ): array {
        $dueDate = $dueDate ?? $this->resolveDueDateForYear($asOfDate);

        return OfficialFeePenaltyCalculator::calculate(
            (float) $this->official_fee,
            $dueDate,
            $this->penalty_rules,
            $asOfDate,
            $gracePeriodEnd
        );
    }

    /**
     * Approximate due date when no filing context is available (calendar year + force month).
     */
    public function resolveDueDateForYear(?Carbon $reference = null): Carbon
    {
        $reference = $reference ?? Carbon::today();
        $config = $this->due_date_config;
        $month = (int) ($config['force_month'] ?? $this->due_date_month ?? $reference->month);

        return Carbon::create($reference->year, max(1, min(12, $month)), 1)->startOfDay();
    }

    /**
     * Compute annuity due date with full dynamic rules + date context.
     *
     * @param  array<string, mixed>|null  $dateContext
     */
    public function computeDueDate(int $feeYear, ?array $dateContext = null): array
    {
        $context = $dateContext ?? [];

        return OfficialFeeDueDateCalculator::calculate(
            $feeYear,
            $this->due_date_rules,
            $context,
            $this->due_date_month ? (int) $this->due_date_month : null
        );
    }

    /**
     * Backward-compatible helper used by older callers.
     *
     * Prefer instance computeDueDate() with a full date context.
     */
    public static function computeAnnuityDueDate(
        ?Carbon $filingDate,
        int $feeYear,
        int $dueDateMonth,
        ?array $dueDateRules = null,
        ?array $extraDates = null
    ): Carbon {
        $context = array_merge($extraDates ?? [], [
            'filing_date' => $filingDate?->toDateString(),
        ]);

        // If no dates at all, keep a safe fallback
        if (empty(array_filter($context))) {
            return Carbon::create(
                Carbon::today()->year + max(0, $feeYear - 1),
                max(1, min(12, $dueDateMonth)),
                1
            )->startOfDay();
        }

        $result = OfficialFeeDueDateCalculator::calculate(
            $feeYear,
            $dueDateRules,
            $context,
            $dueDateMonth
        );

        return $result['due_date'];
    }
}
