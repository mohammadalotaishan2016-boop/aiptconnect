<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Patent\Services\ApplicationChangeService;
use Carbon\Carbon;

class ApplicationChangeController extends Controller
{
    protected ApplicationChangeService $changeService;

    public function __construct(ApplicationChangeService $changeService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-application-list', ['only' => ['analytics', 'applicationChanges', 'compareVersions', 'changeDetails', 'recentChanges']]);
        $this->middleware('permission:patents-application-export', ['only' => ['export']]);

        $this->changeService = $changeService;
    }

    /**
     * Display changes for a specific application
     */
    public function applicationChanges(Request $request, $applicationId)
    {
        $filters = $request->only(['section', 'change_type', 'severity', 'start_date', 'end_date']);
        
        $startDate = (!empty($filters['start_date'])) ? Carbon::parse($filters['start_date']) : null;
        $endDate = (!empty($filters['end_date'])) ? Carbon::parse($filters['end_date']) : null;

        $changes = $this->changeService->getApplicationChanges(
            applicationId: $applicationId,
            section: $filters['section'] ?? null,
            changeType: $filters['change_type'] ?? null,
            severity: $filters['severity'] ?? null,
            startDate: $startDate,
            endDate: $endDate,
            limit: 100
        );

        $statistics = $this->changeService->getChangeStatistics($applicationId);

        // Get application details
        $application = $this->changeService->findApplication($applicationId);

        if (!$application) {
            abort(404, 'Application not found');
        }

        // + sections, changeTypes (filter options)
        return view('patent::changes.application', compact(
            'changes',
            'statistics',
            'application',
            'applicationId',
            'filters'
        ) + $this->changeService->getFilterOptions($applicationId));
    }

    /**
     * Display system-wide change analytics
     */
    public function analytics(Request $request)
    {
        $startDate = $request->filled('start_date') ? Carbon::parse($request->start_date) : Carbon::now()->subDays(30);
        $endDate = $request->filled('end_date') ? Carbon::parse($request->end_date) : Carbon::now();

        $analytics = $this->changeService->getSystemAnalytics($startDate, $endDate);

        // Get top applications by changes
        $topApplications = $this->changeService->getTopApplications($analytics['most_active_applications']);

        return view('patent::changes.analytics', compact(
            'analytics',
            'topApplications',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Export changes to CSV
     */
    public function export(Request $request, $applicationId)
    {
        $filters = $request->only(['section', 'change_type', 'severity', 'start_date', 'end_date']);
        
        $startDate = (!empty($filters['start_date'])) ? Carbon::parse($filters['start_date']) : null;
        $endDate = (!empty($filters['end_date'])) ? Carbon::parse($filters['end_date']) : null;

        $changes = $this->changeService->getApplicationChanges(
            applicationId: $applicationId,
            section: $filters['section'] ?? null,
            changeType: $filters['change_type'] ?? null,
            severity: $filters['severity'] ?? null,
            startDate: $startDate,
            endDate: $endDate,
            limit: 1000
        );

        $application = $this->changeService->findApplication($applicationId);

        $filename = "application_changes_{$application->aipt_ref}_{$applicationId}_" . now()->format('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($changes) {
            $file = fopen('php://output', 'w');
            
            // CSV Headers
            fputcsv($file, [
                'ID',
                'Change Type',
                'Section',
                'Field Name',
                'Old Value',
                'New Value',
                'Severity',
                'Description',
                'Changed By',
                'Changed At',
                'IP Address',
            ]);

            // CSV Data
            foreach ($changes as $change) {
                fputcsv($file, [
                    $change->id,
                    $change->change_type,
                    $change->section,
                    $change->field_name,
                    $change->old_value,
                    $change->new_value,
                    $change->severity,
                    $change->formatted_description,
                    $change->user->username ?? 'System',
                    $change->changed_at->format('Y-m-d H:i:s'),
                    $change->ip_address,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Get change details via AJAX
     */
    public function changeDetails($changeId)
    {
        $result = $this->changeService->tryChangeDetails($changeId);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Change not found or error occurred: ' . $result['error']
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $result['data'],
        ]);
    }

    /**
     * Get recent changes for dashboard widget
     */
    public function recentChanges(Request $request)
    {
        $limit = $request->get('limit', 10);
        $applicationId = $request->get('application_id');

        $changes = $this->changeService->getRecentChanges((int) $limit, $applicationId);

        return response()->json([
            'success' => true,
            'data' => $changes->map(function ($change) {
                return [
                    'id' => $change->id,
                    'application_id' => $change->application_id,
                    'change_type' => $change->change_type,
                    'section' => $change->section,
                    'severity' => $change->severity,
                    'description' => $change->formatted_description,
                    'changed_by' => $change->user->username ?? 'System',
                    'changed_at' => $change->changed_at->diffForHumans(),
                    'severity_badge_class' => $change->severity_badge_class,
                    'change_type_badge_class' => $change->change_type_badge_class,
                ];
            })
        ]);
    }

    /**
     * Compare two versions of application data
     */
    public function compareVersions(Request $request, $applicationId)
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date'
        ]);

        $fromDate = Carbon::parse($request->from_date);
        $toDate = Carbon::parse($request->to_date);

        $comparison = $this->changeService->compareVersions($applicationId, $fromDate, $toDate);

        return response()->json([
            'success' => true,
            'data' => $comparison,
            'period' => [
                'from' => $fromDate->format('Y-m-d H:i:s'),
                'to' => $toDate->format('Y-m-d H:i:s'),
            ]
        ]);
    }
}
