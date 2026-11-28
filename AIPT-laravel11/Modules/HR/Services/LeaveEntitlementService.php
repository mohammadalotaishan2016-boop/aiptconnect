<?php

namespace Modules\HR\Services;

use Carbon\Carbon;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\LeaveBalance;
use Modules\HR\Entities\LeaveType;
use Modules\HR\Entities\OfficialHoliday;

/**
 * Annual leave entitlement per the Leave Types & Allowance Guide.
 *
 * - Monthly accrual: 1.25 days (first year of work, unless insured for a full year before joining),
 *   1.75 days (after the first year), 2.5 days (10 years of service or age 50+). The tier is
 *   re-evaluated every month.
 * - Days are earned month by month (accrual = earned); full_year makes the whole year available up front.
 * - Casual leave (7 days a year) is part of the annual allowance, not on top of it.
 * - Unused days carry over to the next years (carry_over_years = null: they never expire). Days are
 *   consumed oldest first.
 * - Everything counts from the start of service: the first employment contract, or the hire date.
 */
class LeaveEntitlementService
{
    /** Statuses that hold days: approved ones are used, the others are reserved until decided. */
    public const APPROVED_STATUSES = ['approved', 'hr_approved'];
    public const PENDING_STATUSES = ['pending', 'manager_approved'];

    private array $config;

