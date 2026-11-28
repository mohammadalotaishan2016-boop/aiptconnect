<?php

namespace Modules\Patent\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Daily reminders for open annual fees, posted to the shared patent notification feed.
 *
 * Each open fee is announced once per stage it enters (e.g. 90/30/7 days before its due date, due today,
 * overdue, grace period ending/ended, penalty tier about to rise). Fees entering the same stage on the
 * same run are grouped into one digest notification, so a busy renewal month produces a handful of
 * notifications rather than one per fee. pt_annual_fee_reminder_logs guarantees a stage is sent once.
 */
class AnnualFeeReminderService
{
    public const TYPE = 'annual_fee_reminder';

    public const OPEN_STATUSES = [
        AnnualFeeManagementService::STATUS_PENDING,
        AnnualFeeManagementService::STATUS_OVERDUE,
        AnnualFeeManagementService::STATUS_PARTIALLY_PAID,
    ];

    public const STAGE_DUE_TODAY = 'due_today';
    public const STAGE_OVERDUE = 'overdue';
    public const STAGE_GRACE_ENDING = 'grace_ending';
    public const STAGE_GRACE_EXPIRED = 'grace_expired';
    public const STAGE_PENALTY_RISING = 'penalty_rising';

    /** Keep the stored item list bounded; the notification links to the filtered list for the rest. */
    private const MAX_METADATA_ITEMS = 500;

    public function __construct(
        protected AnnualFeeManagementService $feeService,
        protected PatentNotificationService $notificationService,
    ) {}

    /** @return int[] configured "days before due" windows, largest first */
    public function windows(): array
    {
        $days = array_map('intval', (array) config('patent.annual_fee_reminders.days_before', [90, 30, 7]));
        $days = array_values(array_unique(array_filter($days, fn ($d) => $d > 0 && $d <= 366)));
        rsort($days);

        return $days;
    }

    public function warningDays(): int
    {
        return max(1, min(60, (int) config('patent.annual_fee_reminders.warning_days', 7)));
    }

    /** Stage keys from least to most urgent. */
    public function stageOrder(): array
    {
        return array_merge(
            array_map(fn ($d) => 'due_' . $d, $this->windows()),
            [self::STAGE_DUE_TODAY, self::STAGE_OVERDUE, self::STAGE_GRACE_ENDING, self::STAGE_GRACE_EXPIRED, self::STAGE_PENALTY_RISING]
        );
    }

    public function stageLabel(string $stage): string
    {
        if (preg_match('/^due_(\d+)$/', $stage, $m)) {
            return __('Annual fees due within :days days', ['days' => (int) $m[1]]);
        }

        return match ($stage) {
            self::STAGE_DUE_TODAY => __('Annual fees due today'),
            self::STAGE_OVERDUE => __('Annual fees overdue'),
            self::STAGE_GRACE_ENDING => __('Annual fees: grace period ending soon'),
            self::STAGE_GRACE_EXPIRED => __('Annual fees: grace period ended'),
            self::STAGE_PENALTY_RISING => __('Annual fees: penalty increasing soon'),
            default => __('Annual fee reminder'),
        };
    }

    /**
     * Reminders that are due on $today and have not been sent yet, grouped by stage.
     *
     * @return array<string, array<int, array>> stage => items (sorted by due date)
     */
    public function pending(?Carbon $today = null): array
    {
        $today = ($today ?? Carbon::today())->copy()->startOfDay();
        $candidates = [];

        foreach ($this->openDeadlines($today) as $deadline) {
            foreach ($this->stagesFor($deadline, $today) as $candidate) {
                $candidates[] = $candidate;
            }
        }

        if (! $candidates) {
            return [];
        }

        $sent = DB::table('pt_annual_fee_reminder_logs')
            ->whereIn('deadline_id', array_unique(array_column($candidates, 'deadline_id')))
            ->get(['deadline_id', 'stage', 'reference_date'])
            ->mapWithKeys(fn ($r) => [$r->deadline_id . '|' . $r->stage . '|' . substr((string) $r->reference_date, 0, 10) => true]);

        $grouped = [];
        foreach ($candidates as $candidate) {
            $key = $candidate['deadline_id'] . '|' . $candidate['stage'] . '|' . $candidate['reference_date'];
            if (! isset($sent[$key])) {
                $grouped[$candidate['stage']][] = $candidate;
            }
        }

        $order = array_flip($this->stageOrder());
        uksort($grouped, fn ($a, $b) => ($order[$b] ?? 0) <=> ($order[$a] ?? 0));
        foreach ($grouped as &$items) {
            usort($items, fn ($a, $b) => [$a['due_date'], $a['ref']] <=> [$b['due_date'], $b['ref']]);
        }

        return $grouped;
    }

