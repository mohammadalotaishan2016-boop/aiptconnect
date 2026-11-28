<?php

namespace Modules\TradeMarks\Services;

use App\Helpers\TrademarkPendingColumns;
use App\Support\IdentityMasker;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TrademarkPendingListingService
{
    public function getPage(array $filters, int $page, bool $clearCache, $user): array
    {
        $hasApprovalColumns = Schema::hasColumn('trade_mark_tickets', 'approval_status');
        $perPage = (int) ($filters['per_page'] ?: 25);
        $perPage = $perPage < 1 ? 25 : min(200, $perPage);
        $hasFilters = collect($filters)->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty();
        $cacheKey = 'trademarkstkts_pending_page_' . $page;

        if ($clearCache) {
            for ($cachePage = 1; $cachePage <= 10; $cachePage++) {
                Cache::forget('trademarkstkts_pending_page_' . $cachePage);
            }
        }

        $pendingColumns = TrademarkPendingColumns::keysForUser($user);
        $query = function () use ($hasApprovalColumns, $filters, $perPage, $page) {
            if (!$hasApprovalColumns) {
                return new LengthAwarePaginator(collect([]), 0, $perPage, 1, [
                    'path' => request()->url(),
                    'query' => request()->query(),
                ]);
            }

            $builder = DB::table('trade_mark_tickets')
                ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
                ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
                ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
                ->leftJoin('li_cases_ids', function ($join) {
                    $join->on('li_cases_ids.id_tkt', '=', 'trade_mark_tickets.id')
                        ->where('li_cases_ids.type', '=', 2);
                })
                ->leftJoin('li_opponent_trademarks', function ($join) {
                    $join->on('li_opponent_trademarks.related_trademark_id', '=', 'trade_mark_tickets.id')
                        ->whereNull('li_opponent_trademarks.deleted_at');
                })
                ->whereNull('trade_mark_tickets.deleted_at')
                ->where('trade_mark_tickets.approval_status', '=', 'pending');

            foreach ([
                'id' => 'trade_mark_tickets.id',
                'client_id' => 'trade_mark_tickets.client_id',
                'country_id' => 'trade_mark_tickets.country_id',
                'procedure_id' => 'trade_mark_tickets.procedure_id',
            ] as $filter => $column) {
                if (!empty($filters[$filter])) {
                    $builder->where($column, (int) $filters[$filter]);
                }
            }

            foreach ([
                'aiptref' => 'trade_mark_tickets.aiptref',
                'clientref' => 'trade_mark_tickets.clientref',
                'trademark_name' => 'trade_mark_tickets.trademark_name',
                'class' => 'trade_mark_tickets.class',
            ] as $filter => $column) {
                if (!empty($filters[$filter])) {
                    $builder->where($column, 'like', '%' . $filters[$filter] . '%');
                }
            }

            if (empty($filters['client_id']) && !empty($filters['client_name'])) {
                $clientColumn = IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT)
                    ? 'clients.client_name'
                    : 'clients.code';
                $builder->where($clientColumn, 'like', '%' . $filters['client_name'] . '%');
            }
            if (empty($filters['country_id']) && !empty($filters['country_name'])) {
                $builder->where('countries.country_name', 'like', '%' . $filters['country_name'] . '%');
            }
            if (empty($filters['procedure_id']) && !empty($filters['procedure_name'])) {
                $builder->where('procedures.procedure_name', 'like', '%' . $filters['procedure_name'] . '%');
            }

            foreach ([
                'has_opponent' => 'li_opponent_trademarks.id',
                'is_related_to_case' => 'li_cases_ids.case_id',
            ] as $filter => $column) {
                if (in_array($filters[$filter] ?? null, ['0', '1'], true)) {
                    $filters[$filter] === '1'
                        ? $builder->whereNotNull($column)
                        : $builder->whereNull($column);
                }
            }

            return $builder->select(
                'trade_mark_tickets.id',
                'trade_mark_tickets.clientref',
                'trade_mark_tickets.aiptref',
                'trade_mark_tickets.class',
                'trade_mark_tickets.trademark_name',
                'trade_mark_tickets.filing_no',
                'trade_mark_tickets.filing_date',
                'trade_mark_tickets.renewal_date',
                'trade_mark_tickets.procedure_id',
                'trade_mark_tickets.methode_id',
                'trade_mark_tickets.img_paths',
                'trade_mark_tickets.approval_status',
                'trade_mark_tickets.created_at',
                DB::raw('COALESCE(countries.country_name, "N/A") as country_name'),
                DB::raw('COALESCE(procedures.procedure_name, "N/A") as procedure_name'),
                DB::raw('COALESCE(methodes._methode_name, "Unknown") as _methode_name'),
                DB::raw('COALESCE(methodes.color, "#cccccc") as color'),
                DB::raw('COALESCE(clients.client_name, "N/A") as client_name'),
                'clients.code as client_code',
                DB::raw('CASE WHEN li_cases_ids.case_id IS NOT NULL THEN 1 ELSE 0 END as is_related_to_case'),
                DB::raw('CASE WHEN li_opponent_trademarks.id IS NOT NULL THEN 1 ELSE 0 END as has_opponent'),
                ...$this->verifiedSelectColumns()
            )
                ->groupBy('trade_mark_tickets.id')
                ->orderBy('trade_mark_tickets.created_at', 'asc')
                ->paginate($perPage, ['*'], 'page', $page)
                ->withQueryString();
        };

        $trademarks = !$hasFilters && !$clearCache
            ? Cache::remember($cacheKey, 300, $query)
            : $query();

        $viewData = [
            'trademarkstkts' => $trademarks,
            'warning' => $hasApprovalColumns ? null : 'Approval system not yet initialized. Please run the migration: php artisan migrate --path=Modules/TradeMarks/Database/Migrations/2025_01_20_100000_add_approval_fields_to_trade_mark_tickets_table.php',
            'countries' => Cache::remember('trademarkstkts_pending_filter_countries_v1', 21600, fn () => DB::table('countries')->select('id', 'country_name')->orderBy('country_name')->get()),
            'procedures' => Cache::remember('trademarkstkts_pending_filter_procedures_v1', 21600, fn () => DB::table('procedures')->select('id', 'procedure_name')->orderBy('procedure_name')->get()),
            'methodes' => Cache::remember('trademarkstkts_pending_filter_methodes_v1', 21600, fn () => DB::table('methodes')->select('id', '_methode_name', 'color')->whereNull('deleted_at')->orderBy('_methode_name')->get()),
            'selectedClient' => !empty($filters['client_id'])
                ? DB::table('clients')->select('id', 'client_name', 'code')->where('id', (int) $filters['client_id'])->first()
                : null,
            'pendingColumns' => $pendingColumns,
            'pendingColumnsMeta' => TrademarkPendingColumns::meta(),
        ];

        return $viewData;
    }

    public function forgetListCache(): void
    {
        for ($page = 1; $page <= 10; $page++) {
            Cache::forget('trademarkstkts_pending_page_' . $page);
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

        $columns = ['trade_mark_tickets.verified_by', 'trade_mark_tickets.verified_at'];
        if (Schema::hasColumn('trade_mark_tickets', 'verified_by')) {
            $columns[] = DB::raw('(SELECT name FROM users WHERE users.id = trade_mark_tickets.verified_by LIMIT 1) as verified_by_name');
        }

        return $columns;
    }
}