    /** @var array<int, ?Carbon> start of service per employee, for this request */
    private array $startDates = [];

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (array) config('hr.business_rules.leave.annual', []);
    }

    /*
    |--------------------------------------------------------------------------
    | Accrual
    |--------------------------------------------------------------------------
    */

    /**
     * Monthly accrual rate on a given date, with the tier that produced it.
     *
     * @return array{rate: float, tier: string}
     */
    public function tierOn(Employee $employee, Carbon $date): array
    {
        $date = $date->copy()->startOfDay();
        $seniorAge = (int) $this->option('senior_age', 50);
        $seniorYears = (int) $this->option('senior_service_years', 10);
        $insuredYears = (int) $this->option('insured_years_for_standard', 1);

        $serviceStart = $this->serviceStart($employee);
        $isSenior = $employee->social_insurance_status === Employee::INSURED_TEN_YEARS
            || ($employee->date_of_birth && $employee->date_of_birth->copy()->addYears($seniorAge)->lte($date))
            || ($serviceStart && $serviceStart->copy()->addYears($seniorYears)->lte($date));

        if ($isSenior) {
            return ['rate' => (float) $this->option('senior_monthly_rate', 2.5), 'tier' => 'senior'];
        }

        // 1.25 only in the first year of work; insured for a full year before joining skips it.
        $start = $this->startDate($employee);
        $standard = $employee->social_insurance_status === Employee::INSURED_FULL_YEAR
            || ($start && $start->copy()->addYears($insuredYears)->lte($date));
        if ($standard) {
            return ['rate' => (float) $this->option('standard_monthly_rate', 1.75), 'tier' => 'standard'];
        }

        return ['rate' => (float) $this->option('first_year_monthly_rate', 1.25), 'tier' => 'first_year'];
    }

    /**
     * Annual-leave days accrued for a calendar year.
     *
     * Each month contributes its rate times the share of the month the employee was employed, so a
     * joiner on the 16th of a 30-day month gets half that month. In "earned" mode the current year
     * only counts up to $asOf. The year's total is rounded to whole days (half up) when
     * round_to_whole_days is on.
     */
    public function entitlementForYear(Employee $employee, int $year, ?Carbon $asOf = null): float
    {
        $started = $this->startDate($employee);
        if (! $started) {
            return 0.0;
        }

        $asOf = ($asOf ?? Carbon::today())->copy()->startOfDay();
        $from = $started->copy()->max(Carbon::create($year, 1, 1));
        $to = Carbon::create($year, 12, 31);

        if ($employee->termination_date) {
            $to = $to->min($employee->termination_date->copy()->startOfDay());
        }
        if ($this->option('accrual', 'full_year') === 'earned') {
            $to = $to->min($asOf);
        }

        if ($from->gt($to)) {
            return 0.0;
        }

        $total = 0.0;
        for ($month = $from->copy()->startOfMonth(); $month->lte($to); $month->addMonth()) {
            $monthEnd = $month->copy()->endOfMonth()->startOfDay();
            $start = $month->copy()->max($from);
            $end = $monthEnd->copy()->min($to);
            if ($start->gt($end)) {
                continue;
            }

            $share = ((int) $start->diffInDays($end, true) + 1) / $month->daysInMonth;
            $total += $this->tierOn($employee, $start)['rate'] * $share;
        }

        return $this->option('round_to_whole_days', true) ? round($total) : round($total, 2);
    }

    /*
    |--------------------------------------------------------------------------
    | Balance
    |--------------------------------------------------------------------------
    */

    /**
     * Annual balance for a year, from the leave history.
     *
     * @param int|null $excludeLeaveId leave being edited / approved, so it does not count against itself
     */
    public function annualSummary(Employee $employee, ?int $year = null, ?int $excludeLeaveId = null, ?Carbon $asOf = null): array
    {
        $asOf = ($asOf ?? Carbon::today())->copy()->startOfDay();
        $year = $year ?? $asOf->year;

        $annualCodes = $this->annualTypeCodes();
        $usage = $this->usageByYear($employee, $annualCodes, $excludeLeaveId);
        $casualCodes = $this->casualTypeCodes();
        $casualUsage = $this->usageByYear($employee, $casualCodes, $excludeLeaveId);

        $startYear = $this->firstTrackedYear($employee);
        $adjustments = $this->adjustments($employee);
        $result = $this->runBuckets($employee, $startYear, $year, $usage, $this->openingCarryOver($employee, $startYear), $asOf, $adjustments);

        $casualType = $casualCodes ? LeaveType::findByCode($casualCodes[0]) : null;
        $casualCap = $casualType && $casualType->yearly_cap !== null ? (float) $casualType->yearly_cap : null;
        $casualTaken = round(($casualUsage[$year]['approved'] ?? 0) + ($casualUsage[$year]['pending'] ?? 0), 2);
        $tier = $this->tierOn($employee, $asOf->year === $year ? $asOf : Carbon::create($year, 12, 31));

        return [
            'year' => $year,
            'tier' => $tier['tier'],
            'monthly_rate' => $tier['rate'],
            'yearly_allowance' => round($tier['rate'] * 12, 2),
            'entitlement' => $result['entitlement'],
            'adjustment' => round($adjustments[$year] ?? 0, 2),
            'carried_over' => $result['carried_over'],
            'used' => round($usage[$year]['approved'] ?? 0, 2),
            'pending' => round($usage[$year]['pending'] ?? 0, 2),
            'available' => max(0, $result['available']),
            'expiring_at_year_end' => $result['expiring'],
            'casual_cap' => $casualCap,
            'casual_taken' => $casualTaken,
            'casual_available' => $casualCap === null ? null : max(0, min($casualCap - $casualTaken, max(0, $result['available']))),
        ];
    }

    /**
     * Days still available for a "granted" type (comp-off): HR grants days on the year's balance row.
     */
    public function grantedAvailable(Employee $employee, string $leaveType, int $year, ?int $excludeLeaveId = null): array
    {
        $balance = LeaveBalance::where('employee_id', $employee->id)
            ->where('leave_type', $leaveType)
            ->where('year', $year)
            ->first();

        $granted = $balance ? (float) $balance->total_days + (float) ($balance->carried_over_days ?? 0) : 0.0;
        $usage = $this->usageByYear($employee, [$leaveType], $excludeLeaveId)[$year] ?? ['approved' => 0, 'pending' => 0];

        return [
            'granted' => round($granted, 2),
            'used' => round($usage['approved'], 2),
            'pending' => round($usage['pending'], 2),
            'available' => max(0, round($granted - $usage['approved'] - $usage['pending'], 2)),
        ];
    }

    /**
     * Write the computed annual balance to hr_leave_balances (what the balance screens show).
     */
    public function syncAnnualBalance(Employee $employee, ?int $year = null): ?LeaveBalance
    {
        $year = $year ?? Carbon::today()->year;
        if ($year < $this->firstTrackedYear($employee)) {
            return null;
        }

        $summary = $this->annualSummary($employee, $year);

        $balance = LeaveBalance::withTrashed()->firstOrNew([
            'employee_id' => $employee->id,
            'leave_type' => LeaveType::ANNUAL,
            'year' => $year,
        ]);
        if ($balance->trashed()) {
            $balance->restore();
        }

        $balance->fill([
            'total_days' => $summary['entitlement'],
            'carried_over_days' => $summary['carried_over'],
            'used_days' => $summary['used'],
            'reset_date' => $balance->reset_date ?? Carbon::create($year, 1, 1),
        ]);
        $balance->save();

        return $balance;
    }

    /**
     * Add (or with a negative value, remove) annual-leave days HR grants on top of the accrual,
     * then refresh the stored balance.
     */
    public function addAnnualAdjustment(Employee $employee, int $year, float $days, ?string $note = null): LeaveBalance
    {
        $balance = LeaveBalance::withTrashed()->firstOrNew([
            'employee_id' => $employee->id,
            'leave_type' => LeaveType::ANNUAL,
            'year' => $year,
        ]);
        if ($balance->trashed()) {
            $balance->restore();
        }

        $custom = $balance->custom_fields ?? [];
        $custom['adjustment_days'] = round((float) ($custom['adjustment_days'] ?? 0) + $days, 2);
        $balance->custom_fields = $custom;
        if ($note) {
            $balance->notes = $balance->notes ? $balance->notes . "\n" . $note : $note;
        }
        if (! $balance->exists) {
            $balance->fill(['total_days' => 0, 'used_days' => 0, 'carried_over_days' => 0, 'reset_date' => Carbon::create($year, 1, 1)]);
        }
        $balance->save();

        return $this->syncAnnualBalance($employee, $year) ?? $balance;
    }

    /**
     * Keep the comp-off balance row's used days in line with approved requests.
     */
    public function syncGrantedBalance(Employee $employee, string $leaveType, int $year): void
    {
        $balance = LeaveBalance::where('employee_id', $employee->id)
            ->where('leave_type', $leaveType)
            ->where('year', $year)
            ->first();

        if ($balance) {
            $balance->used_days = $this->usageByYear($employee, [$leaveType])[$year]['approved'] ?? 0;
            $balance->save();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Day counting
    |--------------------------------------------------------------------------
    */

    /**
     * Pay for a sick leave request, split by calendar month from its first day
     * (config hr.business_rules.leave.sick_pay). Null for leave types it does not apply to.
     *
     * @return array<int, array{percent: int, from: Carbon, to: Carbon, days: float}>|null
     */
    public function sickPayBreakdown(string $leaveTypeCode, Carbon $start, Carbon $end): ?array
    {
        $rules = (array) config('hr.business_rules.leave.sick_pay', []);
        $percents = array_values((array) ($rules['monthly_percent'] ?? []));
        if (! $percents || ! in_array($leaveTypeCode, (array) ($rules['codes'] ?? []), true) || $end->lt($start)) {
            return null;
        }

        $parts = [];
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->startOfDay();
        for ($month = 0; ; $month++) {
            $from = $start->copy()->addMonthsNoOverflow($month);
            if ($from->gt($end)) {
                break;
            }
            $to = $start->copy()->addMonthsNoOverflow($month + 1)->subDay()->min($end);
            $percent = (int) ($percents[$month] ?? end($percents));
            $days = (float) ($from->diffInDays($to, true) + 1);

            // Months after the tiers all share the last percentage: merge them into one line.
            $last = array_key_last($parts);
            if ($last !== null && $parts[$last]['percent'] === $percent) {
                $parts[$last]['to'] = $to;
                $parts[$last]['days'] += $days;
            } else {
                $parts[] = ['percent' => $percent, 'from' => $from, 'to' => $to, 'days' => $days];
            }
        }

        return $parts;
    }

    /**
     * Days a leave consumes. Working-day types skip the weekend (Friday) and official holidays.
     */
    public function countDays(Carbon $start, Carbon $end, bool $workingDaysOnly, bool $halfDay = false, ?array $holidays = null): float
    {
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->startOfDay();
        if ($end->lt($start)) {
            return 0.0;
        }

        if (! $workingDaysOnly) {
            $days = (int) $start->diffInDays($end, true) + 1;
        } else {
            $weekend = array_map('intval', (array) config('hr.business_rules.leave.weekend_days', [Carbon::FRIDAY]));
            $holidays = $holidays ?? OfficialHoliday::datesBetween($start, $end);
            $days = 0;
            for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
                if (! in_array($day->dayOfWeek, $weekend, true) && ! isset($holidays[$day->toDateString()])) {
                    $days++;
                }
            }
        }

        return ($halfDay && $days > 0) ? $days - 0.5 : (float) $days;
    }

    /*
    |--------------------------------------------------------------------------
    | Internals
    |--------------------------------------------------------------------------
    */

    /**
     * Walk the years oldest first: each year adds a bucket (expiring after carry_over_years when set),
     * and the year's usage drains the oldest live buckets first.
     *
     * @param array<int, array{approved: float, pending: float}> $usage
     * @param array<int, float> $adjustments extra days HR added to a year (positive or negative)
     * @return array{entitlement: float, carried_over: float, available: float, expiring: float}
     */
    public function runBuckets(Employee $employee, int $startYear, int $year, array $usage, float $openingCarryOver, Carbon $asOf, array $adjustments = []): array
    {
        // null = unused days carry over and never expire.
        $carryYears = $this->option('carry_over_years', null);
        $carryYears = $carryYears === null ? null : (int) $carryYears;
        $buckets = [];
        $deficit = 0.0;
        $entitlement = 0.0;
        $carriedOver = 0.0;

        if ($openingCarryOver > 0) {
            // Opening days entered by HR are treated as coming from the year before tracking started.
            $buckets[] = ['year' => $startYear - 1, 'days' => $openingCarryOver];
        }

        for ($y = $startYear; $y <= $year; $y++) {
            $buckets = array_values(array_filter($buckets, fn ($b) => ($carryYears === null || $b['year'] + $carryYears >= $y) && $b['days'] > 0));
            $carriedOver = array_sum(array_column($buckets, 'days'));

            $entitlement = max(0, $this->entitlementForYear($employee, $y, $asOf) + ($adjustments[$y] ?? 0));
            $buckets[] = ['year' => $y, 'days' => $entitlement];

            // Over-use from earlier years (e.g. approved before this policy) is paid first.
            $toConsume = $deficit + ($usage[$y]['approved'] ?? 0) + ($usage[$y]['pending'] ?? 0);
            foreach ($buckets as &$bucket) {
                $take = min($bucket['days'], $toConsume);
                $bucket['days'] -= $take;
                $toConsume -= $take;
            }
            unset($bucket);
            $deficit = $toConsume;
        }

        $available = array_sum(array_column($buckets, 'days')) - $deficit;
        $expiring = $carryYears === null ? 0.0
            : array_sum(array_column(array_filter($buckets, fn ($b) => $b['year'] + $carryYears === $year), 'days'));

        return [
            'entitlement' => round($entitlement, 2),
            'carried_over' => round($carriedOver, 2),
            'available' => round($available, 2),
            'expiring' => round($expiring, 2),
        ];
    }

    /**
     * @return array<int, array{approved: float, pending: float}> keyed by the leave's start year
     */
    private function usageByYear(Employee $employee, array $codes, ?int $excludeLeaveId = null): array
    {
        if (! $codes || ! $employee->id) {
            return [];
        }

        $leaves = Leave::where('employee_id', $employee->id)
            ->whereIn('leave_type', $codes)
            ->whereIn('status', array_merge(self::APPROVED_STATUSES, self::PENDING_STATUSES))
            ->when($excludeLeaveId, fn ($q) => $q->where('id', '!=', $excludeLeaveId))
            ->get(['id', 'start_date', 'total_days', 'status']);

        $usage = [];
        foreach ($leaves as $leave) {
            $y = $leave->start_date->year;
            $usage[$y] ??= ['approved' => 0.0, 'pending' => 0.0];
            $key = in_array($leave->status, self::APPROVED_STATUSES, true) ? 'approved' : 'pending';
            $usage[$y][$key] += (float) $leave->total_days;
        }

        return $usage;
    }

    private function firstTrackedYear(Employee $employee): int
    {
        $startYear = $this->startDate($employee)?->year ?? Carbon::today()->year;

        // Optional floor: years before balance_start_year are not tracked.
        return max($startYear, (int) ($this->option('balance_start_year', null) ?? $startYear));
    }

    private function openingCarryOver(Employee $employee, int $startYear): float
    {
        if (! $employee->id) {
            return 0.0;
        }

        return (float) LeaveBalance::where('employee_id', $employee->id)
            ->where('leave_type', LeaveType::ANNUAL)
            ->where('year', $startYear)
            ->value('carried_over_days');
    }

    /**
     * Manual adjustments HR made to the annual balance (bulk add / edit), stored on each year's row.
     *
     * @return array<int, float>
     */
    private function adjustments(Employee $employee): array
    {
        if (! $employee->id) {
            return [];
        }

        return LeaveBalance::where('employee_id', $employee->id)
            ->where('leave_type', LeaveType::ANNUAL)
            ->get(['year', 'custom_fields'])
            ->mapWithKeys(fn ($b) => [$b->year => (float) ($b->custom_fields['adjustment_days'] ?? 0)])
            ->filter()
            ->all();
    }

    /** Start of service, for the 10-years-of-service tier. */
    private function serviceStart(Employee $employee): ?Carbon
    {
        return $this->startDate($employee);
    }

    /** First employment contract or hire date, whichever is earlier. */
    public function startDate(Employee $employee): ?Carbon
    {
        if (! $employee->exists) {
            return $employee->leaveStartDate();
        }

        if (! array_key_exists($employee->id, $this->startDates)) {
            $this->startDates[$employee->id] = $employee->leaveStartDate();
        }

        return $this->startDates[$employee->id];
    }

    private function annualTypeCodes(): array
    {
        return LeaveType::allByCode()->filter->tracksAnnualBalance()->keys()->all();
    }

    private function casualTypeCodes(): array
    {
        return LeaveType::allByCode()->where('balance_mode', 'annual_deduct')->keys()->all();
    }

    private function option(string $key, $default)
    {
        return $this->config[$key] ?? $default;
    }
}
