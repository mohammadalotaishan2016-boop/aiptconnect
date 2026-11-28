<?php

namespace Modules\Patent\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Patent dashboards: counts for managers, team-scoped deadlines and applications for team users.
 */
class DashboardService
{
    public function managerCounts(): array
    {
        return [
            'ticketsCount'       => DB::table('pt_patent_tkts')->count(),
            'clientsCount'       => DB::table('pt_clients')->count(),
            'applicantsCount'    => DB::table('pt_applicants')->count(),
            'associatesCount'    => DB::table('pt_associates')->count(),
            'designsCount'       => DB::table('pt_design_tkts')->count(),
            'copyrightsCount'    => DB::table('pt_copyright_tkts')->count(),
            'utilityModelsCount' => DB::table('pt_utility_model_tkts')->count(),
            'proceduresCount'    => DB::table('pt_procedures')->count(),
            'methodsCount'       => DB::table('pt_methodes')->count(),
            'requirmentsCount'   => DB::table('pt_requirments')->count(),
            'clientTypesCount'   => DB::table('pt_client_types')->count(),
        ];
    }

    public function stats(): array
    {
        return [
            'counts' => [
                'patent_tickets' => DB::table('pt_patent_tkts')->count(),
                'clients' => DB::table('pt_clients')->count(),
                'applicants' => DB::table('pt_applicants')->count(),
                'associates' => DB::table('pt_associates')->count(),
                'design_tickets' => DB::table('pt_design_tkts')->count(),
                'copyrights' => DB::table('pt_copyright_tkts')->count(),
                'utility_models' => DB::table('pt_utility_model_tkts')->count(),
            ],
            'chartData' => [
                'Patents' => DB::table('pt_patent_tkts')->count(),
                'Designs' => DB::table('pt_design_tkts')->count(),
                'Copyrights' => DB::table('pt_copyright_tkts')->count(),
                'Utility Models' => DB::table('pt_utility_model_tkts')->count(),
            ],
        ];
    }

    /**
     * The method/country filters of the user's team. Null when the user has no team.
     *
     * @return array{methodIds: array, countryIds: array}|null
     */
    public function teamScope(int $userId): ?array
    {
        $teamId = DB::table('pt_team_users')
            ->where('user_id', $userId)
            ->value('team_id');

        if (! $teamId) {
            return null;
        }

        return [
            'methodIds' => DB::table('pt_team_filters')
                ->where('team_id', $teamId)
                ->whereNotNull('method_id')
                ->pluck('method_id')
                ->toArray(),
            'countryIds' => DB::table('pt_team_filters')
                ->where('team_id', $teamId)
                ->whereNotNull('country_id')
                ->pluck('country_id')
                ->toArray(),
        ];
    }

    /**
     * @return array{countries: Collection, methods: Collection}
     */
    public function filterOptions(): array
    {
        return [
            'countries' => DB::table('pt_countries')->get(),
            'methods' => DB::table('pt_methodes')->get(),
        ];
    }

