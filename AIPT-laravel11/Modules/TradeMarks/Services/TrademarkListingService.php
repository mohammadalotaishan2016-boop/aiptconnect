<?php

namespace Modules\TradeMarks\Services;

use App\Models\TradeMarkTicket;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class TrademarkListingService
{
    public function getIndexTickets(int $userId, bool $isManager, int $page)
    {
        return Cache::remember(
            $this->cacheKey('index', $userId, $isManager, $page),
            300,
            function () use ($userId, $isManager) {
                $query = $this->baseQuery($userId, $isManager);

                if (Schema::hasColumn('trade_mark_tickets', 'approval_status')) {
                    $query->where('trade_mark_tickets.approval_status', '=', 'approved');
                }

                return $query->select(
                    'trade_mark_tickets.id',
                    'trade_mark_tickets.clientref',
                    'trade_mark_tickets.aiptref',
                    'trade_mark_tickets.class',
                    'trade_mark_tickets.trademark_name',
                    'trade_mark_tickets.renewal_date',
                    'trade_mark_tickets.img_paths',
                    'trade_mark_tickets.register_no',
                    DB::raw('COALESCE(associates.associate_name, "N/A") as associate_name'),
                    'associates.code as associate_code',
                    DB::raw('COALESCE(countries.country_name, "N/A") as country_name'),
                    DB::raw('COALESCE(procedures.procedure_name, "N/A") as procedure_name'),
                    DB::raw('COALESCE(applicants.name, "N/A") as apname'),
                    'applicants.code as applicant_code',
                    DB::raw('COALESCE(methodes._methode_name, "Unknown") as _methode_name'),
                    DB::raw('COALESCE(methodes.color, "#cccccc") as color'),
                    DB::raw('COALESCE(clients.client_name, "N/A") as client_name'),
                    'clients.code as client_code',
                    DB::raw('COALESCE(users.name, "Unassigned") as name'),
                    DB::raw('CASE WHEN li_cases_ids.case_id IS NOT NULL THEN 1 ELSE 0 END as is_related_to_case'),
                    DB::raw('CASE WHEN li_opponent_trademarks.id IS NOT NULL THEN 1 ELSE 0 END as has_opponent'),
                    ...$this->verifiedSelectColumns()
                )
                    ->groupBy('trade_mark_tickets.id')
                    ->orderBy('trade_mark_tickets.id', 'desc')
                    ->paginate(25);
            }
        );
    }

    public function getApprovedTickets(int $userId, bool $isManager, int $page)
    {
        return Cache::remember(
            $this->cacheKey('approved', $userId, $isManager, $page),
            300,
            function () use ($userId, $isManager) {
                return $this->baseQuery($userId, $isManager)
                    ->select(
                        'trade_mark_tickets.*',
                        DB::raw('COALESCE(associates.associate_name, "N/A") as associate_name'),
                        'associates.code as associate_code',
                        DB::raw('COALESCE(countries.country_name, "N/A") as country_name'),
                        DB::raw('COALESCE(procedures.procedure_name, "N/A") as procedure_name'),
                        DB::raw('COALESCE(applicants.name, "N/A") as apname'),
                        'applicants.code as applicant_code',
                        DB::raw('COALESCE(methodes._methode_name, "Unknown") as _methode_name'),
                        DB::raw('COALESCE(methodes.color, "#cccccc") as color'),
                        DB::raw('COALESCE(clients.client_name, "N/A") as client_name'),
                        'clients.code as client_code',
                        DB::raw('COALESCE(users.name, "Unassigned") as name'),
                        DB::raw('CASE WHEN li_cases_ids.case_id IS NOT NULL THEN 1 ELSE 0 END as is_related_to_case'),
                        DB::raw('CASE WHEN li_opponent_trademarks.id IS NOT NULL THEN 1 ELSE 0 END as has_opponent'),
                        ...$this->verifiedNameColumn()
                    )
                    ->groupBy('trade_mark_tickets.id')
                    ->orderBy('trade_mark_tickets.id', 'desc')
                    ->paginate(25);
            }
        );
    }

    private function baseQuery(int $userId, bool $isManager)
    {
        $query = DB::table('trade_mark_tickets')
            ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
            ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
            ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
            ->leftJoin('users', 'users.id', '=', 'trade_mark_tickets.assigned_to')
            ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
            ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
            ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
            ->leftJoin('li_cases_ids', function ($join) {
                $join->on('li_cases_ids.id_tkt', '=', 'trade_mark_tickets.id')
                    ->where('li_cases_ids.type', '=', 2);
            })
            ->leftJoin('li_opponent_trademarks', function ($join) {
                $join->on('li_opponent_trademarks.related_trademark_id', '=', 'trade_mark_tickets.id')
                    ->whereNull('li_opponent_trademarks.deleted_at');
            });

        if (!$isManager) {
            Log::info('Filtering trademarks for user', ['user_id' => $userId, 'is_manager' => false]);
            $query->where('trade_mark_tickets.assigned_to', '=', $userId);
        } else {
            Log::info('Showing all trademarks for manager', ['user_id' => $userId, 'is_manager' => true]);
        }

        return $query;
    }

    private function cacheKey(string $listing, int $userId, bool $isManager, int $page): string
    {
        $prefix = $listing === 'index' ? 'trademarkstkts_index' : 'trademarkstkts_approved';

        return $isManager
            ? $prefix . '_page_' . $page
            : $prefix . '_user_' . $userId . '_page_' . $page;
    }

    /**
     * Ticket id whose logo file name matches, used by the image-search (python) redirect.
     */
    public function findTicketIdByImagePath(string $imagePath): ?int
    {
        $id = TradeMarkTicket::where('img_paths', $imagePath)->value('id');

        return $id !== null ? (int) $id : null;
    }

    public function forgetListCache(int ...$userIds): void
    {
        $userIds = array_values(array_unique(array_filter($userIds)));
        for ($page = 1; $page <= 10; $page++) {
            foreach (['trademarkstkts_index', 'trademarkstkts_approved'] as $prefix) {
                Cache::forget($prefix . '_page_' . $page);
                foreach ($userIds as $userId) {
                    Cache::forget($prefix . '_user_' . $userId . '_page_' . $page);
                }
            }
        }
    }

    /**
     * @return array<int, mixed>
     */
    private function verifiedSelectColumns(): array
    {
        if (!Schema::hasColumn('trade_mark_tickets', 'verified_at')) {
            return [];
        }

        return array_merge(
            ['trade_mark_tickets.verified_by', 'trade_mark_tickets.verified_at'],
            $this->verifiedNameColumn()
        );
    }

    /**
     * @return array<int, mixed>
     */
    private function verifiedNameColumn(): array
    {
        if (!Schema::hasColumn('trade_mark_tickets', 'verified_by')) {
            return [];
        }

        return [
            DB::raw('(SELECT name FROM users WHERE users.id = trade_mark_tickets.verified_by LIMIT 1) as verified_by_name'),
        ];
    }
}