    /**
     * Post one digest notification per stage and record every fee it covers.
     *
     * @return array{notifications: int, fees: int, stages: array<string, int>, errors: int}
     */
    public function send(?Carbon $today = null, bool $dryRun = false): array
    {
        $today = ($today ?? Carbon::today())->copy()->startOfDay();
        $summary = ['notifications' => 0, 'fees' => 0, 'stages' => [], 'errors' => 0];

        foreach ($this->pending($today) as $stage => $items) {
            if ($dryRun) {
                $summary['stages'][$stage] = count($items);
                $summary['fees'] += count($items);
                $summary['notifications']++;
                continue;
            }

            try {
                $recorded = DB::transaction(function () use ($stage, $items, $today) {
                    $now = now();
                    $fresh = [];
                    foreach ($items as $item) {
                        $inserted = DB::table('pt_annual_fee_reminder_logs')->insertOrIgnore([
                            'deadline_id' => $item['deadline_id'],
                            'stage' => $stage,
                            'reference_date' => $item['reference_date'],
                            'created_at' => $now,
                        ]);
                        if ($inserted) {
                            $fresh[] = $item;
                        }
                    }

                    if (! $fresh) {
                        return 0;
                    }

                    $eventId = $this->notificationService->createEvent(...$this->eventPayload($stage, $fresh, $today));
                    if (! $eventId) {
                        throw new \RuntimeException("Could not create the {$stage} annual fee reminder.");
                    }

                    DB::table('pt_annual_fee_reminder_logs')
                        ->where('stage', $stage)
                        ->whereNull('event_id')
                        ->where('created_at', $now)
                        ->whereIn('deadline_id', array_column($fresh, 'deadline_id'))
                        ->update(['event_id' => $eventId]);

                    return count($fresh);
                });
            } catch (\Throwable $e) {
                report($e);
                $summary['errors']++;
                continue;
            }

            if ($recorded > 0) {
                $summary['notifications']++;
                $summary['fees'] += $recorded;
                $summary['stages'][$stage] = $recorded;
            }
        }

        return $summary;
    }

    /**
     * Stages a fee is in on $today: at most one timeline stage (the most urgent reached) plus a
     * penalty-rising warning when an overdue fee's next penalty tier starts within the warning window.
     */
    public function stagesFor(object $deadline, Carbon $today): array
    {
        if (empty($deadline->due_date)) {
            return [];
        }

        $due = Carbon::parse($deadline->due_date)->startOfDay();
        $daysLeft = (int) $today->diffInDays($due, false);
        $warning = $this->warningDays();
        $stages = [];

        if ($daysLeft > 0) {
            $window = null;
            foreach ($this->windows() as $days) {
                if ($daysLeft <= $days) {
                    $window = $days;
                }
            }
            if ($window !== null) {
                $stages[] = $this->candidate($deadline, 'due_' . $window, $due, $daysLeft);
            }

            return $stages;
        }

        if ($daysLeft === 0) {
            return [$this->candidate($deadline, self::STAGE_DUE_TODAY, $due, 0)];
        }

        $snapshot = $this->feeService->penaltySnapshot($deadline, $today);
        $graceEnd = ! empty($deadline->grace_period_end) ? Carbon::parse($deadline->grace_period_end)->startOfDay() : null;
        if ($graceEnd && $graceEnd->lt($due)) {
            $graceEnd = null;
        }

        if ($graceEnd && $today->gt($graceEnd)) {
            $stages[] = $this->candidate($deadline, self::STAGE_GRACE_EXPIRED, $graceEnd, $daysLeft, $snapshot);
        } elseif ($graceEnd && (int) $today->diffInDays($graceEnd, true) <= $warning) {
            $stages[] = $this->candidate($deadline, self::STAGE_GRACE_ENDING, $graceEnd, $daysLeft, $snapshot);
        } else {
            $stages[] = $this->candidate($deadline, self::STAGE_OVERDUE, $due, $daysLeft, $snapshot);
        }

        $next = $snapshot['next'] ?? null;
        if ($next && ! empty($next['starts_on'])) {
            $startsOn = Carbon::parse($next['starts_on'])->startOfDay();
            if ($startsOn->gt($today) && (int) $today->diffInDays($startsOn, true) <= $warning) {
                $stages[] = $this->candidate($deadline, self::STAGE_PENALTY_RISING, $startsOn, $daysLeft, $snapshot);
            }
        }

        return $stages;
    }

