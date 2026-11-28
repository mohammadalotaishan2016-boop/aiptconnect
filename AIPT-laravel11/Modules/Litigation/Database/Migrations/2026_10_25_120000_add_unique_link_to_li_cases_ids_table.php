<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * li_cases_ids had no unique constraint, so sync() and parallel requests could link the same
 * ticket to a case more than once. Existing duplicates are removed first (the oldest row of each
 * case_id + id_tkt + type group is kept), then the unique index is added.
 *
 * Rows with a NULL in any of the three columns are not touched: the unique index ignores them too.
 */
class AddUniqueLinkToLiCasesIdsTable extends Migration
{
    private string $index = 'li_cases_ids_case_tkt_type_unique';

    public function up()
    {
        $duplicateIds = DB::table('li_cases_ids as dup')
            ->join('li_cases_ids as keep', function ($join) {
                $join->on('keep.case_id', '=', 'dup.case_id')
                     ->on('keep.id_tkt', '=', 'dup.id_tkt')
                     ->on('keep.type', '=', 'dup.type')
                     ->on('keep.id', '<', 'dup.id');
            })
            ->distinct()
            ->pluck('dup.id');

        if ($duplicateIds->isNotEmpty()) {
            Log::info('li_cases_ids: removing duplicate links before adding unique index', [
                'count' => $duplicateIds->count(),
                'rows' => DB::table('li_cases_ids')->whereIn('id', $duplicateIds)->get()->toArray(),
            ]);

            foreach ($duplicateIds->chunk(500) as $chunk) {
                DB::table('li_cases_ids')->whereIn('id', $chunk)->delete();
            }
        }

        Schema::table('li_cases_ids', function (Blueprint $table) {
            $table->unique(['case_id', 'id_tkt', 'type'], $this->index);
        });
    }

    public function down()
    {
        // The removed duplicates are not restored; they are recorded in the log by up().
        Schema::table('li_cases_ids', function (Blueprint $table) {
            $table->dropUnique($this->index);
        });
    }
}
