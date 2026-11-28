<?php

namespace Modules\TaskOps\Console\Commands;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\TaskOps\Notifications\WeeklyResponsibilityEvaluationReminderNotification;

class SendWeeklyResponsibilityEvaluationReminders extends Command
{
    protected $signature = 'taskops:remind-weekly-evals {--weekStart=}';

    protected $description = 'Send weekly responsibility evaluation reminders to managers.';

    public function handle(): int
    {
        $weekStart = $this->option('weekStart')
            ? Carbon::parse((string) $this->option('weekStart'))->startOfWeek(Carbon::MONDAY)->toDateString()
            : Carbon::now()->startOfWeek(Carbon::MONDAY)->toDateString();

        $managerIds = User::query()
            ->whereIn('id', function ($q) {
                $q->select('manger_id')->from('users')->whereNotNull('manger_id')->groupBy('manger_id');
            })
            ->pluck('id');

        $sent = 0;

        foreach ($managerIds as $mid) {
            $missing = $this->missingCountForManager((int) $mid, $weekStart);
            if ($missing <= 0) {
                continue;
            }

            $mgr = User::find($mid);
            if (! $mgr) {
                continue;
            }

            $mgr->notify(new WeeklyResponsibilityEvaluationReminderNotification($missing, $weekStart));
            $sent++;
        }

        $this->info("Sent {$sent} reminder(s) for week {$weekStart}.");
        return self::SUCCESS;
    }

    private function missingCountForManager(int $managerId, string $weekStart): int
    {
        // A team member needs evaluation if they have at least 1 active responsibility
        // and at least 1 active responsibility lacks an evaluation for this week.
        $teamIds = DB::table('users')->where('manger_id', $managerId)->pluck('id');
        if ($teamIds->isEmpty()) {
            return 0;
        }

        $missingUsers = 0;
        foreach ($teamIds as $uid) {
            $activeRespIds = DB::table('task_ops_employee_responsibilities')
                ->whereNull('deleted_at')
                ->where('is_active', 1)
                ->where('employee_user_id', $uid)
                ->pluck('id');

            if ($activeRespIds->isEmpty()) {
                continue;
            }

            $evaluatedCount = (int) DB::table('task_ops_employee_responsibility_weekly_evaluations')
                ->where('employee_user_id', $uid)
                ->where('week_start_date', $weekStart)
                ->whereIn('responsibility_id', $activeRespIds)
                ->count();

            if ($evaluatedCount < $activeRespIds->count()) {
                $missingUsers++;
            }
        }

        return $missingUsers;
    }
}