    /** Open, not-closed fees that could be in any stage on $today. */
    protected function openDeadlines(Carbon $today): Collection
    {
        $horizon = $today->copy()->addDays((int) max($this->windows() ?: [0]));

        $hasDetailLink = Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id');

        return DB::table('pt_annual_fee_deadlines as afd')
            ->join('pt_countries as c', 'c.id', '=', 'afd.country_id')
            ->leftJoin('pt_patent_tkts as pt', 'pt.id', '=', 'afd.patent_id')
            ->when($hasDetailLink, fn ($q) => $q->leftJoin('pt_country_details_tkts as cd', 'cd.id', '=', 'afd.country_detail_id'))
            ->whereIn('afd.status', self::OPEN_STATUSES)
            ->when(
                Schema::hasColumn('pt_annual_fee_deadlines', 'is_closed'),
                fn ($q) => $q->where(fn ($w) => $w->whereNull('afd.is_closed')->orWhere('afd.is_closed', 0))
            )
            ->whereNotNull('afd.due_date')
            ->where('afd.due_date', '<=', $horizon->toDateString())
            ->orderBy('afd.due_date')
            ->orderBy('afd.id')
            ->select(
                'afd.*',
                'c.name as country_name',
                DB::raw($hasDetailLink ? "COALESCE(NULLIF(cd.aipt_ref, ''), pt.aipt_ref) as ref" : 'pt.aipt_ref as ref'),
                DB::raw($hasDetailLink ? 'cd.filing_no as designation_filing_no' : 'NULL as designation_filing_no')
            )
            ->get();
    }

    protected function candidate(object $deadline, string $stage, Carbon $referenceDate, int $daysLeft, ?array $snapshot = null): array
    {
        $clean = fn ($value) => trim(preg_replace('/\s+/u', ' ', (string) $value)) ?: null;
        $filingNo = $clean($deadline->designation_filing_no ?? null) ?? $clean($deadline->filing_no ?? null);

        $item = [
            'deadline_id' => (int) $deadline->id,
            'stage' => $stage,
            'reference_date' => $referenceDate->toDateString(),
            'ref' => $clean($deadline->ref ?? null) ?? $filingNo ?? ('#' . $deadline->id),
            'filing_no' => $filingNo,
            'country' => $deadline->country_name,
            'fee_year' => (int) $deadline->fee_year,
            'due_date' => substr((string) $deadline->due_date, 0, 10),
            'days_left' => $daysLeft,
            'status' => $deadline->status,
            'currency' => $deadline->currency,
            'amount' => round((float) ($snapshot['live_total'] ?? $deadline->total_amount_due ?? 0), 2),
        ];

        if ($snapshot) {
            $item['grace_period_end'] = $snapshot['grace_period_end'];
            $item['penalty'] = round((float) ($snapshot['live_late_fees'] ?? 0), 2);
            $item['next_penalty'] = isset($snapshot['next']) ? round((float) $snapshot['next']['penalty'], 2) : null;
            $item['next_penalty_on'] = $snapshot['next']['starts_on'] ?? null;
        }

        return $item;
    }

