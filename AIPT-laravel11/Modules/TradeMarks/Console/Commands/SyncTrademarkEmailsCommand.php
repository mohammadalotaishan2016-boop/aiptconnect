<?php

namespace Modules\TradeMarks\Console\Commands;

use Illuminate\Console\Command;
use Modules\TradeMarks\Services\EmailSync\TrademarkEmailSyncService;

class SyncTrademarkEmailsCommand extends Command
{
    protected $signature = 'trademarks:sync-emails {--full : Ignore delta token and perform a full resync}';

    protected $description = 'Sync Outlook emails (CC monitor mailbox) and update trademarks by AIPTref';

    public function handle(TrademarkEmailSyncService $syncService): int
    {
        $this->info('Starting trademark email sync...');

        $result = $syncService->sync((bool) $this->option('full'));

        if (!empty($result['errors'])) {
            foreach ($result['errors'] as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        $this->info(sprintf(
            'Done. New emails: %d | Processed: %d | Trademarks updated: %d',
            $result['synced'],
            $result['processed'],
            $result['updated']
        ));

        return self::SUCCESS;
    }
}
