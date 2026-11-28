<?php

namespace Modules\Patent\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Design report: filtered list, statistics and the per-design lookups used by the table and exports.
 */
class DesignReportService
{
    private const TABLE_TYPE = 'pt_design_tkts';

    private const STATUSES = ['Active', 'Under filing', 'Closed', 'Transferred', 'Rejected', 'Inactive', 'Abandon', 'Inquiry', '*****'];

    public function filterOptions(): array
    {
        return [
            'clients' => DB::table('pt_clients')->orderBy('client_name')->pluck('client_name', 'id'),
            'countries' => DB::table('pt_countries')->orderBy('name')->pluck('name', 'id'),
            'serviceTypes' => DB::table('pt_service_types')
                ->where('table_type', self::TABLE_TYPE)
                ->orderBy('service_name')
                ->pluck('service_name', 'id'),
            'statuses' => self::STATUSES,
        ];
    }

    /**
     * @param array $filters only filled values: client_id, country_id, service_type_id, application_status,
     *                       activity_status, date_from, date_to, search
     */
    public function query(array $filters): Builder
    {
        $query = DB::table('pt_design_tkts as d')
            ->select('d.*');

        // Filter by client
        if (isset($filters['client_id'])) {
            $query->whereIn('d.id', function ($q) use ($filters) {
                $q->select('table_id')
                    ->from('pt_clients_fks')
                    ->where('table_type', self::TABLE_TYPE)
                    ->where('pt_client_id', $filters['client_id']);
            });
        }

        // Filter by country
        if (isset($filters['country_id'])) {
            $query->whereIn('d.id', function ($q) use ($filters) {
                $q->select('table_id')
                    ->from('pt_country_fks')
                    ->where('table_type', self::TABLE_TYPE)
                    ->where('country_id', $filters['country_id']);
            });
        }

        // Filter by service type
        if (isset($filters['service_type_id'])) {
            $query->whereIn('d.id', function ($q) use ($filters) {
                $q->select('table_id')
                    ->from('pt_service_types_fks')
                    ->where('table_type', self::TABLE_TYPE)
                    ->where('pt_service_type_id', $filters['service_type_id']);
            });
        }

        // Filter by status
        if (isset($filters['application_status'])) {
            $query->where('d.application_status', $filters['application_status']);
        }

        // Filter by activity status (using application_status)
        if (isset($filters['activity_status'])) {
            $query->where('d.application_status', $filters['activity_status']);
        }

        // Filter by date range
        if (isset($filters['date_from'])) {
            $query->where('d.filing_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('d.filing_date', '<=', $filters['date_to']);
        }

        // Search
        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('d.design_title', 'LIKE', "%{$search}%")
                    ->orWhere('d.client_ref', 'LIKE', "%{$search}%")
                    ->orWhere('d.aipt_ref', 'LIKE', "%{$search}%")
                    ->orWhere('d.filing_no', 'LIKE', "%{$search}%")
                    ->orWhere('d.registration_no', 'LIKE', "%{$search}%");
            });
        }

        return $query->orderBy('d.created_at', 'desc');
    }

    /**
     * The report rows for the Excel / PDF exports (the DataTables page gets the query itself).
     */
    public function rows(array $filters): Collection
    {
        return $this->query($filters)->get();
    }

    public function statistics(array $filters): array
    {
        $total = $this->query($filters)->count();

        $byStatus = DB::table('pt_design_tkts')
            ->select('application_status', DB::raw('count(*) as count'))
            ->groupBy('application_status')
            ->get()
            ->pluck('count', 'application_status');

        $byActivity = DB::table('pt_design_tkts')
            ->select('application_status', DB::raw('count(*) as count'))
            ->whereNotNull('application_status')
            ->groupBy('application_status')
            ->get()
            ->pluck('count', 'application_status');

        $totalTransactions = DB::table('pt_transactions')
            ->whereIn('patent_id', function ($q) {
                $q->select('id')->from('pt_design_tkts');
            })
            ->sum('amount_usd');

        return [
            'total' => $total,
            'by_status' => $byStatus,
            'by_activity' => $byActivity,
            'total_transactions' => $totalTransactions,
        ];
    }

    public function serviceNames(int $designId): string
    {
        return DB::table('pt_service_types as s')
            ->join('pt_service_types_fks as sf', 's.id', '=', 'sf.pt_service_type_id')
            ->where('sf.table_id', $designId)
            ->where('sf.table_type', self::TABLE_TYPE)
            ->pluck('s.service_name')
            ->implode(', ');
    }

    public function route(int $designId): ?string
    {
        return DB::table('pt_country_details_tkts')
            ->where('table_id', $designId)
            ->where('table_type', self::TABLE_TYPE)
            ->value('route');
    }

    public function associateNames(int $designId): string
    {
        return DB::table('pt_associates as a')
            ->join('pt_associates_fks as af', 'a.id', '=', 'af.associate_id')
            ->where('af.table_id', $designId)
            ->where('af.table_type', self::TABLE_TYPE)
            ->pluck('a.associate_name')
            ->implode(', ');
    }

    public function applicantNames(int $designId): string
    {
        return DB::table('pt_applicants as a')
            ->join('pt_applicants_fks as af', 'a.id', '=', 'af.pt_applicant_id')
            ->where('af.table_id', $designId)
            ->where('af.table_type', self::TABLE_TYPE)
            ->pluck('a.name')
            ->implode(', ');
    }

    /**
     * The earliest-priority country detail where $column (priority_no or priority_date) is set.
     */
    public function priorityDetail(int $designId, string $column = 'priority_no'): ?object
    {
        return DB::table('pt_country_details_tkts')
            ->where('table_id', $designId)
            ->where('table_type', self::TABLE_TYPE)
            ->whereNotNull($column)
            ->orderBy('priority_date', 'asc')
            ->first();
    }

    public function transactionsCount(int $designId): int
    {
        return DB::table('pt_transactions')
            ->where('patent_id', $designId)
            ->count();
    }

    public function transactionsTotal(int $designId)
    {
        return DB::table('pt_transactions')
            ->where('patent_id', $designId)
            ->sum('amount_usd');
    }
}
