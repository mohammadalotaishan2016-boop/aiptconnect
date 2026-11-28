<?php

namespace Modules\TradeMarks\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TrademarkLitigationRequestService
{
    /**
     * Open an empty litigation case linked to the trademark ticket.
     *
     * @return int the new case id
     */
    public function createCaseForTicket(int $ticketId, int $userId): int
    {
        $caseId = DB::table('li_cases')
            ->insertGetId([
                'aiptref' => null,
                'department' => null,
                'Case_Number' => null,
                'title' => null,
                'client_id' => null,
                'attorney_id' => null,
                'country_id' => null,
                'methode_id' => null,
                'case_type' => null,
                'status' => 'open',
                'filing_date' => null,
                'description' => null,
                'added_by' => $userId,
                'created_at' => Carbon::today(),
            ]);

        DB::table('li_cases_ids')->insert([
            'case_id' => (int) $caseId,
            'id_tkt' => $ticketId,
            'type' => 2,
            'added_by' => $userId,
            'created_at' => Carbon::now(),
        ]);

        return (int) $caseId;
    }
}
