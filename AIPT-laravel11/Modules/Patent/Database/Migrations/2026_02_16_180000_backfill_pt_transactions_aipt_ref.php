<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Backfill aipt_ref on pt_transactions where it is null.
 * Resolves from: (1) pt_country_details_tkts when country_detail_id is set,
 *               (2) else pt_patent_tkts (patent),
 *               (3) else any pt_country_details_tkts for this patent (sub-application ref).
 * Uses column aipt_ref on pt_country_details_tkts only if it exists (schema may lag).
 */
return new class extends Migration
{
    /** Column name for AIPT ref on country details (some DBs may have reference_no or aipt_ref). */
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

    public function up(): void
    {
        $cdRefCol = $this->countryDetailRefColumn();
        $needsRef = function ($q) {
            $q->whereNull('aipt_ref')->orWhere('aipt_ref', '');
        };

        // 1) Transactions with country_detail_id: set aipt_ref from pt_country_details_tkts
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
                    DB::table('pt_transactions')->where('id', $row->id)->update(['aipt_ref' => trim($ref)]);
                }
            }
        }

        // 2) Remaining: set from pt_patent_tkts
        $remaining = DB::table('pt_transactions')
            ->where($needsRef)
            ->whereNotNull('patent_id')
            ->get(['id', 'patent_id']);

        foreach ($remaining as $row) {
            $ref = DB::table('pt_patent_tkts')
                ->where('id', $row->patent_id)
                ->value('aipt_ref');
            if ($ref !== null && trim((string) $ref) !== '') {
                DB::table('pt_transactions')->where('id', $row->id)->update(['aipt_ref' => trim($ref)]);
            }
        }

        // 3) Still empty: take aipt_ref from any country detail (sub-application) of this patent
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
                    DB::table('pt_transactions')->where('id', $row->id)->update(['aipt_ref' => trim($ref)]);
                }
            }
        }
    }

    public function down(): void
    {
        // No reversible change; we don't clear aipt_ref that was backfilled.
    }
};