    /** Named arguments for PatentNotificationService::createEvent(). */
    protected function eventPayload(string $stage, array $items, Carbon $today): array
    {
        $count = count($items);

        return [
            'type' => self::TYPE,
            'title' => $this->titleFor($stage, $count),
            'detail' => $this->messageFor($stage, $items, $count),
            'applicationId' => null,
            'applicationType' => 'pt_annual_fee_deadlines',
            'url' => $this->urlFor($items),
            'deadlineDate' => min(array_column($items, 'reference_date')),
            'metadata' => [
                'stage' => $stage,
                'run_date' => $today->toDateString(),
                'count' => $count,
                'truncated' => $count > self::MAX_METADATA_ITEMS,
                'items' => array_slice($items, 0, self::MAX_METADATA_ITEMS),
            ],
        ];
    }

    /**
     * Title and message of a stored reminder in the viewer's locale (the job runs in the console locale).
     *
     * @return array{title: string, message: string}|null null when $event is not a readable annual fee reminder
     */
    public function presentation(object $event): ?array
    {
        if (($event->type ?? null) !== self::TYPE) {
            return null;
        }

        $meta = is_array($event->metadata ?? null) ? $event->metadata : json_decode((string) ($event->metadata ?? ''), true);
        if (empty($meta['stage']) || empty($meta['items']) || ! is_array($meta['items'])) {
            return null;
        }

        try {
            $count = (int) ($meta['count'] ?? count($meta['items']));

            return [
                'title' => $this->titleFor($meta['stage'], $count),
                'message' => $this->messageFor($meta['stage'], $meta['items'], $count),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    protected function titleFor(string $stage, int $count): string
    {
        return $this->stageLabel($stage) . ' (' . $count . ')';
    }

    protected function messageFor(string $stage, array $items, int $count): string
    {
        $shown = max(1, (int) config('patent.annual_fee_reminders.message_items', 8));
        $lines = array_map(fn ($item) => $this->describe($stage, $item), array_slice($items, 0, $shown));
        $message = implode('; ', $lines);
        if ($count > count($lines)) {
            $message .= '; ' . __('and :count more', ['count' => $count - count($lines)]);
        }

        return $message;
    }

    protected function describe(string $stage, array $item): string
    {
        $head = $item['ref'] . ' — ' . $item['country'] . ' (' . __('year :n', ['n' => $item['fee_year']]) . ')';

        return match ($stage) {
            self::STAGE_OVERDUE => $head . ' ' . __('due :date, :days days late', ['date' => $item['due_date'], 'days' => abs($item['days_left'])]),
            self::STAGE_GRACE_ENDING => $head . ' ' . __('grace ends :date', ['date' => $item['reference_date']]),
            self::STAGE_GRACE_EXPIRED => $head . ' ' . __('grace ended :date', ['date' => $item['reference_date']]),
            self::STAGE_PENALTY_RISING => $head . ' ' . __('penalty rises to :amount :currency on :date', [
                'amount' => number_format((float) $item['next_penalty'], 2),
                'currency' => $item['currency'],
                'date' => $item['reference_date'],
            ]),
            default => $head . ' ' . __('due :date', ['date' => $item['due_date']]),
        };
    }

    /**
     * A single fee opens its page; a group opens the list filtered to its due-date range.
     * Relative, because the scheduler's APP_URL need not match the host users browse on.
     */
    protected function urlFor(array $items): string
    {
        if (count($items) === 1) {
            return route('patent.annual-fees-management.show', $items[0]['deadline_id'], false);
        }

        $dates = array_column($items, 'due_date');

        return route('patent.annual-fees-management.index', [
            'due_date_from' => min($dates),
            'due_date_to' => max($dates),
            'sort_by' => 'due_date',
            'sort_dir' => 'asc',
        ], false);
    }
}
