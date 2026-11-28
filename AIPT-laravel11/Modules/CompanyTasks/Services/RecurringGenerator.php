<?php

namespace Modules\CompanyTasks\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\CompanyTasks\Entities\RecurringInstance;
use Modules\CompanyTasks\Entities\RecurringRule;
use Modules\CompanyTasks\Entities\Ticket;

class RecurringGenerator
{
    public function generateDueTickets(?CarbonImmutable $nowUtc = null): int
    {
        $nowUtc = $nowUtc ?: CarbonImmutable::now('UTC');
        $count = 0;

        $rules = RecurringRule::query()
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get();

        foreach ($rules as $rule) {
            $count += $this->generateForRule($rule, $nowUtc) ? 1 : 0;
        }

        return $count;
    }

    public function generateForRule(RecurringRule $rule, CarbonImmutable $nowUtc): bool
    {
        $tz = $rule->timezone ?: 'UTC';
        $nowLocal = $nowUtc->setTimezone($tz);
        $todayLocal = $nowLocal->startOfDay();

        if ($rule->start_at && $nowLocal->lt(CarbonImmutable::parse($rule->start_at)->setTimezone($tz))) {
            return false;
        }
        if ($rule->end_at && $nowLocal->gt(CarbonImmutable::parse($rule->end_at)->endOfDay()->setTimezone($tz))) {
            return false;
        }

        $shouldRun = match ($rule->schedule_type) {
            'daily' => $this->shouldRunDaily($rule, $todayLocal),
            'weekly' => $this->shouldRunWeekly($rule, $todayLocal),
            'monthly' => $this->shouldRunMonthly($rule, $todayLocal),
            default => false,
        };

        if (!$shouldRun) {
            return false;
        }

        $runAtUtc = $todayLocal->setTimezone('UTC');

        return (bool) DB::transaction(function () use ($rule, $runAtUtc, $todayLocal, $tz) {
            $exists = RecurringInstance::query()
                ->where('recurring_rule_id', $rule->id)
                ->where('run_at', $runAtUtc)
                ->exists();
            if ($exists) {
                return false;
            }

            $ticket = Ticket::create([
                'parent_id' => null,
                'template_id' => $rule->template_id,
                'department_id' => $rule->department_id,
                'team_id' => $rule->team_id,
                'created_by' => auth()->id() ?: 1,
                'current_assignee_id' => $rule->default_assignee_id,
                'title' => $rule->title . ' — ' . $todayLocal->format('Y-m-d') . ' (' . $tz . ')',
                'description' => $rule->description,
                'priority' => 'medium',
                'status' => 'open',
                'due_at' => null,
                'board_id' => null,
                'column_id' => null,
                'is_recurring' => true,
                'recurring_rule_id' => $rule->id,
            ]);

            RecurringInstance::create([
                'recurring_rule_id' => $rule->id,
                'ticket_id' => $ticket->id,
                'run_at' => $runAtUtc,
            ]);

            $rule->update(['last_generated_at' => now()]);

            return true;
        });
    }

    private function shouldRunDaily(RecurringRule $rule, CarbonImmutable $todayLocal): bool
    {
        $n = (int) ($rule->every_n_days ?: 1);
        if ($n <= 1) {
            return true;
        }

        $anchor = $rule->start_at
            ? CarbonImmutable::parse($rule->start_at)->setTimezone($todayLocal->getTimezone())->startOfDay()
            : $todayLocal->subDays((int) $n);

        $diff = (int) $anchor->diffInDays($todayLocal, true);

        return $diff % $n === 0;
    }

    private function shouldRunWeekly(RecurringRule $rule, CarbonImmutable $todayLocal): bool
    {
        $days = $rule->days_of_week ?: [];
        if (!is_array($days) || empty($days)) {
            return true;
        }

        return in_array($todayLocal->dayOfWeek, array_map('intval', $days), true);
    }

    private function shouldRunMonthly(RecurringRule $rule, CarbonImmutable $todayLocal): bool
    {
        $dom = (int) ($rule->day_of_month ?: 1);
        $dom = max(1, min(31, $dom));

        return (int) $todayLocal->day === $dom;
    }
}

