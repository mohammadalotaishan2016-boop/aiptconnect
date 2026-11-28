<?php

namespace Modules\TaskOps\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Modules\TaskOps\Entities\WorkItem;
use Modules\TaskOps\Services\TaskOpsReportStatistics;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskOpsReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:taskops-reports-view');
    }

    public function index(Request $request, TaskOpsReportStatistics $statistics)
    {
        $base = $this->filteredQuery($request);

        $stats = $statistics->build($base);
        $kpis = $stats['kpis'];
        $chartData = $stats['charts'];

        $summary = [
            'total' => (int) $kpis['total'],
            'open' => (int) $kpis['open'],
            'overdue' => (int) $kpis['overdue'],
            'done' => (int) $kpis['done'],
        ];

        $items = (clone $base)
            ->withSum(['timeEntries as time_spent_seconds' => function ($q) {
                $q->whereNotNull('ended_at');
            }], 'duration_seconds')
            ->orderByDesc('updated_at')
            ->paginate(40)
            ->withQueryString();

        $users = User::query()->orderBy('name')->limit(500)->get(['id', 'name']);
        $workDomains = config('taskops.work_domains', []);

        return view('taskops::reports.index', compact(
            'items',
            'summary',
            'users',
            'workDomains',
            'kpis',
            'chartData'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $base = $this->filteredQuery($request)->orderByDesc('updated_at');

        $filename = 'taskops-work-items-'.now()->format('Y-m-d-His').'.csv';

        $exportQuery = $base->clone()
            ->with('workDomains')
            ->withSum(['timeEntries as time_spent_seconds' => function ($q) {
                $q->whereNotNull('ended_at');
            }], 'duration_seconds');

        return Response::streamDownload(function () use ($exportQuery) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $domainLabels = config('taskops.work_domains', []);

            fputcsv($out, [
                'Reference',
                'Work domains',
                'Title',
                'Status',
                'Priority',
                'Assignee',
                'Creator',
                'Due at',
                'Expected duration (minutes)',
                'Time spent (seconds)',
                'Created at',
                'Updated at',
                'Subject type',
                'Subject id',
            ]);

            $exportQuery->chunk(500, function ($chunk) use ($out, $domainLabels) {
                foreach ($chunk as $row) {
                    $domainsCell = $row->workDomains->map(fn ($wd) => $domainLabels[$wd->domain] ?? $wd->domain)->implode('; ');
                    fputcsv($out, [
                        $row->reference,
                        $domainsCell,
                        $row->title,
                        $row->status,
                        $row->priority,
                        $row->assignee->name ?? '',
                        $row->creator->name ?? '',
                        $row->due_at?->toIso8601String(),
                        $row->expected_duration_minutes ?? '',
                        (int) ($row->time_spent_seconds ?? 0),
                        $row->created_at?->toIso8601String(),
                        $row->updated_at?->toIso8601String(),
                        $row->subject_type ?? '',
                        $row->subject_id ?? '',
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function filteredQuery(Request $request): Builder
    {
        return WorkItem::query()
            ->with(['assignee', 'creator', 'workDomains'])
            ->forDomain($request->get('domain'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->priority))
            ->when($request->filled('assignee_id'), fn ($q) => $q->where('assignee_id', $request->assignee_id))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date_to));
    }
}