    /**
     * Open deadlines inside the team scope, with the computed deadline date and remaining days.
     *
     * @param array{methodIds: array, countryIds: array} $scope
     * @param array{aipt_ref?: string, country_id?: mixed, method_id?: mixed} $filters only filled values
     */
    public function teamDeadlines(array $scope, array $filters = []): array
    {
        $teamMethodIds = $scope['methodIds'];
        $teamCountryIds = $scope['countryIds'];

        $rawDeadlines = DB::table('pt_method_deadline_fks as d')
            ->join('pt_country_details_tkts as cd', 'd.table_id', '=', 'cd.id')
            ->join('pt_countries as c', 'd.country_id', '=', 'c.id')
            ->join('pt_methodes as m', 'd.method_id', '=', 'm.id')
            ->join('pt_patent_tkts as t', 'cd.table_id', '=', 't.id')
            ->select(
                'd.id',
                'cd.id as deadline_id',
                'd.is_done',
                'd.done_by',
                'd.date',
                'd.deadline_add',
                'd.date_type',
                'd.method_id',
                'd.country_id',
                't.aipt_ref',
                't.id as ticket_id',
                'c.name as country_name',
                'm.methode_name'
            )
            // Exclude deadlines that are marked as done
            ->where(function ($q) {
                $q->where('d.is_done', 0)
                    ->orWhereNull('d.is_done');
            })
            // methods only, countries only, or both
            ->where(function ($q) use ($teamMethodIds, $teamCountryIds) {
                if (! empty($teamMethodIds) && empty($teamCountryIds)) {
                    $q->whereIn('d.method_id', $teamMethodIds);
                } elseif (empty($teamMethodIds) && ! empty($teamCountryIds)) {
                    $q->whereIn('d.country_id', $teamCountryIds);
                } elseif (! empty($teamMethodIds) && ! empty($teamCountryIds)) {
                    $q->whereIn('d.method_id', $teamMethodIds)
                        ->whereIn('d.country_id', $teamCountryIds);
                }
            })
            ->where(function ($q) use ($teamMethodIds, $teamCountryIds) {
                if (! empty($teamMethodIds)) {
                    $q->whereIn('d.method_id', $teamMethodIds);
                }
                if (! empty($teamCountryIds)) {
                    $q->orWhereIn('d.country_id', $teamCountryIds);
                }
            })
            ->when(isset($filters['aipt_ref']), fn ($query) => $query->where('t.aipt_ref', 'like', '%' . $filters['aipt_ref'] . '%'))
            ->when(isset($filters['country_id']), fn ($query) => $query->where('d.country_id', $filters['country_id']))
            ->when(isset($filters['method_id']), fn ($query) => $query->where('d.method_id', $filters['method_id']))
            ->get();

        $countryNames = DB::table('pt_countries')->pluck('name', 'id')->toArray();
        $methodNames = DB::table('pt_methodes')->pluck('methode_name', 'id')->toArray();

        $results = [];

        foreach ($rawDeadlines as $row) {
            if (empty($row->date)) continue;

            $deadlineInfo = DB::table('pt_country_deadlines')
                ->where('methode_id', $row->method_id)
                ->where('country_id', $row->country_id)
                ->first();

            if (! $deadlineInfo || empty($deadlineInfo->deadline_value)) continue;

            preg_match('/(\d+)/', $deadlineInfo->deadline_value, $matches);
            $days = isset($matches[1]) ? intval($matches[1]) : 0;

            $filingDate = Carbon::parse($row->date);
            $deadlineDate = $filingDate->copy()->addDays((int) $days);

            if (! empty($row->deadline_add)) {
                $deadlineDate = Carbon::parse($row->deadline_add);
            }

            $results[] = [
                'id'              => $row->deadline_id,
                'id_methode'      => $row->id,
                'aipt_ref'        => $row->aipt_ref,
                'country'         => $countryNames[$row->country_id] ?? 'Unknown',
                'method'          => $methodNames[$row->method_id] ?? 'Unknown',
                'filing_type'     => $row->date_type,
                'filing_date'     => $filingDate->toDateString(),
                'deadline_value'  => $deadlineInfo->deadline_value,
                'deadline_date'   => $deadlineDate->toDateString(),
                'remaining_days'  => (int) now()->diffInDays($deadlineDate, false),
                'is_done'         => $row->is_done,
                'done_by'         => $row->done_by,
            ];
        }

        return $results;
    }

