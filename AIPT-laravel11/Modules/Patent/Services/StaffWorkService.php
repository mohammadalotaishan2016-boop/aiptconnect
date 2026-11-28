<?php

namespace Modules\Patent\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Add/update counts per patent staff member (department 1, role 9).
 */
class StaffWorkService
{
    private const PATENT_DEPARTMENT_ID = 1;

    private const STAFF_ROLE_ID = 9;

    /**
     * Patent tickets + country detail tickets per user.
     */
    public function stats(bool $onlyActiveToday = false): Collection
    {
        return DB::table('users as u')
            ->leftJoin('pt_patent_tkts as t', function ($join) {
                $join->on('t.added_by', '=', 'u.id');
            })
            ->leftJoin('pt_country_details_tkts as cdt', function ($join) {
                $join->on('cdt.added_by', '=', 'u.id')
                    ->where('cdt.table_type', '=', 'pt_patent_tkts');
            })
            ->where('u.department_id', self::PATENT_DEPARTMENT_ID)
            ->where('u.role_id', self::STAFF_ROLE_ID)
            ->select(array_merge(
                ['u.id as user_id', 'u.name as user_name'],
                $this->ticketCounts(),
                [
                    DB::raw("SUM(CASE WHEN cdt.created_at IS NOT NULL THEN 1 ELSE 0 END) as cdt_total_adds"),
                    DB::raw("SUM(CASE WHEN cdt.updated_at IS NOT NULL AND cdt.updated_at != cdt.created_at THEN 1 ELSE 0 END) as cdt_total_updates"),
                    DB::raw("SUM(CASE WHEN DATE(cdt.created_at) = CURDATE() THEN 1 ELSE 0 END) as cdt_adds_today"),
                    DB::raw("SUM(CASE WHEN DATE(cdt.updated_at) = CURDATE() AND cdt.updated_at != cdt.created_at THEN 1 ELSE 0 END) as cdt_updates_today"),
                    DB::raw("SUM(CASE WHEN cdt.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as cdt_adds_week"),
                    DB::raw("SUM(CASE WHEN cdt.updated_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND cdt.updated_at != cdt.created_at THEN 1 ELSE 0 END) as cdt_updates_week"),
                    DB::raw("SUM(CASE WHEN cdt.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as cdt_adds_month"),
                    DB::raw("SUM(CASE WHEN cdt.updated_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND cdt.updated_at != cdt.created_at THEN 1 ELSE 0 END) as cdt_updates_month"),
                ]
            ))
            ->groupBy('u.id', 'u.name')
            ->orderByDesc('total_tickets')
            ->when($onlyActiveToday, fn ($query) => $query->havingRaw('(adds_today + updates_today + cdt_adds_today + cdt_updates_today) > 0'))
            ->get();
    }

    /**
     * Patent tickets only (PDF report).
     */
    public function pdfStats(): Collection
    {
        return DB::table('users as u')
            ->leftJoin('pt_patent_tkts as t', 't.added_by', '=', 'u.id')
            ->where('u.department_id', self::PATENT_DEPARTMENT_ID)
            ->where('u.role_id', self::STAFF_ROLE_ID)
            ->select(array_merge(['u.id as user_id', 'u.name as user_name'], $this->ticketCounts()))
            ->groupBy('u.id', 'u.name')
            ->orderByDesc('total_tickets')
            ->get();
    }

    private function ticketCounts(): array
    {
        return [
            DB::raw('COUNT(t.id) as total_tickets'),
            DB::raw("SUM(CASE WHEN t.created_at IS NOT NULL THEN 1 ELSE 0 END) as total_adds"),
            DB::raw("SUM(CASE WHEN t.updated_at IS NOT NULL AND t.updated_at != t.created_at THEN 1 ELSE 0 END) as total_updates"),
            DB::raw("SUM(CASE WHEN DATE(t.created_at) = CURDATE() THEN 1 ELSE 0 END) as adds_today"),
            DB::raw("SUM(CASE WHEN DATE(t.updated_at) = CURDATE() AND t.updated_at != t.created_at THEN 1 ELSE 0 END) as updates_today"),
            DB::raw("SUM(CASE WHEN t.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as adds_week"),
            DB::raw("SUM(CASE WHEN t.updated_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND t.updated_at != t.created_at THEN 1 ELSE 0 END) as updates_week"),
            DB::raw("SUM(CASE WHEN t.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as adds_month"),
            DB::raw("SUM(CASE WHEN t.updated_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND t.updated_at != t.created_at THEN 1 ELSE 0 END) as updates_month"),
        ];
    }
}
