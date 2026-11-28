<?php

namespace Modules\TradeMarks\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\TradeMarks\Services\AuditLogManagementService;

class AuditLogController extends Controller
{
    public function __construct(private AuditLogManagementService $auditLogService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:trademark-list', ['only' => ['index', 'dashboard', 'export', 'show', 'statistics']]);

    }

    public function index(Request $request)
    {
        $data = $this->auditLogService->getIndexData($request->all());

        return view('hr::audit-logs.index', $data);
    }

    public function show(AuditLog $auditLog)
    {
        $auditLog = $this->auditLogService->loadRelations($auditLog);

        return view('hr::audit-logs.show', compact('auditLog'));
    }

    public function forModel(Request $request, $modelType, $modelId)
    {
        $data = $this->auditLogService->getModelLogs($request->all(), (string) $modelType, (int) $modelId);
        $logs = $data['logs'];
        $model = $data['model'];

        return view('hr::audit-logs.model', compact('logs', 'model', 'modelType', 'modelId'));
    }

    public function forUser(Request $request, User $user)
    {
        $logs = $this->auditLogService->getUserLogs($request->all(), $user);

        return view('hr::audit-logs.user', compact('logs', 'user'));
    }

    public function dashboard(Request $request)
    {
        $dateRange = $request->get('date_range', 30);
        $data = $this->auditLogService->getDashboardData((int) $dateRange);

        return view('trademarks::audit-logs.dashboard', array_merge($data, compact('dateRange')));
    }

    public function statistics(Request $request)
    {
        $dateRange = $request->get('date_range', 30);
        $stats = $this->auditLogService->getStatistics((int) $dateRange);

        return view('hr::audit-logs.statistics', compact('stats', 'dateRange'));
    }

    public function export(Request $request)
    {
        $logs = $this->auditLogService->getExportLogs($request->all());

        return $this->exportCsv($logs);
    }

    public function cleanup()
    {
        return response()->json($this->auditLogService->cleanup());
    }

    private function exportCsv($logs)
    {
        $filename = 'audit_logs_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($logs) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'ID', 'Event', 'Model Type', 'Model ID', 'User', 'IP Address',
                'User Agent', 'URL', 'Method', 'Changed Fields', 'Old Values',
                'New Values', 'Tags', 'Notes', 'Created At',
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
}
