<?php

namespace Modules\Patent\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Patent\Services\AnnualFeeManagementService;

class UpdateOverdueAnnualFees extends Command
{
    protected $signature = 'patent:annual-fees:update-overdue';

    protected $description = 'Mark past-due annual fees overdue and move their late fees to the current penalty tier';

    public function handle(AnnualFeeManagementService $service): int
    {
        $result = $service->updateOverdueStatuses();

        $this->info(sprintf(
            'Updated %d deadline(s): %d marked overdue, %d late fee change(s), %d error(s).',
            $result['updated'],
            $result['marked_overdue'],
            $result['late_fees_changed'],
            count($result['errors'])
        ));
        foreach ($result['errors'] as $error) {
            $this->error($error);
        }

        Log::info('Annual fee overdue job', [
            'updated' => $result['updated'],
            'marked_overdue' => $result['marked_overdue'],
            'late_fees_changed' => $result['late_fees_changed'],
            'errors' => count($result['errors']),
        ]);

        return $result['errors'] ? self::FAILURE : self::SUCCESS;
    }
}