    /**
     * Patent applications that have a country detail inside the team scope.
     *
     * @param array{methodIds: array, countryIds: array} $scope
     */
    public function teamApplications(array $scope): Collection
    {
        $teamMethodIds = $scope['methodIds'];
        $teamCountryIds = $scope['countryIds'];

        return DB::table('pt_patent_tkts as t')
            ->select(
                't.*',

                // العملاء
                DB::raw('(SELECT GROUP_CONCAT(c.client_name SEPARATOR ", ")
                  FROM pt_clients c
                  JOIN pt_clients_fks cf ON cf.pt_client_id = c.id
                  WHERE cf.table_id = t.id) as clients'),

                // المتقدمين
                DB::raw('(SELECT GROUP_CONCAT(a.name SEPARATOR ", ")
                  FROM pt_applicants a
                  JOIN pt_applicants_fks af ON af.pt_applicant_id = a.id
                  WHERE af.table_id = t.id) as applicants'),

                // الدول
                DB::raw('(SELECT GROUP_CONCAT(cou.name SEPARATOR ", ")
                  FROM pt_countries cou
                  JOIN pt_country_fks couf ON couf.country_id = cou.id
                  WHERE couf.table_id = t.id AND couf.table_type = "pt_patent_tkts") as countries'),

                // الخدمات
                DB::raw('(SELECT GROUP_CONCAT(s.service_name SEPARATOR ", ")
                  FROM pt_service_types s
                  JOIN pt_service_types_fks sf ON sf.pt_service_type_id = s.id
                  WHERE sf.table_id = t.id) as services'),

                // المستخدمين المعينين
                DB::raw('(SELECT GROUP_CONCAT(u.username SEPARATOR ", ")
                  FROM users u
                  JOIN pt_assigneds_fks uf ON uf.user_id = u.id
                  WHERE uf.table_id = t.id) as assigneds'),

                // اسم الميثود المرتبطة بالتذكرة
                DB::raw('(SELECT m.methode_name
                  FROM pt_methodes m
                  WHERE m.id = t.methode_id AND m.table_type = "pt_patent_tkts"
                  LIMIT 1) as methodsName'),

                // الميثود والدولة من جدول pt_country_deadlines
                DB::raw('(SELECT GROUP_CONCAT(CONCAT(pm.methode_name, " (", pc.name, ")") SEPARATOR ", ")
                  FROM pt_country_details_tkts cd
                  JOIN pt_methodes pm ON pm.id = cd.methode_id
                  JOIN pt_countries pc ON pc.id = cd.country_id
                  WHERE cd.table_id = t.id AND cd.table_type = "pt_patent_tkts") as deadlines')
            )
            ->when(! empty($teamMethodIds) || ! empty($teamCountryIds), function ($query) use ($teamMethodIds, $teamCountryIds) {
                $query->where(function ($q) use ($teamMethodIds, $teamCountryIds) {
                    // لو الاثنين موجودين: فلترة بالسجلات التي تطابق الميثود والدولة معًا
                    if (! empty($teamMethodIds) && ! empty($teamCountryIds)) {
                        $q->orWhereExists(function ($subQuery) use ($teamMethodIds, $teamCountryIds) {
                            $subQuery->select(DB::raw(1))
                                ->from('pt_country_details_tkts as cf')
                                ->whereRaw('cf.table_id = t.id AND cf.table_type = "pt_patent_tkts"')
                                ->whereIn('cf.methode_id', $teamMethodIds)
                                ->whereIn('cf.country_id', $teamCountryIds);
                        });
                    }

                    // فقط ميثود بدون دول
                    elseif (! empty($teamMethodIds)) {
                        $q->orWhereExists(function ($subQuery) use ($teamMethodIds) {
                            $subQuery->select(DB::raw(1))
                                ->from('pt_country_details_tkts as cf')
                                ->whereRaw('cf.table_id = t.id AND cf.table_type = "pt_patent_tkts"')
                                ->whereIn('cf.methode_id', $teamMethodIds);
                        });
                    }

                    // فقط دول بدون ميثود
                    elseif (! empty($teamCountryIds)) {
                        $q->orWhereExists(function ($subQuery) use ($teamCountryIds) {
                            $subQuery->select(DB::raw(1))
                                ->from('pt_country_details_tkts as cf')
                                ->whereRaw('cf.table_id = t.id AND cf.table_type = "pt_patent_tkts"')
                                ->whereIn('cf.country_id', $teamCountryIds);
                        });
                    }
                });
            })
            ->orderBy('t.id', 'desc')
            ->get();
    }
}
