<?php

namespace Modules\Patent\Console\Commands;

use Illuminate\Console\Command;
use Modules\Patent\Services\PatentNotificationService;

class SendPatentDeadlineReminders extends Command
{
    protected $signature = 'patent:send-deadline-reminders {--days=2 : Days before deadline to notify}';

    protected $description = 'Send patent deadline reminder notifications N days before the deadline date';

    public function handle(PatentNotificationService $notificationService): int
    {
        $daysBefore = max(0, (int) $this->option('days'));
        $deadlines = $notificationService->collectUpcomingDeadlines($daysBefore);
        $sent = 0;

        foreach ($deadlines as $deadline) {
            $notificationService->notifyDeadlineReminder($deadline);
            $sent++;
        }

        $this->info("Patent deadline reminders processed: {$sent}");

        return self::SUCCESS;
    }
}
