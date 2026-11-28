<?php

namespace Modules\POA\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POAAction;
use Modules\POA\Entities\POAAgent;
use Modules\POA\Entities\POADocument;
use Modules\POA\Entities\POADurationType;
use Modules\POA\Entities\POASubjectMatter;
use Modules\POA\Entities\POAType;

class POAReportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(array $filters = [], ?User $user = null): array
    {
        $filters = $this->normalizeFilters($filters);
        $base = $this->filteredQuery($filters, $user);

        $totals = $this->kpis(clone $base);
        $byStatus = $this->groupCount(clone $base, 'status');
        $byType = $this->byType(clone $base);
        $bySource = $this->bySource(clone $base);
        $monthly = $this->monthlyTrend($filters, $user);
        $byCountry = $this->byRelation(clone $base, 'poa_document_countries', 'country_id', 'countries', 'country_name');
        $byAgent = $this->byAgent(clone $base);
        $byAction = $this->byAction(clone $base);
        $bySubject = $this->bySubject(clone $base);
        $byCreator = $this->byCreator(clone $base);
        $byDuration = $this->byDuration(clone $base);
        $statusTypeMatrix = $this->statusTypeMatrix(clone $base);
        $sourceStatusMatrix = $this->sourceStatusMatrix(clone $base);
        $insights = $this->insights($totals, $byCountry, $byAgent, $byAction, $bySource, $monthly);
        $recent = (clone $base)
            ->with(['type', 'countries', 'creator', 'signature'])
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        return [
            'filters' => $filters,
            'totals' => $totals,
            'by_status' => $byStatus,
            'by_type' => $byType,
            'by_source' => $bySource,
            'monthly' => $monthly,
            'by_country' => $byCountry,
            'by_agent' => $byAgent,
            'by_action' => $byAction,
            'by_subject' => $bySubject,
            'by_creator' => $byCreator,
            'by_duration' => $byDuration,
            'status_type_matrix' => $statusTypeMatrix,
            'source_status_matrix' => $sourceStatusMatrix,
            'insights' => $insights,
            'recent' => $recent,
            'filter_options' => $this->filterOptions(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function filteredQuery(array $filters, ?User $user = null)
    {
        $filters = $this->normalizeFilters($filters);
        $q = app(POADocumentAccessService::class)->scopeForUser(POADocument::query(), $user);

        if ($filters['date_from']) {
            $q->whereDate('created_at', '>=', $filters['date_from']);
        }
        if ($filters['date_to']) {
            $q->whereDate('created_at', '<=', $filters['date_to']);
        }
        if ($filters['statuses']) {
            $q->whereIn('status', $filters['statuses']);
        }
        if ($filters['type_id']) {
            $q->where('type_id', $filters['type_id']);
        }
        if ($filters['source_module']) {
            $q->where('source_module', $filters['source_module']);
        }
        if ($filters['created_by']) {
            $q->where('created_by', $filters['created_by']);
        }
        if ($filters['signed_only']) {
            $q->where('status', 'signed');
        }
        if ($filters['multi_agent']) {
            $q->has('agents', '>=', 2);
        }
        if ($filters['country_id']) {
            $q->whereHas('countries', fn ($c) => $c->where('countries.id', $filters['country_id']));
        }
        if ($filters['agent_id']) {
            $q->whereHas('agents', fn ($a) => $a->where('poa_agents.id', $filters['agent_id']));
        }
        if ($filters['action_id']) {
            $q->whereHas('actions', fn ($a) => $a->where('poa_actions.id', $filters['action_id']));
        }
        if ($filters['subject_id']) {
            $q->whereHas('subjectMatters', fn ($s) => $s->where('poa_subject_matters.id', $filters['subject_id']));
        }

        return $q;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function normalizeFilters(array $filters): array
    {
        $statuses = $filters['statuses'] ?? [];
        if (is_string($statuses)) {
            $statuses = array_filter(explode(',', $statuses));
        }

        return [
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'statuses' => array_values(array_filter((array) $statuses)),
            'type_id' => $filters['type_id'] ?? null,
            'source_module' => $filters['source_module'] ?? null,
            'country_id' => $filters['country_id'] ?? null,
            'agent_id' => $filters['agent_id'] ?? null,
            'action_id' => $filters['action_id'] ?? null,
            'subject_id' => $filters['subject_id'] ?? null,
            'created_by' => $filters['created_by'] ?? null,
            'signed_only' => filter_var($filters['signed_only'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'multi_agent' => filter_var($filters['multi_agent'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function kpis($query): array
    {
        $total = (clone $query)->count();
        $signed = (clone $query)->where('status', 'signed')->count();
        $draft = (clone $query)->where('status', 'draft')->count();
        $generated = (clone $query)->where('status', 'generated')->count();
        $cancelled = (clone $query)->where('status', 'cancelled')->count();
        $multiAgent = (clone $query)->has('agents', '>=', 2)->count();
        $legalized = (clone $query)->whereHas('type', fn ($t) => $t->where('code', 'legalized'))->count();

        $avgDaysToSign = (clone $query)
            ->where('status', 'signed')
            ->whereNotNull('signed_at')
            ->selectRaw('AVG(DATEDIFF(signed_at, created_at)) as avg_days')
            ->value('avg_days');

        $thisMonth = (clone $query)->where('created_at', '>=', now()->startOfMonth())->count();
        $lastMonth = (clone $query)
            ->where('created_at', '>=', now()->subMonth()->startOfMonth())
            ->where('created_at', '<', now()->startOfMonth())
            ->count();

        $growth = $lastMonth > 0
            ? round((($thisMonth - $lastMonth) / $lastMonth) * 100, 1)
            : ($thisMonth > 0 ? 100.0 : 0.0);

        return [
            'total' => $total,
            'signed' => $signed,
            'draft' => $draft,
            'generated' => $generated,
            'cancelled' => $cancelled,
            'pending' => $draft + $generated,
            'signature_rate' => $total > 0 ? round(($signed / $total) * 100, 1) : 0.0,
            'avg_days_to_sign' => $avgDaysToSign !== null ? round((float) $avgDaysToSign, 1) : null,
            'multi_agent' => $multiAgent,
            'multi_agent_rate' => $total > 0 ? round(($multiAgent / $total) * 100, 1) : 0.0,
            'legalized' => $legalized,
            'legalized_rate' => $total > 0 ? round(($legalized / $total) * 100, 1) : 0.0,
            'this_month' => $thisMonth,
            'last_month' => $lastMonth,
            'month_growth' => $growth,
        ];
    }

    protected function groupCount($query, string $column): Collection
    {
        return (clone $query)
            ->select($column, DB::raw('COUNT(*) as total'))
            ->groupBy($column)
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'key' => $row->{$column} ?: 'unknown',
                'label' => ucfirst(str_replace('_', ' ', (string) ($row->{$column} ?: 'unknown'))),
                'total' => (int) $row->total,
            ])
            ->values();
    }

    protected function byType($query): Collection
    {
        return (clone $query)
            ->join('poa_types', 'poa_documents.type_id', '=', 'poa_types.id')
            ->select('poa_types.id', 'poa_types.code', 'poa_types.name_en', DB::raw('COUNT(poa_documents.id) as total'))
            ->groupBy('poa_types.id', 'poa_types.code', 'poa_types.name_en')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'key' => $row->code,
                'label' => $row->name_en,
                'total' => (int) $row->total,
            ])
            ->values();
    }

    protected function bySource($query): Collection
    {
        return (clone $query)
            ->select(DB::raw("COALESCE(source_module, 'unspecified') as source_module"), DB::raw('COUNT(*) as total'))
            ->groupBy(DB::raw("COALESCE(source_module, 'unspecified')"))
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'key' => $row->source_module,
                'label' => $row->source_module === 'unspecified'
                    ? 'Unspecified'
                    : ucfirst(str_replace('_', ' ', $row->source_module)),
                'total' => (int) $row->total,
            ])
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function monthlyTrend(array $filters, ?User $user = null): array
    {
        $from = $filters['date_from']
            ? Carbon::parse($filters['date_from'])->startOfMonth()
            : now()->subMonths(11)->startOfMonth();
        $to = $filters['date_to']
            ? Carbon::parse($filters['date_to'])->endOfMonth()
            : now()->endOfMonth();

        $created = $this->filteredQuery($filters, $user)
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $signed = $this->filteredQuery($filters, $user)
            ->where('status', 'signed')
            ->whereNotNull('signed_at')
            ->whereBetween('signed_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(signed_at, '%Y-%m') as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $labels = [];
        $createdSeries = [];
        $signedSeries = [];
        $cursor = $from->copy();
        while ($cursor <= $to) {
            $key = $cursor->format('Y-m');
            $labels[] = $cursor->format('M Y');
            $createdSeries[] = (int) ($created[$key] ?? 0);
            $signedSeries[] = (int) ($signed[$key] ?? 0);
            $cursor->addMonth();
        }

        return [
            'labels' => $labels,
            'created' => $createdSeries,
            'signed' => $signedSeries,
        ];
    }

    protected function byRelation($query, string $pivot, string $fk, string $table, string $labelCol): Collection
    {
        $ids = (clone $query)->select('poa_documents.id');

        return DB::table($pivot)
            ->join($table, "{$pivot}.{$fk}", '=', "{$table}.id")
            ->whereIn("{$pivot}.document_id", $ids)
            ->select("{$table}.id", "{$table}.{$labelCol} as label", DB::raw('COUNT(DISTINCT document_id) as total'))
            ->groupBy("{$table}.id", "{$table}.{$labelCol}")
            ->orderByDesc('total')
            ->limit(12)
            ->get()
            ->map(fn ($row) => [
                'key' => (string) $row->id,
                'label' => $row->label,
                'total' => (int) $row->total,
            ])
            ->values();
    }

    protected function byAgent($query): Collection
    {
        $ids = (clone $query)->select('poa_documents.id');

        return DB::table('poa_document_agents')
            ->join('poa_agents', 'poa_document_agents.agent_id', '=', 'poa_agents.id')
            ->whereIn('poa_document_agents.document_id', $ids)
            ->select('poa_agents.id', 'poa_agents.name_en as label', DB::raw('COUNT(DISTINCT document_id) as total'))
            ->groupBy('poa_agents.id', 'poa_agents.name_en')
            ->orderByDesc('total')
            ->limit(12)
            ->get()
            ->map(fn ($row) => [
                'key' => (string) $row->id,
                'label' => $row->label,
                'total' => (int) $row->total,
            ])
            ->values();
    }

    protected function byAction($query): Collection
    {
        $ids = (clone $query)->select('poa_documents.id');

        return DB::table('poa_document_actions')
            ->join('poa_actions', 'poa_document_actions.action_id', '=', 'poa_actions.id')
            ->whereIn('poa_document_actions.document_id', $ids)
            ->select('poa_actions.id', 'poa_actions.label_en as label', DB::raw('COUNT(DISTINCT document_id) as total'))
            ->groupBy('poa_actions.id', 'poa_actions.label_en')
            ->orderByDesc('total')
            ->limit(15)
            ->get()
            ->map(fn ($row) => [
                'key' => (string) $row->id,
                'label' => $row->label,
                'total' => (int) $row->total,
            ])
            ->values();
    }

    protected function bySubject($query): Collection
    {
        $ids = (clone $query)->select('poa_documents.id');

        return DB::table('poa_document_subjects')
            ->join('poa_subject_matters', 'poa_document_subjects.subject_matter_id', '=', 'poa_subject_matters.id')
            ->whereIn('poa_document_subjects.document_id', $ids)
            ->select('poa_subject_matters.id', 'poa_subject_matters.label_en as label', DB::raw('COUNT(DISTINCT document_id) as total'))
            ->groupBy('poa_subject_matters.id', 'poa_subject_matters.label_en')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'key' => (string) $row->id,
                'label' => $row->label,
                'total' => (int) $row->total,
            ])
            ->values();
    }

    protected function byCreator($query): Collection
    {
        return (clone $query)
            ->leftJoin('users', 'poa_documents.created_by', '=', 'users.id')
            ->select('poa_documents.created_by', DB::raw("COALESCE(users.name, CONCAT('User #', poa_documents.created_by)) as label"), DB::raw('COUNT(*) as total'))
            ->groupBy('poa_documents.created_by', 'users.name')
            ->orderByDesc('total')
            ->limit(12)
            ->get()
            ->map(fn ($row) => [
                'key' => (string) $row->created_by,
                'label' => $row->label,
                'total' => (int) $row->total,
            ])
            ->values();
    }

    protected function byDuration($query): Collection
    {
        return (clone $query)
            ->join('poa_duration_types', 'poa_documents.duration_type_id', '=', 'poa_duration_types.id')
            ->select('poa_duration_types.id', 'poa_duration_types.label_en as label', DB::raw('COUNT(*) as total'))
            ->groupBy('poa_duration_types.id', 'poa_duration_types.label_en')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'key' => (string) $row->id,
                'label' => $row->label,
                'total' => (int) $row->total,
            ])
            ->values();
    }

    protected function statusTypeMatrix($query): array
    {
        $rows = (clone $query)
            ->join('poa_types', 'poa_documents.type_id', '=', 'poa_types.id')
            ->select('poa_documents.status', 'poa_types.name_en as type_name', DB::raw('COUNT(*) as total'))
            ->groupBy('poa_documents.status', 'poa_types.name_en')
            ->get();

        $statuses = ['draft', 'generated', 'signed', 'cancelled'];
        $types = $rows->pluck('type_name')->unique()->values()->all();
        $matrix = [];
        foreach ($statuses as $status) {
            foreach ($types as $type) {
                $matrix[$status][$type] = 0;
            }
        }
        foreach ($rows as $row) {
            $matrix[$row->status][$row->type_name] = (int) $row->total;
        }

        return ['statuses' => $statuses, 'types' => $types, 'cells' => $matrix];
    }

    protected function sourceStatusMatrix($query): array
    {
        $rows = (clone $query)
            ->select(DB::raw("COALESCE(source_module, 'unspecified') as source_module"), 'status', DB::raw('COUNT(*) as total'))
            ->groupBy(DB::raw("COALESCE(source_module, 'unspecified')"), 'status')
            ->get();

        $statuses = ['draft', 'generated', 'signed', 'cancelled'];
        $sources = $rows->pluck('source_module')->unique()->values()->all();
        $matrix = [];
        foreach ($sources as $source) {
            foreach ($statuses as $status) {
                $matrix[$source][$status] = 0;
            }
        }
        foreach ($rows as $row) {
            $matrix[$row->source_module][$row->status] = (int) $row->total;
        }

        return ['sources' => $sources, 'statuses' => $statuses, 'cells' => $matrix];
    }

    protected function insights(array $totals, Collection $countries, Collection $agents, Collection $actions, Collection $sources, array $monthly): array
    {
        $peakMonthIdx = null;
        $peakVal = -1;
        foreach ($monthly['created'] as $i => $val) {
            if ($val > $peakVal) {
                $peakVal = $val;
                $peakMonthIdx = $i;
            }
        }

        return [
            [
                'icon' => 'trophy',
                'title' => 'Top jurisdiction',
                'value' => $countries->first()['label'] ?? '—',
                'meta' => $countries->first() ? $countries->first()['total'] . ' documents' : 'No country data',
                'tone' => '#667eea',
            ],
            [
                'icon' => 'person-badge',
                'title' => 'Most appointed agent',
                'value' => $agents->first()['label'] ?? '—',
                'meta' => $agents->first() ? $agents->first()['total'] . ' appointments' : 'No agent data',
                'tone' => '#43e97b',
            ],
            [
                'icon' => 'lightning-charge',
                'title' => 'Hottest action',
                'value' => $actions->first()['label'] ?? '—',
                'meta' => $actions->first() ? $actions->first()['total'] . ' documents' : 'No action data',
                'tone' => '#f093fb',
            ],
            [
                'icon' => 'diagram-3',
                'title' => 'Leading source',
                'value' => $sources->first()['label'] ?? '—',
                'meta' => $sources->first() ? $sources->first()['total'] . ' documents' : 'No source data',
                'tone' => '#4facfe',
            ],
            [
                'icon' => 'calendar3',
                'title' => 'Peak creation month',
                'value' => $peakMonthIdx !== null ? ($monthly['labels'][$peakMonthIdx] ?? '—') : '—',
                'meta' => $peakVal > 0 ? $peakVal . ' created' : 'No activity',
                'tone' => '#fa709a',
            ],
            [
                'icon' => 'shield-check',
                'title' => 'Signature conversion',
                'value' => $totals['signature_rate'] . '%',
                'meta' => $totals['avg_days_to_sign'] !== null
                    ? 'Avg ' . $totals['avg_days_to_sign'] . ' days to sign'
                    : 'No signed documents yet',
                'tone' => '#30cfd0',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filterOptions(): array
    {
        return [
            'types' => POAType::orderBy('sort_order')->get(['id', 'name_en', 'code']),
            'statuses' => ['draft', 'generated', 'signed', 'cancelled'],
            'modules' => [
                ['code' => 'trademarks', 'label' => 'Trade Marks'],
                ['code' => 'patent', 'label' => 'Patent'],
                ['code' => 'litigation', 'label' => 'Litigation'],
            ],
            'countries' => DB::table('countries')->whereNull('deleted_at')->orderBy('country_name')->get(['id', 'country_name']),
            'agents' => POAAgent::orderBy('name_en')->get(['id', 'name_en']),
            'actions' => POAAction::orderBy('sort_order')->get(['id', 'label_en']),
            'subjects' => POASubjectMatter::orderBy('sort_order')->get(['id', 'label_en']),
            'durations' => POADurationType::ordered()->get(['id', 'label_en']),
            'creators' => DB::table('poa_documents')
                ->join('users', 'poa_documents.created_by', '=', 'users.id')
                ->select('users.id', 'users.name')
                ->distinct()
                ->orderBy('users.name')
                ->get(),
        ];
    }
}
