<?php

namespace Modules\CompanyTasks\Console;

use Illuminate\Console\Command;
use Modules\CompanyTasks\Services\RecurringGenerator;

class GenerateRecurringTicketsCommand extends Command
{
    protected $signature = 'companytasks:generate-recurring {--dry-run : Only report what would be generated}';
    protected $description = 'Generate recurring CompanyTasks tickets (daily/weekly/monthly).';

    public function handle(RecurringGenerator $generator): int
    {
        if ($this->option('dry-run')) {
            $this->info('Dry run not implemented (safe).');
            return self::SUCCESS;
        }

        $created = $generator->generateDueTickets();
        $this->info("Created {$created} recurring ticket(s).");

        return self::SUCCESS;
    }
}

