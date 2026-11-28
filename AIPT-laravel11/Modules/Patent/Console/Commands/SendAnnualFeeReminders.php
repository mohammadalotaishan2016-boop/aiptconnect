<?php

namespace Modules\Patent\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Modules\Patent\Services\AnnualFeeReminderService;

class SendAnnualFeeReminders extends Command
{
    protected $signature = 'patent:annual-fees:send-reminders
        {--date= : Run as of this date (Y-m-d), defaults to today}
        {--dry-run : List what would be sent without posting notifications}';

    protected $description = 'Post annual fee reminders (upcoming, due, overdue, grace and penalty changes) to the patent notifications feed';

    public function handle(AnnualFeeReminderService $reminders): int
    {
        if (! config('patent.annual_fee_reminders.enabled', true)) {
            $this->info('Annual fee reminders are disabled (patent.annual_fee_reminders.enabled).');

            return self::SUCCESS;
        }

        try {
            $date = $this->option('date') ? Carbon::createFromFormat('Y-m-d', $this->option('date'))->startOfDay() : Carbon::today();
        } catch (\Throwable) {
            $this->error('Invalid --date, expected Y-m-d.');

            return self::INVALID;
        }

        $dryRun = (bool) $this->option('dry-run');
        $result = $reminders->send($date, $dryRun);

        foreach ($result['stages'] as $stage => $count) {
            $this->line(sprintf('  %-16s %d fee(s)', $stage, $count));
        }

        $this->info(sprintf(
            '%s %s: %d notification(s) covering %d fee(s), %d error(s).',
            $dryRun ? 'Dry run' : 'Annual fee reminders',
            $date->toDateString(),
            $result['notifications'],
            $result['fees'],
            $result['errors']
        ));

        return $result['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
