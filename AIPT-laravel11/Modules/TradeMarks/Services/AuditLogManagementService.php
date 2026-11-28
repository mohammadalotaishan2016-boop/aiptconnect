<?php

namespace Modules\TradeMarks\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\IdentityMasker;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AuditLogManagementService
{
    public function getIndexData(array $filters): array
    {
        $query = AuditLog::with(['auditable', 'user']);
        $this->applyFilters($query, $filters);

        if ($this->hasFilledValue($filters, 'search')) {
            $search = $filters['search'];
            $query->where(function ($builder) use ($search) {
                $builder->where('notes', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }
        if ($this->hasFilledValue($filters, 'tags')) {
            $tags = is_array($filters['tags']) ? $filters['tags'] : explode(',', $filters['tags']);
            $query->whereJsonContains('tags', $tags);
        }

        return [
            'logs' => $query->orderBy('created_at', 'desc')->paginate($filters['per_page'] ?? 25),
            'events' => AuditLog::distinct()->pluck('event')->sort(),
            'modelTypes' => AuditLog::distinct()->pluck('auditable_type')->sort(),
            'users' => User::whereIn('id', AuditLog::distinct()->pluck('user_id')->filter())->get(),
        ];
    }

    public function loadRelations(AuditLog $auditLog): AuditLog
    {
        return $auditLog->load(['auditable', 'user']);
    }

    public function getModelLogs(array $filters, string $modelType, int $modelId): array
    {
        $logs = AuditLog::where('auditable_type', $modelType)
            ->where('auditable_id', $modelId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->paginate($filters['per_page'] ?? 25);

        $model = null;
        try {
            $model = $modelType::find($modelId);
        } catch (\Exception $exception) {
            // Preserve the current page behavior when the type is not a valid model.
        }

        return compact('logs', 'model');
    }

    public function getUserLogs(array $filters, User $user)
    {
        return AuditLog::where('user_id', $user->id)
            ->with('auditable')
            ->orderBy('created_at', 'desc')
            ->paginate($filters['per_page'] ?? 25);
    }

    public function getDashboardData(int $dateRange): array
    {
        $startDate = $this->resolveStartDate($dateRange);
        $trademarkActivities = DB::table('trademark_ticket_histories as tth')
            ->leftJoin('users', 'users.id', '=', 'tth.added_by')
            ->leftJoin('trade_mark_tickets as tmt', 'tmt.id', '=', 'tth.related_TKT')
            ->select(
                'tth.id', 'tth.type', 'tth.comment', 'tth.status', 'tth.created_at',
                'users.name as user_name', 'users.email as user_email', 'tmt.trademark_name',
                'tmt.aiptref', 'tmt.id as trademark_id', DB::raw("'Trademark' as entity_type")
            )
            ->where('tth.created_at', '>=', $startDate)
            ->limit(30);

        $clientActivities = DB::table('clients')
            ->leftJoin('users', 'users.id', '=', 'clients.added_by')
            ->select(
                'clients.id', DB::raw("'Client Created' as type"),
                'clients.client_name as comment', DB::raw("'created' as status"),
                'clients.created_at', 'users.name as user_name', 'users.email as user_email',
                'clients.client_name as trademark_name', 'clients.code as aiptref',
                'clients.id as trademark_id', DB::raw("'Client' as entity_type")
            )
            ->where('clients.created_at', '>=', $startDate)
            ->limit(15);

        $applicantActivities = DB::table('applicants')
            ->leftJoin('users', 'users.id', '=', 'applicants.added_by')
            ->select(
                'applicants.id', DB::raw("'Applicant Created' as type"),
                'applicants.name as comment', DB::raw("'created' as status"),
                'applicants.created_at', 'users.name as user_name', 'users.email as user_email',
                'applicants.name as trademark_name', 'applicants.code as aiptref',
                'applicants.id as trademark_id', DB::raw("'Applicant' as entity_type")
            )
            ->where('applicants.created_at', '>=', $startDate)
            ->limit(10);

        $associateActivities = DB::table('associates')
            ->leftJoin('users', 'users.id', '=', 'associates.added_by')
            ->select(
                'associates.id', DB::raw("'Associate Created' as type"),
                'associates.associate_name as comment', DB::raw("'created' as status"),
                'associates.created_at', 'users.name as user_name', 'users.email as user_email',
                'associates.associate_name as trademark_name', 'associates.code as aiptref',
                'associates.id as trademark_id', DB::raw("'Associate' as entity_type")
            )
            ->where('associates.created_at', '>=', $startDate)
            ->limit(10);

        $recentActivities = $trademarkActivities->union($clientActivities)
            ->union($applicantActivities)
            ->union($associateActivities)
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();
        IdentityMasker::mask($recentActivities);

        $changeStats = DB::table('trademark_change_logs')
            ->where('created_at', '>=', $startDate)
            ->select(
                DB::raw('COUNT(*) as total_changes'),
                DB::raw('COUNT(DISTINCT trademark_id) as unique_trademarks'),
                DB::raw('COUNT(DISTINCT changed_by) as unique_users')
            )
            ->first();

        $trademarkChangeLogs = DB::table('trademark_change_logs as tcl')
            ->leftJoin('users', 'users.id', '=', 'tcl.changed_by')
            ->leftJoin('trade_mark_tickets as tmt', 'tmt.id', '=', 'tcl.trademark_id')
            ->leftJoin('methodes as old_m', 'old_m.id', '=', 'tcl.old_methode_id')
            ->leftJoin('methodes as new_m', 'new_m.id', '=', 'tcl.new_methode_id')
            ->leftJoin('procedures as old_p', 'old_p.id', '=', 'tcl.old_procedure_id')
            ->leftJoin('procedures as new_p', 'new_p.id', '=', 'tcl.new_procedure_id')
            ->select(
                'tcl.*', 'users.name as user_name', 'tmt.trademark_name', 'tmt.aiptref',
                'old_m._methode_name as old_status', 'new_m._methode_name as new_status',
                'old_p.procedure_name as old_procedure', 'new_p.procedure_name as new_procedure'
            )
            ->where('tcl.created_at', '>=', $startDate)
            ->orderBy('tcl.created_at', 'desc')
            ->limit(30)
            ->get();

        $totalActivities = DB::table('trademark_ticket_histories')->where('created_at', '>=', $startDate)->count();
        $entityCounts = [
            'trademarks' => DB::table('trade_mark_tickets')->whereNull('deleted_at')->count(),
            'clients' => DB::table('clients')->whereNull('deleted_at')->count(),
            'applicants' => DB::table('applicants')->whereNull('deleted_at')->count(),
            'associates' => DB::table('associates')->whereNull('deleted_at')->count(),
            'procedures' => DB::table('procedures')->whereNull('deleted_at')->count(),
            'requirements' => DB::table('requirments')->count(),
            'methodes' => DB::table('methodes')->whereNull('deleted_at')->count(),
        ];

        $activitiesByType = DB::table('trademark_ticket_histories')
            ->where('created_at', '>=', $startDate)
            ->select('type', DB::raw('count(*) as count'))
            ->groupBy('type')->orderBy('count', 'desc')->limit(10)->get();
        $entityBreakdown = collect([
            (object) ['type' => 'Trademarks', 'count' => $entityCounts['trademarks']],
            (object) ['type' => 'Clients', 'count' => $entityCounts['clients']],
            (object) ['type' => 'Applicants', 'count' => $entityCounts['applicants']],
            (object) ['type' => 'Associates', 'count' => $entityCounts['associates']],
            (object) ['type' => 'Procedures', 'count' => $entityCounts['procedures']],
            (object) ['type' => 'Requirements', 'count' => $entityCounts['requirements']],
            (object) ['type' => 'Methodes', 'count' => $entityCounts['methodes']],
        ])->sortByDesc('count');
        $activitiesByUser = DB::table('trademark_ticket_histories as tth')
            ->leftJoin('users', 'users.id', '=', 'tth.added_by')
            ->where('tth.created_at', '>=', $startDate)
            ->select('users.id as user_id', 'users.name as user_name', 'users.email as user_email', DB::raw('count(*) as count'))
            ->groupBy('users.id', 'users.name', 'users.email')->orderBy('count', 'desc')->limit(10)->get();
        $dailyActivity = DB::table('trademark_ticket_histories')
            ->where('created_at', '>=', $startDate)
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->groupBy('date')->orderBy('date', 'asc')->get();

        $stats = [
            'total_activities' => $totalActivities,
            'total_changes' => $changeStats->total_changes ?? 0,
            'unique_trademarks' => $changeStats->unique_trademarks ?? 0,
            'unique_users' => $changeStats->unique_users ?? 0,
            'total_trademarks' => $entityCounts['trademarks'],
            'total_clients' => $entityCounts['clients'],
            'total_applicants' => $entityCounts['applicants'],
            'total_associates' => $entityCounts['associates'],
            'total_procedures' => $entityCounts['procedures'],
            'total_requirements' => $entityCounts['requirements'],
            'total_methodes' => $entityCounts['methodes'],
            'recent_trademarks' => DB::table('trade_mark_tickets')->where('created_at', '>=', $startDate)->count(),
            'recent_clients' => DB::table('clients')->where('created_at', '>=', $startDate)->count(),
            'recent_applicants' => DB::table('applicants')->where('created_at', '>=', $startDate)->count(),
            'recent_associates' => DB::table('associates')->where('created_at', '>=', $startDate)->count(),
            'entity_breakdown' => $entityBreakdown,
            'activities_by_type' => $activitiesByType,
            'activities_by_user' => $activitiesByUser,
            'daily_activity' => $dailyActivity,
        ];

        return compact('recentActivities', 'trademarkChangeLogs', 'stats', 'startDate');
    }

    public function getStatistics(int $dateRange): array
    {
        $startDate = $this->resolveStartDate($dateRange);

        return [
            'total_logs' => AuditLog::where('created_at', '>=', $startDate)->count(),
            'events' => AuditLog::where('created_at', '>=', $startDate)
                ->select('event', DB::raw('count(*) as count'))->groupBy('event')->orderBy('count', 'desc')->get(),
            'models' => AuditLog::where('created_at', '>=', $startDate)
                ->select('auditable_type', DB::raw('count(*) as count'))->groupBy('auditable_type')->orderBy('count', 'desc')->get(),
            'users' => AuditLog::where('created_at', '>=', $startDate)->whereNotNull('user_id')
                ->select('user_id', DB::raw('count(*) as count'))->with('user:id,name,email')
                ->groupBy('user_id')->orderBy('count', 'desc')->get(),
            'daily_activity' => AuditLog::where('created_at', '>=', $startDate)
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                ->groupBy('date')->orderBy('date')->get(),
        ];
    }

    public function getExportLogs(array $filters)
    {
        $query = AuditLog::with(['auditable', 'user']);
        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')
            ->limit(config('audit.export.max_records', 10000))
            ->get();
    }

    public function cleanup(): array
    {
        $retentionDays = config('audit.retention_days', 365);
        $cutoffDate = Carbon::now()->subDays($retentionDays);
        $deleted = AuditLog::where('created_at', '<', $cutoffDate)->delete();

        return [
            'message' => "Cleaned up {$deleted} audit logs older than {$retentionDays} days",
            'deleted_count' => $deleted,
        ];
    }

    public function resolveStartDate(int $dateRange): Carbon
    {
        return Carbon::now()->subDays($dateRange);
    }

    private function applyFilters($query, array $filters): void
    {
        foreach ([
            'event' => 'event',
            'model_type' => 'auditable_type',
            'user_id' => 'user_id',
        ] as $filter => $column) {
            if ($this->hasFilledValue($filters, $filter)) {
                $query->where($column, $filters[$filter]);
            }
        }
        if ($this->hasFilledValue($filters, 'date_from')) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if ($this->hasFilledValue($filters, 'date_to')) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }
    }

    private function hasFilledValue(array $filters, string $key): bool
    {
        if (!array_key_exists($key, $filters) || $filters[$key] === null) {
            return false;
        }

        $value = $filters[$key];

        return is_array($value) ? $value !== [] : trim((string) $value) !== '';
    }
}
