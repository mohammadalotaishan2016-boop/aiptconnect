<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Backfill pt_transactions.aipt_ref when null/empty.
 * Same logic as migration 2026_02_16_180000_backfill_pt_transactions_aipt_ref.
 * Run with: php artisan patent:backfill-aipt-ref
 */
class BackfillPatentTransactionAiptRef extends Command
{
    protected $signature = 'patent:backfill-aipt-ref {--dry-run : Only report what would be updated}';

    protected $description = 'Backfill AIPT reference on patent transactions from country details or patent';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $cdRefCol = $this->countryDetailRefColumn();
        $needsRef = fn ($q) => $q->whereNull('aipt_ref')->orWhere('aipt_ref', '');
        $updated = 0;

        if ($cdRefCol === null) {
            $this->warn('pt_country_details_tkts has no aipt_ref or reference_no column; skipping country-detail steps.');
        }

        // 1) From country_detail_id -> pt_country_details_tkts
        if ($cdRefCol !== null) {
            $rows = DB::table('pt_transactions')
                ->whereNotNull('country_detail_id')
                ->where($needsRef)
                ->get(['id', 'country_detail_id']);
            foreach ($rows as $row) {
                $ref = DB::table('pt_country_details_tkts')
                    ->where('id', $row->country_detail_id)
                    ->value($cdRefCol);
                if ($ref !== null && trim((string) $ref) !== '') {
                    if (!$dryRun) {
                        DB::table('pt_transactions')->where('id', $row->id)->update(['aipt_ref' => trim($ref)]);
                    }
                    $updated++;
                }
            }
        }

        // 2) From patent
        $remaining = DB::table('pt_transactions')
            ->where($needsRef)
            ->whereNotNull('patent_id')
            ->get(['id', 'patent_id']);
        foreach ($remaining as $row) {
            $ref = DB::table('pt_patent_tkts')
                ->where('id', $row->patent_id)
                ->value('aipt_ref');
            if ($ref !== null && trim((string) $ref) !== '') {
                if (!$dryRun) {
                    DB::table('pt_transactions')->where('id', $row->id)->update(['aipt_ref' => trim($ref)]);
                }
                $updated++;
            }
        }

        // 3) From any country detail of this patent
        if ($cdRefCol !== null) {
            $stillEmpty = DB::table('pt_transactions')
                ->where($needsRef)
                ->whereNotNull('patent_id')
                ->get(['id', 'patent_id']);
            foreach ($stillEmpty as $row) {
                $ref = DB::table('pt_country_details_tkts')
                    ->where('table_id', $row->patent_id)
                    ->where('table_type', 'pt_patent_tkts')
                    ->whereNotNull($cdRefCol)
                    ->where($cdRefCol, '!=', '')
                    ->value($cdRefCol);
                if ($ref !== null && trim((string) $ref) !== '') {
                    if (!$dryRun) {
                        DB::table('pt_transactions')->where('id', $row->id)->update(['aipt_ref' => trim($ref)]);
                    }
                    $updated++;
                }
            }
        }

        if ($dryRun) {
            $this->info("Would update {$updated} transaction(s). Run without --dry-run to apply.");
        } else {
            $this->info("Updated {$updated} transaction(s).");
        }
        return 0;
    }

    protected function countryDetailRefColumn(): ?string
    {
        if (Schema::hasColumn('pt_country_details_tkts', 'aipt_ref')) {
            return 'aipt_ref';
        }
        if (Schema::hasColumn('pt_country_details_tkts', 'reference_no')) {
            return 'reference_no';
        }
        return null;
    }
}
