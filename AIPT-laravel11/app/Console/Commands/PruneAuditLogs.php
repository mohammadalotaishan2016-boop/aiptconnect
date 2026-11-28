<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;

/**
 * Deletes audit logs older than the retention period (config audit.retention_days).
 * This is the only way to delete audit logs; the web UI has no delete action.
 * --days may only be longer than the retention period, never shorter.
 */
class PruneAuditLogs extends Command
{
    protected $signature = 'audit:prune
        {--days= : Delete logs older than this many days (at least audit.retention_days)}
        {--dry-run : Only count the logs that would be deleted}
        {--force : Do not ask for confirmation}';

    protected $description = 'Delete audit logs older than the retention period';

    public function handle(): int
    {
        $retention = (int) config('audit.retention_days', 365);
        $days = $this->option('days') !== null ? (int) $this->option('days') : $retention;

        if ($days < $retention) {
            $this->error("Refusing to delete logs younger than the retention period ({$retention} days).");
            return self::FAILURE;
        }

        $cutoff = now()->subDays($days);
        $query = AuditLog::where('created_at', '<', $cutoff);
        $count = (clone $query)->count();

        if ($this->option('dry-run')) {
            $this->info("{$count} audit logs older than {$days} days (before {$cutoff->toDateString()}) would be deleted.");
            return self::SUCCESS;
        }

        if ($count === 0) {
            $this->info('Nothing to delete.');
            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Delete {$count} audit logs older than {$days} days?")) {
            $this->info('Cancelled.');
            return self::SUCCESS;
        }

        $deleted = $query->delete();
        $this->info("Deleted {$deleted} audit logs older than {$days} days.");

        return self::SUCCESS;
    }
}
