<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * HR audit log screens (hr_team only). Logs hold full before/after snapshots, salaries included.
 * Logs are never deleted from the web: old logs are removed with `php artisan audit:prune`.
 */
class AuditLogController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'hr.role:hr_team']);
    }

    /**
     * Display a listing of audit logs
     */
    public function index(Request $request)
    {
        $query = AuditLog::with(['auditable', 'user']);

        // Apply filters
        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        if ($request->filled('model_type')) {
            $query->where('auditable_type', $request->model_type);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('url', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Apply tags filter
        if ($request->filled('tags')) {
            $tags = is_array($request->tags) ? $request->tags : explode(',', $request->tags);
            $query->whereJsonContains('tags', $tags);
        }

        $logs = $query->orderBy('created_at', 'desc')
                     ->paginate($request->get('per_page', 25));

        // Get filter options
        $events = AuditLog::distinct()->pluck('event')->sort();
        $modelTypes = AuditLog::distinct()->pluck('auditable_type')->sort();
        $users = User::whereIn('id', AuditLog::distinct()->pluck('user_id')->filter())->get();

        return view('hr::audit-logs.index', compact('logs', 'events', 'modelTypes', 'users'));
    }

    /**
     * Display the specified audit log
     */
    public function show(AuditLog $auditLog)
    {
        $auditLog->load(['auditable', 'user']);
        
        return view('hr::audit-logs.show', compact('auditLog'));
    }

    /**
     * Show audit logs for a specific model. {modelType} is an alias from config('audit.model_aliases');
     * an unknown alias is a 404.
     */
    public function forModel(Request $request, string $modelType, $modelId)
    {
        $modelClass = self::modelClassFor($modelType);
        abort_if($modelClass === null, 404);

        $logs = AuditLog::where('auditable_type', $modelClass)
                        ->where('auditable_id', $modelId)
                        ->with(['user'])
                        ->orderBy('created_at', 'desc')
                        ->paginate($request->get('per_page', 25));

        $model = method_exists($modelClass, 'withTrashed')
            ? $modelClass::withTrashed()->find($modelId)
            : $modelClass::find($modelId);

        return view('hr::audit-logs.model', compact('logs', 'model', 'modelType', 'modelId'));
    }

    /** Whitelisted model class for a URL alias, or null. */
    public static function modelClassFor(string $alias): ?string
    {
        $class = config('audit.model_aliases', [])[$alias] ?? null;

        return $class && class_exists($class) ? $class : null;
    }

    /**
     * Show audit logs for a specific user
     */
    public function forUser(Request $request, User $user)
    {
        $logs = AuditLog::where('user_id', $user->id)
                        ->with(['auditable'])
                        ->orderBy('created_at', 'desc')
                        ->paginate($request->get('per_page', 25));

        return view('hr::audit-logs.user', compact('logs', 'user'));
    }

    /**
     * Get audit statistics
     */
    public function statistics(Request $request)
    {
        $dateRange = $request->get('date_range', 30); // days
        $startDate = Carbon::now()->subDays((int) $dateRange);

        $stats = [
            'total_logs' => AuditLog::where('created_at', '>=', $startDate)->count(),
            'events' => AuditLog::where('created_at', '>=', $startDate)
                              ->select('event', DB::raw('count(*) as count'))
                              ->groupBy('event')
                              ->orderBy('count', 'desc')
                              ->get(),
            'models' => AuditLog::where('created_at', '>=', $startDate)
                               ->select('auditable_type', DB::raw('count(*) as count'))
                               ->groupBy('auditable_type')
                               ->orderBy('count', 'desc')
                               ->get(),
            'users' => AuditLog::where('created_at', '>=', $startDate)
                              ->whereNotNull('user_id')
                              ->select('user_id', DB::raw('count(*) as count'))
                              ->with('user:id,name,email')
                              ->groupBy('user_id')
                              ->orderBy('count', 'desc')
                              ->limit(10)
                              ->get(),
            'daily_activity' => AuditLog::where('created_at', '>=', $startDate)
                                       ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                                       ->groupBy('date')
                                       ->orderBy('date')
                                       ->get(),
        ];

        return view('hr::audit-logs.statistics', compact('stats', 'dateRange'));
    }

    /**
     * Export audit logs
     */
    public function export(Request $request)
    {
        $query = AuditLog::with(['auditable', 'user']);

        // Apply same filters as index
        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        if ($request->filled('model_type')) {
            $query->where('auditable_type', $request->model_type);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->orderBy('created_at', 'desc')
                     ->limit(config('audit.export.max_records', 10000))
                     ->get();

        $format = $request->get('format', 'csv');
        
        switch ($format) {
            case 'csv':
                return $this->exportCsv($logs);
            case 'xlsx':
                return $this->exportXlsx($logs);
            case 'pdf':
                return $this->exportPdf($logs);
            default:
                return $this->exportCsv($logs);
        }
    }

    /**
     * Export to CSV
     */
    private function exportCsv($logs)
    {
        $filename = 'audit_logs_' . now()->format('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($logs) {
            $file = fopen('php://output', 'w');
            
            // CSV headers
            fputcsv($file, [
                'ID', 'Event', 'Model Type', 'Model ID', 'User', 'IP Address',
                'User Agent', 'URL', 'Method', 'Changed Fields', 'Old Values',
                'New Values', 'Tags', 'Notes', 'Created At'
            ]);

            foreach ($logs as $log) {
                fputcsv($file, [
                    $log->id,
                    $log->event,
                    class_basename($log->auditable_type),
                    $log->auditable_id,
                    $log->user ? $log->user->name : 'System',
                    $log->ip_address,
                    $log->user_agent,
                    $log->url,
                    $log->method,
                    implode(', ', $log->changed_fields ?? []),
                    json_encode($log->old_values),
                    json_encode($log->new_values),
                    implode(', ', $log->tags ?? []),
                    $log->notes,
                    $log->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export to XLSX
     */
    private function exportXlsx($logs)
    {
        // Implementation would use Laravel Excel package
        // For now, redirect to CSV
        return $this->exportCsv($logs);
    }

    /**
     * Export to PDF
     */
    private function exportPdf($logs)
    {
        // Implementation would use DomPDF or similar
        // For now, redirect to CSV
        return $this->exportCsv($logs);
    }
}
