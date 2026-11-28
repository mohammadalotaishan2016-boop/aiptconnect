<?php

namespace Modules\HR\Services;

use Carbon\Carbon;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\LeaveType;

/**
 * Checks a leave request against its type's rules (Leave Types & Allowance Guide):
 * gender, minimum service, once per service, max length, required attachment and balance.
 */
class LeavePolicyService
{
    public function __construct(private LeaveEntitlementService $entitlements)
    {
    }

    /**
     * @return array{days: float, errors: string[]}
     */
    public function check(
        Employee $employee,
        string $leaveTypeCode,
        Carbon $start,
        Carbon $end,
        bool $halfDay = false,
        bool $hasAttachment = false,
        ?int $excludeLeaveId = null
    ): array {
        $type = LeaveType::findByCode($leaveTypeCode);
        if (! $type) {
            return ['days' => 0.0, 'errors' => ['Unknown leave type.']];
        }

        $errors = [];
        $days = $this->entitlements->countDays($start, $end, $type->countsWorkingDays(), $halfDay);

        if ($days <= 0) {
            $errors[] = 'The selected dates contain no working days (Fridays and official holidays are not counted).';
        }

        if ($halfDay && ! $start->isSameDay($end)) {
            $errors[] = 'A half day can only be requested for a single day.';
        }

        if ($type->gender && $employee->gender !== $type->gender) {
            $errors[] = "{$type->name_en} is only available to " . ($type->gender === 'female' ? 'female' : 'male') . ' employees.';
        }

        if ($type->min_service_years) {
            $eligibleFrom = $this->entitlements->startDate($employee)?->copy()->addYears($type->min_service_years);
            if (! $eligibleFrom || $eligibleFrom->gt($start)) {
                $errors[] = "{$type->name_en} requires {$type->min_service_years} years of service"
                    . ($eligibleFrom ? ' (eligible from ' . $eligibleFrom->format('M d, Y') . ').' : '.');
            }
        }

        if ($type->once_per_service && $this->hasTakenBefore($employee, $type->code, $excludeLeaveId)) {
            $errors[] = "{$type->name_en} can only be taken once during the whole service.";
        }

        if ($type->max_per_request) {
            if ($type->max_per_request_unit === 'months') {
                $lastAllowed = $start->copy()->addMonthsNoOverflow($type->max_per_request)->subDay();
                if ($end->gt($lastAllowed)) {
                    $errors[] = "{$type->name_en} is limited to {$type->max_per_request} month(s): the last allowed day is " . $lastAllowed->format('M d, Y') . '.';
                }
            } elseif ($days > $type->max_per_request) {
                $errors[] = "{$type->name_en} is limited to {$type->max_per_request} day(s) per request; this request is {$days} day(s).";
            }
        }

        if ($type->requires_attachment && ! $hasAttachment) {
            $errors[] = "{$type->name_en} requires a supporting document (medical report / exam schedule).";
        }

        if ($this->overlapsExisting($employee, $start, $end, $excludeLeaveId)) {
            $errors[] = 'You already have a leave request covering some of these dates.';
        }

        if ($days > 0) {
            $errors = array_merge($errors, $this->balanceErrors($employee, $type, $start->year, $days, $excludeLeaveId));
        }

        return ['days' => $days, 'errors' => $errors];
    }

    private function balanceErrors(Employee $employee, LeaveType $type, int $year, float $days, ?int $excludeLeaveId): array
    {
        if ($type->tracksAnnualBalance()) {
            $summary = $this->entitlements->annualSummary($employee, $year, $excludeLeaveId);
            $errors = [];

            if ($days > $summary['available']) {
                $errors[] = "Insufficient annual leave balance: {$summary['available']} day(s) available, {$days} requested.";
            }
            if ($type->balance_mode === 'annual_deduct' && $summary['casual_cap'] !== null
                && $summary['casual_taken'] + $days > $summary['casual_cap']) {
                $left = max(0, $summary['casual_cap'] - $summary['casual_taken']);
                $errors[] = "{$type->name_en} is limited to {$summary['casual_cap']} days a year: {$left} day(s) left.";
            }

            return $errors;
        }

        if ($type->balance_mode === 'granted') {
            $balance = $this->entitlements->grantedAvailable($employee, $type->code, $year, $excludeLeaveId);
            if ($days > $balance['available']) {
                return ["Insufficient {$type->name_en} balance: {$balance['available']} day(s) available, {$days} requested."];
            }
        }

        if ($type->yearly_cap !== null && $type->balance_mode === 'none') {
            $taken = Leave::where('employee_id', $employee->id)
                ->where('leave_type', $type->code)
                ->whereIn('status', array_merge(LeaveEntitlementService::APPROVED_STATUSES, LeaveEntitlementService::PENDING_STATUSES))
                ->whereYear('start_date', $year)
                ->when($excludeLeaveId, fn ($q) => $q->where('id', '!=', $excludeLeaveId))
                ->sum('total_days');
            if ($taken + $days > (float) $type->yearly_cap) {
                return ["{$type->name_en} is limited to {$type->yearly_cap} days a year."];
            }
        }

        return [];
    }

    private function hasTakenBefore(Employee $employee, string $code, ?int $excludeLeaveId): bool
    {
        return Leave::where('employee_id', $employee->id)
            ->where('leave_type', $code)
            ->whereNotIn('status', ['rejected', 'cancelled'])
            ->when($excludeLeaveId, fn ($q) => $q->where('id', '!=', $excludeLeaveId))
            ->exists();
    }

    private function overlapsExisting(Employee $employee, Carbon $start, Carbon $end, ?int $excludeLeaveId): bool
    {
        return Leave::where('employee_id', $employee->id)
            ->whereNotIn('status', ['rejected', 'cancelled'])
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->when($excludeLeaveId, fn ($q) => $q->where('id', '!=', $excludeLeaveId))
            ->exists();
    }
}
