<?php

namespace Modules\Patent\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Patent search page and its PDF/Excel exports (one row per patent × country detail).
 */
class SearchService
{
    private const PER_PAGE = 50;

    public function filterOptions(): array
    {
        return [
            'clients'    => DB::table('pt_clients')->orderBy('client_name')->get(),
            'applicants' => DB::table('pt_applicants')->orderBy('name')->get(),
            'associates' => DB::table('pt_associates')->orderBy('associate_name')->get(),
            'procedures' => DB::table('pt_procedures')->orderBy('procedure_name')->get(),
            'methods'    => DB::table('pt_methodes')->orderBy('methode_name')->get(),
            'countries'  => DB::table('pt_countries')->orderBy('name')->get(),
            'users'      => DB::table('users')->orderBy('name')->get(),
        ];
    }

    /**
     * Null when the country filter matches no patent.
     */
    public function search(array $filters): ?LengthAwarePaginator
    {
        $query = $this->query($filters);

        return $query ? $query->paginate(self::PER_PAGE) : null;
    }

    /**
     * Same rows as the search page, plus the notes of the patent and of the country detail.
     */
    public function exportResults(array $filters): Collection
    {
        $query = $this->query($filters, true);

        return $query ? $query->get() : collect();
    }

    /**
     * @param array $filters only filled values (see SearchController::FILTERS)
     */
    private function query(array $filters, bool $withComments = false): ?Builder
    {
        // Optimize: Apply country filter early if provided to reduce dataset
        $countryFilterApplied = false;
        $countryId = null;
        $patentIds = [];
        if (isset($filters['country_id'])) {
            $countryId = $filters['country_id'];
            // Get patent IDs that belong to this country first
            $patentIds = DB::table('pt_country_fks')
                ->where('table_type', 'pt_patent_tkts')
                ->where('country_id', $countryId)
                ->pluck('table_id')
                ->toArray();

            if (empty($patentIds)) {
                return null;
            }

            $countryFilterApplied = true;
        }

        // Build optimized query with subqueries for many-to-many relationships
        $query = DB::table('pt_patent_tkts as t')
            ->select($this->columns())
            // Apply country filter early if provided
            ->when($countryFilterApplied, function ($q) use ($patentIds) {
                return $q->whereIn('t.id', $patentIds);
            })

            // Country - join countries table
            ->when(!$countryFilterApplied, function ($q) {
                return $q->leftJoin('pt_country_fks as co_fk', function ($join) {
                    $join->on('co_fk.table_id', '=', 't.id')
                        ->where('co_fk.table_type', '=', 'pt_patent_tkts');
                })
                ->leftJoin('pt_countries as co', 'co.id', '=', 'co_fk.country_id');
            }, function ($q) use ($countryId) {
                // If country filter applied, still need to join for display
                return $q->leftJoin('pt_countries as co', function ($join) use ($countryId) {
                    $join->where('co.id', '=', $countryId);
                });
            })

            // Country details FIRST!
            ->leftJoin('pt_country_details_tkts as cdt', function ($join) use ($countryFilterApplied, $countryId) {
                $join->on('cdt.table_id', '=', 't.id')
                    ->where('cdt.table_type', '=', 'pt_patent_tkts');
                if ($countryFilterApplied) {
                    $join->where('cdt.country_id', '=', $countryId);
                }
            })

            // Procedure from cdt.procedure_id
            ->leftJoin('pt_procedures as p', 'p.id', '=', 'cdt.procedure_id')

            // Status (method) from cdt.methode_id
            ->leftJoin('pt_methodes as ms', 'ms.id', '=', 'cdt.methode_id')

            // Added by user
            ->leftJoin('users as u', 'u.id', '=', 't.added_by')

            // Method deadline - optimize join
            ->leftJoin('pt_method_deadline_fks as mdt', function ($join) {
                $join->on('mdt.table_id', '=', 'cdt.id')
                    ->where('mdt.table_type', '=', 'pt_country_details_tkts')
                    ->whereColumn('mdt.country_id', 'cdt.country_id')
                    ->whereColumn('mdt.method_id', 'cdt.methode_id');
            });

        if ($withComments) {
            $this->joinComments($query);
        }

        // Dynamic Filters - optimized to use subqueries for many-to-many
        if (isset($filters['client_id'])) {
            $clientId = $filters['client_id'];
            $query->whereExists(function ($q) use ($clientId) {
                $q->select(DB::raw(1))
                  ->from('pt_clients_fks')
                  ->whereColumn('pt_clients_fks.table_id', 't.id')
                  ->where('pt_clients_fks.table_type', 'pt_patent_tkts')
                  ->where('pt_clients_fks.pt_client_id', $clientId);
            });
        }

        if (isset($filters['applicant_id'])) {
            $applicantId = $filters['applicant_id'];
            $query->whereExists(function ($q) use ($applicantId) {
                $q->select(DB::raw(1))
                  ->from('pt_applicants_fks')
                  ->whereColumn('pt_applicants_fks.table_id', 't.id')
                  ->where('pt_applicants_fks.table_type', 'pt_patent_tkts')
                  ->where('pt_applicants_fks.pt_applicant_id', $applicantId);
            });
        }

        if (isset($filters['associate_id'])) {
            $associateId = $filters['associate_id'];
            $query->whereExists(function ($q) use ($associateId) {
                $q->select(DB::raw(1))
                  ->from('pt_associates_fks')
                  ->whereColumn('pt_associates_fks.table_id', 't.id')
                  ->where('pt_associates_fks.table_type', 'pt_patent_tkts')
                  ->where('pt_associates_fks.associate_id', $associateId);
            });
        }

        if (isset($filters['procedure_id'])) {
            $query->where('cdt.procedure_id', '=', $filters['procedure_id']);
        }

        if (isset($filters['method_id'])) {
            $query->where('cdt.methode_id', '=', $filters['method_id']);
        }

        // Country filter already applied early, skip here
        if (!$countryFilterApplied && isset($filters['country_id'])) {
            $query->where('co.id', '=', $filters['country_id']);
        }

        if (isset($filters['added_by'])) {
            $query->where('t.added_by', '=', $filters['added_by']);
        }

        // LIKE filters
        if (isset($filters['priority'])) {
            $query->where('cdt.priority_no', 'like', '%' . $filters['priority'] . '%');
        }

        if (isset($filters['client_ref'])) {
            $query->where('cdt.client_ref', '=', $filters['client_ref']);
        }

        if (isset($filters['aipt_ref'])) {
            $query->where('cdt.aipt_ref', '=', $filters['aipt_ref']);
        }

        if (isset($filters['filing'])) {
            $query->where('cdt.filing_no', 'like', '%' . $filters['filing'] . '%');
        }

        if (isset($filters['pct'])) {
            $query->where('t.pct_no', 'like', '%' . $filters['pct'] . '%');
        }

        // Date range
        $dateRanges = [
            'from_date' => ['t.created_at', '>='],
            'to_date' => ['t.created_at', '<='],
            'pct_from_date' => ['t.pct_date', '>='],
            'pct_to_date' => ['t.pct_date', '<='],
            'filing_from_date' => ['cdt.filing_date', '>='],
            'filing_to_date' => ['cdt.filing_date', '<='],
            'priority_from_date' => ['cdt.priority_date', '>='],
            'priority_to_date' => ['cdt.priority_date', '<='],
        ];
        foreach ($dateRanges as $key => [$column, $operator]) {
            if (isset($filters[$key])) {
                $query->whereDate($column, $operator, $filters[$key]);
            }
        }

        // Full text search
        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('t.aipt_ref', 'like', "%$search%")
                  ->orWhere('t.client_ref', 'like', "%$search%")
                  ->orWhere('t.pct_no', 'like', "%$search%")
                  ->orWhere('t.pct_date', 'like', "%$search%")
                  ->orWhere('t.priority_no', 'like', "%$search%")
                  ->orWhere('t.priority_date', 'like', "%$search%");

                foreach (['filing_no', 'priority_no', 'client_ref', 'aipt_ref'] as $column) {
                    $q->orWhereRaw("(SELECT GROUP_CONCAT(cdt.{$column} SEPARATOR ', ')
                        FROM pt_country_details_tkts cdt
                        WHERE cdt.table_id = t.id
                          AND cdt.table_type = 'pt_patent_tkts'
                       ) LIKE ?", ["%$search%"]);
                }
            });
        }

        // Use DISTINCT to avoid duplicates from joins
        return $query->distinct()
            ->orderByDesc('t.created_at')
            ->orderByDesc('t.id'); // Secondary sort for consistency
    }

    private function columns(): array
    {
        return [
            't.id',
            't.application_status',
            't.service_type_id',
            DB::raw('COALESCE(cdt.client_ref, t.client_ref) as client_ref'),
            DB::raw('COALESCE(cdt.aipt_ref, t.aipt_ref) as aipt_ref'),
            't.application_title',
            DB::raw('COALESCE(cdt.pct_no, t.pct_no) as pct_no'),
            DB::raw('COALESCE(cdt.pct_date, t.pct_date) as pct_date'),
            DB::raw('COALESCE(cdt.priority_no, t.priority_no) as priority_no'),
            DB::raw('COALESCE(cdt.priority_date, t.priority_date) as priority_date'),
            DB::raw('COALESCE(cdt.associate_id, t.associate_id) as associate_id'),
            't.added_by',
            't.created_at',
            't.updated_at',
            // Use subqueries for many-to-many to avoid duplicates
            DB::raw("(SELECT GROUP_CONCAT(DISTINCT c.client_name SEPARATOR ', ')
                     FROM pt_clients c
                     INNER JOIN pt_clients_fks c_fk ON c_fk.pt_client_id = c.id
                     WHERE c_fk.table_id = t.id AND c_fk.table_type = 'pt_patent_tkts'
                     LIMIT 1) as client_name"),
            DB::raw("(SELECT GROUP_CONCAT(DISTINCT a.name SEPARATOR ', ')
                     FROM pt_applicants a
                     INNER JOIN pt_applicants_fks a_fk ON a_fk.pt_applicant_id = a.id
                     WHERE a_fk.table_id = t.id AND a_fk.table_type = 'pt_patent_tkts'
                     LIMIT 1) as applicant_name"),
            DB::raw("(SELECT GROUP_CONCAT(DISTINCT asso.associate_name SEPARATOR ', ')
                     FROM pt_associates asso
                     INNER JOIN pt_associates_fks as_fk ON as_fk.associate_id = asso.id
                     WHERE as_fk.table_id = t.id AND as_fk.table_type = 'pt_patent_tkts'
                     LIMIT 1) as associate_name"),
            'p.procedure_name',
            'ms.methode_name as method_name',
            'co.name as country_name',
            'u.name as added_by_name',
            'cdt.id as country_detail_id',
            'cdt.filing_no',
            'cdt.filing_date',
            'mdt.deadline_add as deadline_add',
        ];
    }

    private function joinComments(Builder $query): void
    {
        // Subquery لتجميع التعليقات الخاصة بالدول
        $countryComments = DB::table('pt_histories')
            ->selectRaw('table_id, GROUP_CONCAT(comment SEPARATOR " ||| ") as country_comment')
            ->where('table_type', 'pt_country_details_tkts')
            ->where('type', 'Notes')
            ->groupBy('table_id');

        // Subquery لتجميع التعليقات الخاصة بالتذكرة الرئيسية
        $mainComments = DB::table('pt_histories')
            ->selectRaw('table_id, GROUP_CONCAT(comment SEPARATOR " ||| ") as main_comment')
            ->where('table_type', 'pt_patent_tkts')
            ->where('type', 'Notes')
            ->groupBy('table_id');

        $query->addSelect(['cc.country_comment', 'mc.main_comment'])
            ->leftJoinSub($countryComments, 'cc', function ($join) {
                $join->on('cc.table_id', '=', 'cdt.id');
            })
            ->leftJoinSub($mainComments, 'mc', function ($join) {
                $join->on('mc.table_id', '=', 't.id');
            });
    }
}
