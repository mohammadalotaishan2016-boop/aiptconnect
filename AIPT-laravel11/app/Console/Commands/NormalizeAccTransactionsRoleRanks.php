<?php

namespace App\Console\Commands;

use App\Models\AccTransaction;
use Illuminate\Console\Command;

/**
 * Normalize acc_transactions.role_ranks:
 * - Fix double-encoded JSON (array of JSON strings -> array of objects) and re-save as single JSON.
 * - Add "rank" (1-based index) where missing; preserve "status" and other keys.
 *
 * Run: php artisan acc-transactions:normalize-role-ranks
 * Dry run: php artisan acc-transactions:normalize-role-ranks --dry-run
 */
class NormalizeAccTransactionsRoleRanks extends Command
{
    protected $signature = 'acc-transactions:normalize-role-ranks
                            {--dry-run : Show what would be updated without writing to the database}';

    protected $description = 'Normalize acc_transactions.role_ranks (fix double-encoded JSON, add rank where missing)';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN – no changes will be written.');
        }

        $query = AccTransaction::query()
            ->whereNotNull('role_ranks')
            ->where('role_ranks', '!=', '');

        $total = $query->count();
        $updated = 0;
        $skipped = 0;
        $errors = 0;

        $this->info("Found {$total} transaction(s) with non-empty role_ranks.");

        foreach ($query->get() as $transaction) {
            $raw = $transaction->getRawOriginal('role_ranks');
            $normalized = AccTransaction::normalizeRoleRanksFromDb($raw);

            if (empty($normalized)) {
                $skipped++;
                continue;
            }

            $needsUpdate = false;
            foreach ($normalized as $index => $entry) {
                if (!isset($entry['rank'])) {
                    $normalized[$index]['rank'] = $index + 1;
                    $needsUpdate = true;
                }
            }

            $correctJson = json_encode(array_values($normalized));
            $isDoubleEncoded = is_string($raw) && $raw !== $correctJson;
            if ($isDoubleEncoded) {
                $needsUpdate = true;
            }

            if (!$needsUpdate) {
                $skipped++;
                continue;
            }

            if (!$dryRun) {
                try {
                    $transaction->role_ranks = $normalized;
                    $transaction->saveQuietly();
                } catch (\Throwable $e) {
                    $this->error("ID {$transaction->id} ({$transaction->aiptref}): " . $e->getMessage());
                    $errors++;
                    continue;
                }
            }
            $updated++;
            if ($this->output->isVerbose()) {
                $this->line("  Updated id={$transaction->id} aiptref={$transaction->aiptref}");
            }
        }

        $this->newLine();
        $this->info("Done. Updated: {$updated}, Skipped: {$skipped}" . ($errors ? ", Errors: {$errors}" : '') . '.');

        if ($dryRun && $updated > 0) {
            $this->warn("Run without --dry-run to apply {$updated} update(s).");
        }

        return $errors > 0 ? 1 : 0;
    }
}
