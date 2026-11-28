<?php

namespace Modules\TradeMarks\Services;

use App\Models\DeadlineDatesMessages;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class TrademarkAuxiliaryReportService
{
    public function buildBreachedDeadlinesQuery(array $filters)
    {
        $query = DeadlineDatesMessages::query()
            ->join('trade_mark_tickets', 'trade_mark_tickets.id', '=', 'deadline_dates_messages.related_TKT')
            ->select(
                'trade_mark_tickets.id',
                'trade_mark_tickets.aiptref',
                'trade_mark_tickets.trademark_name',
                'trade_mark_tickets.methode_id',
                'trade_mark_tickets.img_paths',
                'deadline_dates_messages.date',
                'deadline_dates_messages.methode_id as apname'
            );

        foreach ([
            'countries' => 'country_id',
            'methodes' => 'methode_id',
            'associates' => 'associate_id',
            'clients' => 'client_id',
            'applicant' => 'applicant_id',
        ] as $input => $column) {
            if (!empty($filters[$input])) {
                $query->where("deadline_dates_messages.{$column}", (int) $filters[$input]);
            }
        }

        if (!empty($filters['starts_at']) && !empty($filters['ends_at'])) {
            $query->whereBetween('deadline_dates_messages.date', [
                $filters['starts_at'],
                $filters['ends_at'],
            ]);
        }

        return $query->orderBy('deadline_dates_messages.date', 'ASC');
    }

    public function buildTicketsMissingImagesQuery(): QueryBuilder
    {
        return DB::table('trade_mark_tickets')
            ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
            ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
            ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
            ->leftJoin('users', 'users.id', '=', 'trade_mark_tickets.assigned_to')
            ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
            ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
            ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
            ->whereNull('trade_mark_tickets.img_paths')
            ->select(
                'trade_mark_tickets.id',
                'trade_mark_tickets.TKT_Type',
                'trade_mark_tickets.clientref',
                'trade_mark_tickets.aiptref',
                'trade_mark_tickets.class',
                'trade_mark_tickets.register_no',
                'trade_mark_tickets.trademark_name',
                'trade_mark_tickets.renewal_date',
                'trade_mark_tickets.img_paths',
                'trade_mark_tickets.filing_date',
                'associates.associate_name',
                'associates.code as associate_code',
                'countries.country_name',
                'procedures.procedure_name',
                'trade_mark_tickets.filing_no',
                'applicants.name as apname',
                'applicants.code as applicant_code',
                'methodes._methode_name',
                'methodes.color',
                'clients.client_name',
                'clients.code as client_code',
                'users.name',
                'trade_mark_tickets.assigned_to'
            )
            ->orderBy('trade_mark_tickets.filing_date', 'asc');
    }
}
